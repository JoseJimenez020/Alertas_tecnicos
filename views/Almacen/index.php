<!DOCTYPE html>
<html lang="es">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="icon" type="image/png" href="../../assets/favicon.ico">
    <title>Almacén — Cambios de equipo</title>
    <link rel="stylesheet" href="<?= BASE_URL ?>public/main.css">
    <script src="<?= BASE_URL ?>public/theme.js"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/xlsx/0.18.5/xlsx.full.min.js"></script>
    <style>
        .obs-meta {
            font-size: 11px;
            color: #777;
            margin-top: 3px;
        }

        .topbar {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 16px;
            flex-wrap: wrap;
            gap: 8px;
        }

        .topbar h1 {
            margin: 0;
            font-size: 18px;
        }

        .topbar-right {
            display: flex;
            align-items: center;
            gap: 8px;
        }

        .btn {
            padding: 7px 14px;
            border: none;
            cursor: pointer;
            font-size: 12px;
        }

        .btn-primary {
            background: #1a4d6d;
            color: #fff;
        }

        .btn-primary:hover {
            background: #245f85;
        }

        .btn-secondary {
            background: #ccc;
            color: #333;
        }

        .btn-excel {
            background: #1e7145;
            color: #fff;
        }

        .btn-back {
            padding: 5px 12px;
            background: #1a4d6d;
            color: #fff;
            font-size: 12px;
            text-decoration: none;
            display: inline-block;
        }

        .btn-limpiar {
            background: #888;
            color: #fff;
            padding: 7px 12px;
            font-size: 12px;
            text-decoration: none;
            align-self: flex-end;
        }

        .filtros {
            background: #f8f9fa;
            border: 1px solid #ddd;
            padding: 14px 16px;
            margin-bottom: 16px;
            display: flex;
            flex-wrap: wrap;
            gap: 12px;
            align-items: flex-end;
        }

        .filtros label {
            display: block;
            font-size: 11px;
            color: #555;
            margin-bottom: 3px;
            font-weight: bold;
        }

        .filtros select,
        .filtros input {
            padding: 6px 8px;
            border: 1px solid #ccc;
            font-size: 12px;
            min-width: 140px;
        }

        .f-group {
            display: flex;
            flex-direction: column;
        }

        .resumen {
            font-size: 12px;
            color: #555;
            margin-bottom: 10px;
            display: flex;
            gap: 16px;
            flex-wrap: wrap;
        }

        .resumen strong {
            color: #1a4d6d;
        }

        .tabla-wrap {
            overflow-x: auto;
        }

        table.cambios {
            border-collapse: collapse;
            width: 100%;
        }

        table.cambios th {
            background: #1a4d6d;
            color: #fff;
            padding: 7px 10px;
            text-align: left;
            font-size: 12px;
            white-space: normal;
        }

        table.cambios td {
            border: 1px solid #ddd;
            padding: 6px 9px;
            font-size: 12px;
            white-space: normal;
            /* el texto baja de línea */
            overflow-wrap: anywhere;
            /* series largas no ensanchan la columna */
            vertical-align: top;
            text-align: left;
            /* main.css centra todo */
        }

        table.cambios tr:nth-child(even) {
            background: #f9f9f9;
        }

        table.cambios tbody tr {
            cursor: pointer;
        }

        table.cambios tbody tr:hover td {
            background: #f0f5ff;
        }

        .tag {
            display: inline-block;
            padding: 1px 8px;
            border-radius: 10px;
            font-size: 11px;
        }

        .tag-si {
            background: #d4edda;
            color: #155724;
        }

        .tag-no {
            background: #f8d7da;
            color: #721c24;
        }

        .tag-pend {
            background: #fff3cd;
            color: #664d03;
        }

        .modal-overlay {
            display: none;
            position: fixed;
            inset: 0;
            background: rgba(0, 0, 0, .45);
            z-index: 1000;
            align-items: center;
            justify-content: center;
        }

        .modal-overlay.open {
            display: flex;
        }

        .modal-box {
            background: #fff;
            width: 640px;
            max-width: 96vw;
            max-height: 92vh;
            overflow-y: auto;
            box-shadow: 0 8px 32px rgba(0, 0, 0, .22);
        }

        .modal-header {
            background: #1a4d6d;
            color: #fff;
            padding: 12px 18px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            position: sticky;
            top: 0;
            z-index: 2;
        }

        .modal-header h3 {
            margin: 0;
            font-size: 14px;
        }

        .modal-close {
            background: none;
            border: none;
            color: #fff;
            font-size: 20px;
            cursor: pointer;
        }

        .modal-body {
            padding: 18px;
        }

        .modal-footer {
            padding: 12px 18px;
            background: #f5f5f5;
            display: flex;
            justify-content: flex-end;
            gap: 8px;
            position: sticky;
            bottom: 0;
        }

        .grid2 {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 4px 12px;
        }

        .grid2 .full {
            grid-column: 1 / -1;
        }

        .modal-body label {
            display: block;
            font-size: 11px;
            color: #555;
            margin: 8px 0 3px;
        }

        .modal-body input,
        .modal-body select,
        .modal-body textarea {
            width: 100%;
            box-sizing: border-box;
            padding: 7px 9px;
            border: 1px solid #ccc;
            font-size: 12px;
            font-family: Arial, sans-serif;
        }

        .modal-body input:disabled,
        .modal-body select:disabled,
        .modal-body textarea:disabled {
            background: #f0f0f0;
            color: #666;
        }

        .seccion {
            grid-column: 1 / -1;
            margin-top: 12px;
            padding-top: 8px;
            border-top: 2px solid #1a4d6d;
            font-size: 12px;
            font-weight: bold;
            color: #1a4d6d;
        }

        .feedback {
            font-size: 11px;
            padding: 6px 10px;
            margin-bottom: 8px;
            display: none;
        }

        .feedback.success {
            background: #d4edda;
            color: #155724;
            display: block;
        }

        .feedback.error {
            background: #f8d7da;
            color: #721c24;
            display: block;
        }

        /* Combo con buscador */
        .combo {
            position: relative;
        }

        .combo-list {
            position: absolute;
            left: 0;
            right: 0;
            top: 100%;
            background: #fff;
            border: 1px solid #ccc;
            max-height: 200px;
            overflow-y: auto;
            z-index: 5;
            display: none;
            box-shadow: 0 4px 12px rgba(0, 0, 0, .18);
        }

        .combo-list.open {
            display: block;
        }

        .combo-item {
            padding: 6px 9px;
            font-size: 12px;
            cursor: pointer;
            border-bottom: 1px solid #eee;
        }

        .combo-item:hover {
            background: #f0f5ff;
        }

        .combo-item small {
            color: #888;
        }

        [data-theme="dark"] .modal-box,
        [data-theme="dark"] .combo-list {
            background: var(--bg-container);
            color: var(--text-primary);
        }

        [data-theme="dark"] .modal-body input,
        [data-theme="dark"] .modal-body select,
        [data-theme="dark"] .modal-body textarea,
        [data-theme="dark"] .filtros input,
        [data-theme="dark"] .filtros select {
            background: var(--input-bg);
            color: var(--text-primary);
            border-color: var(--border-color);
        }

        [data-theme="dark"] .modal-body input:disabled,
        [data-theme="dark"] .modal-body select:disabled,
        [data-theme="dark"] .modal-body textarea:disabled {
            background: #1a1f24;
            color: #9aa3ab;
        }

        [data-theme="dark"] .modal-footer,
        [data-theme="dark"] .filtros {
            background: #171c21;
        }

        [data-theme="dark"] .combo-item:hover {
            background: #262c33;
        }

        /* Tabla ajustada al ancho disponible */
        table.cambios {
            table-layout: auto;
            width: 100%;
        }

        table.cambios td,
        table.cambios th {
            height: auto;
            /* anula height:25px de main.css */
            min-width: 0;
        }

        /* Anchos mínimos para que no se aplasten */
        table.cambios td:nth-child(1),
        table.cambios td:nth-child(2) {
            min-width: 70px;
        }

        /* # orden, contrato */
        table.cambios td:nth-child(3) {
            min-width: 130px;
        }

        /* cliente */

        /* Estado como lista vertical */
        .estado-lista {
            display: flex;
            flex-direction: column;
            align-items: flex-start;
            gap: 3px;
        }

        .estado-lista .tag {
            white-space: nowrap;
            /* cada tag en una sola línea */
        }
    </style>
</head>

<body>
    <button class="theme-toggle" data-theme-toggle onclick="toggleTheme()"
        style="position:fixed; top:14px; right:14px; z-index:10;">🌙 Modo oscuro</button>
    <?php
    $totalPend = 0;
    $totalSi = 0;
    foreach ($registros as $r) {
        if ((string) $r['recibio_almacen'] === '1')
            $totalSi++;
        else
            $totalPend++;
    }
    $puedeEditar = !empty($camposEditables);
    ?>
    <div class="container">
        <div class="topbar">
            <h1>📦 Almacén — Cambios de equipo</h1>
            <div class="topbar-right">
                <?php if ($puedeCrear): ?><button class="btn btn-primary" onclick="abrirModal(null)">+ Nuevo
                        registro</button><?php endif; ?>
                <?php if ($registros): ?><button class="btn btn-excel" onclick="exportarExcel()">⬇
                        Excel</button><?php endif; ?>
                <a href="?action=tablero" class="btn-back">← Tablero</a>
            </div>
        </div>

        <form method="GET" action="">
            <input type="hidden" name="action" value="cambios">
            <div class="filtros">
                <div class="f-group"><label>Ejecución desde</label><input type="date" name="fecha_desde"
                        value="<?= htmlspecialchars($filtros['fecha_desde']) ?>"></div>
                <div class="f-group"><label>Ejecución hasta</label><input type="date" name="fecha_hasta"
                        value="<?= htmlspecialchars($filtros['fecha_hasta']) ?>"></div>
                <div class="f-group"><label>Técnico</label>
                    <select name="tecnico_id">
                        <option value="">— Todos —</option>
                        <?php foreach ($tecnicos as $t): ?>
                            <option value="<?= (int) $t['TecnicoId'] ?>" <?= $filtros['tecnico_id'] == $t['TecnicoId'] ? 'selected' : '' ?>><?= htmlspecialchars($t['TecnicoNombre']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="f-group"><label>Líder</label>
                    <select name="lider_id">
                        <option value="">— Todos —</option>
                        <?php foreach ($lideres as $l): ?>
                            <option value="<?= (int) $l['usu_id'] ?>" <?= $filtros['lider_id'] == $l['usu_id'] ? 'selected' : '' ?>><?= htmlspecialchars($l['nombre']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="f-group"><label>Almacén</label>
                    <select name="recibio">
                        <option value="">— Todos —</option>
                        <option value="pendiente" <?= $filtros['recibio'] === 'pendiente' ? 'selected' : '' ?>>Pendiente de
                            recibir</option>
                        <option value="si" <?= $filtros['recibio'] === 'si' ? 'selected' : '' ?>>Recibido</option>
                    </select>
                </div>
                <div class="f-group"><label>Buscar (orden, contrato, serie)</label><input type="text" name="q"
                        value="<?= htmlspecialchars($filtros['q']) ?>"></div>
                <button type="submit" class="btn btn-primary" style="align-self:flex-end;">🔍 Filtrar</button>
                <a href="?action=cambios" class="btn-limpiar">✕ Limpiar</a>
            </div>
        </form>

        <div class="resumen">
            <span><strong><?= count($registros) ?></strong> registro(s)</span>
            <span>Recibidos por almacén: <strong><?= $totalSi ?></strong></span>
            <span>Pendientes: <strong><?= $totalPend ?></strong></span>
        </div>

        <?php if (!$registros): ?>
            <p style="text-align:center;color:#888;padding:40px 0;">📭 Sin registros con los filtros seleccionados.</p>
        <?php else: ?>
            <div class="tabla-wrap">
                <table class="cambios" id="tablaCambios">
                    <thead>
                        <tr>
                            <th># orden</th>
                            <th>Contrato</th>
                            <th>Cliente</th>
                            <th>Anexo</th>
                            <th>Solicitud</th>
                            <th>Ejecución</th>
                            <th>Técnico</th>
                            <th>Serie nuevo</th>
                            <th>Serie retirado</th>
                            <th># orden retiro</th>
                            <th>Reutilizado</th>
                            <th>Estado</th>
                            <th>Líder</th>
                            <th>Observaciones</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php
                        $fmt = fn($d) => $d ? date('d/m/Y', strtotime($d)) : '';
                        $iniciales = function (?string $nombre): string {
                            $out = '';
                            foreach (preg_split('/\s+/', trim((string) $nombre)) as $p) {
                                if ($p !== '')
                                    $out .= mb_strtoupper(mb_substr($p, 0, 1));
                            }
                            return $out;
                        };
                        foreach ($registros as $r): ?>
                            <tr onclick="abrirModal(<?= (int) $r['cambio_id'] ?>)">
                                <td><?= htmlspecialchars($r['num_orden']) ?></td>
                                <td><?= htmlspecialchars($r['contrato']) ?></td>
                                <td><?= htmlspecialchars($r['nombre_cliente'] ?? '') ?></td>
                                <td><?= htmlspecialchars($r['anexo'] ?? '') ?></td>
                                <td><?= $fmt($r['fecha_solicitud']) ?></td>
                                <td><?= $fmt($r['fecha_ejecucion']) ?></td>
                                <td><?= htmlspecialchars($r['tecnico_nombre'] ?? '') ?></td>
                                <td><?= htmlspecialchars($r['serie_nuevo'] ?? '') ?></td>
                                <td><?= htmlspecialchars($r['serie_retirado'] ?? '') ?></td>
                                <td><?= htmlspecialchars($r['num_orden_retiro'] ?? '') ?></td>
                                <td><?= $r['equipo_reutilizado'] ? 'Sí — ' . htmlspecialchars($r['contrato_reutilizado'] ?? '') : 'No' ?>
                                </td>
                                <td>
                                    <div class="estado-lista">
                                        <?php
                                        $partes = [];

                                        // Cajera
                                        if ($r['recibio_cajera'] === null) {
                                            $partes[] = '<span class="tag tag-pend">Cajera: pendiente</span>';
                                        } elseif ((int) $r['recibio_cajera'] === 1) {
                                            $partes[] = '<span class="tag tag-si">Cajera: '
                                                . htmlspecialchars($iniciales($r['cajera_nombre'] ?? ''))
                                                . ' ' . $fmt($r['fecha_entrega_cajera']) . '</span>';
                                        } else {
                                            $partes[] = '<span class="tag tag-no">Cajera: No</span>';
                                        }

                                        // Almacén
                                        if ($r['recibio_almacen'] === null) {
                                            $partes[] = '<span class="tag tag-pend">Almacén: pendiente</span>';
                                        } elseif ((int) $r['recibio_almacen'] === 1) {
                                            $partes[] = '<span class="tag tag-si">Almacén: '
                                                . $fmt($r['fecha_entrega_almacen']) . '</span>';
                                        } else {
                                            $partes[] = '<span class="tag tag-no">Almacén: No</span>';
                                        }

                                        echo implode('', $partes);
                                        ?>
                                    </div>
                                </td>
                                <td><?= htmlspecialchars($r['lider_nombre'] ?? '') ?></td>
                                <td><?= htmlspecialchars($r['observaciones'] ?? '') ?></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </div>

    <!-- ══════════ MODAL ══════════ -->
    <div class="modal-overlay" id="modal">
        <div class="modal-box">
            <div class="modal-header">
                <h3 id="modalTitulo">Registro</h3><button class="modal-close" onclick="cerrarModal()">×</button>
            </div>
            <div class="modal-body">
                <div class="feedback" id="fb"></div>
                <div id="modalMeta"
                    style="font-size:11px;color:#1a4d6d;background:#e8f1f8;padding:6px 10px;margin-bottom:10px;display:none;">
                </div>
                <input type="hidden" id="f_cambio_id">
                <div class="grid2">
                    <div class="seccion" style="margin-top:0;border-top:none;">Mesa de control</div>
                    <div class="full">
                        <label>Fecha de creación (vacío = fecha actual)</label>
                        <input type="datetime-local" id="f_creado_en">
                    </div>
                    <div><label>Número de orden *</label><input type="text" id="f_num_orden" maxlength="50"></div>
                    <div><label>Contrato *</label><input type="text" id="f_contrato" maxlength="50"></div>
                    <div class="full"><label>Nombre del cliente</label><input type="text" id="f_nombre_cliente"
                            maxlength="255"></div>
                    <div class="full"><label>Anexo</label><input type="text" id="f_anexo" maxlength="255"></div>
                    <div><label>Solicitud</label><input type="date" id="f_fecha_solicitud"></div>
                    <div><label>Ejecución</label><input type="date" id="f_fecha_ejecucion"></div>
                    <div class="full"><label>Técnico *</label>
                        <div class="combo">
                            <input type="text" id="f_tecnico_txt" placeholder="Escribe para buscar…" autocomplete="off">
                            <input type="hidden" id="f_tecnico_id">
                            <div class="combo-list" id="comboTec"></div>
                        </div>
                    </div>
                    <div><label>Serie equipo nuevo</label><input type="text" id="f_serie_nuevo" maxlength="100"></div>
                    <div><label>Serie equipo retirado</label><input type="text" id="f_serie_retirado" maxlength="100">
                    </div>
                    <div class="full"><label>Número de orden de retiro</label><input type="text" id="f_num_orden_retiro"
                            maxlength="50"></div>
                    <div><label>¿Equipo reutilizado?</label>
                        <select id="f_equipo_reutilizado" onchange="toggleReutilizado()">
                            <option value="0">No</option>
                            <option value="1">Sí</option>
                        </select>
                    </div>
                    <div id="wrapContratoReut" style="display:none;"><label>Contrato donde se reutiliza</label><input
                            type="text" id="f_contrato_reutilizado" maxlength="50"></div>
                    <div class="full"><label>Líder (Encargado de zona)</label>
                        <select id="f_lider_id">
                            <option value="">— Sin asignar —</option>
                            <?php foreach ($lideres as $l): ?>
                                <option value="<?= (int) $l['usu_id'] ?>"><?= htmlspecialchars($l['nombre']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="full"><label>Observaciones</label><textarea id="f_observaciones" maxlength="255"
                            rows="2"></textarea></div>

                    <div class="seccion">Cajera</div>
                    <div><label>Fecha de entrega</label><input type="date" id="f_fecha_entrega_cajera"></div>
                    <div><label>¿Recibió el equipo?</label>
                        <select id="f_recibio_cajera" onchange="toggleObs()">
                            <option value="">— Pendiente —</option>
                            <option value="1">Sí</option>
                            <option value="0">No</option>
                        </select>
                    </div>
                    <div class="full"><label>Comentario de cajera</label>
                        <textarea id="f_obs_cajera" maxlength="255" rows="2"></textarea>
                        <div class="obs-meta" id="meta_obs_cajera"></div>
                    </div>

                    <div class="seccion">Almacén</div>
                    <div><label>Fecha de entrega</label><input type="date" id="f_fecha_entrega_almacen"></div>
                    <div><label>¿Recibió almacén?</label>
                        <select id="f_recibio_almacen" onchange="toggleObs()">
                            <option value="">— Pendiente —</option>
                            <option value="1">Sí</option>
                            <option value="0">No</option>
                        </select>
                    </div>
                    <div class="full"><label>Comentario de almacén</label>
                        <textarea id="f_obs_almacen" maxlength="255" rows="2"></textarea>
                    </div>
                </div>
            </div>
            <div class="modal-footer">
                <button class="btn btn-secondary" onclick="cerrarModal()">Cerrar</button>
                <button class="btn btn-primary" id="btnGuardar" onclick="guardar()"
                    style="display:none;">Guardar</button>
            </div>
        </div>
    </div>

    <script>
        const BASE_URL = '<?= BASE_URL ?>';
        const REGISTROS = <?= json_encode($registros, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>;
        const TECNICOS = <?= json_encode(array_map(fn($t) => ['id' => (int) $t['TecnicoId'], 'nombre' => $t['TecnicoNombre'], 'zona' => $t['zona_nombre'] ?? ''], $tecnicos), JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>;
        const EDITABLES = <?= json_encode($camposEditables) ?>;      // campos que puede escribir este rol
        const PUEDE_CREAR = <?= $puedeCrear ? 'true' : 'false' ?>;

        // Campo → id del input. tecnico_id usa el hidden; el texto se maneja aparte.
        const CAMPOS = ['num_orden', 'contrato', 'nombre_cliente', 'anexo', 'fecha_solicitud', 'fecha_ejecucion', 'tecnico_id',
            'serie_nuevo', 'serie_retirado', 'num_orden_retiro', 'equipo_reutilizado', 'contrato_reutilizado', 'lider_id',
            'observaciones', 'fecha_entrega_cajera', 'recibio_cajera', 'obs_cajera',
            'fecha_entrega_almacen', 'recibio_almacen', 'obs_almacen', 'creado_en'];
        const el = id => document.getElementById(id);

        function toggleObs() {
            // Cajera: editable si el rol puede escribirlo (sin depender de "Recibió")
            el('f_obs_cajera').disabled = !EDITABLES.includes('obs_cajera');
            // Almacén: sigue requiriendo "Sí"
            el('f_obs_almacen').disabled = !(EDITABLES.includes('obs_almacen') && el('f_recibio_almacen').value === '1');
        }

        function abrirModal(id) {
            const r = id ? REGISTROS.find(x => +x.cambio_id === id) : null;
            if (!r && !PUEDE_CREAR) return;
            el('fb').className = 'feedback'; el('fb').textContent = '';
            el('f_cambio_id').value = r ? r.cambio_id : '';
            CAMPOS.forEach(c => {
                const v = r ? r[c] : (c === 'equipo_reutilizado' ? 0 : '');
                el('f_' + c).value = (v === null || v === undefined) ? '' : v;
            });
            const tec = r && TECNICOS.find(t => t.id === +r.tecnico_id);
            el('f_tecnico_txt').value = tec ? tec.nombre : '';
            toggleReutilizado();

            // Habilitar sólo lo que el rol puede escribir
            CAMPOS.forEach(c => { el('f_' + c).disabled = !EDITABLES.includes(c); });
            el('f_creado_en').value = r && r.creado_en ? r.creado_en.slice(0, 16).replace(' ', 'T') : '';
            el('f_tecnico_txt').disabled = !EDITABLES.includes('tecnico_id');
            toggleObs();

            const puedeGuardar = EDITABLES.length > 0 && (r || PUEDE_CREAR);
            el('btnGuardar').style.display = puedeGuardar ? 'inline-block' : 'none';
            el('modalTitulo').textContent = r ? `Orden ${r.num_orden}` : 'Nuevo registro';
            const meta = el('modalMeta');
            if (r) {
                const f = r.creado_en ? r.creado_en.replace(/(\d{4})-(\d{2})-(\d{2}) (\d{2}:\d{2}).*/, '$3/$2/$1 $4') : '';
                meta.textContent = `Registrado por: ${r.creador_nombre || '—'}${f ? ' el ' + f : ''}`;
                meta.style.display = 'block';
            } else {
                meta.style.display = 'none';
            }
            const mo = el('meta_obs_cajera');
            if (r && r.obs_cajera && r.obs_cajera_en) {
                const f = r.obs_cajera_en.replace(/(\d{4})-(\d{2})-(\d{2}) (\d{2}:\d{2}).*/, '$3/$2/$1 $4');
                mo.textContent = `Comentado por ${r.obs_cajera_nombre || '—'} el ${f}`;
            } else {
                mo.textContent = '';
            }
            el('modal').classList.add('open');
        }
        function cerrarModal() { el('modal').classList.remove('open'); el('comboTec').classList.remove('open'); }
        el('modal').addEventListener('click', e => { if (e.target === el('modal')) cerrarModal(); });

        function toggleReutilizado() {
            el('wrapContratoReut').style.display = el('f_equipo_reutilizado').value === '1' ? 'block' : 'none';
        }

        /* ── Combo de técnicos con buscador ── */
        function renderCombo(q) {
            q = (q || '').toLowerCase();
            const lista = TECNICOS.filter(t => t.nombre.toLowerCase().includes(q)).slice(0, 50);
            const box = el('comboTec');
            box.innerHTML = lista.length
                ? lista.map(t => `<div class="combo-item" data-id="${t.id}">${esc(t.nombre)} <small>${esc(t.zona)}</small></div>`).join('')
                : '<div class="combo-item" style="color:#888;cursor:default;">Sin resultados</div>';
            box.classList.add('open');
        }
        el('f_tecnico_txt').addEventListener('focus', e => renderCombo(''));
        el('f_tecnico_txt').addEventListener('input', e => { el('f_tecnico_id').value = ''; renderCombo(e.target.value); });
        el('comboTec').addEventListener('mousedown', e => {
            const it = e.target.closest('.combo-item[data-id]');
            if (!it) return;
            const t = TECNICOS.find(x => x.id === +it.dataset.id);
            el('f_tecnico_id').value = t.id; el('f_tecnico_txt').value = t.nombre;
            el('comboTec').classList.remove('open');
        });
        document.addEventListener('click', e => { if (!e.target.closest('.combo')) el('comboTec').classList.remove('open'); });

        /* ── Guardar ── */
        async function guardar() {
            const id = el('f_cambio_id').value;
            const payload = {};
            EDITABLES.forEach(c => { payload[c] = el('f_' + c).value; });
            if (id) payload.cambio_id = parseInt(id);

            const fb = el('fb');
            if (EDITABLES.includes('tecnico_id') && !payload.tecnico_id) {
                fb.textContent = 'Selecciona un técnico de la lista.'; fb.className = 'feedback error'; return;
            }
            const res = await fetch(`${BASE_URL}?action=${id ? 'cambio.update' : 'cambio.store'}`, {
                method: 'POST', headers: { 'Content-Type': 'application/json' }, body: JSON.stringify(payload),
            });
            const json = await res.json();
            if (json.success) {
                fb.textContent = '✓ Guardado.'; fb.className = 'feedback success';
                setTimeout(() => location.reload(), 600);
            } else {
                fb.textContent = json.message || 'Error al guardar.'; fb.className = 'feedback error';
            }
        }

        function esc(s) { return String(s ?? '').replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;').replace(/"/g, '&quot;'); }

        function exportarExcel() {
            const t = el('tablaCambios');
            const ws = XLSX.utils.table_to_sheet(t);
            const wb = XLSX.utils.book_new();
            XLSX.utils.book_append_sheet(wb, ws, 'Cambios de equipo');
            const d = new Date();
            XLSX.writeFile(wb, `cambios_equipo_${d.getFullYear()}${String(d.getMonth() + 1).padStart(2, '0')}${String(d.getDate()).padStart(2, '0')}.xlsx`);
        }
    </script>
</body>

</html>