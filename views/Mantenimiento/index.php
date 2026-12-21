<?php
/**
 * views/Mantenimiento/index.php — Hoja de datos del módulo Mantenimiento.
 *
 * Variables que recibe de MttoController::index():
 *   $registros  filas de vw_mtto_resumen        $tecnicos   todos los técnicos (con status)
 *   $creadores  agentes de Mesa que han creado   $faltantes  herramientas que técnicos NO tienen (aviso)
 *   $materiales catálogo activo                  $permisos   banderas del rol
 *   $filtros    filtros GET                      $usuario    sesión
 */
$fmtF = fn($d) => $d ? date('d/m/Y', strtotime($d)) : '';
$fmtFH = fn($d) => $d ? date('d/m/Y H:i', strtotime($d)) : '';
$num = fn($v) => $v === null || $v === '' ? '' : rtrim(rtrim(number_format((float) $v, 2, '.', ','), '0'), '.');
$e = fn($s) => htmlspecialchars((string) $s, ENT_QUOTES, 'UTF-8');
$jsonFlags = JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT;

$tecMap = [];
foreach ($tecnicos as $t) {
    $tecMap[(int) $t['TecnicoId']] = $t['TecnicoNombre'];
}
$matMap = [];
foreach ($materiales as $m) {
    $matMap[(int) $m['material_id']] = $m['concepto'];
}
$horMap = [];
foreach (($horarios ?? []) as $h) {
    $horMap[(int) $h['horario_id']] = $h['hora'];
}
/** Días de un mantenimiento en HTML: una línea por día, con sus horas si no es día completo */
$fmtDias = function (array $r) use ($fmtF, $e, $horMap): string {
    $dias = $r['dias'] ?? [['fecha' => $r['fecha_solicitud'], 'horas' => null]];
    $out = [];
    foreach ($dias as $d) {
        $linea = $fmtF($d['fecha']);
        if (!empty($d['horas'])) {
            $hs = array_map(fn($id) => $horMap[(int) $id] ?? ('#' . (int) $id), $d['horas']);
            $linea .= ' <small class="muted" title="Horarios bloqueados">(' . $e(implode(', ', $hs)) . ')</small>';
        }
        $out[] = '<div style="white-space:nowrap;">' . $linea . '</div>';
    }
    return implode('', $out);
};
$unidades = ['m' => 'Metro', 'pza' => 'Pieza', 'juego' => 'Juego', 'rollo' => 'Rollo', 'litro' => 'Litro', 'paquete' => 'Paquete'];

/** "1,5,7" → <span title="Nombre">1</span>, <span …>5</span> … */
$idsTip = function (?string $csv, array $map) use ($e): string {
    $out = [];
    foreach (array_filter(explode(',', (string) $csv), 'strlen') as $id) {
        $out[] = '<span class="idtip" title="' . $e($map[(int) $id] ?? ('ID ' . $id)) . '">' . (int) $id . '</span>';
    }
    return $out ? implode(', ', $out) : '<span class="muted">—</span>';
};

// Aviso de herramientas faltantes agrupado por técnico
$faltPorTec = [];
foreach ($faltantes as $f) {
    $faltPorTec[$f['tecnico_nombre']][] = $f['herramienta_nombre'];
}

$totEntregaPend = $totDevPend = $totRevisar = 0;
foreach ($registros as $r) {
    if ($r['entregado'] === null)
        $totEntregaPend++;
    if ($r['devolucion'] === null)
        $totDevPend++;
    if ($r['herramientas'] !== 'Todo OK')
        $totRevisar++;
}
$esTecnico = !empty($permisos['es_tecnico']);
$gestionar = !empty($permisos['gestionar']);
?>
<!DOCTYPE html>
<html lang="es">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="icon" type="image/png" href="../../assets/favicon.ico">
    <title>Mantenimiento</title>
    <link rel="stylesheet" href="<?= BASE_URL ?>public/main.css">
    <script src="<?= BASE_URL ?>public/theme.js"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/xlsx/0.18.5/xlsx.full.min.js"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/jspdf/2.5.1/jspdf.umd.min.js"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/jspdf-autotable/3.5.31/jspdf.plugin.autotable.min.js"></script>
    <style>
        /* Colores estructurales con variables de main.css (modo claro/oscuro); los de estado son fijos */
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
            text-align: left;
        }

        .topbar-right {
            display: flex;
            align-items: center;
            gap: 8px;
            flex-wrap: wrap;
        }

        .btn {
            padding: 7px 14px;
            border: none;
            cursor: pointer;
            font-size: 12px;
        }

        .btn:disabled {
            opacity: .5;
            cursor: not-allowed;
        }

        .btn-primary {
            background: #1a4d6d;
            color: #fff;
        }

        .btn-primary:hover:not(:disabled) {
            background: #245f85;
        }

        .btn-secondary {
            background: #ccc;
            color: #333;
        }

        .btn-danger {
            background: #c0392b;
            color: #fff;
        }

        .btn-excel {
            background: #1e7145;
            color: #fff;
        }

        .btn-pdf {
            background: #b03a2e;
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

        .btn-sm {
            padding: 3px 9px;
            font-size: 11px;
        }

        .filtros {
            background: var(--table-stripe);
            border: 1px solid var(--border-color);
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
            color: var(--text-secondary);
            margin-bottom: 3px;
            font-weight: bold;
        }

        .filtros select,
        .filtros input {
            padding: 6px 8px;
            border: 1px solid var(--border-color);
            font-size: 12px;
            min-width: 140px;
        }

        .f-group {
            display: flex;
            flex-direction: column;
        }

        .resumen {
            font-size: 12px;
            color: var(--text-secondary);
            margin-bottom: 10px;
            display: flex;
            gap: 16px;
            flex-wrap: wrap;
        }

        .resumen strong {
            color: var(--link-color);
        }

        .aviso-herr {
            background: #fff3cd;
            color: #664d03;
            border-left: 4px solid #e0a800;
            padding: 8px 12px;
            margin-bottom: 12px;
            font-size: 12px;
        }

        .aviso-herr ul {
            margin: 4px 0 0 18px;
            padding: 0;
        }

        .tabla-wrap {
            overflow-x: auto;
        }

        table.mtto {
            border-collapse: collapse;
            width: 100%;
            table-layout: auto;
            margin-bottom: 20px;
        }

        table.mtto th {
            background: #1a4d6d;
            color: #fff;
            padding: 7px 10px;
            text-align: left;
            font-size: 12px;
            height: auto;
        }

        table.mtto td {
            border: 1px solid var(--table-border);
            padding: 6px 9px;
            font-size: 12px;
            text-align: left;
            vertical-align: top;
            height: auto;
            overflow-wrap: anywhere;
        }

        table.mtto tbody tr:nth-child(even) {
            background: var(--table-stripe);
        }

        table.mtto tbody tr {
            cursor: pointer;
        }

        table.mtto tbody tr:hover td {
            background: rgba(91, 163, 208, .15);
        }

        .idtip {
            cursor: help;
            border-bottom: 1px dotted var(--text-secondary);
        }

        td.celda-herr {
            cursor: pointer;
        }

        td.celda-herr:hover .tag {
            outline: 2px solid #1a4d6d;
            outline-offset: 1px;
        }

        .muted {
            color: var(--text-secondary);
        }

        .warn-badge {
            background: #e0a800;
            color: #111;
            border-radius: 9px;
            padding: 0 6px;
            font-size: 10px;
            margin-left: 4px;
            cursor: help;
        }

        .tag {
            display: inline-block;
            padding: 1px 8px;
            border-radius: 10px;
            font-size: 11px;
            white-space: nowrap;
        }

        .tag-ok {
            background: #d4edda;
            color: #155724;
        }

        .tag-bad {
            background: #f8d7da;
            color: #721c24;
        }

        .tag-pend {
            background: #fff3cd;
            color: #664d03;
        }

        .tag-info {
            background: #cfe2ff;
            color: #084298;
        }

        .tag-na {
            background: #e2e3e5;
            color: #41464b;
        }

        [data-theme="dark"] .tag-ok {
            background: #17331f;
            color: #9be6ac;
        }

        [data-theme="dark"] .tag-bad {
            background: #3a1414;
            color: #f5a3a3;
        }

        [data-theme="dark"] .tag-pend,
        [data-theme="dark"] .aviso-herr {
            background: #3d3412;
            color: #ffe08a;
        }

        [data-theme="dark"] .tag-info {
            background: #12303f;
            color: #9ccbea;
        }

        [data-theme="dark"] .tag-na {
            background: #2b3036;
            color: #b8bfc6;
        }

        /* Modales */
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
            background: var(--bg-container);
            color: var(--text-primary);
            width: 560px;
            max-width: 96vw;
            max-height: 92vh;
            overflow-y: auto;
            box-shadow: 0 8px 32px rgba(0, 0, 0, .3);
        }

        .modal-box.wide {
            width: 1000px;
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
            z-index: 3;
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
            background: var(--table-stripe);
            display: flex;
            justify-content: flex-end;
            gap: 8px;
            flex-wrap: wrap;
            position: sticky;
            bottom: 0;
            z-index: 3;
        }

        .modal-footer .spacer {
            margin-right: auto;
            display: flex;
            gap: 8px;
        }

        .modal-body label {
            display: block;
            font-size: 11px;
            color: var(--text-secondary);
            margin: 8px 0 3px;
        }

        .modal-body input[type=text],
        .modal-body input[type=date],
        .modal-body select {
            width: 100%;
            box-sizing: border-box;
            padding: 7px 9px;
            border: 1px solid var(--border-color);
            font-size: 12px;
            font-family: Arial, sans-serif;
        }

        .modal-body input:disabled,
        .modal-body select:disabled {
            background: var(--table-stripe);
            color: var(--text-secondary);
        }

        .meta {
            font-size: 11px;
            color: var(--link-color);
            background: rgba(91, 163, 208, .14);
            padding: 6px 10px;
            margin-bottom: 10px;
            line-height: 1.6;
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

        [data-theme="dark"] .feedback.success {
            background: #17331f;
            color: #9be6ac;
        }

        [data-theme="dark"] .feedback.error {
            background: #3a1414;
            color: #f5a3a3;
        }

        /* Combo con buscador y chips */
        .combo {
            position: relative;
        }

        .combo-list {
            position: absolute;
            left: 0;
            right: 0;
            top: 100%;
            background: var(--bg-container);
            border: 1px solid var(--border-color);
            max-height: 220px;
            overflow-y: auto;
            z-index: 6;
            display: none;
            box-shadow: 0 4px 12px rgba(0, 0, 0, .25);
        }

        .combo-list.open {
            display: block;
        }

        .combo-item {
            padding: 6px 9px;
            font-size: 12px;
            cursor: pointer;
            border-bottom: 1px solid var(--table-border);
            text-align: left;
        }

        .combo-item:hover {
            background: rgba(91, 163, 208, .18);
        }

        .combo-item small {
            color: var(--text-secondary);
        }

        .chips {
            display: flex;
            flex-wrap: wrap;
            gap: 5px;
            margin-top: 6px;
        }

        .chip {
            background: #cfe2ff;
            color: #084298;
            border-radius: 10px;
            padding: 2px 4px 2px 9px;
            font-size: 11px;
            display: inline-flex;
            align-items: center;
            gap: 4px;
        }

        .chip button {
            border: none;
            background: none;
            cursor: pointer;
            color: inherit;
            font-size: 13px;
            line-height: 1;
            padding: 0 3px;
        }

        [data-theme="dark"] .chip {
            background: #12303f;
            color: #9ccbea;
        }

        /* Formato / herramientas */
        .fmt-add {
            display: flex;
            gap: 8px;
            align-items: flex-start;
            margin-bottom: 12px;
        }

        .fmt-add .combo {
            flex: 1;
        }

        table.fmt {
            border-collapse: collapse;
            width: 100%;
            margin-bottom: 8px;
        }

        table.fmt th {
            background: #1a4d6d;
            color: #fff;
            padding: 6px 8px;
            font-size: 11px;
            text-align: left;
            height: auto;
        }

        table.fmt td {
            border: 1px solid var(--table-border);
            padding: 5px 8px;
            font-size: 12px;
            text-align: left;
            vertical-align: middle;
            height: auto;
        }

        table.fmt td.c,
        table.fmt th.c {
            text-align: center;
        }

        table.fmt input[type=text],
        table.fmt input[type=date] {
            width: 100%;
            box-sizing: border-box;
            min-width: 80px;
            padding: 5px 6px;
            border: 1px solid var(--border-color);
            font-size: 12px;
        }

        table.fmt input.qty {
            text-align: right;
        }

        table.fmt input:disabled {
            background: var(--table-stripe);
            color: var(--text-secondary);
            border-color: transparent;
        }

        table.fmt tr.sep td {
            background: var(--table-stripe);
            font-weight: bold;
            color: var(--link-color);
        }

        /* Editor de días del mantenimiento */
        #modalMtto .modal-box {
            width: 680px;
        }

        .dia-row {
            border: 1px solid var(--border-color);
            padding: 8px 10px;
            margin-bottom: 8px;
            background: var(--table-stripe);
        }

        .dia-head {
            display: flex;
            align-items: center;
            gap: 10px;
            flex-wrap: wrap;
        }

        .dia-head input[type=date] {
            width: 160px;
        }

        .dia-horas {
            display: flex;
            flex-wrap: wrap;
            gap: 4px 12px;
            margin-top: 8px;
        }

        .dia-horas.off {
            opacity: .45;
        }

        .modal-body label.hchk {
            display: inline-flex;
            align-items: center;
            gap: 4px;
            font-size: 12px;
            margin: 0;
            color: var(--text-primary);
            cursor: pointer;
        }

        .hint {
            font-size: 11px;
            color: var(--text-secondary);
            margin: 6px 0;
        }

        .vacio {
            text-align: center;
            color: var(--text-secondary);
            padding: 26px 0;
        }

        details.catalogo {
            margin-top: 18px;
        }

        details.catalogo summary {
            cursor: pointer;
            font-weight: bold;
            color: var(--link-color);
            margin-bottom: 10px;
        }

        .cat-grid {
            display: grid;
            grid-template-columns: 3fr 2fr;
            gap: 20px;
            align-items: start;
        }

        @media (max-width: 900px) {
            .cat-grid {
                grid-template-columns: 1fr;
            }
        }

        .cat-grid table {
            margin-bottom: 0;
        }

        .cat-grid caption {
            background: #1a4d6d;
            color: #fff;
            padding: 6px;
            font-weight: bold;
        }

        .cmt {
            border-left: 3px solid #1a4d6d;
            background: var(--table-stripe);
            padding: 6px 10px;
            margin-bottom: 6px;
            font-size: 12px;
        }

        .cmt-h {
            font-size: 11px;
            margin-bottom: 2px;
        }

        .cmt-t {
            white-space: pre-wrap;
            overflow-wrap: anywhere;
        }

        #cmt_txt {
            width: 100%;
            box-sizing: border-box;
            padding: 7px 9px;
            border: 1px solid var(--border-color);
            font-size: 12px;
            font-family: Arial, sans-serif;
            min-height: 54px;
            resize: vertical;
        }
    </style>
</head>

<body>
    <button class="theme-toggle" data-theme-toggle onclick="toggleTheme()"
        style="position:fixed; top:14px; right:14px; z-index:10;">🌙 Modo oscuro</button>

    <div class="container">
        <div class="topbar">
            <h1>🛠️ Mantenimiento</h1>
            <div class="topbar-right">
                <?php if ($gestionar): ?>
                    <button class="btn btn-primary" onclick="abrirMtto(null)">+ Nuevo Mantenimiento</button>
                <?php endif; ?>
                <?php if (!empty($permisos['catalogo'])): ?>
                    <button class="btn btn-primary" onclick="abrirCatalogo()">+ Agregar al catálogo</button>
                <?php endif; ?>
                <?php if (!empty($permisos['ver_herramientas'])): ?>
                    <button class="btn btn-primary" onclick="abrirHerramientas()">Estado de las Herramientas</button>
                <?php endif; ?>
                <?php if ($registros): ?>
                    <button class="btn btn-excel" onclick="exportarExcelPrincipal()">⬇ Excel</button>
                    <button class="btn btn-pdf" onclick="exportarPdfPrincipal()">⬇ PDF</button>
                <?php endif; ?>
                <?php $modo = 'select';
                require BASE_PATH . '/views/partials/cambiar_rol.php'; ?>
                <?php $modo = 'select';
                require BASE_PATH . '/views/partials/cambiar_rol.php'; ?>
                <?php if ($esTecnico): ?>
                    <a href="?action=logout" class="btn-back">Cerrar sesión</a>
                <?php else: ?>
                    <a href="?action=tablero" class="btn-back">← Tablero</a>
                <?php endif; ?>
            </div>
        </div>

        <form method="GET" action="">
            <input type="hidden" name="action" value="mantenimiento">
            <div class="filtros">
                <div class="f-group"><label>Solicitud desde</label><input type="date" name="fecha_desde"
                        value="<?= $e($filtros['fecha_desde']) ?>"></div>
                <div class="f-group"><label>Solicitud hasta</label><input type="date" name="fecha_hasta"
                        value="<?= $e($filtros['fecha_hasta']) ?>"></div>
                <?php if (!$esTecnico): ?>
                    <div class="f-group"><label>Técnico (responsable o asistente)</label>
                        <select name="tecnico_id">
                            <option value="">— Todos —</option>
                            <?php foreach ($tecnicos as $t): ?>
                                <option value="<?= (int) $t['TecnicoId'] ?>" <?= (string) $filtros['tecnico_id'] === (string) $t['TecnicoId'] ? 'selected' : '' ?>>
                                    <?= $e($t['TecnicoNombre']) ?>         <?= (int) $t['status'] === 1 ? '' : ' (inactivo)' ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="f-group"><label>Creó (Mesa de control)</label>
                        <select name="creado_por">
                            <option value="">— Todos —</option>
                            <?php foreach ($creadores as $c): ?>
                                <option value="<?= (int) $c['usu_id'] ?>" <?= (string) $filtros['creado_por'] === (string) $c['usu_id'] ? 'selected' : '' ?>><?= $e($c['nombre']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                <?php endif; ?>
                <div class="f-group"><label>Buscar ticket</label><input type="text" name="q"
                        value="<?= $e($filtros['q']) ?>"></div>
                <button type="submit" class="btn btn-primary" style="align-self:flex-end;">🔍 Filtrar</button>
                <a href="?action=mantenimiento" class="btn-limpiar">✕ Limpiar</a>
            </div>
        </form>

        <?php if ($faltPorTec): ?>
            <div class="aviso-herr" id="avisoHerr">
                <strong>⚠ Herramientas faltantes reportadas por técnicos</strong>
                <ul>
                    <?php foreach ($faltPorTec as $nombre => $herrs): ?>
                        <li>El técnico <strong><?= $e($nombre) ?></strong> no cuenta con
                            <strong><?= $e(implode(', ', $herrs)) ?></strong>.
                        </li>
                    <?php endforeach; ?>
                </ul>
            </div>
        <?php endif; ?>

        <div class="resumen">
            <span><strong><?= count($registros) ?></strong> mantenimiento(s)</span>
            <span>Entrega pendiente: <strong><?= $totEntregaPend ?></strong></span>
            <span>Devolución pendiente: <strong><?= $totDevPend ?></strong></span>
            <span>Herramientas por revisar: <strong><?= $totRevisar ?></strong></span>
        </div>

        <?php if (!$registros): ?>
            <p class="vacio">📭 Sin mantenimientos con los filtros seleccionados.</p>
        <?php else: ?>
            <div class="tabla-wrap">
                <table class="mtto" id="tablaMtto">
                    <thead>
                        <tr>
                            <th>Número de ticket</th>
                            <th>GPON</th>
                            <th title="Potencia promedio antes del mantenimiento">Pot Prom Ant</th>
                            <th title="Potencia promedio después del mantenimiento">Pot Prom Desp</th>
                            <th>Responsable</th>
                            <th>Asistentes</th>
                            <th>Materiales</th>
                            <th>Consumibles</th>
                            <th>Herramientas<?php if ($faltPorTec): ?><span class="warn-badge"
                                        title="<?= $e(count($faltPorTec) . ' técnico(s) reportan herramientas faltantes (ver aviso arriba)') ?>">⚠
                                        <?= count($faltPorTec) ?></span><?php endif; ?></th>
                            <th title="Días del mantenimiento (y horarios bloqueados)">Solicitud</th>
                            <th>Entregado</th>
                            <th>Devolución</th>
                            <?php if ($gestionar): ?>
                                <th></th><?php endif; ?>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($registros as $r): ?>
                            <tr onclick="abrirFormato(<?= (int) $r['mantenimiento_id'] ?>)">
                                <td><strong><?= $e($r['num_ticket']) ?></strong></td>
                                <?php foreach (['gpon', 'pot_prom_ant', 'pot_prom_desp'] as $campo): ?>
                                    <td><?= ($r[$campo] ?? '') !== '' ? $e($r[$campo]) : '<span class="muted">—</span>' ?></td>
                                <?php endforeach; ?>
                                <td><?= $idsTip((string) $r['responsable_id'], $tecMap) ?></td>
                                <td><?= $idsTip($r['asistentes_ids'], $tecMap) ?></td>
                                <td><?= $idsTip($r['materiales_ids'], $matMap) ?></td>
                                <td><?= $idsTip($r['consumibles_ids'], $matMap) ?></td>
                                <?php
                                // Clic en la celda → estado de herramientas del técnico RESPONSABLE tal como estaba en ESTE mantenimiento (historial).
                                // El técnico solo ve las suyas, así que solo se activa en las filas donde él es el responsable.
                                $puedeVerHerr = !empty($permisos['ver_herramientas'])
                                    && (!$esTecnico || (int) $r['responsable_id'] === (int) ($miTecnicoId ?? 0));
                                ?>
                                <td<?= $puedeVerHerr ? ' class="celda-herr" title="' . $e('Herramientas de ' . $r['responsable_nombre'] . ' en este mantenimiento') . '" onclick="event.stopPropagation(); abrirHerramientas(' . (int) $r['responsable_id'] . ', ' . (int) $r['mantenimiento_id'] . ')"' : '' ?>><?php if ($r['herramientas'] === 'Todo OK'): ?><span class="tag tag-ok">Todo
                                            OK</span><?php else: ?><span class="tag tag-bad">Revisar</span><?php endif; ?></td>
                                    <td><?= $fmtDias($r) ?></td>
                                    <td>
                                        <?php
                                        $ent = ['todo' => ['Todo', 'tag-ok'], 'falto' => ['Faltó', 'tag-bad'], 'excedente' => ['Excedente', 'tag-info']][$r['entregado']] ?? ['Pendiente', 'tag-pend'];
                                        ?>
                                        <span class="tag <?= $ent[1] ?>"><?= $ent[0] ?></span>
                                    </td>
                                    <td>
                                        <?php if ($r['devolucion'] === 'si'): ?>
                                            <span class="tag tag-ok">Sí</span> <small><?= $fmtFH($r['fecha_devolucion']) ?></small>
                                        <?php elseif ($r['devolucion'] === 'na'): ?>
                                            <span class="tag tag-na">N/A</span>
                                        <?php else: ?>
                                            <span class="tag tag-pend">Pendiente</span>
                                        <?php endif; ?>
                                    </td>
                                    <?php if ($gestionar): ?>
                                        <td style="white-space:nowrap;">
                                            <button class="btn btn-secondary btn-sm"
                                                onclick="event.stopPropagation(); abrirMtto(<?= (int) $r['mantenimiento_id'] ?>)">✎
                                                Editar</button>
                                        </td>
                                    <?php endif; ?>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>

        <!-- Catálogo de referencia (Item = ID que se muestra en la tabla) -->
        <details class="catalogo">
            <summary>📋 Catálogo de materiales, consumibles y herramientas</summary>
            <?php
            $mats = array_filter($materiales, fn($m) => ($m['tipo'] ?? '') === 'material');
            $cons = array_filter($materiales, fn($m) => ($m['tipo'] ?? '') === 'consumible');
            $fmtCantRef = function (array $m) use ($num): string {
                if (!empty($m['cant_estandar'])) {
                    return 'Est. ' . $num($m['cant_estandar']) . ($m['unidad'] === 'm' ? ' m' : '');
                }
                if ($m['cant_min'] === null && $m['cant_max'] === null) {
                    return '—';
                }
                $min = $m['cant_min'] !== null ? $num($m['cant_min']) : null;
                $max = $m['cant_max'] !== null ? $num($m['cant_max']) : null;
                if ($min !== null && $max !== null && $min !== $max) {
                    $rango = "{$min} - {$max}";
                } else {
                    $rango = $min ?? $max;
                }
                return $m['unidad'] === 'm' ? "{$rango} m" : $rango;
            };
            ?>
            <div class="cat-grid">
                <table class="fmt">
                    <caption>Materiales aproximados por 1 KM de fibra óptica aérea</caption>
                    <thead>
                        <tr>
                            <th class="c">Item</th>
                            <th>Concepto</th>
                            <th>Unidad</th>
                            <th class="c">Cantidad aproximada por KM</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (!$mats): ?>
                            <tr>
                                <td colspan="4" class="vacio">Sin materiales registrados.</td>
                            </tr>
                        <?php else: ?>
                            <?php foreach ($mats as $m): ?>
                                <tr>
                                    <td class="c"><?= (int) $m['material_id'] ?></td>
                                    <td><?= $e($m['concepto']) ?></td>
                                    <td><?= $e($unidades[$m['unidad']] ?? $m['unidad']) ?></td>
                                    <td class="c"><?= $e($fmtCantRef($m)) ?></td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>

                <table class="fmt">
                    <caption>Consumibles recomendados por 1 KM</caption>
                    <thead>
                        <tr>
                            <th class="c">Item</th>
                            <th>Concepto</th>
                            <th>Unidad</th>
                            <th class="c">Cantidad aproximada</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (!$cons): ?>
                            <tr>
                                <td colspan="4" class="vacio">Sin consumibles registrados.</td>
                            </tr>
                        <?php else: ?>
                            <?php foreach ($cons as $m): ?>
                                <tr>
                                    <td class="c"><?= (int) $m['material_id'] ?></td>
                                    <td><?= $e($m['concepto']) ?></td>
                                    <td><?= $e($unidades[$m['unidad']] ?? $m['unidad']) ?></td>
                                    <td class="c"><?= $e($fmtCantRef($m)) ?></td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>

                <table class="fmt">
                    <caption>Herramientas</caption>
                    <thead>
                        <tr>
                            <th>Herramienta</th>
                            <th>Condición</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (!$catHerramientas): ?>
                            <tr>
                                <td colspan="2" class="vacio">Sin herramientas registradas.</td>
                            </tr>
                        <?php else: ?>
                            <?php foreach ($catHerramientas as $h): ?>
                                <tr>
                                    <td><?= $e($h['nombre']) ?></td>
                                    <td><?= $e($h['condicion_guia'] ?? '') ?></td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </details>
    </div>

    <?php if ($gestionar): ?>
        <!-- ══════════ MODAL: crear / editar mantenimiento (Mesa) ══════════ -->
        <div class="modal-overlay" id="modalMtto">
            <div class="modal-box">
                <div class="modal-header">
                    <h3 id="mttoTitulo">Nuevo mantenimiento</h3><button class="modal-close"
                        onclick="cerrar('modalMtto')">×</button>
                </div>
                <div class="modal-body">
                    <div class="feedback" id="fbMtto"></div>
                    <input type="hidden" id="m_id">
                    <label>Número de ticket *</label>
                    <input type="text" id="m_ticket" maxlength="50" autocomplete="off">
                    <label>GPON</label>
                    <input type="text" id="m_gpon" maxlength="50" autocomplete="off">
                    <label>Potencia promedio antes (Pot Prom Ant)</label>
                    <input type="text" id="m_pot_ant" maxlength="50" autocomplete="off">
                    <label>Potencia promedio después (Pot Prom Desp)</label>
                    <input type="text" id="m_pot_desp" maxlength="50" autocomplete="off">
                    <label>Días del mantenimiento y horarios a bloquear *</label>
                    <div id="diasLista"></div>
                    <button type="button" class="btn btn-secondary btn-sm" id="btnAddDia" onclick="agregarDia()">＋ Agregar
                        día</button>
                    <label>Técnico responsable *</label>
                    <div class="combo">
                        <input type="text" id="m_resp_txt" placeholder="Escribe para buscar…" autocomplete="off">
                        <input type="hidden" id="m_resp_id">
                        <div class="combo-list" id="comboResp"></div>
                    </div>
                    <label>Asistentes</label>
                    <div class="combo">
                        <input type="text" id="m_asist_txt" placeholder="Escribe para buscar y añadir…" autocomplete="off">
                        <div class="combo-list" id="comboAsist"></div>
                    </div>
                    <div class="chips" id="chipsAsist"></div>
                    <p class="hint">Responsable y asistentes quedan bloqueados en el tablero en esas fechas y horarios
                        (etiqueta «Mtto»). «Todo el día» bloquea todos los horarios de esa fecha.</p>
                </div>
                <div class="modal-footer">
                    <div class="spacer"><button class="btn btn-danger" id="btnEliminarMtto" onclick="eliminarMtto()"
                            style="display:none;">Eliminar</button></div>
                    <button class="btn btn-secondary" onclick="cerrar('modalMtto')">Cerrar</button>
                    <button class="btn btn-primary" id="btnGuardarMtto" onclick="guardarMtto(false)">Guardar</button>
                </div>
            </div>
        </div>
    <?php endif; ?>

    <?php if (!empty($permisos['catalogo'])): ?>
        <!-- ══════════ MODAL: agregar al catálogo ══════════ -->
        <div class="modal-overlay" id="modalCat">
            <div class="modal-box">
                <div class="modal-header">
                    <h3>Agregar al catálogo</h3><button class="modal-close" onclick="cerrar('modalCat')">×</button>
                </div>
                <div class="modal-body">
                    <div class="feedback" id="fbCat"></div>
                    <label>¿Qué vas a agregar? *</label>
                    <select id="c_tipo" onchange="tipoCatalogo()">
                        <option value="material">Material</option>
                        <option value="consumible">Consumible</option>
                        <option value="herramienta">Herramienta</option>
                    </select>
                    <label>Nombre *</label>
                    <input type="text" id="c_nombre" autocomplete="off">
                    <div id="c_mat">
                        <label>Unidad *</label>
                        <select id="c_unidad">
                            <?php foreach ($unidades as $k => $u): ?>
                                <option value="<?= $e($k) ?>" <?= $k === 'pza' ? 'selected' : '' ?>><?= $e($u) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div id="c_herr" style="display:none;">
                        <label>Condición (texto de ayuda, opcional)</label>
                        <input type="text" id="c_guia" maxlength="255">
                        <label><input type="checkbox" id="c_oblig"> Indispensable (exige estado y fecha de
                            mantenimiento)</label>
                        <p class="hint">Si es indispensable, los técnicos aparecerán en «Revisar» hasta que la capturen.</p>
                    </div>
                </div>
                <div class="modal-footer">
                    <button class="btn btn-secondary" onclick="cerrar('modalCat')">Cerrar</button>
                    <button class="btn btn-primary" id="btnGCat" onclick="guardarCatalogo()">Agregar</button>
                </div>
            </div>
        </div>
    <?php endif; ?>

    <!-- ══════════ MODAL: formato para control de salida de almacén ══════════ -->
    <div class="modal-overlay" id="modalFmt">
        <div class="modal-box wide">
            <div class="modal-header">
                <h3 id="fmtTitulo">Formato para control de salida de almacén</h3><button class="modal-close"
                    onclick="cerrarFormato()">×</button>
            </div>
            <div class="modal-body">
                <div class="feedback" id="fbFmt"></div>
                <div class="meta" id="fmtMeta"></div>
                <div class="fmt-add" id="fmtAdd" style="display:none;">
                    <div class="combo">
                        <input type="text" id="fmt_buscar" placeholder="Buscar material o consumible (nombre o ID)…"
                            autocomplete="off"
                            style="width:100%;box-sizing:border-box;padding:7px 9px;border:1px solid var(--border-color);font-size:12px;">
                        <div class="combo-list" id="comboMat"></div>
                    </div>
                    <button class="btn btn-primary" id="btnAnadir" onclick="anadirMaterial()">+ Añadir</button>
                </div>
                <div class="tabla-wrap">
                    <div id="fmtTabla"></div>
                </div>
                <p class="hint" id="fmtHint"></p>
                <h4 style="margin:14px 0 6px;color:var(--link-color);">💬 Comentarios de seguimiento</h4>
                <div id="cmtNuevo" style="display:none;margin-bottom:10px;">
                    <textarea id="cmt_txt" maxlength="1000"
                        placeholder="Escribe un comentario de seguimiento…"></textarea>
                    <button class="btn btn-primary btn-sm" style="margin-top:5px;" onclick="agregarComentario()">Agregar
                        comentario</button>
                </div>
                <div id="cmtLista"></div>
            </div>
            <div class="modal-footer">
                <div class="spacer">
                    <button class="btn btn-excel" onclick="exportarExcelFormato()">⬇ Excel</button>
                    <button class="btn btn-pdf" onclick="exportarPdfFormato()">⬇ PDF</button>
                    <button class="btn btn-secondary" id="btnCopiar" onclick="copiarSolicitado()"
                        style="display:none;">Copiar lo solicitado</button>
                </div>
                <button class="btn btn-secondary" onclick="cerrarFormato()">Cerrar</button>
                <button class="btn btn-primary" id="btnGSol" onclick="guardarSolicitud()" style="display:none;">Guardar
                    solicitud</button>
                <button class="btn btn-primary" id="btnGEnt" onclick="guardarEntrega()" style="display:none;">Guardar
                    entrega</button>
                <button class="btn btn-primary" id="btnGDev" onclick="guardarDevolucion(false)"
                    style="display:none;">Guardar devolución</button>
                <button class="btn btn-secondary" id="btnSinDev" onclick="guardarDevolucion(true)"
                    style="display:none;">Sin devolución</button>
            </div>
        </div>
    </div>

    <!-- ══════════ MODAL: estado de las herramientas ══════════ -->
    <div class="modal-overlay" id="modalHerr">
        <div class="modal-box wide">
            <div class="modal-header">
                <h3 id="herrTitulo">Estado de las herramientas</h3><button class="modal-close"
                    onclick="cerrar('modalHerr')">×</button>
            </div>
            <div class="modal-body">
                <div class="feedback" id="fbHerr"></div>
                <div id="herrSelWrap" style="display:none;margin-bottom:10px;">
                    <label>Técnico</label>
                    <select id="herrSel" onchange="cargarHerramientas(this.value)">
                        <option value="">— Elige un técnico —</option>
                        <?php foreach ($tecnicos as $t): ?>
                            <option value="<?= (int) $t['TecnicoId'] ?>">
                                <?= $e($t['TecnicoNombre']) ?>     <?= (int) $t['status'] === 1 ? '' : ' (inactivo)' ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="meta" id="herrMeta" style="display:none;"></div>
                <div class="tabla-wrap">
                    <div id="herrTabla"></div>
                </div>
                <p class="hint">* Indispensables: estado y fecha de mantenimiento. Si marcas «No la tengo», se avisa a
                    los encargados de zona.</p>
            </div>
            <div class="modal-footer">
                <button class="btn btn-secondary" onclick="cerrar('modalHerr')">Cerrar</button>
                <button class="btn btn-primary" id="btnGHerr" onclick="guardarHerramientas()"
                    style="display:none;">Guardar</button>
            </div>
        </div>
    </div>

    <script>
        const BASE_URL = '<?= BASE_URL ?>';
        const REGISTROS = <?= json_encode($registros, $jsonFlags) ?>;
        const TECNICOS = <?= json_encode(array_map(fn($t) => ['id' => (int) $t['TecnicoId'], 'nombre' => $t['TecnicoNombre'], 'zona' => $t['zona_nombre'] ?? '', 'activo' => (int) $t['status'] === 1], $tecnicos), $jsonFlags) ?>;
        const PERMISOS = <?= json_encode($permisos, $jsonFlags) ?>;
        const HORARIOS = <?= json_encode(array_map(fn($h) => ['horario_id' => (int) $h['horario_id'], 'hora' => $h['hora']], $horarios ?? []), $jsonFlags) ?>;
        const horaTxt = id => (HORARIOS.find(h => h.horario_id === +id) || {}).hora || ('#' + id);
        /** "dd/mm/aaaa (08:00, 10:00); dd/mm/aaaa" — para exportaciones y encabezados */
        function textoDias(r) {
            const dias = r.dias && r.dias.length ? r.dias : [{ fecha: r.fecha_solicitud, horas: null }];
            return dias.map(d => fmtFecha(d.fecha) + (d.horas && d.horas.length ? ' (' + d.horas.map(horaTxt).join(', ') + ')' : '')).join('; ');
        }
        const el = id => document.getElementById(id);
        const esc = s => String(s ?? '').replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;').replace(/"/g, '&quot;');
        const tecNombre = id => (TECNICOS.find(t => t.id === +id) || {}).nombre || ('ID ' + id);

        /* ── Utilidades ─────────────────────────────────────────────── */
        function fmtFecha(s) { const m = String(s || '').match(/^(\d{4})-(\d{2})-(\d{2})(?:[ T](\d{2}:\d{2}))?/); return m ? `${m[3]}/${m[2]}/${m[1]}${m[4] ? ' ' + m[4] : ''}` : ''; }
        function fmtNum(v) { if (v === null || v === undefined || v === '') return ''; const n = parseFloat(v); return isNaN(n) ? '' : n.toLocaleString('en-US', { maximumFractionDigits: 2 }); }
        function inputNum(v) { return (v === null || v === undefined || v === '') ? '' : String(parseFloat(v)); }
        function fb(id, msg, tipo) { const x = el(id); x.textContent = msg || ''; x.className = 'feedback' + (msg ? ' ' + tipo : ''); if (msg && tipo === 'error') x.scrollIntoView({ block: 'nearest' }); }
        function abrir(id) { el(id).classList.add('open'); }
        function cerrar(id) { el(id).classList.remove('open'); }
        document.querySelectorAll('.modal-overlay').forEach(m => m.addEventListener('click', e => { if (e.target === m) { m.id === 'modalFmt' ? cerrarFormato() : cerrar(m.id); } }));

        async function api(action, { method = 'GET', body = null, params = {} } = {}) {
            let url = `${BASE_URL}?action=${action}`;
            for (const k in params) url += `&${k}=${encodeURIComponent(params[k])}`;
            let json;
            try {
                const res = await fetch(url, method === 'POST'
                    ? { method, headers: { 'Content-Type': 'application/json' }, body: JSON.stringify(body || {}) } : {});
                json = await res.json(); json._status = res.status;
            } catch (e) { json = { success: false, message: 'No se pudo leer la respuesta (¿sesión expirada?). Recarga la página.', _status: 0 }; }
            return json;
        }

        /* Combo genérico con buscador: items() → [{id,label,small}] */
        function crearCombo(inputId, listId, items, onSelect, onType) {
            const inp = el(inputId), box = el(listId);
            const render = () => {
                const q = inp.value.trim().toLowerCase();
                const l = items().filter(i => (i.label + ' ' + (i.small || '')).toLowerCase().includes(q)).slice(0, 50);
                box.innerHTML = l.length ? l.map(i => `<div class="combo-item" data-id="${i.id}">${esc(i.label)} <small>${esc(i.small || '')}</small></div>`).join('')
                    : '<div class="combo-item" style="color:#888;cursor:default;">Sin resultados</div>';
                box.classList.add('open');
            };
            inp.addEventListener('focus', render);
            inp.addEventListener('input', () => { if (onType) onType(); render(); });
            box.addEventListener('mousedown', e => {
                const it = e.target.closest('.combo-item[data-id]'); if (!it) return;
                e.preventDefault(); box.classList.remove('open'); onSelect(items().find(i => String(i.id) === it.dataset.id));
            });
            document.addEventListener('click', e => { if (!e.target.closest('#' + inputId) && !e.target.closest('#' + listId)) box.classList.remove('open'); });
        }

        /* ══════════ MANTENIMIENTO (Mesa de control) ══════════ */
        let ASIST = [];
        let DIAS = [];                 // [{ fecha: 'Y-m-d', horas: null (todo el día) | [horario_id…] }]
        function tecnicosElegibles() {
            const ya = new Set([+el('m_resp_id').value, ...ASIST].filter(Boolean));
            return TECNICOS.filter(t => t.activo || ya.has(t.id));
        }
        if (el('modalMtto')) {
            crearCombo('m_resp_txt', 'comboResp', () => tecnicosElegibles().map(t => ({ id: t.id, label: t.nombre, small: t.zona })),
                it => { el('m_resp_id').value = it.id; el('m_resp_txt').value = it.label; ASIST = ASIST.filter(a => a !== it.id); renderChips(); },
                () => { el('m_resp_id').value = ''; });
            crearCombo('m_asist_txt', 'comboAsist', () => tecnicosElegibles().filter(t => t.id !== +el('m_resp_id').value && !ASIST.includes(t.id)).map(t => ({ id: t.id, label: t.nombre, small: t.zona })),
                it => { ASIST.push(it.id); el('m_asist_txt').value = ''; renderChips(); });
            el('chipsAsist').addEventListener('click', e => { const b = e.target.closest('[data-quitar]'); if (b) { ASIST = ASIST.filter(a => a !== +b.dataset.quitar); renderChips(); } });

            /* Editor de días: un solo juego de listeners (delegación) */
            const lista = el('diasLista');
            lista.addEventListener('change', e => {
                const t = e.target;
                if (t.dataset.diaFecha !== undefined) { DIAS[+t.dataset.diaFecha].fecha = t.value; return; }
                if (t.dataset.diaTodo !== undefined) {
                    DIAS[+t.dataset.diaTodo].horas = t.checked ? null : [];
                    renderDias(); return;
                }
                if (t.dataset.hora !== undefined) {
                    const d = DIAS[+t.dataset.dia], hid = +t.dataset.hora;
                    d.horas = t.checked ? [...new Set([...(d.horas || []), hid])] : (d.horas || []).filter(x => x !== hid);
                }
            });
            lista.addEventListener('click', e => {
                const b = e.target.closest('[data-dia-quitar]');
                if (b && DIAS.length > 1) { DIAS.splice(+b.dataset.diaQuitar, 1); renderDias(); }
            });
        }
        function renderDias() {
            el('diasLista').innerHTML = DIAS.map((d, i) => {
                const todo = d.horas === null;
                const horas = HORARIOS.map(h => `<label class="hchk"><input type="checkbox" data-dia="${i}" data-hora="${h.horario_id}" ${!todo && d.horas.includes(h.horario_id) ? 'checked' : ''} ${todo ? 'disabled' : ''}> ${esc(h.hora)}</label>`).join('');
                return `<div class="dia-row">
                    <div class="dia-head">
                        <input type="date" data-dia-fecha="${i}" value="${esc(d.fecha)}">
                        <label class="hchk"><input type="checkbox" data-dia-todo="${i}" ${todo ? 'checked' : ''}> Todo el día</label>
                        <button type="button" class="btn btn-secondary btn-sm" data-dia-quitar="${i}" ${DIAS.length < 2 ? 'disabled' : ''} style="margin-left:auto;">Quitar</button>
                    </div>
                    <div class="dia-horas${todo ? ' off' : ''}">${horas || '<small class="muted">No hay horarios dados de alta.</small>'}</div>
                </div>`;
            }).join('');
        }
        function sumarDia(s) {
            const m = String(s || '').match(/^(\d{4})-(\d{2})-(\d{2})$/); if (!m) return '';
            const d = new Date(+m[1], +m[2] - 1, +m[3] + 1);
            return `${d.getFullYear()}-${String(d.getMonth() + 1).padStart(2, '0')}-${String(d.getDate()).padStart(2, '0')}`;
        }
        /* El nuevo día arranca como el día siguiente al último y con los mismos horarios que ese */
        function agregarDia() {
            const ult = DIAS[DIAS.length - 1];
            DIAS.push({ fecha: ult ? sumarDia(ult.fecha) : '', horas: ult && ult.horas ? [...ult.horas] : null });
            renderDias();
        }
        function renderChips() {
            el('chipsAsist').innerHTML = ASIST.map(id => `<span class="chip">${esc(tecNombre(id))} <small>#${id}</small><button type="button" data-quitar="${id}" title="Quitar">×</button></span>`).join('');
        }
        function abrirMtto(id) {
            const r = id ? REGISTROS.find(x => +x.mantenimiento_id === id) : null;
            fb('fbMtto', '');
            el('m_id').value = r ? r.mantenimiento_id : '';
            el('m_ticket').value = r ? r.num_ticket : '';
            el('m_gpon').value = r ? (r.gpon || '') : '';
            el('m_pot_ant').value = r ? (r.pot_prom_ant || '') : '';
            el('m_pot_desp').value = r ? (r.pot_prom_desp || '') : '';
            DIAS = r && r.dias && r.dias.length ? r.dias.map(d => ({ fecha: d.fecha, horas: d.horas && d.horas.length ? [...d.horas] : null })) : [{ fecha: '', horas: null }];
            renderDias();
            el('m_resp_id').value = r ? r.responsable_id : '';
            el('m_resp_txt').value = r ? tecNombre(r.responsable_id) : '';
            ASIST = r && r.asistentes_ids ? r.asistentes_ids.split(',').map(Number) : [];
            el('m_asist_txt').value = ''; renderChips();
            el('mttoTitulo').textContent = r ? `Editar mantenimiento ${r.num_ticket}` : 'Nuevo mantenimiento';
            el('btnEliminarMtto').style.display = r ? 'inline-block' : 'none';
            abrir('modalMtto');
        }
        async function guardarMtto(confirmar) {
            const id = el('m_id').value;
            const body = { num_ticket: el('m_ticket').value.trim(), gpon: el('m_gpon').value.trim(), pot_prom_ant: el('m_pot_ant').value.trim(), pot_prom_desp: el('m_pot_desp').value.trim(), responsable_id: +el('m_resp_id').value || 0, asistentes_ids: ASIST, dias: DIAS.map(d => ({ fecha: d.fecha, horas_ids: d.horas })), confirmar };
            if (id) body.mantenimiento_id = +id;
            if (!body.num_ticket) return fb('fbMtto', 'Escribe el número de ticket.', 'error');
            const fechas = DIAS.map(d => d.fecha);
            if (!DIAS.length || fechas.some(f => !f)) return fb('fbMtto', 'Elige la fecha de cada día.', 'error');
            if (new Set(fechas).size !== fechas.length) return fb('fbMtto', 'Hay fechas repetidas.', 'error');
            const sinHoras = DIAS.find(d => d.horas !== null && d.horas.length === 0);
            if (sinHoras) return fb('fbMtto', `Elige al menos un horario para el ${fmtFecha(sinHoras.fecha)} o marca «Todo el día».`, 'error');
            if (!body.responsable_id) return fb('fbMtto', 'Elige al técnico responsable de la lista.', 'error');
            el('btnGuardarMtto').disabled = true;
            const j = await api(id ? 'mtto.update' : 'mtto.store', { method: 'POST', body });
            el('btnGuardarMtto').disabled = false;
            if (j.success) { fb('fbMtto', '✓ Guardado.', 'success'); setTimeout(() => location.reload(), 500); return; }
            if (j._status === 409 && j.requiere_confirmacion) {
                const lista = j.conflictos.map(c => `• ${fmtFecha(c.fecha)} · ${c.TecnicoNombre}: ticket ${c.Ticket}${c.hora ? ' (' + c.hora + ')' : ''}`).join('\n');
                if (confirm(`${j.message}\n\n${lista}\n\n¿Guardar de todos modos?`)) return guardarMtto(true);
                return;
            }
            fb('fbMtto', j.message || 'Error al guardar.', 'error');
        }
        async function eliminarMtto() {
            const id = +el('m_id').value; if (!id) return;
            if (!confirm('¿Eliminar este mantenimiento? Se borran también su formato y los bloqueos de agenda.')) return;
            const j = await api('mtto.delete', { method: 'POST', body: { mantenimiento_id: id } });
            if (j.success) location.reload(); else fb('fbMtto', j.message || 'No se pudo eliminar.', 'error');
        }

        /* ══════════ FORMATO PARA CONTROL DE SALIDA DE ALMACÉN ══════════ */
        let F = null, FDIRTY = false, MAT_ELEGIDO = null, buscarT = null;

        async function abrirFormato(id) {
            el('cmt_txt').value = '';
            FDIRTY = false; MAT_ELEGIDO = null; fb('fbFmt', '');
            el('fmtTabla').innerHTML = '<p class="vacio">Cargando…</p>'; el('fmtMeta').textContent = '';
            el('fmtAdd').style.display = 'none';['btnGSol', 'btnGEnt', 'btnGDev', 'btnSinDev', 'btnCopiar'].forEach(b => el(b).style.display = 'none');
            abrir('modalFmt');
            await cargarFormato(id);
        }
        function cerrarFormato() { cerrar('modalFmt'); el('comboMat').classList.remove('open'); if (FDIRTY) location.reload(); }

        async function cargarFormato(id, keep) {
            const j = await api('mtto.formato', { params: { id } });
            if (!j.success) { el('fmtTabla').innerHTML = ''; return fb('fbFmt', j.message || 'No se pudo cargar el formato.', 'error'); }
            F = j.data; renderFormato(keep || {});
        }
        function valoresTecleados() { const m = {}; document.querySelectorAll('#fmtTabla input[data-fid]').forEach(i => { m[i.dataset.fid + ':' + i.dataset.col] = i.value; }); return m; }

        function renderFormato(keep) {
            const m = F.mantenimiento, p = F.permisos, rs = F.renglones;
            const asist = F.asistentes.map(a => `${esc(a.TecnicoNombre)} (#${a.TecnicoId})`).join(', ') || '—';
            const fase = { solicitud: 'Solicitud abierta', entregado: 'Entrega guardada · falta la devolución', devuelto: 'Devolución registrada' }[F.fase];
            el('fmtTitulo').textContent = `Formato para control de salida de almacén — Ticket ${m.num_ticket}`;
            el('fmtMeta').innerHTML = `<strong>Responsable:</strong> ${esc(m.responsable_nombre)} (#${m.responsable_id}) · <strong>Asistentes:</strong> ${asist} · <strong>Solicitud:</strong> ${esc(textoDias(m))}<br><strong>Estado:</strong> ${fase}`
                + (m.creado_por_nombre ? ` · <strong>Creó:</strong> ${esc(m.creado_por_nombre)}` : '')
                + `<br><strong>GPON:</strong> ${esc(m.gpon || '—')} · <strong>Pot Prom Ant:</strong> ${esc(m.pot_prom_ant || '—')} · <strong>Pot Prom Desp:</strong> ${esc(m.pot_prom_desp || '—')}`;

            el('fmtAdd').style.display = p.solicitar ? 'flex' : 'none';
            el('btnGSol').style.display = p.solicitar && rs.length ? 'inline-block' : 'none';
            el('btnGEnt').style.display = p.entregar ? 'inline-block' : 'none';
            el('btnGEnt').textContent = F.fase === 'solicitud' ? 'Guardar entrega' : 'Corregir entrega';
            el('btnGDev').style.display = p.devolver ? 'inline-block' : 'none';
            el('btnSinDev').style.display = p.devolver ? 'inline-block' : 'none';
            el('btnCopiar').style.display = p.entregar ? 'inline-block' : 'none';

            const celda = (r, col, habil, valor) => habil
                ? `<input type="text" class="qty" inputmode="decimal" data-fid="${r.formato_id}" data-col="${col}" value="${esc(keep[r.formato_id + ':' + col] ?? inputNum(valor))}">`
                : (valor === null || valor === undefined ? '<span class="muted">—</span>' : fmtNum(valor));
            const fila = r => {
                const ref = r.cant_estandar ? `Est. ${fmtNum(r.cant_estandar)}` : (r.cant_min === null ? '' : (r.cant_min === r.cant_max ? fmtNum(r.cant_min) : `${fmtNum(r.cant_min)} - ${fmtNum(r.cant_max)}`));
                const quien = (r.entregado_por_nombre ? `Entregó: ${r.entregado_por_nombre} ${fmtFecha(r.entregado_en)}` : '') + (r.devuelto_por_nombre ? `\nRecibió devolución: ${r.devuelto_por_nombre} ${fmtFecha(r.devuelto_en)}` : '');
                return `<tr title="${esc(quien)}">
                    <td class="c">${r.material_id}</td><td>${esc(r.concepto)}</td><td>${esc(r.unidad)}</td><td class="c muted">${esc(ref)}</td>
                    <td>${celda(r, 'solicitada', p.solicitar, r.cant_solicitada)}</td>
                    <td>${celda(r, 'entregada', p.entregar, r.cant_entregada)}</td>
                    <td>${celda(r, 'devuelta', p.devolver, r.cant_devuelta)}</td>
                    <td class="c">${r.cant_entregada === null ? '<span class="muted">—</span>' : fmtNum(r.cant_neta)}</td>
                    ${p.solicitar ? `<td class="c"><button class="btn btn-secondary btn-sm" data-quitar="${r.formato_id}" title="Quitar">✕</button></td>` : ''}
                </tr>`;
            };
            const cols = 8 + (p.solicitar ? 1 : 0);
            const bloque = (tipo, titulo) => { const l = rs.filter(r => r.tipo === tipo); return l.length ? `<tr class="sep"><td colspan="${cols}">${titulo}</td></tr>` + l.map(fila).join('') : ''; };
            el('fmtTabla').innerHTML = rs.length ? `<table class="fmt"><thead><tr>
                    <th class="c">Item</th><th>Concepto</th><th>Unidad</th><th class="c">Referencia por km</th>
                    <th>Cantidad solicitada</th><th>Cantidad entregada</th><th>Cantidad devuelta</th><th class="c" title="entregada − devuelta">Neto</th>${p.solicitar ? '<th></th>' : ''}
                </tr></thead><tbody>${bloque('material', 'Materiales')}${bloque('consumible', 'Consumibles')}</tbody></table>`
                : `<p class="vacio">${p.solicitar ? 'El formato está en blanco. Busca un material o consumible y pulsa «+ Añadir».' : 'El técnico responsable aún no solicita materiales.'}</p>`;

            el('fmtHint').textContent = 'Entregado (Todo / Faltó / Excedente) compara la cantidad entregada contra la solicitada. No hay mínimo ni máximo para lo que se solicita; la devuelta no puede superar la entregada.';
            renderComentarios();
        }

        /* Buscador de materiales (técnico responsable) */
        el('fmt_buscar').addEventListener('input', () => { MAT_ELEGIDO = null; clearTimeout(buscarT); buscarT = setTimeout(buscarMateriales, 200); });
        el('fmt_buscar').addEventListener('focus', buscarMateriales);
        el('fmt_buscar').addEventListener('keydown', e => { if (e.key === 'Enter') { e.preventDefault(); anadirMaterial(); } });
        async function buscarMateriales() {
            const j = await api('mtto.materiales', { params: { id: F.mantenimiento.mantenimiento_id, q: el('fmt_buscar').value.trim() } });
            const box = el('comboMat');
            if (!j.success) { box.innerHTML = `<div class="combo-item" style="color:#c0392b;cursor:default;">${esc(j.message)}</div>`; box.classList.add('open'); return; }
            const l = j.data.materiales;
            box.innerHTML = l.length ? l.map(x => `<div class="combo-item" data-id="${x.material_id}" data-txt="${esc(x.concepto)}">${x.material_id} · ${esc(x.concepto)} <small>${esc(x.unidad)} · ${x.tipo === 'consumible' ? 'consumible' : 'material'}</small></div>`).join('')
                : '<div class="combo-item" style="color:#888;cursor:default;">Sin resultados (o ya están todos añadidos)</div>';
            box.classList.add('open');
        }
        el('comboMat').addEventListener('mousedown', e => {
            const it = e.target.closest('.combo-item[data-id]'); if (!it) return; e.preventDefault();
            MAT_ELEGIDO = +it.dataset.id; el('fmt_buscar').value = `${it.dataset.id} · ${it.dataset.txt}`; el('comboMat').classList.remove('open');
        });
        document.addEventListener('click', e => { if (!e.target.closest('#fmt_buscar') && !e.target.closest('#comboMat')) el('comboMat').classList.remove('open'); });

        async function anadirMaterial() {
            if (!MAT_ELEGIDO) {   // Enter con un solo resultado
                const j = await api('mtto.materiales', { params: { id: F.mantenimiento.mantenimiento_id, q: el('fmt_buscar').value.trim() } });
                if (j.success && j.data.materiales.length === 1) MAT_ELEGIDO = +j.data.materiales[0].material_id;
                else return fb('fbFmt', 'Elige un material de la lista de resultados.', 'error');
            }
            const keep = valoresTecleados();     // no perder lo que ya se tecleó
            const j = await api('mtto.item.add', { method: 'POST', body: { mantenimiento_id: F.mantenimiento.mantenimiento_id, material_id: MAT_ELEGIDO } });
            if (!j.success) return fb('fbFmt', j.message || 'No se pudo añadir.', 'error');
            MAT_ELEGIDO = null; el('fmt_buscar').value = ''; FDIRTY = true; fb('fbFmt', '');
            await cargarFormato(F.mantenimiento.mantenimiento_id, keep);
            const nuevo = document.querySelector('#fmtTabla input[data-col="solicitada"]:last-of-type'); // foco al último campo editable
            const todos = document.querySelectorAll('#fmtTabla input[data-col="solicitada"]'); if (todos.length) todos[todos.length - 1].focus();
        }
        el('fmtTabla').addEventListener('click', async e => {
            const b = e.target.closest('[data-quitar]'); if (!b) return;
            const keep = valoresTecleados();
            const j = await api('mtto.item.remove', { method: 'POST', body: { mantenimiento_id: F.mantenimiento.mantenimiento_id, formato_id: +b.dataset.quitar } });
            if (!j.success) return fb('fbFmt', j.message || 'No se pudo quitar.', 'error');
            FDIRTY = true; fb('fbFmt', ''); await cargarFormato(F.mantenimiento.mantenimiento_id, keep);
        });

        function recolectar(col) { return [...document.querySelectorAll(`#fmtTabla input[data-col="${col}"]`)].map(i => ({ formato_id: +i.dataset.fid, cantidad: i.value.trim() })); }
        async function guardarFormato(action, body, ok) {
            const keep = valoresTecleados();
            const j = await api(action, { method: 'POST', body: { mantenimiento_id: F.mantenimiento.mantenimiento_id, ...body } });
            if (!j.success) return fb('fbFmt', j.message || 'No se pudo guardar.', 'error');
            FDIRTY = true; await cargarFormato(F.mantenimiento.mantenimiento_id, {}); fb('fbFmt', '✓ ' + ok, 'success');
        }
        function guardarSolicitud() { guardarFormato('mtto.solicitud.save', { items: recolectar('solicitada') }, 'Solicitud guardada.'); }
        function guardarEntrega() { guardarFormato('mtto.entrega.save', { items: recolectar('entregada') }, 'Entrega guardada. Ahora puedes registrar la devolución.'); }
        function guardarDevolucion(sin) {
            if (sin && !confirm('¿Registrar que no hubo devoluciones? Todas las cantidades devueltas quedarán en 0 (N/A).')) return;
            guardarFormato('mtto.devolucion.save', sin ? { sin_devolucion: true } : { items: recolectar('devuelta') }, 'Devolución guardada.');
        }
        function copiarSolicitado() {
            F.renglones.forEach(r => { const i = document.querySelector(`#fmtTabla input[data-fid="${r.formato_id}"][data-col="entregada"]`); if (i) i.value = inputNum(r.cant_solicitada); });
        }

        /* ══════════ ALTAS AL CATÁLOGO ══════════ */
        function tipoCatalogo() {
            const h = el('c_tipo').value === 'herramienta';
            el('c_herr').style.display = h ? 'block' : 'none';
            el('c_mat').style.display = h ? 'none' : 'block';
            el('c_nombre').maxLength = h ? 100 : 255;
        }
        function abrirCatalogo() {
            fb('fbCat', '');['c_nombre', 'c_guia'].forEach(i => el(i).value = ''); el('c_oblig').checked = false;
            tipoCatalogo(); abrir('modalCat');
        }
        async function guardarCatalogo() {
            const tipo = el('c_tipo').value, nombre = el('c_nombre').value.trim();
            if (!nombre) return fb('fbCat', 'Escribe el nombre.', 'error');
            const body = tipo === 'herramienta'
                ? { tipo, nombre, condicion_guia: el('c_guia').value.trim(), obligatoria: el('c_oblig').checked }
                : { tipo, concepto: nombre, unidad: el('c_unidad').value };
            el('btnGCat').disabled = true;
            const j = await api('mtto.catalogo.store', { method: 'POST', body });
            el('btnGCat').disabled = false;
            if (j.success) { fb('fbCat', '✓ Agregado.', 'success'); setTimeout(() => location.reload(), 700); }
            else fb('fbCat', j.message || 'No se pudo agregar.', 'error');
        }

        /* ══════════ HERRAMIENTAS ══════════ */
        let H = null;
        /* tid / mid (opcionales): vienen del clic en la celda «Herramientas» de la tabla.
           Con mid se muestra el HISTORIAL: el estado del responsable tal como estaba en ese mantenimiento.
           Sin ellos (botón superior) Mesa/Admin/Encargado eligen el técnico y se ve su estado ACTUAL. */
        function abrirHerramientas(tid, mid) {
            fb('fbHerr', ''); el('herrTabla').innerHTML = ''; el('herrMeta').style.display = 'none'; el('btnGHerr').style.display = 'none';
            if (PERMISOS.es_tecnico) { el('herrSelWrap').style.display = 'none'; abrir('modalHerr'); cargarHerramientas('', mid); }
            else {
                el('herrSelWrap').style.display = 'block'; el('herrSel').value = tid ? String(tid) : ''; abrir('modalHerr');
                if (tid) cargarHerramientas(tid, mid);
            }
        }
        async function cargarHerramientas(tid, mid) {
            fb('fbHerr', ''); el('btnGHerr').style.display = 'none';
            if (!PERMISOS.es_tecnico && !tid) { el('herrTabla').innerHTML = ''; el('herrMeta').style.display = 'none'; return; }
            const params = mid ? { mantenimiento_id: mid } : (PERMISOS.es_tecnico ? {} : { tecnico_id: tid });
            const j = await api('mtto.herramientas', { params });
            if (!j.success) return fb('fbHerr', j.message || 'No se pudo cargar.', 'error');
            H = j.data; renderHerramientas();
        }
        function renderHerramientas() {
            const ed = H.puede_editar;
            el('herrTitulo').textContent = `Estado de las herramientas — ${H.tecnico.TecnicoNombre}`;
            const meta = el('herrMeta'); meta.style.display = 'block';
            const f = H.foto;
            let ctx;
            if (!f) ctx = '<strong>Estado actual</strong> (en vivo)';
            else if (f.sin_foto) ctx = `Mantenimiento <strong>${esc(f.num_ticket)}</strong> · <span class="muted">sin historial guardado: se muestra el estado actual.</span>`;
            else ctx = `<strong>Estado en el mantenimiento ${esc(f.num_ticket)}</strong> (${fmtFecha(f.fecha_solicitud)}) · `
                + (f.congelada ? 'historial cerrado' : 'se actualiza cuando el responsable guarda, mientras sea su último ticket')
                + ` · registrado ${fmtFecha(f.capturado_en)}`;
            const verActual = (f && !PERMISOS.es_tecnico) ? ` <button type="button" class="btn btn-secondary btn-sm" onclick="cargarHerramientas(H.tecnico.TecnicoId)">Ver estado actual</button>` : '';
            meta.innerHTML = `${ctx}${verActual}<br>Estado general: <span class="tag ${H.estado === 'Todo OK' ? 'tag-ok' : 'tag-bad'}">${esc(H.estado)}</span>`
                + (ed ? '' : ' · <span class="muted">Solo lectura' + (!PERMISOS.es_tecnico ? '.' : (f ? ': para editar usa el botón «Estado de las Herramientas».' : ': podrás editar cuando seas responsable de un mantenimiento próximo.')) + '</span>');
            el('herrTabla').innerHTML = `<table class="fmt"><thead><tr><th>Herramienta</th><th>Condición</th><th class="c">No la tengo</th><th>Estado</th><th>Fecha de mantenimiento</th></tr></thead><tbody>`
                + H.herramientas.map(h => `<tr data-hid="${h.herramienta_id}">
                    <td>${esc(h.nombre)}${+h.obligatoria ? ' <strong title="Indispensable"></strong>' : ''}</td>
                    <td class="muted">${esc(h.condicion_guia || '')}</td>
                    <td class="c"><input type="checkbox" data-f="no_tiene" ${+h.no_tiene ? 'checked' : ''} ${ed ? '' : 'disabled'}></td>
                    <td><input type="text" data-f="estado" maxlength="255" value="${esc(h.estado || '')}" ${ed && !+h.no_tiene ? '' : 'disabled'}></td>
                    <td><input type="date" data-f="fecha" value="${esc(h.fecha_mantenimiento || '')}" ${ed && !+h.no_tiene ? '' : 'disabled'}></td>
                </tr>`).join('') + '</tbody></table>';
            el('btnGHerr').style.display = ed ? 'inline-block' : 'none';
        }
        el('herrTabla').addEventListener('change', e => {
            if (e.target.dataset.f !== 'no_tiene') return;
            const tr = e.target.closest('tr'), off = e.target.checked;
            tr.querySelectorAll('[data-f="estado"],[data-f="fecha"]').forEach(i => { i.disabled = off; if (off) i.value = ''; });
        });
        async function guardarHerramientas() {
            const items = [...document.querySelectorAll('#herrTabla tbody tr')].map(tr => ({
                herramienta_id: +tr.dataset.hid, no_tiene: tr.querySelector('[data-f="no_tiene"]').checked,
                estado: tr.querySelector('[data-f="estado"]').value.trim(), fecha_mantenimiento: tr.querySelector('[data-f="fecha"]').value,
            }));
            const falta = H.herramientas.filter(h => +h.obligatoria).filter(h => { const it = items.find(i => i.herramienta_id === +h.herramienta_id); return !it.no_tiene && (!it.estado || !it.fecha_mantenimiento); }).map(h => h.nombre);
            if (falta.length) return fb('fbHerr', 'Falta estado y fecha de mantenimiento en: ' + falta.join(', ') + '.', 'error');
            const j = await api('mtto.herramientas.save', { method: 'POST', body: { items } });
            if (j.success) { fb('fbHerr', '✓ Guardado.', 'success'); setTimeout(() => location.reload(), 600); }
            else fb('fbHerr', j.message || 'No se pudo guardar.', 'error');
        }

        /* ══════════ EXPORTAR (Excel / PDF) ══════════ */
        const hoy = () => { const d = new Date(); return `${d.getFullYear()}${String(d.getMonth() + 1).padStart(2, '0')}${String(d.getDate()).padStart(2, '0')}`; };
        function csvNombres(csv, mapa) { return (csv || '').split(',').filter(Boolean).map(id => `${id} - ${mapa(+id)}`).join('; '); }
        function filasPrincipal() {
            const mat = {}; <?= 'const _m = ' . json_encode(array_map(fn($m) => ['id' => (int) $m['material_id'], 'n' => $m['concepto']], $materiales), $jsonFlags) ?>.forEach(m => mat[m.id] = m.n);
            const ent = { todo: 'Todo', falto: 'Faltó', excedente: 'Excedente' };
            return REGISTROS.map(r => [
                r.num_ticket, r.gpon || '', r.pot_prom_ant || '', r.pot_prom_desp || '', `${r.responsable_id} - ${r.responsable_nombre}`, csvNombres(r.asistentes_ids, tecNombre),
                csvNombres(r.materiales_ids, id => mat[id] || ''), csvNombres(r.consumibles_ids, id => mat[id] || ''),
                r.herramientas || '', textoDias(r), ent[r.entregado] || 'Pendiente',
                r.devolucion === 'si' ? 'Sí ' + fmtFecha(r.fecha_devolucion) : (r.devolucion === 'na' ? 'N/A' : 'Pendiente'), r.creado_por_nombre || '',
            ]);
        }
        const COLS_PRINCIPAL = ['Número de ticket', 'GPON', 'Pot Prom Ant', 'Pot Prom Desp', 'Responsable', 'Asistentes', 'Materiales', 'Consumibles', 'Herramientas', 'Solicitud', 'Entregado', 'Devolución', 'Creó'];
        function exportarExcel(hoja, cols, filas, archivo) {
            if (!window.XLSX) return alert('No se pudo cargar la librería de Excel (¿sin internet?).');
            const ws = XLSX.utils.aoa_to_sheet([cols, ...filas]);
            ws['!cols'] = cols.map((c, i) => ({ wch: Math.min(60, Math.max(c.length, ...filas.map(f => String(f[i] ?? '').length)) + 2) }));
            const wb = XLSX.utils.book_new(); XLSX.utils.book_append_sheet(wb, ws, hoja.slice(0, 31)); XLSX.writeFile(wb, archivo + '.xlsx');
        }
        function exportarPdf(titulo, cols, filas, archivo, subtitulo) {
            if (!window.jspdf || !window.jspdf.jsPDF) return alert('No se pudo cargar la librería de PDF (¿sin internet?).');
            const doc = new window.jspdf.jsPDF({ orientation: 'landscape', unit: 'pt', format: 'letter' });
            doc.setFontSize(14); doc.text(titulo, 40, 38);
            doc.setFontSize(9); doc.text(subtitulo || `Generado el ${fmtFecha(new Date().toISOString().slice(0, 10))}`, 40, 54);
            doc.autoTable({ head: [cols], body: filas, startY: 66, styles: { fontSize: 7.5, cellPadding: 3 }, headStyles: { fillColor: [26, 77, 109] }, margin: { left: 40, right: 40 } });
            doc.save(archivo + '.pdf');
        }
        function exportarExcelPrincipal() { exportarExcel('Mantenimiento', COLS_PRINCIPAL, filasPrincipal(), `mantenimiento_${hoy()}`); }
        function exportarPdfPrincipal() { exportarPdf('Mantenimiento — Hoja de datos', COLS_PRINCIPAL, filasPrincipal(), `mantenimiento_${hoy()}`, `Generado el ${fmtFecha(new Date().toISOString().slice(0, 10))} · ${REGISTROS.length} registro(s)`); }

        const COLS_FMT = ['Item', 'Concepto', 'Unidad', 'Cantidad solicitada', 'Cantidad entregada', 'Cantidad devuelta', 'Neto'];
        const filasFmt = () => F.renglones.map(r => [r.material_id, r.concepto, r.unidad, inputNum(r.cant_solicitada), inputNum(r.cant_entregada), inputNum(r.cant_devuelta), r.cant_entregada === null ? '' : inputNum(r.cant_neta)]);
        function exportarExcelFormato() { if (F) exportarExcel('Formato ' + F.mantenimiento.num_ticket, COLS_FMT, filasFmt(), `formato_salida_${F.mantenimiento.num_ticket}`); }
        function exportarPdfFormato() { if (F) exportarPdf(`Formato para control de salida de almacén — Ticket ${F.mantenimiento.num_ticket}`, COLS_FMT, filasFmt(), `formato_salida_${F.mantenimiento.num_ticket}`, `Responsable: ${F.mantenimiento.responsable_nombre} · Solicitud: ${textoDias(F.mantenimiento)} · GPON: ${F.mantenimiento.gpon || '—'} · Pot Prom Ant: ${F.mantenimiento.pot_prom_ant || '—'} · Pot Prom Desp: ${F.mantenimiento.pot_prom_desp || '—'}`); }
        function renderComentarios() {
            const l = F.comentarios || [];
            el('cmtNuevo').style.display = F.permisos.comentar ? 'block' : 'none';
            el('cmtLista').innerHTML = l.length
                ? l.map(c => `<div class="cmt"><div class="cmt-h"><strong>${esc(c.usuario_nombre)}</strong> <span class="muted">· ${fmtFecha(c.creado_en)}</span></div><div class="cmt-t">${esc(c.comentario)}</div></div>`).join('')
                : '<p class="muted">Aún no hay comentarios.</p>';
        }
        async function agregarComentario() {
            const texto = el('cmt_txt').value.trim();
            if (!texto) return fb('fbFmt', 'Escribe el comentario.', 'error');
            const keep = valoresTecleados();   // no perder cantidades ya tecleadas
            const j = await api('mtto.comentario.add', { method: 'POST', body: { mantenimiento_id: F.mantenimiento.mantenimiento_id, comentario: texto } });
            if (!j.success) return fb('fbFmt', j.message || 'No se pudo guardar el comentario.', 'error');
            el('cmt_txt').value = ''; fb('fbFmt', '');
            await cargarFormato(F.mantenimiento.mantenimiento_id, keep);
        }
    </script>
</body>

</html>