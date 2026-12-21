<?php
class AdminController {

    /** GET ?action=admin.usuarios — Panel de gestión de usuarios */
    public function usuarios(): void {
        $this->requireAdmin();
        $model    = new UsuarioModel();
        $esSuper  = Roles::esSuper();
        $usuarios = $this->visibles($model->getAll());   // el Super-Admin no aparece para los demás
        $extras   = $model->getRolesAdicionalesMap();
        foreach ($usuarios as &$u) {
            $u['roles_extra'] = $extras[(int) $u['usu_id']] ?? [];
        }
        unset($u);
        $tecnicos = (new TecnicoModel())->getAll();   // para ligar usuarios con rol Técnico
        $usuario  = $_SESSION['usuario'];
        require BASE_PATH . '/views/Usuarios/index.php';
    }

    /** GET ?action=admin.reporte — Vista de reporte de tickets */
    public function reporte(): void {
        $this->requireAdmin();
        $ticketModel  = new TicketModel();
        $tecnicoModel = new TecnicoModel();
        $usuarioModel = new UsuarioModel();

        // Filtros desde GET
        $filtros = [
            'tecnico_id'  => $_GET['tecnico_id']  ?? '',
            'fecha_desde' => $_GET['fecha_desde']  ?? '',
            'fecha_hasta' => $_GET['fecha_hasta']  ?? '',
            'usuario_id'  => $_GET['usuario_id']   ?? '',
            'estado'      => $_GET['estado']        ?? '',
            'tipo_ticket' => $_GET['tipo_ticket']   ?? '',
        ];

        $tickets  = $ticketModel->getForReport(array_filter($filtros));
        $tecnicos = $tecnicoModel->getAll();
        $usuarios = $this->visibles($usuarioModel->getAll());
        $usuario  = $_SESSION['usuario'];

        require BASE_PATH . '/views/Tickets/index.php';
    }

    /** POST ?action=admin.usuario.store */
    public function storeUsuario(): void {
        $this->requireAdmin();
        header('Content-Type: application/json; charset=utf-8');
        $body = $this->jsonBody();

        if (empty($body['nombre']) || empty($body['usuario']) || empty($body['password']) || empty($body['rol_id']))
            $this->jsonError('Todos los campos son obligatorios.', 422);
        if (strlen($body['password']) > 72) $this->jsonError('La contraseña no puede superar 72 caracteres.', 422);

        $rolId = (int) $body['rol_id'];
        if (!Roles::existe($rolId)) $this->jsonError('Rol no válido.', 422);

        $model = new UsuarioModel();
        if ($model->usuarioExists($body['usuario'])) $this->jsonError('El correo/usuario ya está registrado.', 409);

        // Solo el Super-Admin asigna roles adicionales
        $extras    = Roles::esSuper() ? $this->limpiarExtras($body['roles_extra'] ?? [], $rolId) : [];
        $tecnicoId = $this->resolverTecnico($model, array_merge([$rolId], $extras), $body['tecnico_id'] ?? null, 0);

        $id = $model->create([
            'nombre'     => trim($body['nombre']),
            'rol_id'     => $rolId,
            'usuario'    => trim($body['usuario']),
            'password'   => Security::hashPassword($body['password']),
            'color'      => $body['color'] ?? 'bg-gray',
            'tecnico_id' => $tecnicoId,
        ]);
        if ($extras) $model->setRolesAdicionales($id, $extras, $rolId);
        $this->jsonSuccess(['usu_id' => $id]);
    }

    /** POST ?action=admin.usuario.update */
    public function updateUsuario(): void {
        $this->requireAdmin();
        header('Content-Type: application/json; charset=utf-8');
        $body = $this->jsonBody();
        $id   = (int) ($body['usu_id'] ?? 0);
        if (!$id) $this->jsonError('ID inválido.', 422);

        $esSuper = Roles::esSuper();
        // Nadie salvo el propio Super-Admin puede tocar su cuenta (ni saber que existe)
        if (Roles::esSuperId($id) && !$esSuper) $this->jsonError('Usuario no encontrado.', 404);

        $model    = new UsuarioModel();
        $anterior = $model->findById($id);
        if (!$anterior) $this->jsonError('Usuario no encontrado.', 404);
        if (empty($body['nombre']) || empty($body['usuario']) || empty($body['rol_id']))
            $this->jsonError('Nombre, usuario y rol son obligatorios.', 422);
        if ($model->usuarioExists($body['usuario'], $id))
            $this->jsonError('El correo/usuario ya está en uso.', 409);

        $rolId = (int) $body['rol_id'];
        if (Roles::esSuperId($id)) {
            // El Super-Admin conserva siempre su rol base y no lleva roles adicionales
            // (ya puede cambiar a cualquier rol).
            $rolId  = (int) $anterior['rol_id'];
            $extras = [];
        } elseif ($esSuper && array_key_exists('roles_extra', $body)) {
            $extras = $this->limpiarExtras($body['roles_extra'], $rolId);
        } else {
            // Un Administrador normal no modifica los roles adicionales: se conservan
            $extras = array_values(array_diff($model->getRolesAdicionales($id), [$rolId]));
        }
        if (!Roles::existe($rolId)) $this->jsonError('Rol no válido.', 422);

        $tecnicoId = $this->resolverTecnico($model, array_merge([$rolId], $extras), $body['tecnico_id'] ?? null, $id);

        $model->update($id, [
            'nombre'     => trim($body['nombre']),
            'rol_id'     => $rolId,
            'usuario'    => trim($body['usuario']),
            'color'      => $body['color'] ?? 'bg-gray',
            'tecnico_id' => $tecnicoId,
        ]);
        if (!Roles::esSuperId($id) && ($esSuper || $rolId !== (int) $anterior['rol_id'])) {
            // Super: aplica lo elegido. Admin normal: re-guarda los existentes sin el nuevo principal.
            $model->setRolesAdicionales($id, $extras, $rolId);
        }
        if (!empty($body['password'])) {
            if (strlen($body['password']) > 72) $this->jsonError('La contraseña no puede superar 72 caracteres.', 422);
            $model->updatePassword($id, Security::hashPassword($body['password']));
        }
        $this->jsonSuccess(['updated' => true]);
    }

    /** POST ?action=admin.usuario.delete */
    public function deleteUsuario(): void {
        $this->requireAdmin();
        header('Content-Type: application/json; charset=utf-8');
        $body = $this->jsonBody();
        $id   = (int) ($body['usu_id'] ?? 0);
        if ($id === (int) $_SESSION['usuario']['id']) $this->jsonError('No puedes eliminar tu propia cuenta.', 403);
        if (Roles::esSuperId($id)) $this->jsonError('Usuario no encontrado.', 404);   // el Super-Admin es intocable

        $model = new UsuarioModel();
        if (!$model->findById($id)) $this->jsonError('Usuario no encontrado.', 404);
        $model->delete($id);
        $this->jsonSuccess(['deleted' => true]);
    }

    /** Quita al Super-Admin de una lista de usuarios si quien mira no es él. */
    private function visibles(array $usuarios): array {
        if (Roles::esSuper()) return $usuarios;
        return array_values(array_filter($usuarios, fn($u) => !Roles::esSuperId((int) $u['usu_id'])));
    }

    /** Normaliza roles adicionales: enteros válidos, únicos y distintos del principal. */
    private function limpiarExtras($extras, int $rolPrincipal): array {
        if (!is_array($extras)) return [];
        $out = [];
        foreach ($extras as $r) {
            $r = (int) $r;
            if (Roles::existe($r) && $r !== $rolPrincipal) $out[$r] = $r;
        }
        $out = array_values($out);
        sort($out);
        return $out;
    }

    /**
     * TecnicoId que se guarda con el usuario: obligatorio y único si entre sus roles
     * (principal o adicionales) está Técnico; null en caso contrario (se desliga).
     */
    private function resolverTecnico(UsuarioModel $model, array $roles, $tecnicoId, int $excludeUsuId): ?int {
        if (!in_array(Roles::TECNICO, $roles, true)) return null;

        $tid = (int) $tecnicoId;
        if (!$tid) $this->jsonError('Elige el técnico al que pertenece este usuario.', 422);
        if (!(new TecnicoModel())->findById($tid)) $this->jsonError('Técnico no válido.', 422);
        if ($model->tecnicoLigado($tid, $excludeUsuId)) $this->jsonError('Ese técnico ya tiene un usuario asignado.', 409);
        return $tid;
    }

    /** Pueden entrar: rol activo Administrador o el Super-Admin (en cualquier rol activo). */
    private function requireAdmin(): void {
        $esAdmin = (int) $_SESSION['usuario']['rol_id'] === Roles::ADMIN;
        if (!$esAdmin && !Roles::esSuper()) { http_response_code(403); die('Acceso denegado.'); }
    }

    private function jsonBody(): array {
        $data = json_decode(file_get_contents('php://input'), true);
        return is_array($data) ? $data : [];
    }

    private function jsonSuccess(array $data): void {
        echo json_encode(['success' => true, 'data' => $data]); exit;
    }

    private function jsonError(string $msg, int $code = 400): void {
        http_response_code($code); echo json_encode(['success' => false, 'message' => $msg]); exit;
    }
}