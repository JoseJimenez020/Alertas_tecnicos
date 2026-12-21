<?php
/**
 * MttoModel.php — Módulo Mantenimiento.
 *
 * Tablas: tm_mtto, tm_mtto_dia, tm_mtto_asistente, tm_mtto_formato, tm_mtto_material,
 *         tm_mtto_herramienta, tm_mtto_tecnico_herramienta, tm_bloqueo_tecnico
 *
 * ── Días del mantenimiento ───────────────────────────────────────────
 *   Un mantenimiento puede durar varios días. Cada día (tm_mtto_dia) lleva su
 *   propia lista de horarios a bloquear (horas_json: NULL = todo el día).
 *   tm_mtto.fecha_solicitud = primer día (la vista y los filtros siguen funcionando).
 *   Formato de $data['dias']: [ ['fecha' => 'Y-m-d', 'horas_ids' => null | int[]], ... ]
 * Vistas: vw_mtto_resumen, vw_mtto_herramientas_estado, vw_mtto_herramientas_faltantes
 *
 * El modelo NO revisa roles (eso es del controlador). Sí valida datos y reglas
 * de flujo, y lanza:
 *   - InvalidArgumentException → dato inválido / no encontrado   (controlador: 422)
 *   - DomainException          → la operación no procede en el estado actual (controlador: 409)
 *
 * ── Flujo del formato para control de salida de almacén ──────────────
 *   1. Técnico responsable : buscarMateriales → agregarItem (fila en blanco)
 *                            → guardarSolicitadas (cantidad de cada fila) / quitarItem
 *   2. Almacén             : guardarEntrega     (todas las filas)  → cierra la solicitud
 *   3. Almacén             : guardarDevolucion  (todas las filas)  o marcarSinDevolucion (N/A)
 *
 * ── Cantidades (se toman en cuenta entre sí) ─────────────────────────
 *   - No hay mínimo ni máximo para lo que se solicita (los rangos del catálogo son referencia).
 *   - Solicitada debe ser > 0 antes de que Almacén pueda guardar la entrega.
 *   - Devuelta no puede ser mayor que entregada.
 *   - "Entregado" de la tabla principal (vw_mtto_resumen) compara
 *     entregada contra solicitada: todo | falto | excedente.
 *
 * Nota PDO: la conexión usa ATTR_EMULATE_PREPARES = false, por eso aquí no se
 * repite ningún parámetro con nombre dentro de una misma consulta (se usan
 * parámetros posicionales).
 */
class MttoModel
{
    /** Valor de tm_bloqueo_tecnico.motivo para los bloqueos generados por un mantenimiento */
    public const MOTIVO_BLOQUEO = 'mtto';

    /** Fases del formato (ver getFase) */
    public const FASE_SOLICITUD = 'solicitud';       // técnico captura; Almacén aún no entrega
    public const FASE_ENTREGADO = 'entregado';       // entrega guardada; falta devolución
    public const FASE_DEVUELTO = 'devuelto';         // devolución capturada

    /** Tope de las columnas decimal(10,2) */
    private const MAX_CANTIDAD = 99999999.99;

    private PDO $db;

    public function __construct()
    {
        $this->db = Database::getInstance()->getConnection();
    }

    // ══════════════════════════════════════════════════════════════════
    // HOJA DE DATOS (tabla principal)
    // ══════════════════════════════════════════════════════════════════

    /**
     * Filas de la tabla principal (vw_mtto_resumen).
     *
     * Filtros: fecha_desde, fecha_hasta (sobre fecha_solicitud), tecnico_id
     * (responsable O asistente), creado_por (agente de Mesa) y q (número de ticket).
     * $soloTecnicoId limita la lista a los mantenimientos donde ese técnico
     * participa (para el rol Técnico).
     */
    public function getAll(array $f = [], ?int $soloTecnicoId = null): array
    {
        $where = [];
        $p = [];

        // El rango de fechas coincide si ALGUNO de los días del mantenimiento cae dentro
        if (!empty($f['fecha_desde'])) {
            $where[] = 'EXISTS (SELECT 1 FROM tm_mtto_dia d WHERE d.mantenimiento_id = r.mantenimiento_id AND d.fecha >= ?)';
            $p[] = $f['fecha_desde'];
        }
        if (!empty($f['fecha_hasta'])) {
            $where[] = 'EXISTS (SELECT 1 FROM tm_mtto_dia d WHERE d.mantenimiento_id = r.mantenimiento_id AND d.fecha <= ?)';
            $p[] = $f['fecha_hasta'];
        }
        foreach ([!empty($f['tecnico_id']) ? (int) $f['tecnico_id'] : null, $soloTecnicoId] as $tid) {
            if ($tid) {
                $where[] = '(r.responsable_id = ? OR EXISTS (
                                SELECT 1 FROM tm_mtto_asistente a
                                WHERE a.mantenimiento_id = r.mantenimiento_id AND a.tecnico_id = ?))';
                $p[] = $tid;
                $p[] = $tid;
            }
        }
        if (!empty($f['creado_por'])) {
            $where[] = 'r.creado_por = ?';
            $p[] = (int) $f['creado_por'];
        }
        if (!empty($f['q'])) {
            $where[] = 'r.num_ticket LIKE ?';
            $p[] = '%' . $f['q'] . '%';
        }

        $sql = 'SELECT r.* FROM vw_mtto_resumen r'
            . ($where ? ' WHERE ' . implode(' AND ', $where) : '')
            . ' ORDER BY r.fecha_solicitud DESC, r.mantenimiento_id DESC';
        $stmt = $this->db->prepare($sql);
        $stmt->execute($p);
        return $this->adjuntarDias($stmt->fetchAll());
    }

    public function findById(int $id): ?array
    {
        $stmt = $this->db->prepare('SELECT * FROM vw_mtto_resumen WHERE mantenimiento_id = ? LIMIT 1');
        $stmt->execute([$id]);
        $row = $stmt->fetch();
        return $row ? $this->adjuntarDias([$row])[0] : null;
    }

    public function findByTicket(string $numTicket): ?array
    {
        $stmt = $this->db->prepare('SELECT * FROM vw_mtto_resumen WHERE num_ticket = ? LIMIT 1');
        $stmt->execute([trim($numTicket)]);
        $row = $stmt->fetch();
        return $row ? $this->adjuntarDias([$row])[0] : null;
    }

    /** Días de un mantenimiento: [ ['fecha' => 'Y-m-d', 'horas' => null | int[]], ... ] por fecha */
    public function getDias(int $id): array
    {
        $stmt = $this->db->prepare('SELECT fecha, horas_json FROM tm_mtto_dia WHERE mantenimiento_id = ? ORDER BY fecha');
        $stmt->execute([$id]);
        return array_map(
            fn($r) => ['fecha' => $r['fecha'], 'horas' => $this->decodificarHoras($r['horas_json'])],
            $stmt->fetchAll()
        );
    }

    /** Agrega 'dias' a cada fila (una sola consulta para todas). */
    private function adjuntarDias(array $filas): array
    {
        if (!$filas) {
            return $filas;
        }
        $ids = array_map(fn($r) => (int) $r['mantenimiento_id'], $filas);
        $in = implode(',', array_fill(0, count($ids), '?'));
        $stmt = $this->db->prepare("
            SELECT mantenimiento_id, fecha, horas_json
            FROM tm_mtto_dia WHERE mantenimiento_id IN ($in) ORDER BY fecha
        ");
        $stmt->execute($ids);
        $por = [];
        foreach ($stmt->fetchAll() as $d) {
            $por[(int) $d['mantenimiento_id']][] = ['fecha' => $d['fecha'], 'horas' => $this->decodificarHoras($d['horas_json'])];
        }
        foreach ($filas as &$r) {
            // Respaldo: si aún no se corre la migración, se muestra el día único completo
            $r['dias'] = $por[(int) $r['mantenimiento_id']] ?? [['fecha' => $r['fecha_solicitud'], 'horas' => null]];
        }
        unset($r);
        return $filas;
    }

    /** '[3,1]' → [1,3]; NULL / vacío → null (día completo) */
    private function decodificarHoras(?string $json): ?array
    {
        if ($json === null || $json === '') {
            return null;
        }
        $a = json_decode($json, true);
        if (!is_array($a) || !$a) {
            return null;
        }
        $a = array_values(array_unique(array_map('intval', $a)));
        sort($a);
        return $a;
    }

    /** Asistentes de un mantenimiento [{TecnicoId, TecnicoNombre}] */
    public function getAsistentes(int $id): array
    {
        $stmt = $this->db->prepare('
            SELECT t.TecnicoId, t.TecnicoNombre
            FROM tm_mtto_asistente a
            JOIN tecnicos t ON t.TecnicoId = a.tecnico_id
            WHERE a.mantenimiento_id = ?
            ORDER BY t.TecnicoId
        ');
        $stmt->execute([$id]);
        return $stmt->fetchAll();
    }

    /** Agentes de Mesa que han creado mantenimientos (para el filtro) */
    public function getCreadores(): array
    {
        return $this->db->query('
            SELECT DISTINCT u.usu_id, u.nombre
            FROM tm_mtto m
            JOIN tm_usuarios u ON u.usu_id = m.creado_por
            ORDER BY u.nombre
        ')->fetchAll();
    }

    /** TecnicoId ligado a un usuario (rol Técnico) o null */
    public function getTecnicoIdDeUsuario(int $usuId): ?int
    {
        $stmt = $this->db->prepare('SELECT tecnico_id FROM tm_usuarios WHERE usu_id = ? LIMIT 1');
        $stmt->execute([$usuId]);
        $v = $stmt->fetchColumn();
        return $v ? (int) $v : null;
    }

    // ══════════════════════════════════════════════════════════════════
    // CREAR / EDITAR / BORRAR (Mesa de control)
    // ══════════════════════════════════════════════════════════════════

    /**
     * $data: num_ticket, gpon, pot_prom_ant, pot_prom_desp, responsable_id, asistentes_ids (int[]),
     *        dias [ ['fecha' => Y-m-d, 'horas_ids' => null|int[]], ... ]  (o, por compatibilidad, solo fecha_solicitud)
     * Crea el mantenimiento, sus días, sus asistentes y el bloqueo "Mtto" de cada técnico en cada día/horario.
     * Un ticket solo puede tener un mantenimiento.
     * @return int mantenimiento_id
     */
    public function create(array $data, int $creadoPor): int
    {
        $d = $this->normalizar($data);

        return $this->tx(function () use ($d, $creadoPor) {
            try {
                $this->db->prepare('
                    INSERT INTO tm_mtto (num_ticket, gpon, pot_prom_ant, pot_prom_desp, responsable_id, fecha_solicitud, creado_por)
                    VALUES (?, ?, ?, ?, ?, ?, ?)
                ')->execute([
                            $d['num_ticket'],
                            $d['gpon'],
                            $d['pot_prom_ant'],
                            $d['pot_prom_desp'],
                            $d['responsable_id'],
                            $d['fecha_solicitud'],
                            $creadoPor
                        ]);
            } catch (PDOException $e) {
                $this->lanzarSiDuplicado($e);
            }
            $id = (int) $this->db->lastInsertId();
            $this->reemplazarDias($id, $d['dias']);
            $this->reemplazarAsistentes($id, $d['asistentes_ids']);
            $this->sincronizarBloqueos($id);
            $this->fotoHerramientas($id);       // historial: estado de herramientas del responsable
            return $id;
        });
    }

    /** Edita ticket, responsable, días/horarios y asistentes; reconstruye los bloqueos. */
    public function update(int $id, array $data): void
    {
        $d = $this->normalizar($data);

        $this->tx(function () use ($id, $d) {
            $antes = $this->bloquearFila($id);
            try {
                $this->db->prepare('
                    UPDATE tm_mtto
                    SET num_ticket = ?, gpon = ?, pot_prom_ant = ?, pot_prom_desp = ?,
                        responsable_id = ?, fecha_solicitud = ?
                    WHERE mantenimiento_id = ?
                ')->execute([
                            $d['num_ticket'],
                            $d['gpon'],
                            $d['pot_prom_ant'],
                            $d['pot_prom_desp'],
                            $d['responsable_id'],
                            $d['fecha_solicitud'],
                            $id
                        ]);
            } catch (PDOException $e) {
                $this->lanzarSiDuplicado($e);
            }
            $this->reemplazarDias($id, $d['dias']);
            $this->reemplazarAsistentes($id, $d['asistentes_ids']);
            $this->sincronizarBloqueos($id);

            // Historial: editar no toca la foto, salvo que cambie el responsable o no tenga.
            $cambioResp = (int) $antes['responsable_id'] !== (int) $d['responsable_id'];
            if ($cambioResp || !$this->tieneFoto($id)) {
                $this->fotoHerramientas($id);
            }
        });
    }

    /**
     * Borra el mantenimiento (CASCADE: asistentes, formato y bloqueos).
     * Si Almacén ya capturó entrega o devolución no se borra, para no perder el registro.
     */
    public function delete(int $id): void
    {
        $this->tx(function () use ($id) {
            $this->bloquearFila($id);
            $stmt = $this->db->prepare('
                SELECT COUNT(*) FROM tm_mtto_formato
                WHERE mantenimiento_id = ? AND (cant_entregada IS NOT NULL OR cant_devuelta IS NOT NULL)
            ');
            $stmt->execute([$id]);
            if ((int) $stmt->fetchColumn() > 0) {
                throw new DomainException('No se puede borrar: Almacén ya registró entrega o devolución de materiales.');
            }
            $this->db->prepare('DELETE FROM tm_mtto WHERE mantenimiento_id = ?')->execute([$id]);
        });
    }

    /**
     * Tickets ya asignados que caen en lo que se va a bloquear (para avisar a Mesa).
     * $dias: [ ['fecha' => Y-m-d, 'horas' => null|int[], 'tecnicos' => int[]], ... ]
     * Si el día trae horas, solo cuentan los tickets de esos horarios.
     * No bloquea nada: decide el controlador.
     */
    public function conflictosAgenda(array $dias): array
    {
        $out = [];
        foreach ($dias as $d) {
            $ids = array_values(array_unique(array_map('intval', $d['tecnicos'] ?? [])));
            if (!$ids) {
                continue;
            }
            $sql = "
                SELECT tt.ticket_id, tt.Ticket, tt.tecnico_id, t.TecnicoNombre, tt.fecha,
                       TIME_FORMAT(h.hora, '%H:%i') AS hora
                FROM tm_ticket tt
                JOIN tecnicos t      ON t.TecnicoId  = tt.tecnico_id
                LEFT JOIN horarios h ON h.horario_id = tt.horario_id
                WHERE tt.fecha = ? AND tt.tecnico_id IN (" . implode(',', array_fill(0, count($ids), '?')) . ')';
            $p = array_merge([$d['fecha']], $ids);
            $horas = $d['horas'] ?? null;
            if ($horas) {
                $sql .= ' AND tt.horario_id IN (' . implode(',', array_fill(0, count($horas), '?')) . ')';
                $p = array_merge($p, array_map('intval', $horas));
            }
            $stmt = $this->db->prepare($sql . ' ORDER BY t.TecnicoNombre, h.hora');
            $stmt->execute($p);
            array_push($out, ...$stmt->fetchAll());
        }
        return $out;
    }

    // ══════════════════════════════════════════════════════════════════
    // FORMATO PARA CONTROL DE SALIDA DE ALMACÉN
    // ══════════════════════════════════════════════════════════════════

    /**
     * Fase del formato, para que el controlador y la vista sepan qué se puede hacer:
     *   solicitud → el responsable puede agregar/quitar/cambiar; Almacén aún no guarda la entrega
     *   entregado → entrega guardada (la solicitud queda cerrada); falta la devolución
     *   devuelto  → devolución capturada (la entrega ya no se puede modificar)
     */
    public function getFase(int $mttoId): string
    {
        $stmt = $this->db->prepare('
            SELECT COUNT(*) AS n,
                   COALESCE(SUM(cant_entregada IS NOT NULL), 0) AS n_ent,
                   COALESCE(SUM(cant_devuelta  IS NOT NULL), 0) AS n_dev
            FROM tm_mtto_formato WHERE mantenimiento_id = ?
        ');
        $stmt->execute([$mttoId]);
        $r = $stmt->fetch();
        return $this->faseDe((int) $r['n'], (int) $r['n_ent'], (int) $r['n_dev']);
    }

    /** Renglones del formato (materiales primero, luego consumibles) */
    public function getFormato(int $mttoId): array
    {
        $stmt = $this->db->prepare("
            SELECT f.formato_id, f.material_id, c.tipo, c.concepto, c.unidad,
                   c.cant_min, c.cant_max, c.cant_estandar,
                   f.cant_solicitada, f.cant_entregada, f.cant_devuelta,
                   (f.cant_entregada - COALESCE(f.cant_devuelta, 0)) AS cant_neta,
                   f.solicitado_en, f.entregado_en, f.devuelto_en,
                   us.nombre AS solicitado_por_nombre,
                   ue.nombre AS entregado_por_nombre,
                   ud.nombre AS devuelto_por_nombre
            FROM tm_mtto_formato f
            JOIN tm_mtto_material c   ON c.material_id = f.material_id
            LEFT JOIN tm_usuarios us  ON us.usu_id = f.solicitado_por
            LEFT JOIN tm_usuarios ue  ON ue.usu_id = f.entregado_por
            LEFT JOIN tm_usuarios ud  ON ud.usu_id = f.devuelto_por
            WHERE f.mantenimiento_id = ?
            ORDER BY c.tipo = 'consumible', f.material_id
        ");
        $stmt->execute([$mttoId]);
        return $stmt->fetchAll();
    }

    /**
     * Buscador del formato: materiales y consumibles activos que aún no están
     * añadidos a este mantenimiento. Busca por texto del concepto o por ID.
     */
    public function buscarMateriales(int $mttoId, string $q = '', int $limite = 20): array
    {
        $where = [
            'c.activo = 1',
            'c.material_id NOT IN (SELECT material_id FROM tm_mtto_formato WHERE mantenimiento_id = ?)'
        ];
        $p = [$mttoId];
        $q = trim($q);
        if ($q !== '') {
            if (ctype_digit($q)) {
                $where[] = '(c.concepto LIKE ? OR c.material_id = ?)';
                $p[] = '%' . $q . '%';
                $p[] = (int) $q;
            } else {
                $where[] = 'c.concepto LIKE ?';
                $p[] = '%' . $q . '%';
            }
        }
        $limite = max(1, min(100, $limite));
        $stmt = $this->db->prepare('
            SELECT c.material_id, c.tipo, c.concepto, c.unidad, c.cant_min, c.cant_max, c.cant_estandar
            FROM tm_mtto_material c
            WHERE ' . implode(' AND ', $where) . "
            ORDER BY c.tipo = 'consumible', c.material_id
            LIMIT $limite
        ");
        $stmt->execute($p);
        return $stmt->fetchAll();
    }

    /** Catálogo completo activo (para tooltips o selects) */
    public function getMateriales(): array
    {
        return $this->db->query("
            SELECT material_id, tipo, concepto, unidad, cant_min, cant_max, cant_estandar
            FROM tm_mtto_material WHERE activo = 1
            ORDER BY tipo = 'consumible', material_id
        ")->fetchAll();
    }

    /**
     * Técnico responsable: añade una fila en blanco (cantidad solicitada 0 hasta que la capture).
     * Solo mientras Almacén no haya guardado la entrega.
     * @return int formato_id
     */
    public function agregarItem(int $mttoId, int $materialId, int $usuarioId): int
    {
        return $this->tx(function () use ($mttoId, $materialId, $usuarioId) {
            $this->bloquearFila($mttoId);
            $this->exigirSolicitudAbierta($mttoId);

            $stmt = $this->db->prepare('SELECT 1 FROM tm_mtto_material WHERE material_id = ? AND activo = 1');
            $stmt->execute([$materialId]);
            if (!$stmt->fetchColumn()) {
                throw new InvalidArgumentException('Material no válido.');
            }
            try {
                $this->db->prepare('
                    INSERT INTO tm_mtto_formato (mantenimiento_id, material_id, cant_solicitada, solicitado_por)
                    VALUES (?, ?, 0, ?)
                ')->execute([$mttoId, $materialId, $usuarioId]);
            } catch (PDOException $e) {
                if (($e->errorInfo[1] ?? 0) === 1062) {
                    throw new DomainException('Ese material ya está en el formato.');
                }
                throw $e;
            }
            return (int) $this->db->lastInsertId();
        });
    }

    /** Técnico responsable: quita una fila (solo mientras la solicitud siga abierta). */
    public function quitarItem(int $mttoId, int $formatoId): void
    {
        $this->tx(function () use ($mttoId, $formatoId) {
            $this->bloquearFila($mttoId);
            $this->exigirSolicitudAbierta($mttoId);
            $this->db->prepare('DELETE FROM tm_mtto_formato WHERE formato_id = ? AND mantenimiento_id = ?')
                ->execute([$formatoId, $mttoId]);
        });
    }

    /**
     * Técnico responsable: guarda las cantidades solicitadas.
     * Sin mínimo ni máximo, pero debe ser mayor que 0 (si no se necesita, quita la fila).
     *
     * @param array $items [ ['formato_id' => int, 'cantidad' => string|number], ... ]
     * @return int filas que cambiaron
     */
    public function guardarSolicitadas(int $mttoId, array $items, int $usuarioId): int
    {
        $cambios = [];
        foreach ($items as $it) {
            $cant = $this->cantidad($it['cantidad'] ?? '', 'cantidad solicitada');
            if ($cant <= 0) {
                throw new InvalidArgumentException('La cantidad solicitada debe ser mayor a 0 (o quita la fila).');
            }
            $cambios[(int) ($it['formato_id'] ?? 0)] = $cant;
        }
        return $this->tx(function () use ($mttoId, $cambios, $usuarioId) {
            $this->bloquearFila($mttoId);
            $this->exigirSolicitudAbierta($mttoId);
            $this->exigirRenglonesDelMtto($mttoId, array_keys($cambios));

            $n = 0;
            $upd = $this->db->prepare('
                UPDATE tm_mtto_formato
                SET cant_solicitada = ?, solicitado_por = ?, solicitado_en = NOW()
                WHERE formato_id = ? AND mantenimiento_id = ? AND cant_solicitada <> ?
            ');
            foreach ($cambios as $fid => $cant) {
                $upd->execute([$cant, $usuarioId, $fid, $mttoId, $cant]);
                $n += $upd->rowCount();
            }
            return $n;
        });
    }

    /**
     * Almacén: guarda la cantidad entregada. Debe traer TODAS las filas (0 es válido).
     * Requiere que el técnico ya haya capturado todas las cantidades solicitadas.
     * Cierra la solicitud; se puede corregir mientras no haya devoluciones capturadas.
     *
     * @param array $items [ ['formato_id' => int, 'cantidad' => ...], ... ]
     */
    public function guardarEntrega(int $mttoId, array $items, int $usuarioId): void
    {
        $cantidades = $this->mapaCantidades($items, 'cantidad entregada');

        $this->tx(function () use ($mttoId, $cantidades, $usuarioId) {
            $this->bloquearFila($mttoId);
            $ids = $this->idsRenglones($mttoId);
            if (!$ids) {
                throw new DomainException('El formato no tiene materiales.');
            }
            $this->exigirRenglonesDelMtto($mttoId, array_keys($cantidades));
            if (array_diff($ids, array_keys($cantidades))) {
                throw new InvalidArgumentException('Captura la cantidad entregada de todos los materiales (usa 0 si no se entregó).');
            }

            $stmt = $this->db->prepare('
                SELECT c.concepto FROM tm_mtto_formato f
                JOIN tm_mtto_material c ON c.material_id = f.material_id
                WHERE f.mantenimiento_id = ? AND f.cant_solicitada <= 0
            ');
            $stmt->execute([$mttoId]);
            if ($sin = $stmt->fetchAll(PDO::FETCH_COLUMN)) {
                throw new DomainException('El técnico aún no captura la cantidad solicitada de: ' . implode(', ', $sin) . '.');
            }

            $stmt = $this->db->prepare('SELECT COUNT(*) FROM tm_mtto_formato WHERE mantenimiento_id = ? AND cant_devuelta IS NOT NULL');
            $stmt->execute([$mttoId]);
            if ((int) $stmt->fetchColumn() > 0) {
                throw new DomainException('Ya hay devoluciones capturadas; la entrega no se puede modificar.');
            }

            // Solo se re-fechan las filas que cambian
            $upd = $this->db->prepare('
                UPDATE tm_mtto_formato
                SET cant_entregada = ?, entregado_por = ?, entregado_en = NOW()
                WHERE formato_id = ? AND mantenimiento_id = ? AND NOT (cant_entregada <=> ?)
            ');
            foreach ($cantidades as $fid => $cant) {
                $upd->execute([$cant, $usuarioId, $fid, $mttoId, $cant]);
            }
        });
    }

    /**
     * Almacén: guarda la cantidad devuelta (después de guardar la entrega).
     * Debe traer TODAS las filas; 0 = no devolvió ese material.
     * La devuelta no puede ser mayor que la entregada.
     */
    public function guardarDevolucion(int $mttoId, array $items, int $usuarioId): void
    {
        $cantidades = $this->mapaCantidades($items, 'cantidad devuelta');

        $this->tx(function () use ($mttoId, $cantidades, $usuarioId) {
            $this->bloquearFila($mttoId);
            $this->exigirEntregaGuardada($mttoId);
            $this->exigirRenglonesDelMtto($mttoId, array_keys($cantidades));
            if (array_diff($this->idsRenglones($mttoId), array_keys($cantidades))) {
                throw new InvalidArgumentException('Captura la cantidad devuelta de todos los materiales (usa 0 si no devolvió).');
            }

            $stmt = $this->db->prepare('
                SELECT f.formato_id, f.cant_entregada, c.concepto
                FROM tm_mtto_formato f JOIN tm_mtto_material c ON c.material_id = f.material_id
                WHERE f.mantenimiento_id = ?
            ');
            $stmt->execute([$mttoId]);
            foreach ($stmt->fetchAll() as $r) {
                if ($cantidades[(int) $r['formato_id']] > (float) $r['cant_entregada']) {
                    throw new InvalidArgumentException(
                        "La cantidad devuelta de «{$r['concepto']}» no puede ser mayor que la entregada ({$r['cant_entregada']})."
                    );
                }
            }
            $this->escribirDevueltas($mttoId, $cantidades, $usuarioId);
        });
    }

    /** Almacén: atajo "sin devoluciones" → todas las filas en 0 (la tabla principal mostrará N/A). */
    public function marcarSinDevolucion(int $mttoId, int $usuarioId): void
    {
        $this->tx(function () use ($mttoId, $usuarioId) {
            $this->bloquearFila($mttoId);
            $this->exigirEntregaGuardada($mttoId);
            $this->escribirDevueltas($mttoId, array_fill_keys($this->idsRenglones($mttoId), 0.0), $usuarioId);
        });
    }

    // ══════════════════════════════════════════════════════════════════
    // ALTAS AL CATÁLOGO (Administrador, Mesa de control y Almacén)
    // ══════════════════════════════════════════════════════════════════

    /** Unidades válidas para materiales y consumibles */
    public const UNIDADES = ['m' => 'Metro', 'pza' => 'Pieza', 'juego' => 'Juego', 'rollo' => 'Rollo', 'litro' => 'Litro', 'paquete' => 'Paquete'];

    /**
     * $data: tipo (material|consumible), concepto, unidad, cant_min?, cant_max?
     * @return int material_id
     */
    public function crearMaterial(array $data): int
    {
        $tipo = (string) ($data['tipo'] ?? '');
        if (!in_array($tipo, ['material', 'consumible'], true)) {
            throw new InvalidArgumentException('Tipo no válido.');
        }
        $concepto = $this->nombreCatalogo($data['concepto'] ?? '', 255, 'concepto');
        $unidad = (string) ($data['unidad'] ?? '');
        if (!isset(self::UNIDADES[$unidad])) {
            throw new InvalidArgumentException('Elige una unidad.');
        }
        $min = trim((string) ($data['cant_min'] ?? ''));
        $max = trim((string) ($data['cant_max'] ?? ''));
        $min = $min === '' ? null : $this->cantidad($min, 'cantidad mínima');
        $max = $max === '' ? null : $this->cantidad($max, 'cantidad máxima');
        $min ??= $max;               // con un solo valor, mínimo y máximo son iguales
        $max ??= $min;
        if ($min !== null && $max < $min) {
            throw new InvalidArgumentException('La cantidad máxima no puede ser menor que la mínima.');
        }
        return $this->insertarCatalogo(
            'INSERT INTO tm_mtto_material (tipo, concepto, unidad, cant_min, cant_max) VALUES (?, ?, ?, ?, ?)',
            [$tipo, $concepto, $unidad, $min, $max]
        );
    }

    /**
     * $data: nombre, condicion_guia?, obligatoria?
     * @return int herramienta_id
     */
    public function crearHerramienta(array $data): int
    {
        $nombre = $this->nombreCatalogo($data['nombre'] ?? '', 100, 'nombre');
        $guia = mb_substr(trim((string) ($data['condicion_guia'] ?? '')), 0, 255);
        $orden = (int) $this->db->query('SELECT COALESCE(MAX(orden), 0) + 1 FROM tm_mtto_herramienta')->fetchColumn();
        return $this->insertarCatalogo(
            'INSERT INTO tm_mtto_herramienta (nombre, condicion_guia, obligatoria, orden) VALUES (?, ?, ?, ?)',
            [$nombre, $guia === '' ? null : $guia, empty($data['obligatoria']) ? 0 : 1, $orden]
        );
    }

    /** Herramientas activas del catálogo */
    public function getCatalogoHerramientas(): array
    {
        return $this->db->query('
            SELECT herramienta_id, nombre, condicion_guia, obligatoria
            FROM tm_mtto_herramienta WHERE activo = 1
            ORDER BY orden, herramienta_id
        ')->fetchAll();
    }

    private function nombreCatalogo($v, int $max, string $campo): string
    {
        $s = trim((string) $v);
        if ($s === '' || mb_strlen($s) > $max) {
            throw new InvalidArgumentException("El {$campo} es obligatorio (máx. {$max} caracteres).");
        }
        return $s;
    }

    private function insertarCatalogo(string $sql, array $valores): int
    {
        try {
            $this->db->prepare($sql)->execute($valores);
        } catch (PDOException $e) {
            if (($e->errorInfo[1] ?? 0) === 1062) {
                throw new DomainException('Ya existe en el catálogo.');
            }
            throw $e;
        }
        return (int) $this->db->lastInsertId();
    }

    // ══════════════════════════════════════════════════════════════════
    // HERRAMIENTAS (1 juego por técnico)
    // ══════════════════════════════════════════════════════════════════

    /**
     * ¿El técnico puede editar su juego de herramientas? Solo si es responsable
     * de un mantenimiento con algún día de hoy en adelante. (Para permitirlo siempre
     * que haya sido responsable alguna vez, quita la condición de fecha.)
     */
    public function puedeEditarHerramientas(int $tecnicoId): bool
    {
        $stmt = $this->db->prepare('
            SELECT 1 FROM tm_mtto m
            WHERE m.responsable_id = ?
              AND EXISTS (SELECT 1 FROM tm_mtto_dia d WHERE d.mantenimiento_id = m.mantenimiento_id AND d.fecha >= CURDATE())
            LIMIT 1
        ');
        $stmt->execute([$tecnicoId]);
        return (bool) $stmt->fetchColumn();
    }

    /** Catálogo + lo capturado por el técnico (fila vacía si aún no captura) */
    public function getHerramientasTecnico(int $tecnicoId): array
    {
        $stmt = $this->db->prepare('
            SELECT h.herramienta_id, h.nombre, h.condicion_guia, h.obligatoria,
                   COALESCE(th.no_tiene, 0) AS no_tiene,
                   th.estado, th.fecha_mantenimiento, th.actualizado_en
            FROM tm_mtto_herramienta h
            LEFT JOIN tm_mtto_tecnico_herramienta th
                   ON th.herramienta_id = h.herramienta_id AND th.tecnico_id = ?
            WHERE h.activo = 1
            ORDER BY h.orden, h.herramienta_id
        ');
        $stmt->execute([$tecnicoId]);
        return $stmt->fetchAll();
    }

    /** 'Todo OK' | 'Revisar' del juego de un técnico */
    public function getEstadoHerramientas(int $tecnicoId): string
    {
        $stmt = $this->db->prepare('SELECT estado_herramientas FROM vw_mtto_herramientas_estado WHERE tecnico_id = ?');
        $stmt->execute([$tecnicoId]);
        return $stmt->fetchColumn() ?: 'Revisar';
    }

    /**
     * Guarda el juego del técnico.
     * @param array $items [ ['herramienta_id'=>int, 'no_tiene'=>bool, 'estado'=>string, 'fecha_mantenimiento'=>'Y-m-d'], ... ]
     * Las 4 obligatorias deben quedar con estado y fecha, o marcadas "no tiene".
     * No revisa si el técnico puede editar: el controlador llama antes a puedeEditarHerramientas().
     */
    public function guardarHerramientas(int $tecnicoId, array $items, int $usuarioId): void
    {
        $filas = [];
        foreach ($items as $it) {
            $hid = (int) ($it['herramienta_id'] ?? 0);
            $noTiene = !empty($it['no_tiene']) && $it['no_tiene'] !== '0' ? 1 : 0;
            $estado = trim((string) ($it['estado'] ?? ''));
            $fecha = trim((string) ($it['fecha_mantenimiento'] ?? ''));
            if ($fecha !== '') {
                $this->validarFecha($fecha, 'fecha de mantenimiento');
            }
            if ($noTiene) {            // sin herramienta no hay estado ni fecha
                $estado = '';
                $fecha = '';
            }
            $filas[$hid] = [
                $noTiene,
                $estado === '' ? null : mb_substr($estado, 0, 255),
                $fecha === '' ? null : $fecha,
            ];
        }

        $this->tx(function () use ($tecnicoId, $filas, $usuarioId) {
            $stmt = $this->db->prepare('SELECT 1 FROM tecnicos WHERE TecnicoId = ?');
            $stmt->execute([$tecnicoId]);
            if (!$stmt->fetchColumn()) {
                throw new InvalidArgumentException('Técnico no válido.');
            }
            $validas = array_map('intval', array_column($this->getHerramientasTecnico($tecnicoId), 'herramienta_id'));

            $up = $this->db->prepare('
                INSERT INTO tm_mtto_tecnico_herramienta
                    (tecnico_id, herramienta_id, no_tiene, estado, fecha_mantenimiento, actualizado_por)
                VALUES (?, ?, ?, ?, ?, ?)
                ON DUPLICATE KEY UPDATE
                    no_tiene = VALUES(no_tiene),
                    estado = VALUES(estado),
                    fecha_mantenimiento = VALUES(fecha_mantenimiento),
                    actualizado_por = VALUES(actualizado_por)
            ');
            foreach ($filas as $hid => [$noTiene, $estado, $fecha]) {
                if (!in_array($hid, $validas, true)) {
                    throw new InvalidArgumentException('Herramienta no válida.');
                }
                $up->execute([$tecnicoId, $hid, $noTiene, $estado, $fecha, $usuarioId]);
            }

            // Obligatorias: estado + fecha indispensables (salvo que marque "no tiene")
            $stmt = $this->db->prepare("
                SELECT h.nombre
                FROM tm_mtto_herramienta h
                LEFT JOIN tm_mtto_tecnico_herramienta th
                       ON th.herramienta_id = h.herramienta_id AND th.tecnico_id = ?
                WHERE h.activo = 1 AND h.obligatoria = 1
                  AND (th.tecnico_id IS NULL
                       OR (th.no_tiene = 0 AND (th.estado IS NULL OR th.estado = '' OR th.fecha_mantenimiento IS NULL)))
                ORDER BY h.orden
            ");
            $stmt->execute([$tecnicoId]);
            if ($faltan = $stmt->fetchAll(PDO::FETCH_COLUMN)) {
                throw new InvalidArgumentException(
                    'Falta estado y fecha de mantenimiento en: ' . implode(', ', $faltan) . '.'
                );
            }

            // Historial: la foto se asocia solo al último mantenimiento registrado
            // donde este técnico es responsable; los anteriores conservan la suya.
            if ($ultimo = $this->ultimoMttoDe($tecnicoId)) {
                $this->fotoHerramientas($ultimo);
            }
        });
    }

    // ── Historial ("foto") del estado de herramientas por mantenimiento ──────

    /**
     * Toma/actualiza la foto del estado de herramientas del RESPONSABLE de un
     * mantenimiento (todas las herramientas activas; las no capturadas quedan vacías).
     * Debe llamarse dentro de una transacción.
     */
    private function fotoHerramientas(int $mantenimientoId): void
    {
        $this->db->prepare('DELETE FROM tm_mtto_herramienta_foto WHERE mantenimiento_id = ?')
            ->execute([$mantenimientoId]);
        $this->db->prepare('
            INSERT INTO tm_mtto_herramienta_foto
                (mantenimiento_id, herramienta_id, tecnico_id, no_tiene, estado, fecha_mantenimiento)
            SELECT m.mantenimiento_id, h.herramienta_id, m.responsable_id,
                   COALESCE(th.no_tiene, 0), th.estado, th.fecha_mantenimiento
            FROM tm_mtto m
            JOIN tm_mtto_herramienta h ON h.activo = 1
            LEFT JOIN tm_mtto_tecnico_herramienta th
                   ON th.tecnico_id = m.responsable_id AND th.herramienta_id = h.herramienta_id
            WHERE m.mantenimiento_id = ?
        ')->execute([$mantenimientoId]);
    }

    /** Último mantenimiento registrado con ese responsable, o null */
    private function ultimoMttoDe(int $tecnicoId): ?int
    {
        $stmt = $this->db->prepare('
            SELECT mantenimiento_id FROM tm_mtto
            WHERE responsable_id = ?
            ORDER BY mantenimiento_id DESC
            LIMIT 1
        ');
        $stmt->execute([$tecnicoId]);
        $v = $stmt->fetchColumn();
        return $v ? (int) $v : null;
    }

    private function tieneFoto(int $mantenimientoId): bool
    {
        $stmt = $this->db->prepare('SELECT 1 FROM tm_mtto_herramienta_foto WHERE mantenimiento_id = ? LIMIT 1');
        $stmt->execute([$mantenimientoId]);
        return (bool) $stmt->fetchColumn();
    }

    /**
     * Estado de las herramientas del responsable TAL COMO ESTABA en ese mantenimiento.
     * @return array{filas:array,estado:string,capturado_en:?string,sin_foto:bool,congelada:bool}
     *   sin_foto = el mantenimiento no tiene foto (se devuelve el estado actual como respaldo).
     *   congelada = ya no es el último mantenimiento del responsable: la foto no volverá a cambiar.
     */
    public function getHerramientasFoto(int $mantenimientoId): array
    {
        $m = $this->findById($mantenimientoId);
        if (!$m) {
            throw new InvalidArgumentException('Mantenimiento no encontrado.');
        }
        $congelada = $this->ultimoMttoDe((int) $m['responsable_id']) !== $mantenimientoId;

        // Se listan las herramientas de la foto (aunque luego se desactiven) para no reescribir la historia
        $stmt = $this->db->prepare('
            SELECT h.herramienta_id, h.nombre, h.condicion_guia, h.obligatoria,
                   f.no_tiene, f.estado, f.fecha_mantenimiento, f.capturado_en
            FROM tm_mtto_herramienta_foto f
            JOIN tm_mtto_herramienta h ON h.herramienta_id = f.herramienta_id
            WHERE f.mantenimiento_id = ?
            ORDER BY h.orden, h.herramienta_id
        ');
        $stmt->execute([$mantenimientoId]);
        $filas = $stmt->fetchAll();

        if (!$filas) {
            $tid = (int) $m['responsable_id'];
            return [
                'filas' => $this->getHerramientasTecnico($tid),
                'estado' => $this->getEstadoHerramientas($tid),
                'capturado_en' => null,
                'sin_foto' => true,
                'congelada' => $congelada,
            ];
        }
        return [
            'filas' => $filas,
            'estado' => (string) $m['herramientas'],     // vw_mtto_resumen ya lee la foto
            'capturado_en' => max(array_column($filas, 'capturado_en')),
            'sin_foto' => false,
            'congelada' => $congelada,
        ];
    }

    /** Aviso para Encargados de zona: "el técnico X no cuenta con Y" */
    public function getHerramientasFaltantes(): array
    {
        return $this->db->query('
            SELECT tecnico_id, tecnico_nombre, zona, herramienta_id, herramienta_nombre, reportado_en
            FROM vw_mtto_herramientas_faltantes
            ORDER BY tecnico_nombre, herramienta_nombre
        ')->fetchAll();
    }
    
    // ══════════════════════════════════════════════════════════════════
    // COMENTARIOS DE SEGUIMIENTO (bitácora, solo se agregan)
    // ══════════════════════════════════════════════════════════════════

    public function getComentarios(int $mttoId): array
    {
        $stmt = $this->db->prepare('
            SELECT comentario_id, usuario_id, usuario_nombre, rol_id, comentario, creado_en
            FROM tm_mtto_comentario
            WHERE mantenimiento_id = ?
            ORDER BY creado_en DESC, comentario_id DESC
        ');
        $stmt->execute([$mttoId]);
        return $stmt->fetchAll();
    }

    /** @return int comentario_id */
    public function agregarComentario(int $mttoId, int $usuarioId, string $nombre, int $rolId, string $texto): int
    {
        $texto = trim($texto);
        if ($texto === '') {
            throw new InvalidArgumentException('Escribe el comentario.');
        }
        if (mb_strlen($texto) > 1000) {
            throw new InvalidArgumentException('El comentario es demasiado largo (máx. 1000 caracteres).');
        }
        $stmt = $this->db->prepare('SELECT 1 FROM tm_mtto WHERE mantenimiento_id = ?');
        $stmt->execute([$mttoId]);
        if (!$stmt->fetchColumn()) {
            throw new InvalidArgumentException('Mantenimiento no encontrado.');
        }
        // creado_en lo pone MySQL (current_timestamp): el cliente no puede falsear la fecha
        $this->db->prepare('
            INSERT INTO tm_mtto_comentario (mantenimiento_id, usuario_id, usuario_nombre, rol_id, comentario)
            VALUES (?, ?, ?, ?, ?)
        ')->execute([$mttoId, $usuarioId, mb_substr($nombre, 0, 255), $rolId, $texto]);
        return (int) $this->db->lastInsertId();
    }
    // ══════════════════════════════════════════════════════════════════
    // INTERNOS
    // ══════════════════════════════════════════════════════════════════

    /** Ejecuta $fn dentro de una transacción (commit/rollback automático). */
    private function tx(callable $fn)
    {
        $this->db->beginTransaction();
        try {
            $r = $fn();
            $this->db->commit();
            return $r;
        } catch (Throwable $e) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            throw $e;
        }
    }

    /** SELECT ... FOR UPDATE de tm_mtto (serializa operaciones); lanza si no existe. */
    private function bloquearFila(int $id): array
    {
        $stmt = $this->db->prepare('SELECT * FROM tm_mtto WHERE mantenimiento_id = ? FOR UPDATE');
        $stmt->execute([$id]);
        $row = $stmt->fetch();
        if (!$row) {
            throw new InvalidArgumentException('Mantenimiento no encontrado.');
        }
        return $row;
    }

    private function faseDe(int $n, int $nEntregadas, int $nDevueltas): string
    {
        if ($nDevueltas > 0) {
            return self::FASE_DEVUELTO;
        }
        if ($n > 0 && $nEntregadas === $n) {
            return self::FASE_ENTREGADO;
        }
        return self::FASE_SOLICITUD;
    }

    private function exigirSolicitudAbierta(int $mttoId): void
    {
        if ($this->getFase($mttoId) !== self::FASE_SOLICITUD) {
            throw new DomainException('Almacén ya registró la entrega; la solicitud ya no se puede modificar.');
        }
    }

    private function exigirEntregaGuardada(int $mttoId): void
    {
        if ($this->getFase($mttoId) === self::FASE_SOLICITUD) {
            throw new DomainException('Primero Almacén debe guardar la cantidad entregada.');
        }
    }

    /** formato_id de todas las filas del mantenimiento */
    private function idsRenglones(int $mttoId): array
    {
        $stmt = $this->db->prepare('SELECT formato_id FROM tm_mtto_formato WHERE mantenimiento_id = ?');
        $stmt->execute([$mttoId]);
        return array_map('intval', $stmt->fetchAll(PDO::FETCH_COLUMN));
    }

    private function exigirRenglonesDelMtto(int $mttoId, array $formatoIds): void
    {
        if (array_diff($formatoIds, $this->idsRenglones($mttoId))) {
            throw new InvalidArgumentException('Hay filas que no pertenecen a este mantenimiento.');
        }
    }

    /** [ ['formato_id'=>, 'cantidad'=>] ] → [formato_id => float] (>= 0) */
    private function mapaCantidades(array $items, string $campo): array
    {
        $out = [];
        foreach ($items as $it) {
            $out[(int) ($it['formato_id'] ?? 0)] = $this->cantidad($it['cantidad'] ?? '', $campo);
        }
        return $out;
    }

    private function escribirDevueltas(int $mttoId, array $cantidades, int $usuarioId): void
    {
        $upd = $this->db->prepare('
            UPDATE tm_mtto_formato
            SET cant_devuelta = ?, devuelto_por = ?, devuelto_en = NOW()
            WHERE formato_id = ? AND mantenimiento_id = ? AND NOT (cant_devuelta <=> ?)
        ');
        foreach ($cantidades as $fid => $cant) {
            $upd->execute([$cant, $usuarioId, $fid, $mttoId, $cant]);
        }
    }

    /** Valida y normaliza los datos de create()/update() */
    private function normalizar(array $data): array
    {
        $ticket = trim((string) ($data['num_ticket'] ?? ''));
        if ($ticket === '') {
            throw new InvalidArgumentException('El número de ticket es obligatorio.');
        }
        if (mb_strlen($ticket) > 50) {
            throw new InvalidArgumentException('El número de ticket es demasiado largo (máx. 50).');
        }
        $dias = $this->normalizarDias($data);

        $resp = (int) ($data['responsable_id'] ?? 0);
        $asist = array_values(array_unique(array_filter(array_map('intval', (array) ($data['asistentes_ids'] ?? [])))));
        if (!$resp) {
            throw new InvalidArgumentException('Elige al técnico responsable.');
        }
        if (in_array($resp, $asist, true)) {
            throw new InvalidArgumentException('El responsable no puede ser también asistente.');
        }

        $todos = array_merge([$resp], $asist);
        $in = implode(',', array_fill(0, count($todos), '?'));
        $stmt = $this->db->prepare("SELECT COUNT(*) FROM tecnicos WHERE TecnicoId IN ($in)");
        $stmt->execute($todos);
        if ((int) $stmt->fetchColumn() !== count($todos)) {
            throw new InvalidArgumentException('Técnico no válido.');
        }

        // Opcionales, texto libre (varchar 50); vacío se guarda como NULL
        $textos = [];
        foreach (['gpon' => 'GPON', 'pot_prom_ant' => 'Pot Prom Ant', 'pot_prom_desp' => 'Pot Prom Desp'] as $campo => $etiqueta) {
            $v = trim((string) ($data[$campo] ?? ''));
            if (mb_strlen($v) > 50) {
                throw new InvalidArgumentException("{$etiqueta} es demasiado largo (máx. 50).");
            }
            $textos[$campo] = $v === '' ? null : $v;
        }

        return $textos + [
            'num_ticket' => $ticket,
            'fecha_solicitud' => $dias[0]['fecha'],      // primer día
            'dias' => $dias,
            'responsable_id' => $resp,
            'asistentes_ids' => $asist,
        ];
    }

    /** Máximo de días por mantenimiento (evita capturas por error) */
    private const MAX_DIAS = 60;

    /**
     * Valida $data['dias'] → [ ['fecha', 'horas' => null|int[] (ordenadas)], ... ] ordenado por fecha.
     * Sin 'dias' usa 'fecha_solicitud' como un único día completo.
     */
    private function normalizarDias(array $data): array
    {
        $crudos = $data['dias'] ?? null;
        if (!is_array($crudos) || !$crudos) {
            $crudos = [['fecha' => trim((string) ($data['fecha_solicitud'] ?? '')), 'horas_ids' => null]];
        }
        if (count($crudos) > self::MAX_DIAS) {
            throw new InvalidArgumentException('Máximo ' . self::MAX_DIAS . ' días por mantenimiento.');
        }
        $validos = array_map('intval', $this->db->query('SELECT horario_id FROM horarios')->fetchAll(PDO::FETCH_COLUMN));

        $out = [];
        foreach ($crudos as $d) {
            if (!is_array($d)) {
                continue;
            }
            $f = trim((string) ($d['fecha'] ?? ''));
            $this->validarFecha($f, 'fecha del día');
            $txt = date('d/m/Y', strtotime($f));
            if (isset($out[$f])) {
                throw new InvalidArgumentException("La fecha {$txt} está repetida.");
            }
            $horas = $d['horas_ids'] ?? ($d['horas'] ?? null);
            if ($horas !== null) {
                $horas = array_values(array_unique(array_filter(array_map('intval', (array) $horas))));
                sort($horas);
                if (!$horas) {
                    throw new InvalidArgumentException("Elige al menos un horario para el {$txt} (o marca «Todo el día»).");
                }
                if (array_diff($horas, $validos)) {
                    throw new InvalidArgumentException("Horario no válido en el {$txt}.");
                }
            }
            $out[$f] = ['fecha' => $f, 'horas' => $horas];
        }
        if (!$out) {
            throw new InvalidArgumentException('Agrega al menos un día.');
        }
        ksort($out);
        return array_values($out);
    }

    /** Reemplaza los días del mantenimiento (dentro de la transacción de create/update). */
    private function reemplazarDias(int $id, array $dias): void
    {
        $this->db->prepare('DELETE FROM tm_mtto_dia WHERE mantenimiento_id = ?')->execute([$id]);
        $ins = $this->db->prepare('INSERT INTO tm_mtto_dia (mantenimiento_id, fecha, horas_json) VALUES (?, ?, ?)');
        foreach ($dias as $d) {
            $ins->execute([$id, $d['fecha'], $d['horas'] === null ? null : json_encode($d['horas'])]);
        }
    }

    private function validarFecha(string $v, string $campo): void
    {
        $dt = DateTime::createFromFormat('Y-m-d', $v);
        if (!$dt || $dt->format('Y-m-d') !== $v) {
            throw new InvalidArgumentException("Fecha inválida ({$campo}).");
        }
    }

    /**
     * Convierte a decimal(10,2) válido (>= 0).
     * "1,050" y "1,050.5" se leen con coma de millares; "1,5" como decimal.
     */
    private function cantidad($v, string $campo): float
    {
        $s = trim((string) $v);
        if (preg_match('/^\d{1,3}(,\d{3})+(\.\d+)?$/', $s)) {
            $s = str_replace(',', '', $s);
        } else {
            $s = str_replace(',', '.', $s);
        }
        if ($s === '' || !preg_match('/^\d+(\.\d{1,2})?$/', $s)) {
            throw new InvalidArgumentException("La {$campo} debe ser un número mayor o igual a 0 (máx. 2 decimales).");
        }
        $n = (float) $s;
        if ($n > self::MAX_CANTIDAD) {
            throw new InvalidArgumentException("La {$campo} es demasiado grande.");
        }
        return $n;
    }

    private function lanzarSiDuplicado(PDOException $e): void
    {
        if (($e->errorInfo[1] ?? 0) === 1062) {
            throw new DomainException('Ya existe un mantenimiento para ese número de ticket.');
        }
        throw $e;
    }

    private function reemplazarAsistentes(int $id, array $tecnicoIds): void
    {
        $this->db->prepare('DELETE FROM tm_mtto_asistente WHERE mantenimiento_id = ?')->execute([$id]);
        $ins = $this->db->prepare('INSERT INTO tm_mtto_asistente (mantenimiento_id, tecnico_id) VALUES (?, ?)');
        foreach ($tecnicoIds as $tid) {
            $ins->execute([$id, $tid]);
        }
    }

    /**
     * Reconstruye los bloqueos "Mtto" de responsable y asistentes: uno por técnico y por día,
     * con las horas elegidas para ese día (NULL = día completo).
     * Debe llamarse dentro de la transacción de create()/update(), después de reemplazarDias().
     */
    private function sincronizarBloqueos(int $id): void
    {
        $this->db->prepare('DELETE FROM tm_bloqueo_tecnico WHERE mantenimiento_id = ?')->execute([$id]);

        $stmt = $this->db->prepare('SELECT num_ticket, responsable_id FROM tm_mtto WHERE mantenimiento_id = ?');
        $stmt->execute([$id]);
        $m = $stmt->fetch();

        $stmt = $this->db->prepare('SELECT tecnico_id FROM tm_mtto_asistente WHERE mantenimiento_id = ?');
        $stmt->execute([$id]);
        $tecnicos = array_merge([(int) $m['responsable_id']], array_map('intval', $stmt->fetchAll(PDO::FETCH_COLUMN)));
        $dias = $this->getDias($id);

        $ins = $this->db->prepare('
            INSERT INTO tm_bloqueo_tecnico
                (tecnico_id, motivo, fecha_inicio, fecha_fin, horas_json, descripcion, mantenimiento_id)
            VALUES (?, ?, ?, ?, ?, ?, ?)
        ');
        foreach ($tecnicos as $tid) {
            foreach ($dias as $d) {
                $ins->execute([
                    $tid,
                    self::MOTIVO_BLOQUEO,
                    $d['fecha'],
                    $d['fecha'],
                    $d['horas'] === null ? null : json_encode($d['horas']),
                    'Mantenimiento ticket ' . $m['num_ticket'],
                    $id,
                ]);
            }
        }
    }
}