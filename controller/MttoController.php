<?php
/**
 * MttoController.php — Módulo Mantenimiento.
 *
 * ── RUTAS (agregar al router de index.php) ──────────────────────────
 *   GET  ?action=mantenimiento                   → index()              vista (Hoja de datos)
 *   POST ?action=mtto.store                      → store()              crear            (Mesa)
 *   POST ?action=mtto.update                     → update()             editar           (Mesa)
 *   POST ?action=mtto.delete                     → delete()             borrar           (Mesa)
 *   GET  ?action=mtto.formato&id=                → formato()            formato de salida (JSON)
 *   GET  ?action=mtto.materiales&id=&q=          → materiales()         buscador         (JSON)
 *   POST ?action=mtto.item.add                   → itemAdd()            añadir fila      (técnico responsable)
 *   POST ?action=mtto.item.remove                → itemRemove()         quitar fila      (técnico responsable)
 *   POST ?action=mtto.solicitud.save             → solicitudSave()      cantidades solicitadas (técnico responsable)
 *   POST ?action=mtto.entrega.save               → entregaSave()        cantidades entregadas  (Almacén)
 *   POST ?action=mtto.devolucion.save            → devolucionSave()     cantidades devueltas / sin devolución (Almacén)
 *   GET  ?action=mtto.herramientas&tecnico_id=   → herramientas()       juego de herramientas (JSON)
 *   POST ?action=mtto.herramientas.save          → herramientasSave()   guardar juego    (técnico, el suyo)
 *   GET  ?action=mtto.herramientas.faltantes     → herramientasFaltantes() aviso encargados (JSON)
 *   POST ?action=mtto.catalogo.store             → catalogoStore()      alta de material o herramienta
 *
 * ── PERMISOS (editar aquí) ──────────────────────────────────────────
 * Cada constante lista los rol_id que pueden hacer esa acción.
 * ROL_TECNICO (11) es NUEVO: verifica que ese número no lo use otro rol.
 *
 * Reglas adicionales que NO dependen solo del rol:
 *   - Técnico: solo ve los mantenimientos donde es responsable o asistente.
 *   - Solicitar materiales: solo el técnico RESPONSABLE de ese mantenimiento.
 *   - Herramientas: el técnico solo ve/edita las suyas, y editar exige ser
 *     responsable de un mantenimiento vigente (MttoModel::puedeEditarHerramientas).
 *   - Las reglas de flujo (fase del formato, cantidades) las valida MttoModel.
 *
 * Respuestas JSON: { success: true, data: {...} } | { success: false, message }
 *   422 dato inválido · 409 no procede en el estado actual / requiere confirmación
 *   403 sin permiso   · 404 no existe
 */
class MttoController
{
    public const ROL_MESA = 2;
    public const ROL_ADMIN = 4;
    public const ROL_ENCARGADO = 5;
    public const ROL_ALMACEN = 10;
    public const ROL_TECNICO = 11;

    /** Entrar a la vista (Hoja de datos). Almacén la necesita para elegir el formato. */
    private const VER_LISTA = [self::ROL_MESA, self::ROL_ADMIN, self::ROL_ENCARGADO, self::ROL_ALMACEN, self::ROL_TECNICO];
    /** Crear / editar / borrar mantenimientos */
    private const GESTIONAR = [self::ROL_MESA];
    /** Abrir el formato de salida de almacén */
    private const VER_FORMATO = [self::ROL_MESA, self::ROL_ADMIN, self::ROL_ENCARGADO, self::ROL_ALMACEN, self::ROL_TECNICO];
    /** Añadir/quitar materiales y capturar solicitadas (además: ser el responsable) */
    private const SOLICITAR = [self::ROL_TECNICO];
    /** Capturar entregadas y devueltas */
    private const ENTREGAR = [self::ROL_ALMACEN];
    /** Ver juegos de herramientas (el técnico solo el suyo) */
    private const VER_HERRAMIENTAS = [self::ROL_MESA, self::ROL_ADMIN, self::ROL_ENCARGADO, self::ROL_TECNICO];
    /** Editar el juego de herramientas (el técnico solo el suyo) */
    private const EDITAR_HERRAMIENTAS = [self::ROL_TECNICO];
    /** Ver el aviso "el técnico X no cuenta con Y" */
    private const VER_AVISO_HERRAMIENTAS = [self::ROL_ADMIN, self::ROL_ENCARGADO];

    /** Agregar materiales, consumibles y herramientas al catálogo */
    private const AGREGAR_CATALOGO = [self::ROL_ADMIN, self::ROL_MESA, self::ROL_ALMACEN];

    /** Comentarios de seguimiento (el técnico, además, debe ser el responsable) */
    private const COMENTAR = [self::ROL_MESA, self::ROL_TECNICO];

    // ══════════════════════════════════════════════════════════════════
    // VISTA
    // ══════════════════════════════════════════════════════════════════

    /** GET ?action=mantenimiento */
    public function index(): void
    {
        $rol = $this->rolActual();
        if (!in_array($rol, self::VER_LISTA, true)) {
            http_response_code(403);
            die('Acceso denegado.');
        }

        $model = new MttoModel();
        $miTecnicoId = null;
        if ($rol === self::ROL_TECNICO) {
            $miTecnicoId = $this->tecnicoIdSesion($model);
            if (!$miTecnicoId) {
                http_response_code(403);
                die('Tu usuario no está ligado a un técnico. Pide a un administrador que lo configure.');
            }
        }

        $filtros = [
            'fecha_desde' => $this->fechaOVacia($_GET['fecha_desde'] ?? ''),
            'fecha_hasta' => $this->fechaOVacia($_GET['fecha_hasta'] ?? ''),
            'tecnico_id' => $_GET['tecnico_id'] ?? '',
            'creado_por' => $_GET['creado_por'] ?? '',
            'q' => trim($_GET['q'] ?? ''),
        ];

        $registros = $model->getAll($filtros, $miTecnicoId);
        $tecnicos = (new TecnicoModel())->getAll();          // incluye inactivos (status) para filtros históricos
        $creadores = $model->getCreadores();
        $materiales = $model->getMateriales();              // catálogo: tooltips y referencia
        $faltantes = in_array($rol, self::VER_AVISO_HERRAMIENTAS, true) ? $model->getHerramientasFaltantes() : [];

        // Banderas para que la vista muestre u oculte botones (el servidor valida igual)
        $permisos = [
            'gestionar' => in_array($rol, self::GESTIONAR, true),
            'ver_herramientas' => in_array($rol, self::VER_HERRAMIENTAS, true),
            'editar_herramientas' => in_array($rol, self::EDITAR_HERRAMIENTAS, true) && $miTecnicoId !== null
                && $model->puedeEditarHerramientas($miTecnicoId),
            'es_tecnico' => $rol === self::ROL_TECNICO,
            'es_almacen' => $rol === self::ROL_ALMACEN,
            'catalogo' => in_array($rol, self::AGREGAR_CATALOGO, true),
        ];
        $catHerramientas = $model->getCatalogoHerramientas();
        $horarios = (new HorarioModel())->getAll();         // [{horario_id, hora}] para elegir qué horas bloquear
        $usuario = $_SESSION['usuario'];

        require BASE_PATH . '/views/Mantenimiento/index.php';
    }

    // ══════════════════════════════════════════════════════════════════
    // MANTENIMIENTOS (Mesa de control)
    // ══════════════════════════════════════════════════════════════════

    /**
     * POST ?action=mtto.store
     * Body: { num_ticket, gpon, pot_prom_ant, pot_prom_desp, responsable_id, asistentes_ids: [],
     *         dias: [{ fecha: 'Y-m-d', horas_ids: null | [horario_id, …] }, …], confirmar?: bool }
     *   horas_ids null = todo el día. (Sigue aceptando `fecha_solicitud` como un único día completo.)
     * Si algún técnico ya tiene tickets en los días/horarios a bloquear responde 409 con
     * `conflictos` y `requiere_confirmacion`; reenviar con confirmar:true para crearlo igual.
     */
    public function store(): void
    {
        $this->prepararJson('POST');
        $this->exigirRolJson(self::GESTIONAR);
        $body = $this->jsonBody();
        $data = $this->datosMtto($body);

        $todos = array_merge([(int) $data['responsable_id']], $data['asistentes_ids']);
        $porRevisar = [];
        foreach ($this->diasDelBody($body) as $d) {
            $porRevisar[] = $d + ['tecnicos' => $todos];
        }
        $this->avisarConflictos($porRevisar, !empty($body['confirmar']));

        $model = new MttoModel();
        $id = $this->ejecutar(fn() => $model->create($data, $this->usuarioId()));
        $this->notificar(true);
        $this->jsonSuccess(['mantenimiento_id' => $id]);
    }

    /** POST ?action=mtto.update — Body: { mantenimiento_id, …mismos campos que store } */
    public function update(): void
    {
        $this->prepararJson('POST');
        $this->exigirRolJson(self::GESTIONAR);
        $body = $this->jsonBody();
        $id = (int) ($body['mantenimiento_id'] ?? 0);
        $model = new MttoModel();
        $actual = $model->findById($id);
        if (!$id || !$actual) {
            $this->jsonError('Mantenimiento no encontrado.', 404);
        }
        $data = $this->datosMtto($body);

        // Solo avisar de lo que cambia: en un día que ya existía con los mismos horarios,
        // únicamente de los técnicos nuevos; en días nuevos o con otros horarios, de todos.
        $todos = array_merge([(int) $data['responsable_id']], $data['asistentes_ids']);
        $antes = array_merge(
            [(int) $actual['responsable_id']],
            array_map('intval', array_column($model->getAsistentes($id), 'TecnicoId'))
        );
        $previos = [];
        foreach ($actual['dias'] as $d) {
            $previos[$d['fecha']] = json_encode($d['horas']);
        }
        $porRevisar = [];
        foreach ($this->diasDelBody($body) as $d) {
            $igual = isset($previos[$d['fecha']]) && $previos[$d['fecha']] === json_encode($d['horas']);
            $tecs = $igual ? array_values(array_diff($todos, $antes)) : $todos;
            if ($tecs) {
                $porRevisar[] = $d + ['tecnicos' => $tecs];
            }
        }
        $this->avisarConflictos($porRevisar, !empty($body['confirmar']));

        $this->ejecutar(fn() => $model->update($id, $data));
        $this->notificar(true);
        $this->jsonSuccess(['updated' => true]);
    }

    /** POST ?action=mtto.delete — Body: { mantenimiento_id } */
    public function delete(): void
    {
        $this->prepararJson('POST');
        $this->exigirRolJson(self::GESTIONAR);
        $id = (int) ($this->jsonBody()['mantenimiento_id'] ?? 0);
        $model = new MttoModel();
        if (!$id || !$model->findById($id)) {
            $this->jsonError('Mantenimiento no encontrado.', 404);
        }
        $this->ejecutar(fn() => $model->delete($id));
        $this->notificar(true);
        $this->jsonSuccess(['deleted' => true]);
    }

    // ══════════════════════════════════════════════════════════════════
    // FORMATO PARA CONTROL DE SALIDA DE ALMACÉN
    // ══════════════════════════════════════════════════════════════════

    /** GET ?action=mtto.formato&id= */
    public function formato(): void
    {
        $this->prepararJson('GET');
        $rol = $this->exigirRolJson(self::VER_FORMATO);
        $model = new MttoModel();
        $mtto = $this->cargarMtto($model, (int) ($_GET['id'] ?? 0), $rol);

        $id = (int) $mtto['mantenimiento_id'];
        $fase = $model->getFase($id);
        $renglones = $model->getFormato($id);

        $this->jsonSuccess([
            'mantenimiento' => $mtto,
            'asistentes' => $model->getAsistentes($id),
            'fase' => $fase,
            'renglones' => $renglones,
            'comentarios' => $model->getComentarios($id),          // ← nuevo
            'permisos' => [
                'comentar' => in_array($rol, self::COMENTAR, true)  // ← nuevo
                    && ($rol !== self::ROL_TECNICO || $this->esResponsableDe($model, $mtto, $rol)),
                // Técnico responsable: mientras Almacén no guarde la entrega
                'solicitar' => $this->esResponsableDe($model, $mtto, $rol) && $fase === MttoModel::FASE_SOLICITUD,
                // Almacén: entrega editable hasta que haya devoluciones
                'entregar' => in_array($rol, self::ENTREGAR, true) && $renglones && $fase !== MttoModel::FASE_DEVUELTO,
                // Almacén: devolución después de guardar la entrega
                'devolver' => in_array($rol, self::ENTREGAR, true) && $renglones && $fase !== MttoModel::FASE_SOLICITUD,
            ],
        ]);


    }

    /** GET ?action=mtto.materiales&id=&q= — buscador (materiales y consumibles aún no añadidos) */
    public function materiales(): void
    {
        $this->prepararJson('GET');
        $rol = $this->exigirRolJson(self::SOLICITAR);
        $model = new MttoModel();
        $mtto = $this->cargarMtto($model, (int) ($_GET['id'] ?? 0), $rol);
        $this->exigirResponsable($model, $mtto, $rol);

        $q = mb_substr(trim((string) ($_GET['q'] ?? '')), 0, 100);
        $this->jsonSuccess(['materiales' => $model->buscarMateriales((int) $mtto['mantenimiento_id'], $q)]);
    }

    /** POST ?action=mtto.item.add — Body: { mantenimiento_id, material_id } */
    public function itemAdd(): void
    {
        [$model, $mtto, $body] = $this->prepararSolicitud();
        $formatoId = $this->ejecutar(fn() => $model->agregarItem(
            (int) $mtto['mantenimiento_id'],
            (int) ($body['material_id'] ?? 0),
            $this->usuarioId()
        ));
        $this->notificar();
        $this->jsonSuccess(['formato_id' => $formatoId]);
    }

    /** POST ?action=mtto.item.remove — Body: { mantenimiento_id, formato_id } */
    public function itemRemove(): void
    {
        [$model, $mtto, $body] = $this->prepararSolicitud();
        $this->ejecutar(fn() => $model->quitarItem((int) $mtto['mantenimiento_id'], (int) ($body['formato_id'] ?? 0)));
        $this->notificar();
        $this->jsonSuccess(['removed' => true]);
    }

    /** POST ?action=mtto.solicitud.save — Body: { mantenimiento_id, items: [{formato_id, cantidad}] } */
    public function solicitudSave(): void
    {
        [$model, $mtto, $body] = $this->prepararSolicitud();
        $items = $this->items($body);
        $n = $this->ejecutar(fn() => $model->guardarSolicitadas((int) $mtto['mantenimiento_id'], $items, $this->usuarioId()));
        $this->notificar();
        $this->jsonSuccess(['changed' => $n]);
    }

    /** POST ?action=mtto.entrega.save — Body: { mantenimiento_id, items: [{formato_id, cantidad}] } */
    public function entregaSave(): void
    {
        [$model, $mtto, $body] = $this->prepararAlmacen();
        $items = $this->items($body);
        $this->ejecutar(fn() => $model->guardarEntrega((int) $mtto['mantenimiento_id'], $items, $this->usuarioId()));
        $this->notificar();
        $this->jsonSuccess(['saved' => true]);
    }

    /**
     * POST ?action=mtto.devolucion.save
     * Body: { mantenimiento_id, items: [{formato_id, cantidad}] }  o  { mantenimiento_id, sin_devolucion: true }
     */
    public function devolucionSave(): void
    {
        [$model, $mtto, $body] = $this->prepararAlmacen();
        $id = (int) $mtto['mantenimiento_id'];
        if (!empty($body['sin_devolucion'])) {
            $this->ejecutar(fn() => $model->marcarSinDevolucion($id, $this->usuarioId()));
        } else {
            $items = $this->items($body);
            $this->ejecutar(fn() => $model->guardarDevolucion($id, $items, $this->usuarioId()));
        }
        $this->notificar();
        $this->jsonSuccess(['saved' => true]);
    }

    /** POST ?action=mtto.comentario.add — Body: { mantenimiento_id, comentario } */
    public function comentarioAdd(): void
    {
        $this->prepararJson('POST');
        $rol = $this->exigirRolJson(self::COMENTAR);
        $body = $this->jsonBody();
        $model = new MttoModel();
        $mtto = $this->cargarMtto($model, (int) ($body['mantenimiento_id'] ?? 0), $rol);
        if ($rol === self::ROL_TECNICO && !$this->esResponsableDe($model, $mtto, $rol)) {
            $this->jsonError('Solo el técnico responsable puede comentar.', 403);
        }
        $u = $_SESSION['usuario'];
        $id = $this->ejecutar(fn() => $model->agregarComentario(
            (int) $mtto['mantenimiento_id'],
            $this->usuarioId(),
            (string) ($u['nombre'] ?? ''),
            $rol,
            (string) ($body['comentario'] ?? '')
        ));
        $this->notificar();
        $this->jsonSuccess(['comentario_id' => $id]);
    }

    // ══════════════════════════════════════════════════════════════════
    // HERRAMIENTAS
    // ══════════════════════════════════════════════════════════════════

    /**
     * GET ?action=mtto.herramientas&tecnico_id=      estado actual (el técnico siempre recibe las suyas)
     * GET ?action=mtto.herramientas&mantenimiento_id= historial de ese mantenimiento (solo lectura)
     */
    public function herramientas(): void
    {
        $this->prepararJson('GET');
        $rol = $this->exigirRolJson(self::VER_HERRAMIENTAS);
        $model = new MttoModel();

        $miId = $this->tecnicoIdSesion($model);

        $mid = (int) ($_GET['mantenimiento_id'] ?? 0);
        if ($mid) {
            $this->herramientasHistorial($model, $mid, $rol, $miId);
        }

        if ($rol === self::ROL_TECNICO) {
            if (!$miId) {
                $this->jsonError('Tu usuario no está ligado a un técnico.', 403);
            }
            $tid = $miId;
        } else {
            $tid = (int) ($_GET['tecnico_id'] ?? 0);
        }
        $tecnico = $tid ? (new TecnicoModel())->findById($tid) : null;
        if (!$tecnico) {
            $this->jsonError('Técnico no encontrado.', 404);
        }

        $this->jsonSuccess([
            'tecnico' => ['TecnicoId' => (int) $tecnico['TecnicoId'], 'TecnicoNombre' => $tecnico['TecnicoNombre']],
            'herramientas' => $model->getHerramientasTecnico($tid),
            'estado' => $model->getEstadoHerramientas($tid),
            'puede_editar' => in_array($rol, self::EDITAR_HERRAMIENTAS, true) && $tid === $miId
                && $model->puedeEditarHerramientas($tid),
        ]);
    }

    /** Estado de las herramientas del responsable tal como quedó en un mantenimiento. */
    private function herramientasHistorial(MttoModel $model, int $mid, int $rol, ?int $miId): void
    {
        $mtto = $this->cargarMtto($model, $mid, $rol);
        $tid = (int) $mtto['responsable_id'];
        if ($rol === self::ROL_TECNICO && $tid !== $miId) {
            $this->jsonError('Solo puedes ver tus propias herramientas.', 403);
        }
        $foto = $this->ejecutar(fn() => $model->getHerramientasFoto($mid));

        $this->jsonSuccess([
            'tecnico' => ['TecnicoId' => $tid, 'TecnicoNombre' => $mtto['responsable_nombre']],
            'herramientas' => $foto['filas'],
            'estado' => $foto['estado'],
            'puede_editar' => false,
            'foto' => [
                'num_ticket' => $mtto['num_ticket'],
                'fecha_solicitud' => $mtto['fecha_solicitud'],
                'capturado_en' => $foto['capturado_en'],
                'sin_foto' => $foto['sin_foto'],
                'congelada' => $foto['congelada'],
            ],
        ]);
    }

    /**
     * POST ?action=mtto.herramientas.save
     * Body: { items: [{herramienta_id, no_tiene, estado, fecha_mantenimiento}] }
     * Siempre guarda el juego del técnico en sesión.
     */
    public function herramientasSave(): void
    {
        $this->prepararJson('POST');
        $this->exigirRolJson(self::EDITAR_HERRAMIENTAS);
        $model = new MttoModel();
        $tid = $this->tecnicoIdSesion($model);
        if (!$tid) {
            $this->jsonError('Tu usuario no está ligado a un técnico.', 403);
        }
        if (!$model->puedeEditarHerramientas($tid)) {
            $this->jsonError('Solo puedes editar tus herramientas cuando eres responsable de un mantenimiento.', 403);
        }
        $items = $this->items($this->jsonBody(), 'items');
        $this->ejecutar(fn() => $model->guardarHerramientas($tid, $items, $this->usuarioId()));
        $this->notificar();
        $this->jsonSuccess(['estado' => $model->getEstadoHerramientas($tid)]);
    }

    /** GET ?action=mtto.herramientas.faltantes — aviso para Encargados de zona (y Administrador) */
    public function herramientasFaltantes(): void
    {
        $this->prepararJson('GET');
        $this->exigirRolJson(self::VER_AVISO_HERRAMIENTAS);
        $this->jsonSuccess(['faltantes' => (new MttoModel())->getHerramientasFaltantes()]);
    }

    // ══════════════════════════════════════════════════════════════════
    // CATÁLOGO
    // ══════════════════════════════════════════════════════════════════

    /**
     * POST ?action=mtto.catalogo.store
     * Body: { tipo: material|consumible, concepto, unidad, cant_min?, cant_max? }
     *    o  { tipo: herramienta, nombre, condicion_guia?, obligatoria? }
     */
    public function catalogoStore(): void
    {
        $this->prepararJson('POST');
        $this->exigirRolJson(self::AGREGAR_CATALOGO);
        $body = $this->jsonBody();
        $model = new MttoModel();
        $id = $this->ejecutar(fn() => ($body['tipo'] ?? '') === 'herramienta'
            ? $model->crearHerramienta($body)
            : $model->crearMaterial($body));
        $this->notificar();
        $this->jsonSuccess(['id' => $id]);
    }

    // ══════════════════════════════════════════════════════════════════
    // HELPERS
    // ══════════════════════════════════════════════════════════════════

    /** Técnico responsable: valida método, rol, mantenimiento y que sea el responsable. */
    private function prepararSolicitud(): array
    {
        $this->prepararJson('POST');
        $rol = $this->exigirRolJson(self::SOLICITAR);
        $body = $this->jsonBody();
        $model = new MttoModel();
        $mtto = $this->cargarMtto($model, (int) ($body['mantenimiento_id'] ?? 0), $rol);
        $this->exigirResponsable($model, $mtto, $rol);
        return [$model, $mtto, $body];
    }

    /** Almacén: valida método, rol y mantenimiento. */
    private function prepararAlmacen(): array
    {
        $this->prepararJson('POST');
        $rol = $this->exigirRolJson(self::ENTREGAR);
        $body = $this->jsonBody();
        $model = new MttoModel();
        $mtto = $this->cargarMtto($model, (int) ($body['mantenimiento_id'] ?? 0), $rol);
        return [$model, $mtto, $body];
    }

    /** Mantenimiento por ID; el técnico solo accede a aquellos donde participa. */
    private function cargarMtto(MttoModel $model, int $id, int $rol): array
    {
        $mtto = $id ? $model->findById($id) : null;
        if (!$mtto) {
            $this->jsonError('Mantenimiento no encontrado.', 404);
        }
        if ($rol === self::ROL_TECNICO) {
            $miId = $this->tecnicoIdSesion($model);
            $participantes = array_map('intval', array_filter(explode(',', (string) $mtto['asistentes_ids'])));
            $participantes[] = (int) $mtto['responsable_id'];
            if (!$miId || !in_array($miId, $participantes, true)) {
                $this->jsonError('No participas en este mantenimiento.', 403);
            }
        }
        return $mtto;
    }

    private function esResponsableDe(MttoModel $model, array $mtto, int $rol): bool
    {
        if (!in_array($rol, self::SOLICITAR, true)) {
            return false;
        }
        $miId = $this->tecnicoIdSesion($model);
        return $miId !== null && $miId === (int) $mtto['responsable_id'];
    }

    private function exigirResponsable(MttoModel $model, array $mtto, int $rol): void
    {
        if (!$this->esResponsableDe($model, $mtto, $rol)) {
            $this->jsonError('Solo el técnico responsable puede solicitar materiales.', 403);
        }
    }

    /** Campos de create()/update() tomados del body (la validación fina la hace el modelo). */
    private function datosMtto(array $body): array
    {
        return [
            'num_ticket' => trim((string) ($body['num_ticket'] ?? '')),
            'gpon' => trim((string) ($body['gpon'] ?? '')),
            'pot_prom_ant' => trim((string) ($body['pot_prom_ant'] ?? '')),
            'pot_prom_desp' => trim((string) ($body['pot_prom_desp'] ?? '')),
            'responsable_id' => (int) ($body['responsable_id'] ?? 0),
            'fecha_solicitud' => trim((string) ($body['fecha_solicitud'] ?? '')),
            'dias' => array_values(array_filter((array) ($body['dias'] ?? []), 'is_array')),
            'asistentes_ids' => array_values(array_unique(array_filter(
                array_map('intval', (array) ($body['asistentes_ids'] ?? []))
            ))),
        ];
    }

    /**
     * Días del body en forma ligera [{fecha, horas: null|int[]}] solo para revisar conflictos
     * (la validación real la hace MttoModel). Ignora lo que no tenga fecha válida.
     */
    private function diasDelBody(array $body): array
    {
        $crudos = $body['dias'] ?? null;
        if (!is_array($crudos) || !$crudos) {
            $crudos = [['fecha' => $body['fecha_solicitud'] ?? '', 'horas_ids' => null]];
        }
        $out = [];
        foreach ($crudos as $d) {
            if (!is_array($d)) {
                continue;
            }
            $f = trim((string) ($d['fecha'] ?? ''));
            if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $f)) {
                continue;
            }
            $horas = $d['horas_ids'] ?? null;
            if ($horas !== null) {
                $horas = array_values(array_unique(array_filter(array_map('intval', (array) $horas))));
                sort($horas);
                $horas = $horas ?: null;     // vacío lo rechaza el modelo; aquí no se revisa nada
            }
            $out[$f] = ['fecha' => $f, 'horas' => $horas];
        }
        return array_values($out);
    }

    /**
     * 409 con la lista de tickets en conflicto si no vino confirmar:true.
     * $dias: [{fecha, horas: null|int[], tecnicos: int[]}] (lo que se va a bloquear).
     */
    private function avisarConflictos(array $dias, bool $confirmado): void
    {
        if ($confirmado || !$dias) {
            return;
        }
        $conflictos = (new MttoModel())->conflictosAgenda($dias);
        if ($conflictos) {
            $this->jsonError(
                'Hay técnicos con tickets asignados en los días/horarios a bloquear. Los tickets se conservan, pero esos horarios quedarán bloqueados para nuevos.',
                409,
                ['requiere_confirmacion' => true, 'conflictos' => $conflictos]
            );
        }
    }

    /** body[$clave] como arreglo de arreglos (cada renglón/herramienta). */
    private function items(array $body, string $clave = 'items'): array
    {
        $items = $body[$clave] ?? null;
        if (!is_array($items)) {
            $this->jsonError('Datos incompletos.', 422);
        }
        return array_values(array_filter($items, 'is_array'));
    }

    /** Ejecuta una operación del modelo y traduce sus excepciones a HTTP. */
    private function ejecutar(callable $fn)
    {
        try {
            return $fn();
        } catch (InvalidArgumentException $e) {
            $this->jsonError($e->getMessage(), 422);
        } catch (DomainException $e) {
            $this->jsonError($e->getMessage(), 409);
        } catch (PDOException $e) {
            error_log('[MttoController] ' . $e->getMessage());
            $this->jsonError('Error de base de datos. Intenta de nuevo.', 500);
        }
    }

    /** Avisa por WebSocket; si $agenda, también refresca el tablero (bloqueos "Mtto"). */
    private function notificar(bool $agenda = false): void
    {
        try {
            WsNotifier::send('mtto.changed', []);
            if ($agenda) {
                WsNotifier::send('tecnico.changed', []);
            }
        } catch (Throwable $e) {
            error_log('[MttoController] WS: ' . $e->getMessage());
        }
    }

    private function rolActual(): int
    {
        return (int) ($_SESSION['usuario']['rol_id'] ?? 0);
    }

    private function usuarioId(): int
    {
        return (int) ($_SESSION['usuario']['id'] ?? 0);
    }

    /** TecnicoId del usuario en sesión (se consulta a la BD si la sesión no lo trae). */
    private function tecnicoIdSesion(MttoModel $model): ?int
    {
        $tid = $_SESSION['usuario']['tecnico_id'] ?? null;
        if (!$tid) {
            $tid = $model->getTecnicoIdDeUsuario($this->usuarioId());
            $_SESSION['usuario']['tecnico_id'] = $tid;
        }
        return $tid ? (int) $tid : null;
    }

    private function fechaOVacia(string $v): string
    {
        return preg_match('/^\d{4}-\d{2}-\d{2}$/', $v) ? $v : '';
    }

    private function prepararJson(string $metodo): void
    {
        header('Content-Type: application/json; charset=utf-8');
        if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== $metodo) {
            $this->jsonError('Método no permitido.', 405);
        }
    }

    private function exigirRolJson(array $roles): int
    {
        $rol = $this->rolActual();
        if (!in_array($rol, $roles, true)) {
            $this->jsonError('Sin permisos.', 403);
        }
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

    private function jsonError(string $msg, int $code = 400, array $extra = []): void
    {
        http_response_code($code);
        echo json_encode(['success' => false, 'message' => $msg] + $extra);
        exit;
    }
}