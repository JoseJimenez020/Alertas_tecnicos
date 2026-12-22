<?php
class UsuarioModel {
    private PDO $db;

    public function __construct() {
        $this->db = Database::getInstance()->getConnection();
    }

    public function findByUsuario(string $usuario): ?array {
        $stmt = $this->db->prepare("
            SELECT usu_id, nombre, rol_id, usuario, password, color, tecnico_id
            FROM tm_usuarios
            WHERE usuario = :u
            LIMIT 1
        ");
        $stmt->execute([':u' => $usuario]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    /** Todos los usuarios ordenados por rol y nombre */
    public function getAll(): array {
        $stmt = $this->db->query("
            SELECT usu_id, nombre, rol_id, usuario, color, tecnico_id
            FROM tm_usuarios
            ORDER BY rol_id, nombre
        ");
        return $stmt->fetchAll();
    }

    /** Buscar por ID */
    public function findById(int $id): ?array {
        $stmt = $this->db->prepare("
            SELECT usu_id, nombre, rol_id, usuario, color, tecnico_id
            FROM tm_usuarios WHERE usu_id = :id LIMIT 1
        ");
        $stmt->execute([':id' => $id]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    /** Crear usuario nuevo (tecnico_id solo aplica si tiene el rol Técnico; null en los demás) */
    public function create(array $data): int {
        $stmt = $this->db->prepare("
            INSERT INTO tm_usuarios (nombre, rol_id, usuario, password, color, tecnico_id)
            VALUES (:nombre, :rol_id, :usuario, :password, :color, :tecnico_id)
        ");
        $stmt->execute([
            ':nombre'     => $data['nombre'],
            ':rol_id'     => $data['rol_id'],
            ':usuario'    => $data['usuario'],
            ':password'   => $data['password'],
            ':color'      => $data['color'],
            ':tecnico_id' => $data['tecnico_id'] ?? null,
        ]);
        return (int) $this->db->lastInsertId();
    }

    /** Actualizar datos del usuario (sin contraseña) */
    public function update(int $id, array $data): void {
        $stmt = $this->db->prepare("
            UPDATE tm_usuarios
            SET nombre     = :nombre,
                rol_id     = :rol_id,
                usuario    = :usuario,
                color      = :color,
                tecnico_id = :tecnico_id
            WHERE usu_id = :id
        ");
        $stmt->execute([
            ':nombre'     => $data['nombre'],
            ':rol_id'     => $data['rol_id'],
            ':usuario'    => $data['usuario'],
            ':color'      => $data['color'],
            ':tecnico_id' => $data['tecnico_id'] ?? null,
            ':id'         => $id,
        ]);
    }

    /** Actualiza el hash de contraseña */
    public function updatePassword(int $id, string $newHash): void {
        $stmt = $this->db->prepare("
            UPDATE tm_usuarios SET password = :h WHERE usu_id = :id
        ");
        $stmt->execute([':h' => $newHash, ':id' => $id]);
    }

    /** Eliminar usuario (sus roles adicionales se borran por CASCADE) */
    public function delete(int $id): void {
        $stmt = $this->db->prepare("DELETE FROM tm_usuarios WHERE usu_id = :id");
        $stmt->execute([':id' => $id]);
    }

    /** Verificar si el correo/usuario ya existe (excluyendo un ID) */
    public function usuarioExists(string $usuario, int $excludeId = 0): bool {
        $stmt = $this->db->prepare("
            SELECT COUNT(*) FROM tm_usuarios
            WHERE usuario = :u AND usu_id != :id
        ");
        $stmt->execute([':u' => $usuario, ':id' => $excludeId]);
        return (int) $stmt->fetchColumn() > 0;
    }

    /** ¿Ese técnico ya está ligado a otro usuario? (excluyendo un ID) */
    public function tecnicoLigado(int $tecnicoId, int $excludeId = 0): bool {
        $stmt = $this->db->prepare("
            SELECT COUNT(*) FROM tm_usuarios
            WHERE tecnico_id = :t AND usu_id != :id
        ");
        $stmt->execute([':t' => $tecnicoId, ':id' => $excludeId]);
        return (int) $stmt->fetchColumn() > 0;
    }

    // ══════════════════════════════════════════════════════════════════
    // ROLES MÚLTIPLES
    // ══════════════════════════════════════════════════════════════════

    /** Roles adicionales de un usuario (sin el principal): int[] */
    public function getRolesAdicionales(int $usuId): array {
        $stmt = $this->db->prepare("SELECT rol_id FROM tm_usuario_rol WHERE usu_id = :id ORDER BY rol_id");
        $stmt->execute([':id' => $usuId]);
        return array_map('intval', $stmt->fetchAll(PDO::FETCH_COLUMN));
    }

    /** Mapa usu_id => int[] de roles adicionales (para la lista de Gestión de Usuarios) */
    public function getRolesAdicionalesMap(): array {
        $rows = $this->db->query("SELECT usu_id, rol_id FROM tm_usuario_rol ORDER BY usu_id, rol_id")->fetchAll();
        $map = [];
        foreach ($rows as $r) {
            $map[(int) $r['usu_id']][] = (int) $r['rol_id'];
        }
        return $map;
    }

    /** Reemplaza los roles adicionales (el principal y los inválidos se descartan). */
    public function setRolesAdicionales(int $usuId, array $roles, int $rolPrincipal): void {
        $roles = array_values(array_unique(array_filter(
            array_map('intval', $roles),
            fn($r) => Roles::existe($r) && $r !== $rolPrincipal
        )));

        $this->db->beginTransaction();
        try {
            $this->db->prepare("DELETE FROM tm_usuario_rol WHERE usu_id = ?")->execute([$usuId]);
            $ins = $this->db->prepare("INSERT INTO tm_usuario_rol (usu_id, rol_id) VALUES (?, ?)");
            foreach ($roles as $r) {
                $ins->execute([$usuId, $r]);
            }
            $this->db->commit();
        } catch (Throwable $e) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            throw $e;
        }
    }

    /**
     * Roles que el usuario puede usar: principal + adicionales.
     * El Super-Admin puede usar todos. Ordenados por rol_id.
     */
    public function rolesDisponibles(int $usuId, int $rolPrincipal): array {
        if (Roles::esSuperId($usuId)) {
            return Roles::todos();
        }
        $roles = array_merge([$rolPrincipal], $this->getRolesAdicionales($usuId));
        $roles = array_values(array_unique(array_filter($roles, fn($r) => Roles::existe((int) $r))));
        sort($roles);
        return $roles;
    }
}