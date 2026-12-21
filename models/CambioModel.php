<?php
/**
 * CambioModel.php — CRUD de tm_cambio_equipo.
 */
class CambioModel
{
    /** Columnas que se pueden escribir (whitelist para INSERT/UPDATE dinámico) */
    public const COLUMNAS = [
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
        'fecha_entrega_cajera',
        'recibio_cajera',
        'cajera_id',
        'obs_cajera',          // ← nuevo
        'obs_cajera_por',   // ← nuevo
        'obs_cajera_en',    // ← nuevo
        'fecha_entrega_almacen',
        'recibio_almacen',
        'obs_almacen',         // ← nuevo
        'observaciones',
        'creado_en',          // ← nuevo
    ];

    private PDO $db;

    public function __construct()
    {
        $this->db = Database::getInstance()->getConnection();
    }

    private const SELECT = "
    SELECT c.*,
        t.TecnicoNombre AS tecnico_nombre,
        u.nombre        AS lider_nombre,
        cu.nombre       AS creador_nombre,
        cj.nombre       AS cajera_nombre,
        oc.nombre       AS obs_cajera_nombre
    FROM tm_cambio_equipo c
    LEFT JOIN tecnicos    t  ON t.TecnicoId = c.tecnico_id
    LEFT JOIN tm_usuarios u  ON u.usu_id    = c.lider_id
    LEFT JOIN tm_usuarios cu ON cu.usu_id   = c.creado_por
    LEFT JOIN tm_usuarios cj ON cj.usu_id   = c.cajera_id
    LEFT JOIN tm_usuarios oc ON oc.usu_id   = c.obs_cajera_por
    ";

    public function getAll(array $f = []): array
    {
        $where = [];
        $p = [];
        if (!empty($f['fecha_desde'])) {
            $where[] = 'c.fecha_ejecucion >= :fd';
            $p[':fd'] = $f['fecha_desde'];
        }
        if (!empty($f['fecha_hasta'])) {
            $where[] = 'c.fecha_ejecucion <= :fh';
            $p[':fh'] = $f['fecha_hasta'];
        }
        if (!empty($f['tecnico_id'])) {
            $where[] = 'c.tecnico_id = :tid';
            $p[':tid'] = (int) $f['tecnico_id'];
        }
        if (!empty($f['lider_id'])) {
            $where[] = 'c.lider_id = :lid';
            $p[':lid'] = (int) $f['lider_id'];
        }
        if (isset($f['recibio']) && $f['recibio'] !== '') {
            if ($f['recibio'] === 'pendiente')
                $where[] = '(c.recibio_almacen IS NULL OR c.recibio_almacen = 0)';
            if ($f['recibio'] === 'si')
                $where[] = 'c.recibio_almacen = 1';
        }
        if (!empty($f['q'])) {
            $where[] = '(c.num_orden LIKE :q1 OR c.contrato LIKE :q2 OR c.serie_nuevo LIKE :q3 OR c.serie_retirado LIKE :q4 OR c.num_orden_retiro LIKE :q5)';
            $searchTerm = '%' . $f['q'] . '%';
            $p[':q1'] = $searchTerm;
            $p[':q2'] = $searchTerm;
            $p[':q3'] = $searchTerm;
            $p[':q4'] = $searchTerm;
            $p[':q5'] = $searchTerm;
        }
        $sql = self::SELECT . ($where ? ' WHERE ' . implode(' AND ', $where) : '')
            . ' ORDER BY c.fecha_ejecucion DESC, c.cambio_id DESC';
        $stmt = $this->db->prepare($sql);
        $stmt->execute($p);
        return $stmt->fetchAll();
    }

    public function findById(int $id): ?array
    {
        $stmt = $this->db->prepare(self::SELECT . ' WHERE c.cambio_id = :id LIMIT 1');
        $stmt->execute([':id' => $id]);
        return $stmt->fetch() ?: null;
    }

    public function create(array $data, int $creadoPor): int
    {
        $cols = array_values(array_unique(array_intersect(self::COLUMNAS, array_keys($data))));
        $cols[] = 'creado_por';
        $data['creado_por'] = $creadoPor;
        $sql = 'INSERT INTO tm_cambio_equipo (' . implode(',', $cols) . ') VALUES (:' . implode(',:', $cols) . ')';
        $stmt = $this->db->prepare($sql);
        foreach ($cols as $c)
            $stmt->bindValue(':' . $c, $data[$c]);
        $stmt->execute();
        return (int) $this->db->lastInsertId();
    }

    /** Actualiza sólo las columnas recibidas (ya filtradas por rol en el controlador) */
    public function update(int $id, array $changes): void
    {
        $cols = array_values(array_unique(array_intersect(self::COLUMNAS, array_keys($changes))));
        if (!$cols)
            return;
        $set = implode(', ', array_map(fn($c) => "$c = :$c", $cols));
        $stmt = $this->db->prepare("UPDATE tm_cambio_equipo SET $set WHERE cambio_id = :id");
        foreach ($cols as $c)
            $stmt->bindValue(':' . $c, $changes[$c]);
        $stmt->bindValue(':id', $id, PDO::PARAM_INT);
        $stmt->execute();
    }
}
