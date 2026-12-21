<?php
class AuthController {

    public function login(): void {
        $ip = Security::clientIp();

        // ── Verificar bloqueo por intentos fallidos ──────────────────
        $lockout = Security::checkLockout($ip);
        if ($lockout !== null) {
            $error = 'Demasiados intentos fallidos. Intenta de nuevo en '
                . Security::formatLockout($lockout) . '.';
            require BASE_PATH . '/views/login/index.php';
            return;
        }

        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            require BASE_PATH . '/views/login/index.php';
            return;
        }

        // ── Validar CSRF ─────────────────────────────────────────────
        $csrfToken = $_POST['csrf_token'] ?? '';
        if (!Security::verifyCsrf($csrfToken)) {
            $error = 'Token de seguridad inválido. Recarga la página e intenta de nuevo.';
            require BASE_PATH . '/views/login/index.php';
            return;
        }

        // ── Sanitizar entradas ───────────────────────────────────────
        $usuario  = trim($_POST['usuario']  ?? '');
        $password = $_POST['password']      ?? '';   // NO trim en contraseñas

        // Longitud máxima para prevenir ataques de DoS en bcrypt
        if (strlen($password) > 72 || strlen($usuario) > 255) {
            $error = 'Datos de acceso inválidos.';
            Security::recordFailedAttempt($ip);
            require BASE_PATH . '/views/login/index.php';
            return;
        }

        if ($usuario === '' || $password === '') {
            $error = 'Ingresa tu usuario y contraseña.';
            require BASE_PATH . '/views/login/index.php';
            return;
        }

        // ── Consultar usuario ────────────────────────────────────────
        $model = new UsuarioModel();
        $user  = $model->findByUsuario($usuario);

        /*
         * Verificamos la contraseña SIEMPRE (incluso si el usuario no existe)
         * contra un hash dummy para que el tiempo de respuesta sea constante
         * y no revele si el usuario existe (timing attack mitigation).
         */
        $dummyHash  = '$2y$12$invalidsaltXXXXXXXXXXXXXXuhash0000000000000000000000000';
        $hashToCheck = $user ? $user['password'] : $dummyHash;
        $passwordOk  = Security::verifyPassword($password, $hashToCheck);

        if (!$user || !$passwordOk) {
            Security::recordFailedAttempt($ip);
            $attempts  = Security::getAttempts($ip);
            $remaining = max(0, 5 - $attempts);

            // Mensaje genérico — no revela si el usuario existe
            $error = 'Credenciales incorrectas.';
            if ($remaining > 0 && $remaining <= 2) {
                $error .= " Te quedan {$remaining} intento(s) antes del bloqueo temporal.";
            }

            require BASE_PATH . '/views/Login/index.php';
            return;
        }

        // ── Login exitoso ────────────────────────────────────────────

        // Re-hashear si el costo de bcrypt cambió
        if (Security::needsRehash($user['password'])) {
            $model->updatePassword((int) $user['usu_id'], Security::hashPassword($password));
        }

        Security::clearAttempts($ip);

        $usuId   = (int) $user['usu_id'];
        $rolBase = (int) $user['rol_id'];

        Security::startAuthSession([
            'id'         => $usuId,
            'nombre'     => $user['nombre'],
            // rol_id = rol ACTIVO (todos los controladores validan contra este campo).
            // Al iniciar sesión siempre arranca con el rol principal.
            'rol_id'     => $rolBase,
            'rol_base'   => $rolBase,
            'roles'      => $model->rolesDisponibles($usuId, $rolBase),
            'usuario'    => $user['usuario'],
            // TecnicoId ligado (solo si tiene el rol Técnico); null para el resto
            'tecnico_id' => $user['tecnico_id'] !== null ? (int) $user['tecnico_id'] : null,
        ], $ip);

        // El técnico entra directo a su módulo (Mantenimiento); el resto al tablero
        header('Location: ' . BASE_URL . '?action=' . Roles::destinoDe($rolBase));
        exit;
    }

    /**
     * POST ?action=auth.cambiarRol   body JSON: {"rol_id": N}
     * Cambia el rol ACTIVO de la sesión a otro de los que el usuario tiene otorgados.
     * Siempre se valida contra la BD (no contra lo que diga la sesión).
     */
    public function cambiarRol(): void {
        header('Content-Type: application/json; charset=utf-8');

        if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST') {
            http_response_code(405);
            echo json_encode(['success' => false, 'message' => 'Método no permitido.']);
            exit;
        }

        $body  = json_decode(file_get_contents('php://input'), true);
        $nuevo = (int) (is_array($body) ? ($body['rol_id'] ?? 0) : 0);
        $desde = is_array($body) ? (string) ($body['desde'] ?? '') : '';   // página donde estaba (solo se compara con una lista fija)

        $usuId = (int) ($_SESSION['usuario']['id'] ?? 0);
        $model = new UsuarioModel();
        $user  = $model->findById($usuId);
        if (!$user) {
            http_response_code(401);
            echo json_encode(['success' => false, 'message' => 'Sesión inválida.']);
            exit;
        }

        $disponibles = $model->rolesDisponibles($usuId, (int) $user['rol_id']);
        if (!Roles::existe($nuevo) || !in_array($nuevo, $disponibles, true)) {
            http_response_code(403);
            echo json_encode(['success' => false, 'message' => 'No tienes ese rol asignado.']);
            exit;
        }

        $_SESSION['usuario']['rol_id']     = $nuevo;
        $_SESSION['usuario']['rol_base']   = (int) $user['rol_id'];
        $_SESSION['usuario']['roles']      = $disponibles;
        $_SESSION['usuario']['tecnico_id'] = $user['tecnico_id'] !== null ? (int) $user['tecnico_id'] : null;

        echo json_encode([
            'success' => true,
            'data'    => [
                'rol_id'   => $nuevo,
                'rol'      => Roles::nombre($nuevo),
                'redirect' => BASE_URL . '?action=' . Roles::destinoTrasCambio($nuevo, $desde),
            ],
        ]);
        exit;
    }

    public function logout(): void {
        Security::destroySession();
        header('Location: ' . BASE_URL . '?action=login&msg=logout');
        exit;
    }
}