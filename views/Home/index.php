<!DOCTYPE html>
<html lang="es">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="icon" type="image/png" href="../../assets/favicon.ico">
    <title>Tablero de Incidentes</title>
    <script src="<?= BASE_URL ?>public/theme.js"></script>
    <link rel="stylesheet" href="<?= BASE_URL ?>public/main.css">
    <style>
        /* ── Barra superior ─────────────────────────────────────── */
        .zona-divider {
            border-left: 3px solid #333 !important;
        }

        .topbar {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 12px;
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
            gap: 10px;
            font-size: 12px;
        }

        .topbar-right form {
            margin: 0;
        }

        .btn-logout {
            padding: 5px 12px;
            background: #c0392b;
            color: #fff;
            border: none;
            cursor: pointer;
            font-size: 12px;
        }

        .btn-logout:hover {
            background: #a93226;
        }

        /* ── Indicador en vivo ──────────────────────────────────── */
        #liveIndicator {
            display: inline-flex;
            align-items: center;
            gap: 5px;
            font-size: 10px;
            color: #555;
            user-select: none;
            padding: 3px 8px;
            border: 1px solid #ddd;
            background: #f8f9fa;
            border-radius: 10px;
            transition: border-color .3s, color .3s;
        }

        #liveIndicator.error {
            color: #c0392b;
            border-color: #f5c6cb;
            background: #fdf0f0;
        }

        #liveIndicator .live-dot {
            width: 7px;
            height: 7px;
            border-radius: 50%;
            background: #28a745;
            flex-shrink: 0;
            animation: livePulse 2s ease-in-out infinite;
        }

        #liveIndicator.error .live-dot {
            background: #c0392b;
            animation: none;
        }

        #liveIndicator.syncing .live-dot {
            background: #ffc107;
            animation: none;
        }

        @keyframes livePulse {

            0%,
            100% {
                opacity: 1;
                transform: scale(1);
            }

            50% {
                opacity: .4;
                transform: scale(.75);
            }
        }

        /* ── Flash de celda actualizada ─────────────────────────── */
        @keyframes cellFlash {
            0% {
                outline: 2px solid #1a4d6d;
                outline-offset: -2px;
            }

            60% {
                outline: 2px solid #1a4d6d;
                outline-offset: -2px;
            }

            100% {
                outline: 2px solid transparent;
                outline-offset: -2px;
            }
        }

        .cell-updated {
            animation: cellFlash .9s ease-out forwards;
        }

        /* ── Menú desplegable ───────────────────────────────────── */
        .dropdown {
            position: relative;
            display: inline-block;
        }

        .dropdown-toggle {
            padding: 5px 14px;
            background: #1a4d6d;
            color: #fff;
            border: none;
            cursor: pointer;
            font-size: 12px;
            display: flex;
            align-items: center;
            gap: 4px;
        }

        .dropdown-toggle:hover {
            background: #245f85;
        }

        .dropdown-toggle::after {
            content: ' ▾';
            font-size: 10px;
        }

        .dropdown-menu {
            display: none;
            position: absolute;
            right: 0;
            top: 100%;
            background: #fff;
            border: 1px solid #ccc;
            box-shadow: 0 4px 12px rgba(0, 0, 0, .18);
            min-width: 200px;
            z-index: 500;
        }

        .dropdown-menu.open {
            display: block;
        }

        .dropdown-menu a,
        .dropdown-menu button.menu-btn {
            display: block;
            width: 100%;
            box-sizing: border-box;
            padding: 8px 14px;
            text-align: left;
            font-size: 12px;
            text-decoration: none;
            color: #222;
            background: none;
            border: none;
            cursor: pointer;
            border-bottom: 1px solid #eee;
        }

        .dropdown-menu a:hover,
        .dropdown-menu button.menu-btn:hover {
            background: #f0f5ff;
        }

        .dropdown-menu .menu-section {
            padding: 5px 14px 3px;
            font-size: 10px;
            color: #888;
            font-weight: bold;
            text-transform: uppercase;
            background: #f8f8f8;
            border-bottom: 1px solid #eee;
        }

        /* ── Banner notificaciones ──────────────────────────────── */
        #bannerNotif {
            background: #fff3cd;
            border: 1px solid #ffc107;
            color: #664d03;
            padding: 8px 14px;
            margin-bottom: 10px;
            font-size: 12px;
            display: none;
            align-items: center;
            gap: 10px;
            flex-wrap: wrap;
        }

        #bannerNotif .banner-text {
            flex: 1;
        }

        #bannerNotif .btn-activar {
            padding: 5px 14px;
            background: #1a4d6d;
            color: #fff;
            border: none;
            cursor: pointer;
            font-size: 12px;
            font-weight: bold;
        }

        #bannerNotif .btn-activar:hover {
            background: #245f85;
        }

        #bannerNotif .btn-dismiss {
            background: none;
            color: #888;
            font-size: 18px;
            padding: 0;
            cursor: pointer;
            border: none;
        }

        /* ── Tabla ──────────────────────────────────────────────── */
        td.cell-ticket {
            cursor: pointer;
            position: relative;
        }

        td.cell-ticket:hover {
            background: #f0f7ff;
        }

        td.cell-ticket.occupied {
            cursor: pointer;
        }

        td.cell-ticket.estado-terminado {
            background-color: #d4edda !important;
        }

        td.cell-ticket.estado-terminado:hover {
            background-color: #c3e6cb !important;
        }

        td.cell-ticket.estado-primera-llamada {
            background-color: #637052 !important;
        }

        td.cell-ticket.estado-segunda-llamada {
            background-color: #E48312 !important;
        }

        td.cell-ticket.estado-rojo {
            background-color: #fa2e2e !important;
        }

        td.cell-ticket.estado-rojo:hover {
            background-color: #f5c6cb !important;
        }

        .icon-wrap {
            display: flex;
            align-items: center;
            justify-content: center;
            height: 100%;
        }

        th.col-nodisponible {
            background-color: #156082 !important;
            color: #fff !important;
        }

        .badge-nodisponible {
            display: block;
            font-size: 8px;
            background: rgba(255, 255, 255, .22);
            padding: 1px 3px;
            border-radius: 6px;
            margin-top: 2px;
            line-height: 1.3;
        }

        td.cell-nodisponible {
            background-color: #156082 !important;
            cursor: default !important;
        }

        td.cell-nodisponible:hover {
            background-color: #156082 !important;
        }

        /* ── Modales base ───────────────────────────────────────── */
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
            width: 500px;
            max-width: 96vw;
            box-shadow: 0 8px 32px rgba(0, 0, 0, .22);
            max-height: 90vh;
            overflow-y: auto;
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
            z-index: 1;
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

        .modal-body label {
            display: block;
            font-size: 11px;
            color: #555;
            margin-bottom: 3px;
            margin-top: 10px;
        }

        .modal-body label:first-child {
            margin-top: 0;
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

        .modal-body textarea {
            resize: vertical;
            min-height: 60px;
        }

        .modal-body input[readonly],
        .modal-body textarea[readonly],
        .modal-body select[disabled] {
            background: #f5f5f5;
            color: #444;
        }

        .modal-footer {
            padding: 12px 18px;
            background: #f5f5f5;
            display: flex;
            justify-content: flex-end;
            gap: 8px;
            flex-wrap: wrap;
            position: sticky;
            bottom: 0;
        }

        .btn {
            padding: 7px 18px;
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

        .btn-secondary:hover {
            background: #bbb;
        }

        .btn-warning {
            background: #e67e00;
            color: #fff;
        }

        .btn-warning:hover {
            background: #cc7000;
        }

        .btn-danger {
            background: #c0392b;
            color: #fff;
        }

        .btn-danger:hover {
            background: #a93226;
        }

        .btn-reschedule {
            background: #6f42c1;
            color: #fff;
        }

        .btn-reschedule:hover {
            background: #5a32a3;
        }

        .btn-reschedule:disabled {
            background: #b39ddb;
            cursor: not-allowed;
        }

        .btn-completado {
            background: #28a745;
            color: #fff;
        }

        .btn-completado:hover {
            background: #218838;
        }

        .btn-completado.activo {
            background: #1e7145;
            box-shadow: inset 0 0 0 2px rgba(255, 255, 255, .4);
        }

        .modal-meta {
            font-size: 11px;
            color: #1a4d6d;
            background: #e8f1f8;
            padding: 6px 10px;
            margin-bottom: 10px;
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

        #rescheduleResult {
            display: none;
            background: #f0f7ff;
            border: 1px solid #1a4d6d;
            border-radius: 3px;
            padding: 10px 12px;
            margin-top: 10px;
            font-size: 12px;
        }

        #rescheduleResult strong {
            color: #1a4d6d;
        }

        #rescheduleResult .new-slot {
            font-size: 14px;
            font-weight: bold;
            color: #1a4d6d;
            margin-top: 4px;
        }

        /* ── Llamadas ───────────────────────────────────────────── */
        .llamadas-section {
            margin-top: 16px;
            border-top: 2px solid #1a4d6d;
            padding-top: 12px;
        }

        .llamadas-section h4 {
            margin: 0 0 10px;
            font-size: 13px;
            color: #1a4d6d;
        }

        .llamada-bloque {
            border: 1px solid #dde;
            background: #f8f9ff;
            padding: 10px;
            margin-bottom: 8px;
        }

        .llamada-bloque legend {
            font-size: 11px;
            font-weight: bold;
            color: #1a4d6d;
            padding: 0 4px;
        }

        .llamada-bloque .llamada-fields {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 8px;
        }

        .llamada-bloque label {
            margin-top: 4px;
        }

        .llamada-guardada {
            background: #eafaf1;
        }

        .btn-save-llamada {
            margin-top: 8px;
            padding: 5px 14px;
            font-size: 11px;
            background: #1a4d6d;
            color: #fff;
            border: none;
            cursor: pointer;
        }

        .btn-save-llamada:hover {
            background: #245f85;
        }

        .llamada-status {
            font-size: 10px;
            color: #555;
            margin-top: 4px;
            display: block;
        }

        /* ── Lista inferior ─────────────────────────────────────── */
        .list-item {
            display: flex;
            align-items: center;
            margin-bottom: 2px;
        }

        .id-num {
            width: 25px;
            font-weight: bold;
            flex-shrink: 0;
        }

        .list-item-nombre {
            flex: 1;
        }

        .list-item.nodisponible .list-item-nombre {
            text-decoration: line-through;
            text-decoration-color: #c0392b;
            opacity: .7;
        }

        .motivo-tag {
            font-size: 9px;
            color: #c0392b;
            margin-left: 4px;
            white-space: nowrap;
        }

        .btn-tecnico-status {
            display: none;
            margin-left: 6px;
            background: none;
            border: none;
            cursor: pointer;
            font-size: 11px;
            padding: 1px 3px;
            line-height: 1;
            color: #1a4d6d;
        }

        .btn-tecnico-status:hover {
            color: #e67e00;
        }

        .btn-tecnico-status:disabled {
            opacity: .35;
            cursor: not-allowed;
        }

        /* ── Modal de reagendado ─────────────────────────────────── */
        #modalReagendar .modal-box {
            width: 460px;
        }

        .reagendar-step {
            display: none;
        }

        .reagendar-step.active {
            display: block;
        }

        .slot-loading {
            text-align: center;
            padding: 20px;
            color: #888;
            font-size: 12px;
        }

        .slot-empty {
            text-align: center;
            padding: 16px;
            color: #c0392b;
            font-size: 12px;
            background: #fdf0f0;
            border: 1px solid #f5c6cb;
        }

        #rSelectTecnico,
        #rSelectSlot {
            font-size: 12px;
        }

        #rSelectTecnico optgroup,
        #rSelectSlot optgroup {
            font-weight: bold;
            color: #1a4d6d;
        }

        .reagendar-info {
            background: #e8f1f8;
            border-left: 3px solid #1a4d6d;
            padding: 8px 12px;
            font-size: 11px;
            margin-bottom: 12px;
        }

        .reagendar-info strong {
            color: #1a4d6d;
        }

        .dias-selector {
            display: flex;
            align-items: center;
            gap: 8px;
            margin-bottom: 14px;
        }

        .dias-selector label {
            font-weight: bold;
            font-size: 11px;
            margin: 0;
        }

        .dias-selector select {
            width: auto;
        }

        .btn-auto-reschedule {
            width: 100%;
            padding: 8px;
            background: #f8f9fa;
            border: 1px dashed #1a4d6d;
            color: #1a4d6d;
            cursor: pointer;
            font-size: 11px;
            text-align: center;
            margin-top: 8px;
        }

        .btn-auto-reschedule:hover {
            background: #e8f1f8;
        }

        /* ── Buscador de tickets ─────────────────────────────────── */
        .buscador-wrap {
            display: none;
            align-items: center;
            gap: 6px;
        }

        .buscador-wrap input[type="text"] {
            padding: 4px 8px;
            font-size: 12px;
            border: 1px solid #ccc;
            width: 170px;
            box-sizing: border-box;
        }

        .buscador-wrap button {
            padding: 5px 10px;
            background: #1a4d6d;
            color: #fff;
            border: none;
            cursor: pointer;
            font-size: 12px;
        }

        .buscador-wrap button:hover {
            background: #245f85;
        }

        .search-dropdown {
            position: absolute;
            top: 100%;
            right: 0;
            background: #fff;
            border: 1px solid #ccc;
            box-shadow: 0 4px 14px rgba(0, 0, 0, .18);
            min-width: 340px;
            z-index: 600;
            max-height: 260px;
            overflow-y: auto;
            display: none;
        }

        .search-dropdown.open {
            display: block;
        }

        .search-result-item {
            padding: 8px 12px;
            cursor: pointer;
            font-size: 11px;
            border-bottom: 1px solid #eee;
        }

        .search-result-item:hover {
            background: #f0f5ff;
        }

        .search-result-item .sri-ticket {
            font-weight: bold;
            color: #1a4d6d;
        }

        .search-result-item .sri-meta {
            color: #666;
            margin-top: 2px;
        }

        .search-no-results {
            padding: 10px 12px;
            font-size: 11px;
            color: #888;
            text-align: center;
        }

        td.cell-highlight-strong,
        td.cell-ticket.estado-primera-llamada.cell-highlight-strong,
        td.cell-ticket.estado-segunda-llamada.cell-highlight-strong,
        td.cell-ticket.estado-terminado.cell-highlight-strong,
        td.cell-ticket.estado-rojo.cell-highlight-strong {
            background-color: #FF4500 !important;
            box-shadow: inset 0 0 15px rgba(255, 255, 255, 0.6), 0 0 12px #FF4500 !important;
            border: 1px solid #FFF !important;
        }

        .horas-grid-sm {
            display: grid;
            grid-template-columns: repeat(4, 1fr);
            gap: 5px;
            margin-top: 6px;
        }

        .hora-check-sm {
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 11px;
            cursor: pointer;
            padding: 4px 6px;
            border: 1px solid #ccc;
            border-radius: 3px;
            user-select: none;
            transition: background .1s;
            text-align: center;
        }

        .hora-check-sm input {
            display: none;
        }

        .hora-check-sm.selected {
            background: #1a4d6d;
            color: #fff;
            border-color: #1a4d6d;
        }

        .fechas-row-sm {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 8px;
        }

        .campos-motivo-t {
            display: none;
        }

        .campos-motivo-t.visible {
            display: block;
        }

        .campos-horas-t {
            display: none;
        }

        .campos-horas-t.visible {
            display: block;
        }

        .calidad-check {
            position: absolute;
            top: 50%;
            left: 50%;
            transform: translate(-50%, -50%);
            font-size: 22px;
            color: rgb(3, 61, 17);
            pointer-events: none;
            line-height: 1;
            z-index: 2;
        }

        /* ══════════════ MODO OSCURO — overrides específicos del tablero ══════════════ */
        [data-theme="dark"] .modal-box {
            background: var(--bg-container);
            color: var(--text-primary);
        }

        [data-theme="dark"] .modal-body input,
        [data-theme="dark"] .modal-body select,
        [data-theme="dark"] .modal-body textarea {
            background: var(--input-bg);
            color: var(--text-primary);
            border-color: var(--border-color);
        }

        [data-theme="dark"] .modal-body input[readonly],
        [data-theme="dark"] .modal-body textarea[readonly],
        [data-theme="dark"] .modal-body select[disabled] {
            background: #1a1f24;
            color: #9aa3ab;
        }

        [data-theme="dark"] .modal-footer {
            background: #171c21;
        }

        [data-theme="dark"] .modal-meta {
            background: #12303f;
            color: #bcdcee;
        }

        [data-theme="dark"] .feedback.success {
            background: #17331f;
            color: #9be6ac;
        }

        [data-theme="dark"] .feedback.error {
            background: #3a1414;
            color: #f5a3a3;
        }

        [data-theme="dark"] #liveIndicator {
            background: #1e242b;
            border-color: #3a4149;
            color: #a9b1b8;
        }

        [data-theme="dark"] #bannerNotif {
            background: #3a2f0a;
            border-color: #7a5c00;
            color: #f0d98a;
        }

        [data-theme="dark"] .dropdown-menu {
            background: var(--bg-container);
            border-color: var(--border-color);
        }

        [data-theme="dark"] .dropdown-menu a,
        [data-theme="dark"] .dropdown-menu button.menu-btn {
            color: var(--text-primary);
            border-bottom-color: #2a3138;
        }

        [data-theme="dark"] .dropdown-menu a:hover,
        [data-theme="dark"] .dropdown-menu button.menu-btn:hover {
            background: #262c33;
        }

        [data-theme="dark"] .dropdown-menu .menu-section {
            background: #171c21;
            color: #7a838a;
            border-bottom-color: #2a3138;
        }

        [data-theme="dark"] .search-dropdown {
            background: var(--bg-container);
            border-color: var(--border-color);
        }

        [data-theme="dark"] .search-result-item {
            border-bottom-color: #2a3138;
        }

        [data-theme="dark"] .search-result-item:hover {
            background: #262c33;
        }

        [data-theme="dark"] .llamada-bloque {
            background: #1a2027;
            border-color: #33404d;
        }

        [data-theme="dark"] .llamada-guardada {
            background: #17331f;
        }

        [data-theme="dark"] #rescheduleResult {
            background: #12303f;
            border-color: #2a5c78;
        }

        [data-theme="dark"] .reagendar-info {
            background: #12303f;
        }

        [data-theme="dark"] .hora-check-sm {
            border-color: var(--border-color);
            color: var(--text-primary);
        }

        [data-theme="dark"] .slot-loading,
        [data-theme="dark"] .search-no-results {
            color: #8a939b;
        }

        [data-theme="dark"] .slot-empty {
            background: #3a1414;
            border-color: #6b2323;
            color: #f5a3a3;
        }

        [data-theme="dark"] tr.inactivo>td:not(.bloqueos-col) {
            color: #6b7480;
        }

        [data-theme="dark"] body {
            background: var(--bg-page);
        }

        [data-theme="dark"] .login-card {
            background: var(--bg-container);
            box-shadow: 0 4px 24px rgba(0, 0, 0, .5);
        }

        [data-theme="dark"] .login-card-header h2 {
            color: var(--link-color);
        }

        [data-theme="dark"] .login-card-header p {
            color: #8a939b;
        }

        [data-theme="dark"] .form-group label {
            color: var(--text-secondary);
        }

        [data-theme="dark"] .form-group input {
            background: var(--input-bg);
            color: var(--text-primary);
            border-color: var(--border-color);
        }

        [data-theme="dark"] .pw-toggle {
            color: #8a939b;
        }

        [data-theme="dark"] .login-card-footer {
            background: #171c21;
            border-top-color: #2a3138;
            color: #6b7480;
        }

        [data-theme="dark"] .alert-error {
            background: #3a1414;
            border-color: #c0392b;
            color: #f5a3a3;
        }

        [data-theme="dark"] .alert-success {
            background: #17331f;
            border-color: #3a9e5f;
            color: #9be6ac;
        }

        [data-theme="dark"] .alert-info {
            background: #12303f;
            border-color: #2e75b6;
            color: #bcdcee;
        }
    </style>
</head>

<body>
    <button class="theme-toggle" data-theme-toggle onclick="toggleTheme()"
        style="position:fixed; top:14px; right:14px; z-index:10;">🌙 Modo oscuro</button>
    <?php
    function getIconHtml(array $ticket, array $colorMap): string
    {
        $rolId = (int) $ticket['agente_rol'];
        $userId = (int) $ticket['usuario_id'];
        $colorClass = $colorMap[$userId] ?? 'bg-gray';
        $tipo_ticket = (int) ($ticket['tipo_ticket'] ?? 1);

        if ($tipo_ticket === 2) {
            // Mapa de clase CSS → valor hex para usar en SVG fill
            $colorHex = [
                'bg-green' => '#92D050',
                'bg-yellow' => '#FFFF00',
                'bg-pink' => '#ff69b4',
                'bg-peach' => '#F1A983',
                'bg-blue' => '#00B0F0',
                'bg-orange' => '#FFC000',
                'bg-gray' => '#F2CEEF',
                'bg-violet' => '#D86DCD',
                'bg-lightblue' => '#DAE9F8',
                'bg-m-blue' => '#5bc0de',
                'bg-bluemarco' => '#94DCF8',
                'bg-purple' => '#D86DCD',
                'bg-cajera' => '#79308C',
                'bg-cobranza' => '#F4320B',
                'bg-gestor' => '#73F527'
            ];
            $fill = $colorHex[$colorClass] ?? '#F2CEEF';

            return '
        <svg width="24" height="24" viewBox="0 0 24 24" style="display:block; margin:auto;">
            <path d="M12 2L2 22h20L12 2z" fill="' . $fill . '" stroke="white" stroke-width="1"/>
        </svg>';
        }

        $shape = ($tipo_ticket === 3 || $rolId === 2 || $rolId === 7) ? 'square' : 'circle';
        return '<span class="' . $shape . ' ' . $colorClass . '"></span>';
    }

    $zonaOrder = ['Centro', 'Chontalpa', 'Sierra', 'Carmen', 'Delicias', 'Allende', 'Merida'];

    $allTecs = $tecnicosAll ?? [];
    if (empty($allTecs)) {
        foreach ($tecnicosGroup as $lista)
            foreach ($lista as $t)
                $allTecs[] = $t;
    }

    $tecnicosSorted = [];
    foreach ($zonaOrder as $z) {
        foreach ($allTecs as $t) {
            if (($t['zona_nombre'] ?? '') === $z)
                $tecnicosSorted[] = $t;
        }
    }
    foreach ($allTecs as $t) {
        if (!in_array($t['zona_nombre'] ?? '', $zonaOrder))
            $tecnicosSorted[] = $t;
    }
    $seen = [];
    $tmp = [];
    foreach ($tecnicosSorted as $t) {
        if (!isset($seen[$t['TecnicoId']])) {
            $seen[$t['TecnicoId']] = true;
            $tmp[] = $t;
        }
    }
    $tecnicosSorted = $tmp;

    $zonaSpans = [];
    foreach ($tecnicosSorted as $t) {
        $z = $t['zona_nombre'] ?? 'Sin zona';
        $zonaSpans[$z] = ($zonaSpans[$z] ?? 0) + 1;
    }

    // ── Marcar el primer técnico de cada zona (para el divisor visual) ──
    $zonaStartTecIds = [];
    $prevZona = null;
    $primeraZona = true;
    foreach ($tecnicosSorted as $t) {
        $z = $t['zona_nombre'] ?? 'Sin zona';
        if ($z !== $prevZona) {
            if (!$primeraZona) {
                $zonaStartTecIds[(int) $t['TecnicoId']] = true;
            }
            $primeraZona = false;
            $prevZona = $z;
        }
    }

    $allTecsByZona = [];
    foreach ($allTecs as $t) {
        $allTecsByZona[$t['zona_nombre'] ?? 'Sin zona'][] = $t;
    }

    $rolId = (int) $usuario['rol_id'];
    $canCreate = in_array($rolId, [1, 2, 3, 4, 6, 7, 8, 9, 12]);
    $rolesNombres = ['', 'Call Center', 'Mesa de Control', 'Supervisor CC', 'Administrador', 'Encargado de Zona', 'Cajera', 'Cobranza', 'Gestor', 'Recuperación de clientes', 'Almacén', 'Técnico', 'Encargado vehicular'];
    $fechaHoy = date('Y-m-d');
    ?>
    <div class="container">

        <!-- ── Barra superior ───────────────────────────────────────── -->
        <div class="topbar">
            <h1>Incidentes de Clientes Residenciales</h1>
            <div class="topbar-right">
                <!--<div id="liveIndicator" title="Actualización en vivo de tabla">
                        <div class="live-dot"></div> En vivo
                    </div> -->
                <span>👤 <?= htmlspecialchars($usuario['nombre']) ?>
                    (<?= $rolesNombres[$rolId] ?? 'Rol ' . $rolId ?>)
                </span>

                <form method="GET" action="">
                    <input type="hidden" name="action" value="tablero">
                    <input type="date" name="fecha" value="<?= htmlspecialchars($fecha) ?>"
                        style="padding:4px 6px;font-size:12px;border:1px solid #ccc;">
                    <button type="submit" class="btn btn-primary" style="padding:5px 10px;">Ver</button>
                </form>

                <div class="dropdown" id="searchDropdown" style="position:relative;">
                    <div class="buscador-wrap" style="display:flex;">
                        <input type="text" id="searchTicketInput" placeholder="Buscar num. ticket…"
                            onkeydown="if(event.key==='Enter') buscarTicket()">
                        <button onclick="buscarTicket()">🔍</button>
                    </div>
                    <div class="search-dropdown" id="searchDropdownMenu"></div>
                </div>
                <div class="dropdown" id="menuDropdown">
                    <button class="dropdown-toggle" onclick="toggleMenu(event)">☰ Menú</button>
                    <div class="dropdown-menu" id="dropdownMenu">
                        <div class="menu-section">Tablero</div>
                        <a href="?action=tablero">📋 Tablero de hoy</a>

                        <?php if (in_array($rolId, [2, 4, 8])): ?>
                            <div class="menu-section">Gestión</div>
                        <?php endif; ?>
                        <?php if (in_array($rolId, [2, 4])): ?>
                            <a href="?action=horarios.panel">🕐 Gestión de Horarios</a>
                        <?php endif; ?>
                        <?php if (in_array($rolId, [2, 4, 8, 12])): ?>
                            <a href="?action=tecnicos.panel">⚙ Gestión de Técnicos</a>
                        <?php endif; ?>
                        <?php if (in_array($rolId, [2, 4, 5, 10, 11])): ?>
                            <a href="?action=mantenimiento">🛠️ Mantenimiento</a>
                        <?php endif; ?>
                        <?php if ($rolId === 4 || Roles::esSuper()): ?>
                            <a href="?action=admin.usuarios">👥 Gestión de Usuarios</a>
                            <a href="?action=admin.reporte">📊 Reporte de Tickets</a>
                        <?php endif; ?>
                        <?php if (in_array($rolId, [2, 4, 5, 6, 8, 10])): ?>
                            <a href="?action=cambios">📦 Almacén</a>
                        <?php endif; ?>
                        <?php $modo = 'menu';
                        require BASE_PATH . '/views/partials/cambiar_rol.php'; ?>
                        <div class="menu-section">Sesión</div>
                        <button class="menu-btn" onclick="document.getElementById('frmLogout').submit()">
                            🚪 Cerrar sesión
                        </button>
                    </div>
                </div>
                <form id="frmLogout" method="GET" action="" style="display:none;">
                    <input type="hidden" name="action" value="logout">
                </form>
                <form method="GET" action="">
                    <input type="hidden" name="action" value="logout">
                    <button type="submit" class="btn-logout">Salir</button>
                </form>
            </div>
        </div>

        <div id="bannerNotif">
            <span class="banner-text">🔔 Activa las notificaciones para recibir avisos.</span>
            <button class="btn-activar" onclick="pedirPermisoNotificaciones()">🔔 Activar notificaciones</button>
            <button class="btn-dismiss" onclick="document.getElementById('bannerNotif').style.display='none'">×</button>
        </div>

        <div style="text-align:left;margin-bottom:5px;font-weight:bold;">
            <?= date('d/m/Y', strtotime($fecha)) ?>
        </div>
        <?php
        $horaPorId = [];
        foreach ($horarios as $h) {
            $horaPorId[(int) $h['horario_id']] = substr($h['hora'], 0, 5);
        }

        $describirBloqueo = function (array $b) use ($horaPorId): string {
            $motivos = [
                'mecanico' => 'Mecánico',
                'vacaciones' => 'Vacaciones',
                'apoyo' => 'Apoyo',
                'reunion' => 'Reunión',
                'evento' => 'Evento',
                'no_se_presento' => 'No se presentó',
                'mtto' => 'Mantenimiento',
            ];
            $texto = $motivos[$b['motivo']] ?? ucfirst($b['motivo']);

            $horas = $b['horas_ids'] ?? json_decode($b['horas_json'] ?? '', true);
            if (is_array($horas)) {
                $nombres = array_map(fn($id) => $horaPorId[(int) $id] ?? $id, $horas);
                $texto .= ' (' . implode(', ', $nombres) . ')';
            }

            $desc = trim($b['descripcion'] ?? '');
            return $desc !== '' ? "$texto: $desc" : $texto;
        };
        ?>
        <!-- ── TABLA ─────────────────────────────────────────────────── -->
        <table>
            <thead>
                <tr>
                    <th rowspan="2">Hora</th>
                    <?php $iZona = 0;
                    foreach ($zonaSpans as $zonaNombre => $span):
                        $iZona++;
                        $divClassZona = ($iZona > 1) ? ' zona-divider' : '';
                        ?>
                        <th colspan="<?= $span ?>"
                            class="h-<?= strtolower(str_replace(' ', '_', $zonaNombre)) ?><?= $divClassZona ?>">
                            <?= htmlspecialchars($zonaNombre) ?>
                        </th>
                    <?php endforeach; ?>
                </tr>
                <tr>
                    <?php foreach ($tecnicosSorted as $t):
                        $tecId_h = (int) $t['TecnicoId'];

                        // Bloqueado completamente ese día (vacaciones/apoyo/mecánico/reunion/evento-todas-horas)
                        $bloqueadoTotal = !empty($bloqueosCelda[$tecId_h]['_todo']);

                        // Tiene AL MENOS algún bloqueo parcial (mecánico con horas específicas)
                        $bloqueadoParcial = false;
                        if (!$bloqueadoTotal && isset($bloqueosCelda[$tecId_h])) {
                            foreach ($bloqueosCelda[$tecId_h] as $k => $v) {
                                if (is_int($k)) {
                                    $bloqueadoParcial = true;
                                    break;
                                }
                            }
                        }

                        $thClass = $bloqueadoTotal ? 'col-nodisponible' : '';
                        $thClass .= isset($zonaStartTecIds[$tecId_h]) ? ' zona-divider' : '';

                        // Etiqueta de motivo desde el bloqueo activo en la fecha del tablero
                        $motivoLabel = '';
                        if (!empty($bloquesDia[$tecId_h][0]['motivo'])) {
                            $motivoLabel = $bloquesDia[$tecId_h][0]['motivo'];
                        }
                        ?>
                        <?php
                        $tooltip = [$t['TecnicoNombre']];
                        foreach ($bloquesDia[$tecId_h] ?? [] as $b) {
                            $tooltip[] = $describirBloqueo($b);
                        }
                        ?>
                        <th class="<?= $thClass ?>" title="<?= htmlspecialchars(implode("\n", $tooltip)) ?>">
                            <?= $t['TecnicoId'] ?>
                            <?php if ($bloqueadoTotal): ?>
                                <span class="badge-nodisponible">
                                    <?= $motivoLabel ? htmlspecialchars(ucfirst($motivoLabel)) : 'No disp.' ?>
                                </span>
                            <?php elseif ($bloqueadoParcial): ?>
                                <span class="badge-nodisponible" style="background:rgba(200,80,0,.35);">
                                    <?= $motivoLabel ? htmlspecialchars(ucfirst($motivoLabel)) : 'Parcial' ?>
                                </span>
                            <?php endif; ?>
                        </th>
                    <?php endforeach; ?>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($horarios as $h): ?>
                    <tr>
                        <td><?= htmlspecialchars(substr($h['hora'], 0, 5)) ?></td>

                        <?php foreach ($tecnicosSorted as $t):
                            $tecId = (int) $t['TecnicoId'];
                            $hId = (int) $h['horario_id'];

                            $bloqueTotal = !empty($bloqueosCelda[$tecId]['_todo']);
                            $bloqueEstaHora = !empty($bloqueosCelda[$tecId][$hId]);
                            $celdaBloqueada = $bloqueTotal || $bloqueEstaHora;

                            $ticket = $tickets[$tecId][$hId] ?? null;
                            $hasTicket = $ticket !== null;

                            $divClassCelda = isset($zonaStartTecIds[$tecId]) ? ' zona-divider' : '';

                            if ($celdaBloqueada):
                                $tips = [];
                                foreach ($bloquesDia[$tecId] ?? [] as $b) {
                                    $horas = $b['horas_ids'] ?? null;
                                    $desc = trim($b['descripcion'] ?? '');
                                    if ($desc !== '' && (!is_array($horas) || in_array($hId, array_map('intval', $horas), true))) {
                                        $tips[] = $desc;
                                    }
                                }
                                echo '<td class="cell-nodisponible' . $divClassCelda . '" title="'
                                    . htmlspecialchars(implode("\n", $tips)) . '"></td>';
                                continue;
                            endif;

                            $cellClass = 'cell-ticket' . ($hasTicket ? ' occupied' : '') . $divClassCelda;
                            if ($hasTicket) {
                                $numLlamadas = (int) ($ticket['total_llamadas'] ?? 0);
                                if (($ticket['estado'] ?? '') === 'terminado') {
                                    $cellClass .= ' estado-terminado';
                                } elseif ($numLlamadas >= 3) {
                                    $cellClass .= ' estado-rojo';
                                } elseif ($numLlamadas === 2) {
                                    $cellClass .= ' estado-segunda-llamada';
                                } elseif ($numLlamadas === 1) {
                                    $cellClass .= ' estado-primera-llamada';
                                }
                            }
                            ?>
                            <td class="<?= $cellClass ?>" data-tecnico-id="<?= $t['TecnicoId'] ?>"
                                data-tecnico-nombre="<?= htmlspecialchars($t['TecnicoNombre']) ?>"
                                data-horario-id="<?= $h['horario_id'] ?>"
                                data-horario="<?= htmlspecialchars(substr($h['hora'], 0, 5)) ?>"
                                data-fecha="<?= htmlspecialchars($fecha) ?>" <?= $hasTicket ? 'data-ticket-id="' . $ticket['ticket_id'] . '"' : '' ?>
                                data-can-create="<?= (!$hasTicket && $canCreate) ? '1' : '0' ?>"
                                onclick="handleCellClick(this)">
                                <?php if ($hasTicket): ?>
                                    <div class="icon-wrap"><?= getIconHtml($ticket, $userColorMap) ?></div>
                                    <?php if (!empty($ticket['calidad_hecha'])): ?>
                                        <span class="calidad-check">✔</span>
                                    <?php endif; ?>
                                <?php endif; ?>
                            </td>
                        <?php endforeach; ?>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>

        <!-- ── LISTA INFERIOR ────────────────────────────────────────── -->
        <div class="staff-lists">
            <?php
            $groups = [
                'Tabasco' => ['Centro', 'Chontalpa'],
                'Sierra' => ['Sierra'],
                'Interior de la República' => ['Carmen', 'Delicias', 'Allende', 'Merida'],
            ];
            foreach ($groups as $groupTitle => $zonas): ?>
                <div class="list-group">
                    <h3><?= $groupTitle ?></h3>
                    <?php foreach ($zonas as $z):
                        if (!isset($allTecsByZona[$z]))
                            continue; ?>
                        <strong><?= $z ?></strong>
                        <?php foreach ($allTecsByZona[$z] as $t):
                            $tecId = (int) $t['TecnicoId'];

                            $bActivo = $bloquesDiaHoy[$tecId][0] ?? null;
                            $disp = empty($bloquesDiaHoy[$tecId]);
                            $mot = $bActivo['motivo'] ?? '';
                            $esMtto = ($mot === 'mtto');
                            $liClass = $disp ? 'list-item' : 'list-item nodisponible';

                            $bId = $bActivo['bloqueo_id'] ?? '';
                            $bInicio = $bActivo['fecha_inicio'] ?? date('Y-m-d');
                            $bFin = $bActivo['fecha_fin'] ?? date('Y-m-d');
                            $bDesc = $bActivo['descripcion'] ?? '';
                            $bHoras = htmlspecialchars(is_array($bActivo['horas_ids'] ?? null) ? json_encode($bActivo['horas_ids']) : '');
                            ?>
                            <div class="<?= $liClass ?>">
                                <span class="id-num"><?= $t['TecnicoId'] ?></span>
                                <span class="list-item-nombre"><?= htmlspecialchars(strtoupper($t['TecnicoNombre'])) ?>
                                    <b><?= htmlspecialchars(strtoupper($t['num_telefono'])) ?></b> </span>
                                <?php if (!$disp && $mot): ?>
                                    <span class="motivo-tag">(<?= htmlspecialchars($esMtto ? 'Mtto' : $mot) ?>)</span>
                                <?php endif; ?>
                                <button class="btn-tecnico-status" data-tecnico-id="<?= $t['TecnicoId'] ?>"
                                    data-tecnico-nombre="<?= htmlspecialchars($t['TecnicoNombre']) ?>" data-bloqueo-id="<?= $bId ?>"
                                    data-motivo="<?= htmlspecialchars($mot) ?>" data-inicio="<?= $bInicio ?>"
                                    data-fin="<?= $bFin ?>" data-desc="<?= htmlspecialchars($bDesc) ?>" data-horas="<?= $bHoras ?>"
                                    onclick="openEditTecnicoModal(this)" <?= $esMtto ? 'disabled title="Bloqueo automático por Mantenimiento: se edita desde ese módulo"' : 'title="Cambiar disponibilidad"' ?>>✏️</button>
                            </div>
                        <?php endforeach; ?>
                    <?php endforeach; ?>
                </div>
            <?php endforeach; ?>

            <div class="list-group">
                <h3>Call center</h3>
                <?php
                $usuarioModel2 = new UsuarioModel();
                $todosUs = $usuarioModel2->getAll();
                $ccUsers = array_filter($todosUs, fn($u) => in_array($u['rol_id'], [1, 3]));
                $mesaUsers = array_filter($todosUs, fn($u) => $u['rol_id'] == 2);
                foreach ($ccUsers as $u): ?>
                    <div class="list-item <?= htmlspecialchars($u['color']) ?>">
                        <span class="list-item-nombre"><?= htmlspecialchars(strtoupper($u['nombre'])) ?></span>
                    </div>
                <?php endforeach; ?>
                <h3 style="margin-top:15px;">Mesa de control</h3>
                <?php foreach ($mesaUsers as $u): ?>
                    <div class="list-item <?= htmlspecialchars($u['color']) ?>">
                        <span class="list-item-nombre"><?= htmlspecialchars(strtoupper($u['nombre'])) ?></span>
                    </div>
                <?php endforeach; ?>

                <h3 style="margin-top:15px;">Ventas</h3>
                <?php
                $mesa2Users = array_filter($todosUs, fn($u) => $u['rol_id'] == 7);
                foreach ($mesa2Users as $u): ?>
                    <div class="list-item <?= htmlspecialchars($u['color']) ?>">
                        <span class="list-item-nombre" style="color: white;">
                            <?= htmlspecialchars(strtoupper($u['nombre'])) ?>
                        </span>
                    </div>
                <?php endforeach; ?>

                <h3 style="margin-top:15px;">Gestor</h3>
                <?php
                $mesa2Users = array_filter($todosUs, fn($u) => $u['rol_id'] == 8);
                foreach ($mesa2Users as $u): ?>
                    <div class="list-item <?= htmlspecialchars($u['color']) ?>">
                        <span class="list-item-nombre" style="color: white;">
                            <?= htmlspecialchars(strtoupper($u['nombre'])) ?>
                        </span>
                    </div>
                <?php endforeach; ?>
            </div>

        </div>
    </div>

    <!-- ══════════════════════════ MODAL TICKET ══════════════════════════ -->
    <div class="modal-overlay" id="modalOverlay">
        <div class="modal-box">
            <div class="modal-header">
                <h3 id="modalTitle">Registrar Ticket</h3>
                <button class="modal-close" onclick="closeModal('modalOverlay')">×</button>
            </div>
            <div class="modal-body">
                <div class="modal-meta" id="modalMeta"></div>
                <div class="feedback" id="modalFeedback"></div>
                <input type="hidden" id="fTicketId">
                <input type="hidden" id="fFecha">
                <input type="hidden" id="fHorarioId">
                <input type="hidden" id="fTecnicoId">
                <label>Nombre del Cliente</label>
                <input type="text" id="fCliente" maxlength="255" placeholder="Nombre completo">
                <label>Colonia</label>
                <input type="text" id="fColonia" maxlength="255" placeholder="Nombre de la colonia">
                <label>Número de Ticket</label>
                <input type="text" id="fTicketNum" maxlength="255" placeholder="Ej. TKT-00123">
                <label>Descripción del Incidente</label>
                <textarea id="fDescripcion" maxlength="255" placeholder="Describe el incidente..."></textarea>

                <?php if ($rolId === 9): ?>
                    <!-- Rol 9: único que crea tipo 2 (Retiro de equipo). Sin selector, valor forzado. -->
                    <input type="hidden" id="fTipoTicket" value="2">
                <?php elseif (in_array($rolId, [6, 8], true)): ?>
                    <label>Tipo de Ticket</label>
                    <select id="fTipoTicket" onchange="toggleCamposEspeciales()">
                        <option value="1">Ticket</option>
                        <option value="3">Instalación</option>
                    </select>
                <?php else: ?>
                    <!-- Oculto para todos los demás usuarios para que envíen el valor por defecto -->
                    <input type="hidden" id="fTipoTicket" value="1">
                <?php endif; ?>

                <div id="wrapCajaPuerto" style="display:none;">
                    <label>Caja y puerto liberado</label>
                    <input type="text" id="fCajaPuerto" maxlength="255" placeholder="Ej. Caja 3, Puerto 12">
                    <button id="btnGuardarCajaPuerto" onclick="guardarCajaPuerto()" style="display:none; margin-top:6px; padding:5px 14px; font-size:11px;
                        background:#1a4d6d; color:#fff; border:none; cursor:pointer;">
                        💾
                    </button>
                </div>

                <label>Teléfono de Contacto (10 dígitos)</label>
                <input type="tel" id="fTelefono" maxlength="10" placeholder="9931234567">

                <div id="rescheduleResult">
                    <strong>✅ Ticket reagendado para:</strong>
                    <div class="new-slot" id="rescheduleSlot"></div>
                </div>

                <div class="llamadas-section" id="llamadasSection" style="display:none;">
                    <h4>📞 Registro de Llamadas</h4>
                    <?php for ($n = 1; $n <= 3; $n++): ?>
                        <fieldset class="llamada-bloque" id="llamadaBloque<?= $n ?>">
                            <legend>Llamada <?= $n ?></legend>
                            <div class="llamada-fields">
                                <div>
                                    <label>Respuesta del Técnico</label>
                                    <textarea id="lTecnico<?= $n ?>" maxlength="255"
                                        placeholder="Respuesta del técnico..."></textarea>
                                </div>
                                <div>
                                    <label>Respuesta del Cliente</label>
                                    <textarea id="lCliente<?= $n ?>" maxlength="255"
                                        placeholder="Respuesta del cliente..."></textarea>
                                </div>
                            </div>
                            <button class="btn-save-llamada" onclick="saveLlamada(<?= $n ?>)">💾 Guardar Llamada
                                <?= $n ?></button>
                            <span class="llamada-status" id="lStatus<?= $n ?>"></span>
                        </fieldset>
                    <?php endfor; ?>
                    <!-- Llamada de Calidad -->
                    <fieldset class="llamada-bloque" id="llamadaBloque4" style="border-color:#1a7a4a;">
                        <legend style="color:#1a7a4a;">⭐ Llamada de Calidad</legend>
                        <div>
                            <label>Respuesta del Cliente</label>
                            <textarea id="lCliente4" maxlength="255" placeholder="Respuesta del cliente..."></textarea>
                        </div>
                        <button class="btn-save-llamada" style="background:#1a7a4a;" onclick="saveLlamada(4)">Guardar
                            Llamada de Calidad</button>
                        <span class="llamada-status" id="lStatus4"></span>
                    </fieldset>
                </div>
            </div>
            <div class="modal-footer" id="modalFooter"></div>
        </div>
    </div>

    <!-- ══════════════════════ MODAL REAGENDAR ══════════════════════ -->
    <div class="modal-overlay" id="modalReagendar">
        <div class="modal-box" style="width:480px;">
            <div class="modal-header">
                <h3>Reagendar Ticket</h3>
                <button class="modal-close" onclick="closeModal('modalReagendar')">×</button>
            </div>
            <div class="modal-body">
                <div class="feedback" id="reagendarFeedback"></div>
                <input type="hidden" id="rTicketId">
                <div class="reagendar-info" id="reagendarInfo"></div>
                <div class="reagendar-step active" id="rStep1">
                    <div class="dias-selector">
                        <label>Buscar en los próximos:</label>
                        <select id="rDias">
                            <option value="3">3 días laborables</option>
                            <option value="5" selected>5 días laborables</option>
                            <option value="7">7 días laborables</option>
                            <option value="10">10 días laborables</option>
                            <option value="14">14 días laborables</option>
                        </select>
                        <button class="btn btn-primary" style="padding:5px 12px;" onclick="cargarSlots()">Buscar
                            slots</button>
                    </div>
                    <div id="rSlotsContainer">
                        <p style="font-size:11px;color:#888;">Selecciona el rango y haz clic en "Buscar slots".</p>
                    </div>
                    <button class="btn-auto-reschedule" onclick="reagendarAutomatico()">
                        ⚡ Reagendar automáticamente al siguiente slot del mismo técnico
                    </button>
                </div>
                <div class="reagendar-step" id="rStep2">
                    <p style="font-size:12px;">¿Confirmar el reagendado?</p>
                    <div id="rConfirmInfo"
                        style="background:#f0f7ff;border:1px solid #1a4d6d;padding:10px;font-size:12px;border-radius:3px;">
                    </div>
                </div>
            </div>
            <div class="modal-footer" id="reagendarFooter">
                <button class="btn btn-secondary" onclick="closeModal('modalReagendar')">Cancelar</button>
            </div>
        </div>
    </div>

    <!-- ══════════════ MODAL DISPONIBILIDAD TÉCNICO ══════════════ -->
    <div class="modal-overlay" id="modalTecnico">
        <div class="modal-box" style="width:460px;">
            <div class="modal-header">
                <h3>Disponibilidad del Técnico</h3>
                <button class="modal-close" onclick="closeModal('modalTecnico')">×</button>
            </div>
            <div class="modal-body">
                <div class="feedback" id="tecnicoFeedback"></div>
                <input type="hidden" id="tTecnicoId">
                <input type="hidden" id="tBloqueoId">
                <p id="tTecnicoNombre" style="font-weight:bold;margin:0 0 12px;font-size:13px;color:#1a4d6d;"></p>

                <label>Estado de disponibilidad</label>
                <select id="tMotivo" onchange="onTablMotivoChange()">
                    <option value="">✅ Disponible</option>
                    <option value="apoyo">🔧 No disponible — Apoyo</option>
                    <option value="vacaciones">🏖 No disponible — Vacaciones</option>
                    <option value="mecanico">🔴 No disponible — Mecánico</option>
                    <option value="no_se_presento">⚫ No se presentó</option>
                    <option value="reunion">📅 No disponible — Reunion</option>
                    <option value="evento">📅 No disponible — Evento</option>
                </select>

                <div id="tCamposFechas" class="campos-motivo-t" style="margin-top:10px;">
                    <div class="fechas-row-sm">
                        <div>
                            <label>Fecha de inicio</label>
                            <input type="date" id="tFechaInicio">
                        </div>
                        <div>
                            <label>Fecha final</label>
                            <input type="date" id="tFechaFin">
                        </div>
                    </div>
                </div>

                <div id="tCamposHoras" class="campos-horas-t" style="margin-top:10px;">
                    <label>Horas a bloquear</label>
                    <div class="horas-grid-sm" id="tHorasGrid"></div>
                </div>

                <div id="tCamposDesc" class="campos-motivo-t" style="margin-top:10px; display:none;">
                    <label>Motivo / Descripción</label>
                    <textarea id="tDescripcion" maxlength="500" style="min-height:55px;"
                        placeholder="Escribe el motivo..."></textarea>
                </div>
            </div>
            <div class="modal-footer">
                <button class="btn btn-secondary" onclick="closeModal('modalTecnico')">Cancelar</button>
                <button class="btn btn-primary" onclick="saveTecnicoStatus()">Guardar</button>
            </div>
        </div>
    </div>


    <!-- ══════════════ MODAL MATERIALES (rol 6) ══════════════ -->
    <div class="modal-overlay" id="modalMateriales">
        <div class="modal-box" style="width:500px;">
            <div class="modal-header">
                <h3>📦 Registro de Materiales</h3>
                <button class="modal-close" onclick="closeModal('modalMateriales')">×</button>
            </div>
            <div class="modal-body">
                <div class="feedback" id="materialesFeedback"></div>
                <input type="hidden" id="mTicketId">

                <div id="materialesLoading" style="text-align:center;padding:20px;color:#888;font-size:12px;">
                    Cargando materiales...
                </div>

                <div id="materialesContenido" style="display:none;">
                    <p style="font-size:11px;color:#555;margin:0 0 12px;">
                        Escribe la cantidad utilizada de cada material (ej: <em>2 pzas</em>, <em>3 mt</em>, <em>500
                            g</em>).
                        Deja vacío si no se utilizó.
                    </p>
                    <table style="width:100%;border-collapse:collapse;" id="materialesTabla">
                        <thead>
                            <tr>
                                <th style="background:#1a4d6d;color:#fff;padding:6px 9px;
                                       text-align:left;font-size:11px;">Material</th>
                                <th style="background:#1a4d6d;color:#fff;padding:6px 9px;
                                       text-align:left;font-size:11px;width:160px;">Cantidad utilizada</th>
                            </tr>
                        </thead>
                        <tbody id="materialesTbody"></tbody>
                    </table>
                </div>
            </div>
            <div class="modal-footer">
                <button class="btn btn-secondary" onclick="closeModal('modalMateriales')">Cancelar</button>
                <button class="btn btn-primary" id="btnGuardarMateriales" onclick="guardarMateriales()"
                    style="display:none;">
                    Guardar
                </button>
            </div>
        </div>
    </div>

    <script>
        const ROL_ID = <?= (int) $rolId ?>;
        const ES_TECNICO = ROL_ID === 11;
        const USUARIO_ID = <?= (int) $usuario['id'] ?>;
        const BASE_URL = '<?= BASE_URL ?>';
        const FECHA_HOY_SERVIDOR = '<?= $fechaHoy ?>';
        const FECHA_TABLERO = '<?= htmlspecialchars($fecha) ?>';
        const HORARIOS_SISTEMA = <?= json_encode(array_values($horarios)) ?>;

        /* ── Menú ─────────────────────────────────────────────────── */
        function toggleMenu(e) {
            e.stopPropagation();
            document.getElementById('dropdownMenu').classList.toggle('open');
        }
        document.addEventListener('click', () => document.getElementById('dropdownMenu').classList.remove('open'));

        /* ── Lápiz técnico (rol 2 y 6) ──────────────────────────────── */
        if (ROL_ID === 2 || ROL_ID === 6 || ROL_ID === 8 || ROL_ID === 12) {
            document.querySelectorAll('.btn-tecnico-status').forEach(b => b.style.display = 'inline-block');
        }

        /* ══════════════════════════════════════════════════════════
           MODAL TICKET
        ══════════════════════════════════════════════════════════ */
        function handleCellClick(cell) {
            const hasTicket = cell.classList.contains('occupied');
            const canCreate = cell.dataset.canCreate === '1';
            if (hasTicket) openViewMode(parseInt(cell.dataset.ticketId));
            else if (canCreate) openCreateMode(cell);
        }

        function actualizarEstadoLlamada(n, tecnicoVal, clienteVal, yaGuardada) {
            const inputTecnico = document.getElementById(`lTecnico${n}`);
            const inputCliente = document.getElementById(`lCliente${n}`);
            const bloque = document.getElementById(`llamadaBloque${n}`);
            const status = document.getElementById(`lStatus${n}`);
            const btnSave = bloque.querySelector('.btn-save-llamada');

            // Si no existe el campo técnico (llamada de Calidad), se considera "completo" en ese campo
            const tecnicoListo = inputTecnico ? (tecnicoVal || '').trim() !== '' : true;
            const clienteListo = (clienteVal || '').trim() !== '';

            if (inputTecnico) {
                if (tecnicoListo) inputTecnico.setAttribute('readonly', true);
                else inputTecnico.removeAttribute('readonly');
            }
            if (clienteListo) inputCliente.setAttribute('readonly', true);
            else inputCliente.removeAttribute('readonly');

            const completo = tecnicoListo && clienteListo;

            if (completo) {
                bloque.classList.add('llamada-guardada');
                status.textContent = '✓ Guardada';
                status.style.color = '#155724';
                if (btnSave) btnSave.style.display = 'none';
            } else if (yaGuardada) {
                bloque.classList.remove('llamada-guardada');
                status.textContent = inputTecnico ? 'En espera de respuesta del cliente.' : '';
                status.style.color = '#856404';
                if (btnSave) btnSave.style.display = 'inline-block';
            } else {
                bloque.classList.remove('llamada-guardada');
                status.textContent = '';
                if (btnSave) btnSave.style.display = 'inline-block';
            }
        }

        function openCreateMode(cell) {
            resetModal();
            document.getElementById('modalTitle').textContent = 'Registrar Ticket';
            document.getElementById('modalMeta').textContent =
                `Técnico: ${cell.dataset.tecnicoNombre} | Horario: ${cell.dataset.horario} | Fecha: ${formatDate(cell.dataset.fecha)}`;
            document.getElementById('fFecha').value = cell.dataset.fecha;
            document.getElementById('fHorarioId').value = cell.dataset.horarioId;
            document.getElementById('fTecnicoId').value = cell.dataset.tecnicoId;
            document.getElementById('llamadasSection').style.display = 'none';
            document.getElementById('rescheduleResult').style.display = 'none';
            setFieldsReadonly(false);
            document.getElementById('modalFooter').innerHTML = `
        <button class="btn btn-secondary" onclick="closeModal('modalOverlay')">Cancelar</button>
        <button class="btn btn-primary" onclick="saveTicket()">Guardar</button>
    `;
            openModal('modalOverlay');

            if (document.getElementById('fTipoTicket')) {
                document.getElementById('fTipoTicket').value = (ROL_ID === 9) ? '2' : '1';
            }
            document.getElementById('fCajaPuerto').value = '';
            toggleCamposEspeciales();
        }

        async function openViewMode(ticketId) {
            resetModal();
            document.getElementById('modalTitle').textContent = 'Detalle del Ticket';
            setFieldsReadonly(true);

            const res = await fetch(`${BASE_URL}?action=ticket.show&id=${ticketId}`);
            const json = await res.json();
            if (!json.success) {
                showFeedback('No se pudo cargar el ticket.', 'error');
                openModal('modalOverlay');
                return;
            }

            const t = json.data;
            if (document.getElementById('fTipoTicket')) {
                document.getElementById('fTipoTicket').value = t.tipo_ticket || '1';
            }
            document.getElementById('fCajaPuerto').value = t.caja_puerto || '';
            toggleCamposEspeciales();
            const btnCaja = document.getElementById('btnGuardarCajaPuerto');
            btnCaja.style.display = (ROL_ID === 9 && parseInt(t.tipo_ticket) === 2) ? 'block' : 'none';
            document.getElementById('modalMeta').textContent =
                `Ticket #${t.ticket_id} | Registrado por: ${t.agente_nombre}`;

            document.getElementById('fTicketId').value = t.ticket_id;
            document.getElementById('fFecha').value = t.fecha;
            document.getElementById('fHorarioId').value = t.horario_id;
            document.getElementById('fTecnicoId').value = t.tecnico_id;
            document.getElementById('fCliente').value = t.Cliente;
            document.getElementById('fColonia').value = t.colonia;
            document.getElementById('fTicketNum').value = t.Ticket;
            document.getElementById('fDescripcion').value = t.Descripcion;
            document.getElementById('fTelefono').value = t.Telefono;
            document.getElementById('rescheduleResult').style.display = 'none';

            if (ES_TECNICO) {
                document.getElementById('llamadasSection').style.display = 'none';
                document.getElementById('btnGuardarCajaPuerto').style.display = 'none';
                document.getElementById('modalFooter').innerHTML =
                    `<button class="btn btn-secondary" onclick="closeModal('modalOverlay')">Cerrar</button>`;
                openModal('modalOverlay');
                return;
            }

            const soloLectura = (ROL_ID === 5);

            if (soloLectura) {
                document.getElementById('llamadasSection').style.display = 'block';
                for (let n = 1; n <= 4; n++) {
                    const ll = (t.llamadas && t.llamadas[n]) || {};
                    const inputTecnico = document.getElementById(`lTecnico${n}`);
                    const inputCliente = document.getElementById(`lCliente${n}`);

                    if (inputTecnico) inputTecnico.value = ll.respuesta_tecnico || '';
                    inputCliente.value = ll.respuesta_cliente || '';

                    actualizarEstadoLlamada(n, ll.respuesta_tecnico || '', ll.respuesta_cliente || '', !!ll.llamada_id);
                }
            } else {
                document.getElementById('llamadasSection').style.display = 'block';
                for (let n = 1; n <= 4; n++) {
                    const ll = (t.llamadas && t.llamadas[n]) || {};
                    const inputTecnico = document.getElementById(`lTecnico${n}`);
                    const inputCliente = document.getElementById(`lCliente${n}`);

                    if (inputTecnico) inputTecnico.value = ll.respuesta_tecnico || '';
                    inputCliente.value = ll.respuesta_cliente || '';

                    actualizarEstadoLlamada(n, ll.respuesta_tecnico || '', ll.respuesta_cliente || '', !!ll.llamada_id);
                }
            }

            let footer = `<button class="btn btn-secondary" onclick="closeModal('modalOverlay')">Cerrar</button>`;
            // Botón Materiales: sólo rol 6, sólo en tickets tipo cuadrado (rol agente != 2, tipo_ticket == 1)
            // Determinar si el ticket es visualmente un cuadrado
            const esCuadrado = parseInt(t.tipo_ticket || 1) === 3
                || (parseInt(t.tipo_ticket || 1) !== 2 && (t.agente_rol === 2 || t.agente_rol === 7));

            // Botón Materiales: sólo rol 6 y estrictamente en tickets cuadrados
            if (ROL_ID === 6 && esCuadrado) {
                footer += `<button class="btn btn-primary" onclick="abrirModalMateriales(${t.ticket_id})">Materiales</button>`;
            }
            footer += `<button class="btn btn-danger" onclick="deleteTicket(${t.ticket_id})">Eliminar</button>`;

            if (!soloLectura) {
                footer += `<button class="btn btn-reschedule" onclick="abrirModalReagendar(${t.ticket_id}, '${t.agente_nombre}', ${t.tecnico_id})">🔄 Reagendar</button>`;
                if (t.can_edit) footer += `<button class="btn btn-warning" onclick="enableEdit()">Editar</button>`;
                const esTerminado = t.estado === 'terminado';
                if (esTerminado) {
                    footer += `<button class="btn btn-completado activo" onclick="toggleEstado(${t.ticket_id}, null)">Reabrir</button>`;
                } else {
                    footer += `<button class="btn btn-completado" onclick="toggleEstado(${t.ticket_id}, 'terminado')">Terminar</button>`;
                }
            }
            document.getElementById('modalFooter').innerHTML = footer;
            openModal('modalOverlay');
        }

        function enableEdit() {
            setFieldsReadonly(false);
            document.getElementById('modalTitle').textContent = 'Editar Ticket';
            document.getElementById('modalFooter').innerHTML = `
        <button class="btn btn-secondary" onclick="closeModal('modalOverlay')">Cancelar</button>
        <button class="btn btn-primary" onclick="updateTicket()">Guardar Cambios</button>
    `;
        }

        /* ══════════════════════════════════════════════════════════
           MODAL REAGENDAR
        ══════════════════════════════════════════════════════════ */
        let _slotPendiente = null;

        async function deleteTicket(ticketId) {
            if (!confirm('¿Estás seguro de que deseas eliminar este ticket? Esta acción no se puede deshacer.')) return;
            const res = await fetch(`${BASE_URL}?action=ticket.delete`, {
                method: 'POST', headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ ticket_id: ticketId })
            });
            const json = await res.json();
            if (json.success) {
                showFeedback('Ticket eliminado correctamente.', 'success');
                setTimeout(() => { closeModal('modalOverlay'); syncTablero(); }, 900);
            } else {
                showFeedback(json.message || 'Error al eliminar el ticket.', 'error');
            }
        }

        function toggleCamposEspeciales() {
            const el = document.getElementById('fTipoTicket');
            const val = el ? el.value : '1';
            document.getElementById('wrapCajaPuerto').style.display = (val === '2') ? 'block' : 'none';
        }

        function abrirModalReagendar(ticketId, agenteName, tecnicoIdActual) {
            _slotPendiente = null;
            window._tecnicoIdActual = tecnicoIdActual;
            document.getElementById('rTicketId').value = ticketId;
            document.getElementById('reagendarFeedback').className = 'feedback';
            document.getElementById('reagendarFeedback').textContent = '';
            document.getElementById('reagendarInfo').textContent =
                `Ticket #${ticketId} — Elige un nuevo técnico y horario disponible.`;
            document.getElementById('rSlotsContainer').innerHTML =
                '<p style="font-size:11px;color:#888;">Selecciona el rango y haz clic en "Buscar slots".</p>';
            document.getElementById('rDias').value = '5';
            mostrarPasoReagendar(1);
            document.getElementById('reagendarFooter').innerHTML =
                `<button class="btn btn-secondary" onclick="closeModal('modalReagendar')">Cancelar</button>`;
            openModal('modalReagendar');
        }

        function mostrarPasoReagendar(n) {
            document.querySelectorAll('.reagendar-step').forEach(el => el.classList.remove('active'));
            document.getElementById(`rStep${n}`).classList.add('active');
        }

        async function cargarSlots() {
            const ticketId = parseInt(document.getElementById('rTicketId').value);
            const dias = parseInt(document.getElementById('rDias').value);
            const container = document.getElementById('rSlotsContainer');
            container.innerHTML = '<div class="slot-loading">⏳ Buscando horarios disponibles...</div>';
            try {
                const res = await fetch(`${BASE_URL}?action=ticket.getSlots&id=${ticketId}&dias=${dias}`, { cache: 'no-store' });
                const json = await res.json();
                if (!json.success || !json.data.tecnicos.length) {
                    container.innerHTML = '<div class="slot-empty">⚠ No se encontraron horarios disponibles en el período seleccionado.</div>';
                    return;
                }
                renderSlots(json.data.tecnicos, ticketId);
            } catch {
                container.innerHTML = '<div class="slot-empty">✗ Error al consultar los horarios. Intenta de nuevo.</div>';
            }
        }

        function renderSlots(tecnicos, ticketId) {
            const container = document.getElementById('rSlotsContainer');
            let tecHtml = '<label style="font-size:11px;font-weight:bold;margin-top:0;">Técnico:</label>';
            tecHtml += '<select id="rSelectTecnico" onchange="actualizarSlots()" style="margin-bottom:10px;">';
            tecnicos.forEach(tec => {
                const seleccionado = (tec.tecnico_id === window._tecnicoIdActual) ? 'selected' : '';
                tecHtml += `<option value="${tec.tecnico_id}" ${seleccionado}
                        data-zona="${tec.zona_nombre}"
                        data-slots='${JSON.stringify(tec.slots)}'>
                        ${tec.nombre} (${tec.zona_nombre})
                    </option>`;
            });
            tecHtml += '</select>';
            tecHtml += '<label style="font-size:11px;font-weight:bold;">Fecha y horario disponible:</label>';
            tecHtml += '<select id="rSelectSlot"></select>';
            tecHtml += `<div style="margin-top:12px;">
        <button class="btn btn-primary" style="width:100%;" onclick="prepararConfirmacion()">
            Confirmar selección →
        </button>
    </div>`;
            container.innerHTML = tecHtml;
            window._slotsData = tecnicos;
            actualizarSlots();
        }

        function actualizarSlots() {
            const tecSelect = document.getElementById('rSelectTecnico');
            if (!tecSelect) return;
            const tecId = parseInt(tecSelect.value);
            const tec = window._slotsData?.find(t => t.tecnico_id === tecId);
            const slotSel = document.getElementById('rSelectSlot');
            if (!slotSel) return;
            slotSel.innerHTML = '';
            (tec?.slots || []).forEach(s => {
                const opt = document.createElement('option');
                opt.value = JSON.stringify({ horario_id: s.horario_id, fecha: s.fecha });
                opt.textContent = `${s.fecha_fmt} — ${s.hora}`;
                slotSel.appendChild(opt);
            });
        }

        function prepararConfirmacion() {
            const tecSelect = document.getElementById('rSelectTecnico');
            const slotSelect = document.getElementById('rSelectSlot');
            if (!tecSelect || !slotSelect || !slotSelect.value) {
                mostrarFeedbackReagendar('Selecciona un técnico y un horario.', 'error'); return;
            }
            const tecId = parseInt(tecSelect.value);
            const tecNombre = tecSelect.options[tecSelect.selectedIndex].textContent;
            const slotData = JSON.parse(slotSelect.value);
            const slotLabel = slotSelect.options[slotSelect.selectedIndex].textContent;
            _slotPendiente = { tecnico_id: tecId, horario_id: slotData.horario_id, fecha: slotData.fecha, tecNombre, slotLabel };
            document.getElementById('rConfirmInfo').innerHTML = `
        <strong>Técnico:</strong> ${tecNombre}<br>
        <strong>Nuevo horario:</strong> ${slotLabel}
    `;
            mostrarPasoReagendar(2);
            document.getElementById('reagendarFooter').innerHTML = `
        <button class="btn btn-secondary" onclick="mostrarPasoReagendar(1)">← Volver</button>
        <button class="btn btn-primary" onclick="confirmarReagendado()">✅ Confirmar</button>
    `;
        }

        async function confirmarReagendado() {
            if (!_slotPendiente) return;
            const ticketId = parseInt(document.getElementById('rTicketId').value);
            const payload = {
                ticket_id: ticketId, tecnico_id: _slotPendiente.tecnico_id,
                horario_id: _slotPendiente.horario_id, fecha: _slotPendiente.fecha,
            };
            const res = await fetch(`${BASE_URL}?action=ticket.reschedule`, {
                method: 'POST', headers: { 'Content-Type': 'application/json' }, body: JSON.stringify(payload),
            });
            const json = await res.json();
            if (json.success) {
                const d = json.data;
                document.getElementById('fFecha').value = d.nueva_fecha;
                document.getElementById('fHorarioId').value = d.nuevo_horario_id;
                document.getElementById('rescheduleSlot').textContent = `${d.nueva_fecha_fmt} a las ${d.nueva_hora} hrs`;
                document.getElementById('rescheduleResult').style.display = 'block';
                closeModal('modalReagendar');
                const btnR = document.querySelector('#modalFooter .btn-reschedule');
                if (btnR) btnR.style.display = 'none';

                mostrarFeedbackReagendar('✓ Reagendado correctamente.', 'success');
                document.getElementById('modalOverlay').addEventListener('click', () => syncTablero(), { once: true });
            } else {
                mostrarPasoReagendar(1);
                mostrarFeedbackReagendar(json.message || 'Error al reagendar.', 'error');
                document.getElementById('reagendarFooter').innerHTML =
                    `<button class="btn btn-secondary" onclick="closeModal('modalReagendar')">Cancelar</button>`;
            }
        }

        async function reagendarAutomatico() {
            const ticketId = parseInt(document.getElementById('rTicketId').value);
            mostrarFeedbackReagendar('⏳ Buscando siguiente slot disponible...', 'info');
            const res = await fetch(`${BASE_URL}?action=ticket.reschedule`, {
                method: 'POST', headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ ticket_id: ticketId }),
            });
            const json = await res.json();
            if (json.success) {
                const d = json.data;
                document.getElementById('fFecha').value = d.nueva_fecha;
                document.getElementById('fHorarioId').value = d.nuevo_horario_id;
                document.getElementById('rescheduleSlot').textContent = `${d.nueva_fecha_fmt} a las ${d.nueva_hora} hrs`;
                document.getElementById('rescheduleResult').style.display = 'block';
                closeModal('modalReagendar');
                const btnR = document.querySelector('#modalFooter .btn-reschedule');
                if (btnR) btnR.style.display = 'none';
                document.getElementById('modalOverlay').addEventListener('click', () => syncTablero(), { once: true });
            } else {
                mostrarFeedbackReagendar(json.message || 'No se encontró slot disponible.', 'error');
            }
        }

        function mostrarFeedbackReagendar(msg, tipo) {
            const el = document.getElementById('reagendarFeedback');
            el.textContent = msg; el.className = 'feedback ' + tipo;
        }

        /* ── Guardar ticket ─────────────────────────────────────── */
        async function saveTicket() {
            const payload = buildPayload();
            if (!validatePayload(payload)) return;
            const res = await fetch(`${BASE_URL}?action=ticket.store`, {
                method: 'POST', headers: { 'Content-Type': 'application/json' }, body: JSON.stringify(payload),
            });
            const json = await res.json();
            if (json.success) {
                showFeedback('Ticket registrado.', 'success');
                setTimeout(() => { closeModal('modalOverlay'); syncTablero(); }, 900);
            }
            else showFeedback(json.message || 'Error al guardar.', 'error');
        }

        async function updateTicket() {
            const payload = buildPayload();
            payload.ticket_id = parseInt(document.getElementById('fTicketId').value);
            if (!validatePayload(payload)) return;
            const res = await fetch(`${BASE_URL}?action=ticket.update`, {
                method: 'POST', headers: { 'Content-Type': 'application/json' }, body: JSON.stringify(payload),
            });
            const json = await res.json();
            if (json.success) {
                showFeedback('Ticket actualizado.', 'success');
                setTimeout(() => { closeModal('modalOverlay'); syncTablero(); }, 900);
            }
            else showFeedback(json.message || 'Error al actualizar.', 'error');
        }

        async function saveLlamada(n) {
            const ticketId = parseInt(document.getElementById('fTicketId').value);
            if (!ticketId) return;

            const tecnicoField = document.getElementById(`lTecnico${n}`);
            const respuestaTecnico = tecnicoField ? tecnicoField.value.trim() : '';
            const respuestaCliente = document.getElementById(`lCliente${n}`).value.trim();

            if (!respuestaTecnico && !respuestaCliente) {
                const st = document.getElementById(`lStatus${n}`);
                st.textContent = 'Escribe una respuesta antes de guardar.';
                st.style.color = '#c0392b';
                return;
            }

            const payload = {
                ticket_id: ticketId,
                no_llamada: n,
                respuesta_tecnico: respuestaTecnico,
                respuesta_cliente: respuestaCliente,
                es_calidad: (n === 4) ? 1 : 0,
            };
            const res = await fetch(`${BASE_URL}?action=llamada.upsert`, {
                method: 'POST', headers: { 'Content-Type': 'application/json' }, body: JSON.stringify(payload),
            });
            const json = await res.json();

            if (json.success) {
                actualizarEstadoLlamada(n, respuestaTecnico, respuestaCliente, true);
                syncTablero();
            } else {
                const st = document.getElementById(`lStatus${n}`);
                st.textContent = json.message || '✗ Error'; st.style.color = '#721c24';
            }
        }

        function buildPayload() {
            return {
                fecha: document.getElementById('fFecha').value,
                horario_id: parseInt(document.getElementById('fHorarioId').value),
                tecnico_id: parseInt(document.getElementById('fTecnicoId').value),
                cliente: document.getElementById('fCliente').value.trim(),
                colonia: document.getElementById('fColonia').value.trim(),
                ticket_num: document.getElementById('fTicketNum').value.trim(),
                descripcion: document.getElementById('fDescripcion').value.trim(),
                telefono: document.getElementById('fTelefono').value.trim(),
                tipo_ticket: document.getElementById('fTipoTicket') ? parseInt(document.getElementById('fTipoTicket').value) : 1,
                caja_puerto: document.getElementById('fCajaPuerto') ? document.getElementById('fCajaPuerto').value.trim() : ''
            };
        }
        function validatePayload(p) {
            if (!p.cliente || !p.ticket_num || !p.descripcion || !p.telefono) {
                showFeedback('Todos los campos son obligatorios.', 'error'); return false;
            }
            if (!/^\d{10}$/.test(p.telefono)) {
                showFeedback('El teléfono debe tener exactamente 10 dígitos.', 'error'); return false;
            }
            return true;
        }
        function setFieldsReadonly(ro) {
            ['fCliente', 'fColonia', 'fTicketNum', 'fDescripcion', 'fTelefono'].forEach(id => {
                const el = document.getElementById(id);
                ro ? el.setAttribute('readonly', true) : el.removeAttribute('readonly');
            });

            if (document.getElementById('fTipoTicket') && document.getElementById('fTipoTicket').tagName === 'SELECT') {
                document.getElementById('fTipoTicket').disabled = ro;
            }
            // El usuario 2 siempre puede editar caja/puerto (se llena después con datos del técnico)
            document.getElementById('fCajaPuerto').readOnly = (ro && ROL_ID !== 9);
        }

        function resetModal() {
            ['fTicketId', 'fFecha', 'fHorarioId', 'fTecnicoId',
                'fCliente', 'fColonia', 'fTicketNum', 'fDescripcion', 'fTelefono'].forEach(id =>
                    document.getElementById(id).value = ''
                );
            for (let n = 1; n <= 4; n++) {
                const tecnicoEl = document.getElementById(`lTecnico${n}`);
                if (tecnicoEl) {
                    tecnicoEl.value = '';
                    tecnicoEl.removeAttribute('readonly');
                }
                document.getElementById(`lCliente${n}`).value = '';
                document.getElementById(`lStatus${n}`).textContent = '';
                document.getElementById(`llamadaBloque${n}`).classList.remove('llamada-guardada');
                document.getElementById(`lCliente${n}`).removeAttribute('readonly');
                const btnSave = document.querySelector(`#llamadaBloque${n} .btn-save-llamada`);
                if (btnSave) btnSave.style.display = 'inline-block';
            }
            document.getElementById('rescheduleResult').style.display = 'none';
            document.getElementById('fCajaPuerto').value = '';
            document.getElementById('btnGuardarCajaPuerto').style.display = 'none'; // <- nuevo
            const fb = document.getElementById('modalFeedback');
            fb.className = 'feedback'; fb.textContent = '';
        }

        async function guardarCajaPuerto() {
            const ticketId = parseInt(document.getElementById('fTicketId').value);
            if (!ticketId) return;
            const cajaPuerto = document.getElementById('fCajaPuerto').value.trim();

            const res = await fetch(`${BASE_URL}?action=ticket.updateCajaPuerto`, {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ ticket_id: ticketId, caja_puerto: cajaPuerto }),
            });
            const json = await res.json();
            showFeedback(
                json.success ? '✓ Caja/Puerto guardado.' : (json.message || 'Error al guardar.'),
                json.success ? 'success' : 'error'
            );
        }

        function showFeedback(msg, type) {
            const el = document.getElementById('modalFeedback');
            el.textContent = msg; el.className = 'feedback ' + type;
        }

        /* ── Modal disponibilidad técnico ───────────────────────── */
        function onTablMotivoChange() {
            const motivo = document.getElementById('tMotivo').value;
            document.getElementById('tCamposFechas').classList.toggle('visible', motivo !== '');
            document.getElementById('tCamposHoras').classList.toggle('visible', motivo === 'mecanico' || motivo === 'apoyo' || motivo === 'reunion' || motivo === 'evento');
            document.getElementById('tCamposDesc').style.display =
                (motivo === 'mecanico' || motivo === 'apoyo' || motivo === 'reunion' || motivo === 'no_se_presento' || motivo === 'evento') ? 'block' : 'none';
        }

        function poblarHorasGrid() {
            const grid = document.getElementById('tHorasGrid');
            if (grid.children.length > 0) return;
            HORARIOS_SISTEMA.forEach(h => {
                const lbl = document.createElement('label');
                lbl.className = 'hora-check-sm';
                lbl.dataset.value = h.horario_id;
                lbl.textContent = h.hora.substring(0, 5);
                lbl.onclick = () => lbl.classList.toggle('selected');
                grid.appendChild(lbl);
            });
        }

        function openEditTecnicoModal(btn) {
            document.getElementById('tTecnicoId').value = btn.dataset.tecnicoId;
            document.getElementById('tBloqueoId').value = btn.dataset.bloqueoId || '';
            document.getElementById('tTecnicoNombre').textContent = btn.dataset.tecnicoNombre;
            document.getElementById('tMotivo').value = btn.dataset.motivo || '';
            document.getElementById('tDescripcion').value = btn.dataset.desc || '';
            document.getElementById('tFechaInicio').value = btn.dataset.inicio;
            document.getElementById('tFechaFin').value = btn.dataset.fin;

            document.querySelectorAll('#tHorasGrid .hora-check-sm').forEach(h => h.classList.remove('selected'));
            poblarHorasGrid();

            const horasVal = btn.dataset.horas;
            if ((btn.dataset.motivo === 'mecanico' || btn.dataset.motivo === 'apoyo' || btn.dataset.motivo === 'reunion') && horasVal) {
                try {
                    const horasIds = JSON.parse(horasVal);
                    if (Array.isArray(horasIds)) {
                        horasIds.forEach(hid => {
                            const lbl = document.querySelector(`#tHorasGrid .hora-check-sm[data-value="${hid}"]`);
                            if (lbl) lbl.classList.add('selected');
                        });
                    }
                } catch (e) { }
            }

            onTablMotivoChange();
            const fb = document.getElementById('tecnicoFeedback');
            fb.className = 'feedback'; fb.textContent = '';
            openModal('modalTecnico');
        }

        async function saveTecnicoStatus() {
            const id = parseInt(document.getElementById('tTecnicoId').value);
            const bloqueoId = document.getElementById('tBloqueoId').value;
            const motivo = document.getElementById('tMotivo').value || null;
            const fb = document.getElementById('tecnicoFeedback');

            // Sin motivo → restaurar disponibilidad eliminando el bloqueo
            if (!motivo) {
                if (bloqueoId) {
                    const res = await fetch(`${BASE_URL}?action=bloqueo.delete`, {
                        method: 'POST', headers: { 'Content-Type': 'application/json' },
                        body: JSON.stringify({ bloqueo_id: parseInt(bloqueoId) })
                    });
                    const json = await res.json();
                    if (json.success) {
                        fb.textContent = '✓ Disponibilidad restaurada. Actualizando...'; fb.className = 'feedback success';
                        setTimeout(() => { closeModal('modalTecnico'); syncTablero(); }, 800);
                    } else {
                        fb.textContent = json.message || 'Error'; fb.className = 'feedback error';
                    }
                } else {
                    closeModal('modalTecnico');
                }
                return;
            }

            // Con motivo → crear / actualizar bloqueo
            const payload = {
                tecnico_id: id,
                motivo: motivo,
                fecha_inicio: document.getElementById('tFechaInicio').value,
                fecha_fin: document.getElementById('tFechaFin').value,
                descripcion: document.getElementById('tDescripcion').value.trim() || null,
            };

            if (!payload.fecha_inicio || !payload.fecha_fin) {
                fb.textContent = 'Las fechas son obligatorias.'; fb.className = 'feedback error'; return;
            }
            if (payload.fecha_inicio > payload.fecha_fin) {
                fb.textContent = 'La fecha de inicio no puede ser posterior a la fecha final.'; fb.className = 'feedback error'; return;
            }
            if ((motivo === 'mecanico' || motivo === 'apoyo' || motivo === 'evento') && !payload.descripcion) {
                fb.textContent = 'El motivo/descripción es obligatorio.';
                fb.className = 'feedback error'; return;
            }

            if (motivo === 'mecanico' || motivo === 'apoyo' || motivo === 'reunion' || motivo === 'evento') {
                const selectedLabels = document.querySelectorAll('#tHorasGrid .hora-check-sm.selected');
                if (selectedLabels.length === 0) {
                    fb.textContent = 'Selecciona al menos una hora para bloquear.';
                    fb.className = 'feedback error';
                    return;
                }
                payload.horas_ids = Array.from(selectedLabels).map(el => parseInt(el.dataset.value));
            }

            const url = bloqueoId
                ? `${BASE_URL}?action=bloqueo.update`
                : `${BASE_URL}?action=bloqueo.store`;
            if (bloqueoId) payload.bloqueo_id = parseInt(bloqueoId);

            const res = await fetch(url, {
                method: 'POST', headers: { 'Content-Type': 'application/json' }, body: JSON.stringify(payload),
            });
            const json = await res.json();
            if (json.success) {
                fb.textContent = '✓ Guardado. Actualizando...'; fb.className = 'feedback success';
                setTimeout(() => { closeModal('modalTecnico'); syncTablero(); }, 800);
            } else {
                fb.textContent = json.message || 'Error'; fb.className = 'feedback error';
            }
        }

        /* ── Helpers de modales ─────────────────────────────────── */
        function openModal(id) { document.getElementById(id).classList.add('open'); }
        function closeModal(id) { document.getElementById(id).classList.remove('open'); }
        function formatDate(str) {
            if (!str) return '';
            const [y, m, d] = str.split('-');
            return `${d}/${m}/${y}`;
        }
        ['modalOverlay', 'modalTecnico', 'modalReagendar', 'modalMateriales'].forEach(id => {
            document.getElementById(id).addEventListener('click', function (e) {
                if (e.target === this) closeModal(id);
            });
        });

        /* ══════════════════════════════════════════════════════════
           ALERTAS DE ESCRITORIO (polling)
        ══════════════════════════════════════════════════════════ */
        function alertaYaFired(key) { return sessionStorage.getItem('alerta_' + key) === '1'; }
        function marcarAlertaFired(key) { sessionStorage.setItem('alerta_' + key, '1'); }
        function horaLocalActual() {
            const a = new Date();
            return String(a.getHours()).padStart(2, '0') + ':' + String(a.getMinutes()).padStart(2, '0');
        }
        function fechaLocalActual() {
            const h = new Date();
            return h.getFullYear() + '-' + String(h.getMonth() + 1).padStart(2, '0') + '-' + String(h.getDate()).padStart(2, '0');
        }
        async function verificarAlertas() {
            if (Notification.permission !== 'granted') return;
            if (FECHA_TABLERO !== FECHA_HOY_SERVIDOR) return;
            if (FECHA_HOY_SERVIDOR !== fechaLocalActual()) return;
            let tickets;
            try {
                const res = await fetch(`${BASE_URL}?action=notif.tickets`, { cache: 'no-store' });
                if (!res.ok) return;
                const json = await res.json();
                if (!json.success) return;
                tickets = json.tickets;
            } catch { return; }
            const horaActual = horaLocalActual();
            const fechaHoy = fechaLocalActual();
            tickets.forEach(t => {
                if (t.hora_alerta !== horaActual) return;
                const key = `ticket-${t.ticket_id}-${fechaHoy}`;
                if (alertaYaFired(key)) return;
                marcarAlertaFired(key);
                const notif = new Notification('⚠ Precaución!', {
                    body: `El ticket asignado a ${t.tecnico_nombre} está a punto de expirar.`,
                    icon: `${BASE_URL}public/icon.png`,
                    tag: key, requireInteraction: true,
                });
                notif.onclick = () => { window.focus(); notif.close(); };
            });
        }
        function inicializarNotificaciones() {
            if (ES_TECNICO) return;
            if (!('Notification' in window)) return;
            if (Notification.permission === 'granted') {
                verificarAlertas(); setInterval(verificarAlertas, 30000);
            } else if (Notification.permission === 'default') {
                document.getElementById('bannerNotif').style.display = 'flex';
            }
        }
        async function pedirPermisoNotificaciones() {
            if (!('Notification' in window)) return;
            const result = await Notification.requestPermission();
            document.getElementById('bannerNotif').style.display = 'none';
            if (result === 'granted') { verificarAlertas(); setInterval(verificarAlertas, 30000); }
        }

        /* ══════════════════════════════════════════════════════════
           ESTADO DEL TICKET
        ══════════════════════════════════════════════════════════ */
        async function toggleEstado(ticketId, nuevoEstado) {
            const res = await fetch(`${BASE_URL}?action=ticket.setEstado`, {
                method: 'POST', headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ ticket_id: ticketId, estado: nuevoEstado }),
            });
            const json = await res.json();
            if (json.success) {
                closeModal('modalOverlay');
                syncTablero();
            } else {
                showFeedback(json.message || 'Error al cambiar el estado.', 'error');
            }
        }

        /* ══════════════════════════════════════════════════════════
           BUSCADOR DE TICKETS
        ══════════════════════════════════════════════════════════ */
        async function buscarTicket() {
            const q = document.getElementById('searchTicketInput')?.value.trim();
            if (!q) return;
            const menu = document.getElementById('searchDropdownMenu');
            menu.innerHTML = '<div class="search-no-results">⏳ Buscando...</div>';
            menu.classList.add('open');
            try {
                const res = await fetch(`${BASE_URL}?action=ticket.search&q=${encodeURIComponent(q)}`, { cache: 'no-store' });
                const json = await res.json();
                if (!json.success || !json.data.results.length) {
                    menu.innerHTML = '<div class="search-no-results">No se encontraron tickets.</div>'; return;
                }
                menu.innerHTML = json.data.results.map(r => `
            <div class="search-result-item"
                 onclick="irATicket('${r.fecha}', ${r.tecnico_id}, ${r.horario_id})">
                <div class="sri-ticket">🎫 ${r.Ticket}</div>
                <div class="sri-meta">
                    ${r.tecnico_nombre} &nbsp;|&nbsp; ${formatDate(r.fecha)} ${r.hora} hrs
                    &nbsp;|&nbsp; ${r.Cliente}
                </div>
            </div>
        `).join('');
            } catch {
                menu.innerHTML = '<div class="search-no-results">Error al buscar.</div>';
            }
        }
        function irATicket(fecha, tecnicoId, horarioId) {
            document.getElementById('searchDropdownMenu').classList.remove('open');
            window.location.href = `${BASE_URL}?action=tablero&fecha=${fecha}&hl_tec=${tecnicoId}&hl_hor=${horarioId}`;
        }
        document.addEventListener('click', e => {
            const wrap = document.getElementById('searchDropdown');
            if (wrap && !wrap.contains(e.target)) {
                document.getElementById('searchDropdownMenu')?.classList.remove('open');
            }
        });

        // Highlight al cargar desde búsqueda
        (function highlightOnLoad() {
            const params = new URLSearchParams(window.location.search);
            const hlTec = params.get('hl_tec');
            const hlHor = params.get('hl_hor');
            if (!hlTec || !hlHor) return;
            const celda = document.querySelector(`td[data-tecnico-id="${hlTec}"][data-horario-id="${hlHor}"]`);
            if (!celda) return;
            celda.scrollIntoView({ behavior: 'smooth', block: 'center' });
            let parpadeos = 0;
            celda.classList.add('cell-highlight-strong');
            const intervalo = setInterval(() => {
                celda.classList.toggle('cell-highlight-strong');
                parpadeos++;
                if (parpadeos >= 21) { clearInterval(intervalo); celda.classList.remove('cell-highlight-strong'); }
            }, 500);
        })();

        // ── syncTablero se mantiene para actualizaciones inmediatas locales ──
        async function syncTablero() {
            try {
                const res = await fetch(
                    `${BASE_URL}?action=tablero.estado&fecha=${FECHA_TABLERO}&_t=${Date.now()}`,
                    { cache: 'no-store' }
                );
                const json = await res.json();
                if (json.success && json.changed) aplicarCambios(json.tickets);
            } catch (e) {
                console.error('Error en syncTablero:', e);
            }
        }

        // ── Lógica de actualización de celdas ───────────────────────────
        function aplicarCambios(tickets) {
            Object.entries(tickets).forEach(([key, t]) => {
                const [tecId, horId] = key.split('_');
                const cell = document.querySelector(
                    `td[data-tecnico-id="${tecId}"][data-horario-id="${horId}"]`
                );
                if (!cell || cell.classList.contains('cell-nodisponible')) return;

                let newClass = 'cell-ticket occupied';
                if (t.estado === 'terminado') newClass += ' estado-terminado';
                else if (t.total_llamadas >= 3) newClass += ' estado-rojo';
                else if (t.total_llamadas === 2) newClass += ' estado-segunda-llamada';
                else if (t.total_llamadas === 1) newClass += ' estado-primera-llamada';

                const colorClass = t.agente_color || 'bg-gray';
                let iconHtml;
                if (t.tipo_ticket === 2) {
                    const colorHex = {
                        'bg-green': '#92D050', 'bg-yellow': '#FFFF00', 'bg-pink': '#ff69b4',
                        'bg-peach': '#F1A983', 'bg-blue': '#00B0F0', 'bg-orange': '#FFC000',
                        'bg-gray': '#F2CEEF', 'bg-violet': '#D86DCD', 'bg-lightblue': '#DAE9F8',
                        'bg-m-blue': '#5bc0de', 'bg-bluemarco': '#94DCF8', 'bg-purple': '#D86DCD',
                        'bg-cobranza': '#F4320B',
                    };
                    const fill = colorHex[colorClass] || '#F2CEEF';
                    iconHtml = `<svg width="24" height="24" viewBox="0 0 24 24" style="display:block;margin:auto;">
                <path d="M12 2L2 22h20L12 2z" fill="${fill}" stroke="white" stroke-width="1"/>
            </svg>`;
                } else {
                    const shape = (t.tipo_ticket === 3 || t.agente_rol === 2 || t.agente_rol === 7) ? 'square' : 'circle';
                    iconHtml = `<span class="${shape} ${colorClass}"></span>`;
                }

                const calidadHtml = parseInt(t.calidad_hecha) === 1 ? '<span class="calidad-check">✔</span>' : '';
                const newInner = `<div class="icon-wrap">${iconHtml}</div>${calidadHtml}`;

                if (cell.className !== newClass || cell.innerHTML !== newInner) {
                    cell.className = newClass;
                    cell.innerHTML = newInner;
                    cell.setAttribute('data-ticket-id', t.ticket_id);
                    cell.setAttribute('data-can-create', '0');
                    cell.classList.remove('cell-updated');
                    void cell.offsetWidth;
                    cell.classList.add('cell-updated');
                }
            });

            // Limpiar celdas de tickets eliminados
            document.querySelectorAll('td.cell-ticket.occupied').forEach(cell => {
                const key = `${cell.dataset.tecnicoId}_${cell.dataset.horarioId}`;
                if (!tickets[key]) {
                    cell.className = 'cell-ticket';
                    cell.innerHTML = '';
                    cell.removeAttribute('data-ticket-id');
                    cell.setAttribute('data-can-create', '<?= $canCreate ? '1' : '0' ?>');
                }
            });
        }

        // ── WebSocket ────────────────────────────────────────────────────
        function iniciarWebSocket() {
            const url = `wss://${location.host.split(':')[0]}:3001`;
            let ws, reconnectTimer;

            function connect() {
                ws = new WebSocket(url);

                ws.onopen = () => {
                    console.log('WebSocket conectado');
                    clearTimeout(reconnectTimer);
                };

                ws.onmessage = (e) => {
                    const msg = JSON.parse(e.data);

                    if (msg.event === 'ticket.changed') {
                        if (!msg.payload.fecha || msg.payload.fecha === FECHA_TABLERO) {
                            syncTablero();
                        }
                    }

                    if (msg.event === 'tecnico.changed') {
                        location.reload();
                    }
                };

                ws.onclose = () => {
                    console.warn('WebSocket desconectado, reintentando en 5s...');
                    reconnectTimer = setTimeout(connect, 5000);
                };

                ws.onerror = () => ws.close();
            }

            connect();
        }

        iniciarWebSocket();
        inicializarNotificaciones();
        // Iniciar sondeo silencioso de actualización cada 15 segundos
        // setInterval(syncTablero, 7000);

        inicializarNotificaciones();

        /* ══════════════════════════════════════════════════════════
        MODAL MATERIALES (rol 6)
        ══════════════════════════════════════════════════════════ */
        async function abrirModalMateriales(ticketId) {
            document.getElementById('mTicketId').value = ticketId;

            // Reset visual
            const fb = document.getElementById('materialesFeedback');
            fb.className = 'feedback'; fb.textContent = '';

            document.getElementById('materialesLoading').style.display = 'block';
            document.getElementById('materialesContenido').style.display = 'none';
            document.getElementById('btnGuardarMateriales').style.display = 'none';

            openModal('modalMateriales');

            try {
                const res = await fetch(`${BASE_URL}?action=materiales.get&ticket_id=${ticketId}`, { cache: 'no-store' });
                const json = await res.json();

                if (!json.success) {
                    document.getElementById('materialesLoading').textContent = '✗ No se pudo cargar el catálogo.';
                    return;
                }

                renderMaterialesTabla(json.data.items);

                document.getElementById('materialesLoading').style.display = 'none';
                document.getElementById('materialesContenido').style.display = 'block';
                document.getElementById('btnGuardarMateriales').style.display = 'inline-block';

            } catch (e) {
                document.getElementById('materialesLoading').textContent = 'Error de conexión.';
            }
        }

        function renderMaterialesTabla(items) {
            const tbody = document.getElementById('materialesTbody');
            tbody.innerHTML = items.map((item, idx) => {
                const tieneCantidad = item.cantidad !== '';
                const rowBg = tieneCantidad ? 'background:#f0fdf4;' : '';
                return `
        <tr id="mat-row-${idx}" style="${rowBg}">
            <td style="border:1px solid #ddd;padding:5px 9px;font-size:12px;">
                ${escHtmlMat(item.material_nombre)}
            </td>
            <td style="border:1px solid #ddd;padding:4px 6px;">
                <input
                    type="text"
                    data-material-id="${item.material_id}"
                    data-row-idx="${idx}"
                    value="${escHtmlMat(item.cantidad)}"
                    placeholder="Ej: 2 pzas"
                    maxlength="200"
                    style="width:100%;box-sizing:border-box;padding:5px 7px;
                           border:1px solid #ccc;font-size:12px;font-family:Arial,sans-serif;"
                    oninput="resaltarFila(${idx}, this.value)">
            </td>
        </tr>`;
            }).join('');
        }

        function resaltarFila(idx, valor) {
            const row = document.getElementById(`mat-row-${idx}`);
            if (row) row.style.background = valor.trim() !== '' ? '#f0fdf4' : '';
        }

        async function guardarMateriales() {
            const ticketId = parseInt(document.getElementById('mTicketId').value);
            if (!ticketId) return;

            // Recolectar todos los inputs de la tabla
            const inputs = document.querySelectorAll('#materialesTbody input[data-material-id]');
            const materiales = Array.from(inputs).map(inp => ({
                material_id: parseInt(inp.dataset.materialId),
                cantidad: inp.value.trim(),
            }));

            const fb = document.getElementById('materialesFeedback');
            fb.textContent = ''; fb.className = 'feedback';

            const res = await fetch(`${BASE_URL}?action=materiales.store`, {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ ticket_id: ticketId, materiales }),
            });
            const json = await res.json();

            if (json.success) {
                fb.textContent = '✓ Materiales guardados correctamente.';
                fb.className = 'feedback success';
                setTimeout(() => closeModal('modalMateriales'), 1200);
            } else {
                fb.textContent = json.message || 'Error al guardar.';
                fb.className = 'feedback error';
            }
        }

        function escHtmlMat(str) {
            return String(str)
                .replace(/&/g, '&amp;')
                .replace(/</g, '&lt;')
                .replace(/>/g, '&gt;')
                .replace(/"/g, '&quot;');
        }
    </script>
</body>

</html>