<?php
/**
 * CambioController.php — Registro de cambios de equipo (antes "Almacén").
 *
 *   GET  ?action=cambios         → vista
 *   POST ?action=cambio.store    → crear   (JSON)
 *   POST ?action=cambio.update   → editar  (JSON)
 *
 * ── PERMISOS (editar aquí) ─────────────────────────────────────────
 * ROL_ALMACEN es un rol NUEVO (no existe en la lista 1-9). Cambia el número si usas otro.
 */

class CambioController
{
    public const ROL_MESA = 2;
    public const ROL_ALMACEN = 10;

    public const ROL_CAJERA = 6;
    public const ROL_GESTOR = 8;

    /** Roles que comparten los permisos de Cajera */
    private const ROLES_CAJA = [self::ROL_CAJERA, self::ROL_GESTOR];

    /** usu_id de Encargados de zona (rol 5) que NO deben poder elegirse como líder */
    private const LIDERES_EXCLUIDOS = [23, 25];

    /** Roles que pueden entrar a la vista (ver) */
    private const VER = [2, 4, 5, 6, 8, 10];

    /** Roles que pueden crear registros nuevos */
    private const CREAR = [2];

    /** Campos que puede escribir cada rol. Roles que no aparecen = sólo lectura. */
    private const CAMPOS_MESA = [
        'num_orden',
        'contrato',
        'nombre_cliente',
        'anexo',
        'fecha_solicitud',
        'fecha_ejecucion',
        'tecnico_id',
        'serie_nuevo',
        'serie_retirado',
        'num_orden_retiro',
        'equipo_reutilizado',
        'contrato_reutilizado',
        'lider_id',
        'observaciones',
        'creado_en',          // ← nuevo
    ];
    private const CAMPOS_CAJERA = ['fecha_entrega_cajera', 'recibio_cajera', 'obs_cajera'];
    private const CAMPOS_ALMACEN = ['fecha_entrega_almacen', 'recibio_almacen', 'obs_almacen'];

    private static function editables(int $rol): array
    {
        return [
            self::ROL_MESA => self::CAMPOS_MESA,
            self::ROL_CAJERA => self::CAMPOS_CAJERA,
            self::ROL_GESTOR => self::CAMPOS_CAJERA,
            self::ROL_ALMACEN => self::CAMPOS_ALMACEN,
        ][$rol] ?? [];
    }

    private const TIPOS = [
        'num_orden' => 'text',
        'contrato' => 'text',
        'nombre_cliente' => 'text',
        'anexo' => 'text',
        'serie_nuevo' => 'text',
        'serie_retirado' => 'text',
        'num_orden_retiro' => 'text',
        'contrato_reutilizado' => 'text',
        'observaciones' => 'text',
        'fecha_solicitud' => 'date',
        'fecha_ejecucion' => 'date',
        'fecha_entrega_cajera' => 'date',
        'fecha_entrega_almacen' => 'date',
        'tecnico_id' => 'int',
        'lider_id' => 'int',
        'equipo_reutilizado' => 'bool',
        'recibio_cajera' => 'boolnull',
        'recibio_almacen' => 'boolnull',
        'creado_en' => 'datetime',
        'obs_cajera' => 'text',
        'obs_almacen' => 'text',
    ];

    // ── Vista ──────────────────────────────────────────────────────
    public function index(): void
    {
        $this->requireVer();
        $usuario = $_SESSION['usuario'];
        $rolId = (int) $usuario['rol_id'];

        $filtros = [
            'fecha_desde' => $_GET['fecha_desde'] ?? '',
            'fecha_hasta' => $_GET['fecha_hasta'] ?? '',
            'tecnico_id' => $_GET['tecnico_id'] ?? '',
            'lider_id' => $_GET['lider_id'] ?? '',
            'recibio' => $_GET['recibio'] ?? '',
            'q' => trim($_GET['q'] ?? ''),
        ];

        $registros = (new CambioModel())->getAll($filtros);
        $tecnicos = (new TecnicoModel())->getAll();
        $lideres = array_values(array_filter((new UsuarioModel())->getAll(), fn($u) => (int) $u['rol_id'] === 5 && !in_array((int) $u['usu_id'], self::LIDERES_EXCLUIDOS, true)));

        $camposEditables = self::editables($rolId);
        $puedeCrear = in_array($rolId, self::CREAR, true);

        require BASE_PATH . '/views/Almacen/index.php';
    }

    // ── Crear ──────────────────────────────────────────────────────
    public function store(): void
    {
        $rol = $this->requireJsonRol(self::CREAR);
        $body = $this->jsonBody();

        $data = $this->extraer($body, self::editables($rol));
        $data += ['equipo_reutilizado' => 0];
        foreach (['num_orden', 'contrato', 'tecnico_id'] as $req) {
            if (empty($data[$req]))
                $this->jsonError("El campo {$req} es obligatorio.", 422);
        }
        $this->validarNegocio($data);

        $id = (new CambioModel())->create($data, (int) $_SESSION['usuario']['id']);
        $this->jsonSuccess(['cambio_id' => $id]);
    }

    // ── Editar ─────────────────────────────────────────────────────
    public function update(): void
    {
        $rol = $this->requireJsonRol([self::ROL_MESA, self::ROL_ALMACEN, ...self::ROLES_CAJA]);
        $body = $this->jsonBody();
        $id = (int) ($body['cambio_id'] ?? 0);
        if (!$id)
            $this->jsonError('ID inválido.', 422);

        $model = new CambioModel();
        $actual = $model->findById($id);
        if (!$actual)
            $this->jsonError('Registro no encontrado.', 404);

        $cambios = $this->extraer($body, self::editables($rol));
        if (!$cambios)
            $this->jsonError('No hay campos editables para tu rol.', 403);

        // Registrar quién recibió y autocompletar la fecha
        if (in_array($rol, self::ROLES_CAJA, true) && array_key_exists('recibio_cajera', $cambios)) {
            $previo = $actual['recibio_cajera'] === null ? null : (int) $actual['recibio_cajera'];

            // Solo cambiar quién recibió si cambió la respuesta
            if ($cambios['recibio_cajera'] !== $previo) {
                $cambios['cajera_id'] = $cambios['recibio_cajera'] === null
                    ? null
                    : (int) $_SESSION['usuario']['id'];
            }
            if ($cambios['recibio_cajera'] === 1 && empty($cambios['fecha_entrega_cajera'])) {
                $cambios['fecha_entrega_cajera'] = date('Y-m-d');
            }
        }

        // Registrar quién comentó y cuándo (solo si el comentario cambió)
        if (in_array($rol, self::ROLES_CAJA, true) && array_key_exists('obs_cajera', $cambios)) {
            $nuevo = $cambios['obs_cajera'];            // null si quedó vacío
            $previo = $actual['obs_cajera'] === '' ? null : $actual['obs_cajera'];

            if ($nuevo !== $previo) {
                if ($nuevo === null) {
                    $cambios['obs_cajera_por'] = null;
                    $cambios['obs_cajera_en'] = null;
                } else {
                    $cambios['obs_cajera_por'] = (int) $_SESSION['usuario']['id'];
                    $cambios['obs_cajera_en'] = date('Y-m-d H:i:s');
                }
            }
        }


        foreach (['num_orden', 'contrato', 'tecnico_id'] as $req) {
            if (array_key_exists($req, $cambios) && empty($cambios[$req])) {
                $this->jsonError("El campo {$req} es obligatorio.", 422);
            }
        }
        $this->validarNegocio($cambios + $actual);
        // Si dejó de ser reutilizado, limpiar el contrato asociado
        if (array_key_exists('equipo_reutilizado', $cambios) && !$cambios['equipo_reutilizado']) {
            $cambios['contrato_reutilizado'] = null;
        }

        // El input no maneja segundos: si el minuto es el mismo, conservar el valor original
        if (
            isset($cambios['creado_en'])
            && substr($cambios['creado_en'], 0, 16) === substr((string) $actual['creado_en'], 0, 16)
        ) {
            unset($cambios['creado_en']);
        }
        $model->update($id, $cambios);
        $this->jsonSuccess(['updated' => true]);
    }

    // ── Helpers ────────────────────────────────────────────────────

    /** Toma del body sólo los campos permitidos, ya normalizados por tipo */
    private function extraer(array $body, array $permitidos): array
    {
        $out = [];
        foreach ($permitidos as $campo) {
            if (!array_key_exists($campo, $body))
                continue;
            $v = $body[$campo];
            switch (self::TIPOS[$campo]) {
                case 'text':
                    $v = trim((string) $v);
                    $out[$campo] = $v === '' ? null : mb_substr($v, 0, 255);
                    break;
                case 'date':
                    $v = trim((string) $v);
                    if ($v !== '' && !preg_match('/^\d{4}-\d{2}-\d{2}$/', $v))
                        $this->jsonError("Fecha inválida ({$campo}).", 422);
                    $out[$campo] = $v === '' ? null : $v;
                    break;
                case 'int':
                    $out[$campo] = ($v === '' || $v === null) ? null : (int) $v;
                    break;
                case 'bool':
                    $out[$campo] = (int) in_array($v, [1, '1', true, 'si'], true);
                    break;
                case 'boolnull':
                    $out[$campo] = ($v === '' || $v === null) ? null : (int) in_array($v, [1, '1', true, 'si'], true);
                    break;
                case 'datetime':
                    $v = trim((string) $v);
                    // Vacío: no se toca (al crear, MySQL pone la fecha actual)
                    if ($v === '')
                        continue 2;
                    $dt = DateTime::createFromFormat('Y-m-d\TH:i', $v);
                    if (!$dt || $dt->format('Y-m-d\TH:i') !== $v)
                        $this->jsonError("Fecha y hora inválidas ({$campo}).", 422);
                    if ($dt->getTimestamp() > time() + 60)
                        $this->jsonError('La fecha de creación no puede ser futura.', 422);
                    $out[$campo] = $dt->format('Y-m-d H:i:00');
                    break;
            }
        }
        // Longitudes de columnas más cortas
        foreach (['num_orden', 'contrato', 'num_orden_retiro', 'contrato_reutilizado'] as $c) {
            if (!empty($out[$c]))
                $out[$c] = mb_substr($out[$c], 0, 50);
        }
        foreach (['serie_nuevo', 'serie_retirado'] as $c) {
            if (!empty($out[$c]))
                $out[$c] = mb_substr($out[$c], 0, 100);
        }
        return $out;
    }

    private function validarNegocio(array $d): void
    {
        $db = Database::getInstance()->getConnection();

        if (!empty($d['tecnico_id'])) {
            $s = $db->prepare('SELECT 1 FROM tecnicos WHERE TecnicoId = :i');
            $s->execute([':i' => $d['tecnico_id']]);
            if (!$s->fetchColumn())
                $this->jsonError('Técnico no válido.', 422);
        }
        if (!empty($d['lider_id'])) {
            $s = $db->prepare('SELECT 1 FROM tm_usuarios WHERE usu_id = :i AND rol_id = 5');
            $s->execute([':i' => $d['lider_id']]);
            if (!$s->fetchColumn() || in_array((int) $d['lider_id'], self::LIDERES_EXCLUIDOS, true))
                $this->jsonError('El líder debe ser un Encargado de zona.', 422);
        }
        if (!empty($d['equipo_reutilizado']) && empty($d['contrato_reutilizado'])) {
            $this->jsonError('Si el equipo es reutilizado, escribe el número de contrato.', 422);
        }
        if (!empty($d['fecha_solicitud']) && !empty($d['fecha_ejecucion']) && $d['fecha_ejecucion'] < $d['fecha_solicitud']) {
            $this->jsonError('La ejecución no puede ser anterior a la solicitud.', 422);
        }
    }

    private function requireVer(): void
    {
        if (!in_array((int) $_SESSION['usuario']['rol_id'], self::VER, true)) {
            http_response_code(403);
            die('Acceso denegado.');
        }
    }

    private function requireJsonRol(array $roles): int
    {
        header('Content-Type: application/json; charset=utf-8');
        $rol = (int) $_SESSION['usuario']['rol_id'];
        if (!in_array($rol, $roles, true))
            $this->jsonError('Sin permisos.', 403);
        return $rol;
    }

    private function jsonBody(): array
    {
        $data = json_decode(file_get_contents('php://input'), true);
        return is_array($data) ? $data : [];
    }

    private function jsonSuccess(array $data): void
    {
        echo json_encode(['success' => true, 'data' => $data]);
        exit;
    }

    private function jsonError(string $msg, int $code = 400): void
    {
        http_response_code($code);
        echo json_encode(['success' => false, 'message' => $msg]);
        exit;
    }
}