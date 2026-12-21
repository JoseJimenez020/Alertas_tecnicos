<!DOCTYPE html>
<html lang="es">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="icon" type="image/png" href="../../assets/favicon.ico">
    <title>Gestión de Usuarios</title>
    <link rel="stylesheet" href="<?= BASE_URL ?>public/main.css">
    <script src="<?= BASE_URL ?>public/theme.js"></script>
    <style>
        .topbar {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 16px;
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

        .btn {
            padding: 7px 16px;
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

        .btn-danger {
            background: #c0392b;
            color: #fff;
        }

        .btn-danger:hover {
            background: #a93226;
        }

        .btn-warning {
            background: #e67e00;
            color: #fff;
        }

        .btn-warning:hover {
            background: #cc7000;
        }

        .btn-back {
            padding: 5px 12px;
            background: #1a4d6d;
            color: #fff;
            border: none;
            cursor: pointer;
            font-size: 12px;
            text-decoration: none;
            display: inline-block;
        }

        .btn-back:hover {
            background: #245f85;
        }

        table {
            border-collapse: collapse;
            width: 100%;
        }

        th,
        td {
            border: 1px solid #ccc;
            padding: 6px 8px;
            text-align: left;
            font-size: 12px;
        }

        th {
            background: #1a4d6d;
            color: #fff;
        }

        tr:nth-child(even) {
            background: #f5f5f5;
        }

        .color-chip {
            display: inline-block;
            width: 16px;
            height: 16px;
            border: 1px solid #999;
            vertical-align: middle;
            border-radius: 2px;
        }

        /* ── Modal ── */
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
            width: 460px;
            max-width: 96vw;
            max-height: 94vh;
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
        .modal-body select {
            width: 100%;
            box-sizing: border-box;
            padding: 7px 9px;
            border: 1px solid #ccc;
            font-size: 12px;
        }

        .modal-footer {
            padding: 12px 18px;
            background: #f5f5f5;
            display: flex;
            justify-content: flex-end;
            gap: 8px;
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

        .color-preview-row {
            display: flex;
            align-items: center;
            gap: 8px;
            margin-top: 6px;
        }

        #colorPreviewBox {
            width: 24px;
            height: 24px;
            border: 1px solid #999;
            border-radius: 3px;
        }

        .roles-ref {
            font-size: 11px;
            color: #555;
            margin-bottom: 12px;
        }

        .roles-ref span {
            display: inline-block;
            margin-right: 12px;
        }

        .hint-tec {
            font-size: 10px;
            color: #777;
            margin-top: 3px;
        }

        .sin-tec {
            color: #c0392b;
            font-size: 11px;
        }

        /* ── Roles adicionales ── */
        .extras-grid {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 4px 10px;
            margin-top: 4px;
        }

        .extras-grid label.chk {
            display: flex;
            align-items: center;
            gap: 6px;
            margin: 0;
            font-size: 12px;
            color: inherit;
            cursor: pointer;
        }

        .extras-grid label.chk input {
            width: auto;
            margin: 0;
            padding: 0;
        }

        .extras-grid label.chk.off {
            opacity: .45;
            cursor: not-allowed;
        }

        .rol-extra {
            display: inline-block;
            background: #cfe2ff;
            color: #084298;
            border-radius: 10px;
            padding: 0 7px;
            font-size: 10px;
            margin: 1px 2px 1px 0;
            white-space: nowrap;
        }

        .muted { color: #777; font-size: 11px; }

        .badge-super {
            background: #6f42c1;
            color: #fff;
            border-radius: 10px;
            padding: 0 7px;
            font-size: 10px;
            margin-left: 4px;
        }

        [data-theme="dark"] .rol-extra {
            background: #12303f;
            color: #9ccbea;
        }

        [data-theme="dark"] .modal-box {
            background: var(--bg-container);
            color: var(--text-primary);
        }

        [data-theme="dark"] .modal-footer {
            background: #171c21;
        }

        [data-theme="dark"] .modal-body input,
        [data-theme="dark"] .modal-body select {
            background: var(--input-bg);
            color: var(--text-primary);
            border-color: var(--border-color);
        }

        [data-theme="dark"] .feedback.success {
            background: #17331f;
            color: #9be6ac;
        }

        [data-theme="dark"] .feedback.error {
            background: #3a1414;
            color: #f5a3a3;
        }

        [data-theme="dark"] .roles-ref,
        [data-theme="dark"] .hint-tec {
            color: var(--text-secondary);
        }

        [data-theme="dark"] .sin-tec {
            color: #f5a3a3;
        }

        [data-theme="dark"] #colorPreviewBox {
            border-color: #555;
        }

        [data-theme="dark"] .btn-secondary {
            background: #3a4149;
            color: #e7e9ea;
        }

        [data-theme="dark"] .btn-secondary:hover {
            background: #4a5158;
        }
    </style>
</head>

<body>
    <button class="theme-toggle" data-theme-toggle onclick="toggleTheme()"
        style="position:fixed; top:14px; right:14px; z-index:10;">🌙 Modo oscuro</button>
    <?php
    $esSuper = Roles::esSuper();

    // Técnicos: id → nombre, y qué técnico ya está ligado a qué usuario
    $tecnicosLista = $tecnicos ?? [];
    $tecNombres = [];
    foreach ($tecnicosLista as $t) {
        $tecNombres[(int) $t['TecnicoId']] = $t['TecnicoNombre'];
    }
    $tecLigados = [];   // tecnico_id => usu_id
    foreach ($usuarios as $u) {
        if (!empty($u['tecnico_id'])) {
            $tecLigados[(int) $u['tecnico_id']] = (int) $u['usu_id'];
        }
    }
    $jsonFlags = JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT;
    ?>
    <div class="container">
        <div class="topbar">
            <h1>👥 Gestión de Usuarios</h1>
            <div class="topbar-right">
                <a href="?action=tablero" class="btn-back">← Tablero</a>
            </div>
        </div>

        <div class="roles-ref">
            <strong>Roles:</strong>
            <?php foreach (Roles::NOMBRES as $rid => $rnom): ?>
                <span><?= $rid ?> = <?= htmlspecialchars($rnom) ?></span>
            <?php endforeach; ?>
        </div>

        <button class="btn btn-primary" onclick="openCreate()" style="margin-bottom:12px;">
            + Nuevo Usuario
        </button>

        <table>
            <thead>
                <tr>
                    <th>ID</th>
                    <th>Nombre</th>
                    <th>Rol principal</th>
                    <th>Roles adicionales</th>
                    <th>Técnico ligado</th>
                    <th>Usuario / Correo</th>
                    <th>Color</th>
                    <th>Acciones</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($usuarios as $u):
                    $uExtras = array_map('intval', $u['roles_extra'] ?? []);
                    $uEsSuper = Roles::esSuperId((int) $u['usu_id']);
                    $tieneTec = ((int) $u['rol_id'] === Roles::TECNICO) || in_array(Roles::TECNICO, $uExtras, true);
                    ?>
                    <tr>
                        <td><?= $u['usu_id'] ?></td>
                        <td>
                            <?= htmlspecialchars($u['nombre']) ?>
                            <?php if ($uEsSuper): ?><span class="badge-super">Super-Admin</span><?php endif; ?>
                        </td>
                        <td><?= htmlspecialchars(Roles::nombre((int) $u['rol_id'])) ?></td>
                        <td>
                            <?php if ($uEsSuper): ?>
                                <span class="muted">Todos (puede cambiar a cualquier rol)</span>
                            <?php elseif ($uExtras): ?>
                                <?php foreach ($uExtras as $rx): ?>
                                    <span class="rol-extra"><?= htmlspecialchars(Roles::nombre($rx)) ?></span>
                                <?php endforeach; ?>
                            <?php else: ?>
                                —
                            <?php endif; ?>
                        </td>
                        <td>
                            <?php if ($tieneTec): ?>
                                <?php if (!empty($u['tecnico_id'])): ?>
                                    <?= (int) $u['tecnico_id'] ?> — <?= htmlspecialchars($tecNombres[(int) $u['tecnico_id']] ?? '¿?') ?>
                                <?php else: ?>
                                    <span class="sin-tec">⚠ Sin técnico (no podrá entrar a Mantenimiento)</span>
                                <?php endif; ?>
                            <?php else: ?>
                                —
                            <?php endif; ?>
                        </td>
                        <td><?= htmlspecialchars($u['usuario']) ?></td>
                        <td>
                            <span class="color-chip <?= htmlspecialchars($u['color']) ?>"></span>
                            <?= htmlspecialchars($u['color']) ?>
                        </td>
                        <td>
                            <button class="btn btn-warning" style="padding:4px 10px;"
                                onclick='openEdit(<?= json_encode($u, $jsonFlags) ?>)'>Editar</button>
                            <?php if ((int) $u['usu_id'] !== (int) $usuario['id']): ?>
                                <button class="btn btn-danger" style="padding:4px 10px;"
                                    onclick="confirmDelete(<?= $u['usu_id'] ?>, '<?= htmlspecialchars(addslashes($u['nombre'])) ?>')">
                                    Eliminar</button>
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>

    <!-- Modal crear / editar -->
    <div class="modal-overlay" id="modalUsuario">
        <div class="modal-box">
            <div class="modal-header">
                <h3 id="modalUsuarioTitle">Nuevo Usuario</h3>
                <button class="modal-close" onclick="cerrarModal()">×</button>
            </div>
            <div class="modal-body">
                <div class="feedback" id="usuFeedback"></div>
                <input type="hidden" id="uId">

                <label>Nombre completo</label>
                <input type="text" id="uNombre" maxlength="255">

                <label>Correo / Usuario (único)</label>
                <input type="text" id="uUsuario" maxlength="255">

                <label>Contraseña <span id="passHint" style="color:#999;">(dejar vacío para no cambiar)</span></label>
                <input type="password" id="uPassword" maxlength="72" autocomplete="new-password">

                <label id="lblRolPrincipal">Rol principal</label>
                <select id="uRol" onchange="onRolChange()">
                    <?php foreach (Roles::NOMBRES as $rid => $rnom): ?>
                        <option value="<?= $rid ?>"><?= $rid ?> — <?= htmlspecialchars($rnom) ?></option>
                    <?php endforeach; ?>
                </select>

                <?php if ($esSuper): ?>
                    <!-- Solo el Super-Admin: roles adicionales que el usuario podrá activar desde el menú -->
                    <div id="wrapExtras">
                        <label>Roles adicionales (podrá cambiar entre ellos desde el menú)</label>
                        <div class="extras-grid" id="extrasGrid">
                            <?php foreach (Roles::NOMBRES as $rid => $rnom): ?>
                                <label class="chk" data-rol="<?= $rid ?>">
                                    <input type="checkbox" class="chkExtra" value="<?= $rid ?>"
                                        onchange="onRolChange()"> <?= htmlspecialchars($rnom) ?>
                                </label>
                            <?php endforeach; ?>
                        </div>
                        <div class="hint-tec">El rol principal no se puede repetir aquí. Los cambios de roles se aplican
                            en la siguiente petición del usuario.</div>
                    </div>
                <?php endif; ?>

                <!-- Rol Técnico (principal o adicional): liga el usuario con su ficha de técnico (Mantenimiento) -->
                <div id="wrapTecnico" style="display:none;">
                    <label>Técnico que es este usuario *</label>
                    <select id="uTecnico">
                        <option value="">— Elige un técnico —</option>
                        <?php foreach ($tecnicosLista as $t):
                            $tid = (int) $t['TecnicoId']; ?>
                            <option value="<?= $tid ?>" data-ligado="<?= $tecLigados[$tid] ?? 0 ?>">
                                <?= $tid ?> — <?= htmlspecialchars($t['TecnicoNombre']) ?>
                                (<?= htmlspecialchars($t['zona_nombre'] ?? 'Sin zona') ?>)<?= (int) ($t['status'] ?? 1) === 1 ? '' : ' [inactivo]' ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                    <div class="hint-tec">Un técnico solo puede estar ligado a un usuario. Los ya ligados a otro usuario aparecen
                        deshabilitados.</div>
                </div>

                <label>Color en el tablero</label>
                <select id="uColor" onchange="actualizarColorPreview()">
                    <?php
                    $colores = [
                        'bg-green' => 'Verde (#92D050)',
                        'bg-yellow' => 'Amarillo (#FFFF00)',
                        'bg-pink' => 'Rosa (#ff69b4)',
                        'bg-peach' => 'Durazno (#F1A983)',
                        'bg-blue' => 'Azul (#00B0F0)',
                        'bg-orange' => 'Naranja (#FFC000)',
                        'bg-gray' => 'Gris (#F2CEEF)',
                        'bg-violet' => 'Violeta (alias gray)',
                        'bg-lightblue' => 'Azul claro (#DAE9F8)',
                        'bg-m-blue' => 'Azul medio (#5bc0de)',
                        'bg-bluemarco' => 'Azul marco (#94DCF8)',
                        'bg-purple' => 'Morado (#D86DCD)',
                        'bg-cajera' => 'Cajera (#79308C)',
                        'bg-cobranza' => 'Cobranza (#F4320B)',
                        'bg-gestor' => 'Gestor (#73F527)',
                    ];
                    foreach ($colores as $val => $lbl): ?>
                        <option value="<?= $val ?>"><?= $lbl ?></option>
                    <?php endforeach; ?>
                </select>
                <div class="color-preview-row">
                    <div id="colorPreviewBox"></div>
                    <span id="colorPreviewLabel" style="font-size:11px;color:#555;"></span>
                </div>
            </div>
            <div class="modal-footer">
                <button class="btn btn-secondary" onclick="cerrarModal()">Cancelar</button>
                <button class="btn btn-primary" id="btnGuardarUsuario" onclick="guardarUsuario()">Guardar</button>
            </div>
        </div>
    </div>

    <script>
        const BASE_URL = '<?= BASE_URL ?>';
        const ROL_TECNICO = <?= Roles::TECNICO ?>;
        const SUPER_ID = <?= Roles::SUPER_ADMIN_ID ?>;
        const ES_SUPER = <?= $esSuper ? 'true' : 'false' ?>;
        // Roles adicionales de cada usuario (id → [rol_id]); solo para que el Super-Admin los edite
        const EXTRAS_POR_USUARIO = <?= json_encode(array_column(array_map(fn($u) => ['id' => (int) $u['usu_id'], 'r' => array_map('intval', $u['roles_extra'] ?? [])], $usuarios), 'r', 'id'), $jsonFlags) ?>;

        // Mapa de color CSS → hex para el preview
        const COLOR_HEX = {
            'bg-green': '#92D050', 'bg-yellow': '#FFFF00', 'bg-pink': '#ff69b4',
            'bg-peach': '#F1A983', 'bg-blue': '#00B0F0', 'bg-orange': '#FFC000',
            'bg-gray': '#F2CEEF', 'bg-violet': '#D86DCD', 'bg-lightblue': '#DAE9F8',
            'bg-m-blue': '#5bc0de', 'bg-bluemarco': '#94DCF8', 'bg-purple': '#D86DCD',
            'bg-cajera': '#79308C', 'bg-cobranza': '#F4320B', 'bg-gestor': '#73F527',
        };

        let modoEdicion = false;

        function extrasMarcados() {
            return [...document.querySelectorAll('.chkExtra:checked')].map(c => parseInt(c.value));
        }

        /* Desactiva (y desmarca) como adicional el rol que es el principal; muestra el selector
           de técnico si Técnico es el rol principal o uno adicional, y deshabilita los técnicos
           ya ligados a OTRO usuario (el servidor lo valida igual). */
        function onRolChange() {
            const base = parseInt(document.getElementById('uRol').value);
            document.querySelectorAll('.chkExtra').forEach(c => {
                const esBase = parseInt(c.value) === base;
                if (esBase) c.checked = false;
                c.disabled = esBase;
                c.closest('label').classList.toggle('off', esBase);
            });
            const tieneTec = base === ROL_TECNICO || extrasMarcados().includes(ROL_TECNICO);
            document.getElementById('wrapTecnico').style.display = tieneTec ? 'block' : 'none';
            const uid = parseInt(document.getElementById('uId').value) || 0;
            document.querySelectorAll('#uTecnico option[data-ligado]').forEach(o => {
                const lig = parseInt(o.dataset.ligado) || 0;
                o.disabled = lig !== 0 && lig !== uid;
            });
        }

        function openCreate() {
            modoEdicion = false;
            limpiarModal();
            document.getElementById('modalUsuarioTitle').textContent = 'Nuevo Usuario';
            document.getElementById('passHint').style.display = 'none';
            document.getElementById('uId').value = '';
            mostrarExtras(true);
            onRolChange();
            document.getElementById('modalUsuario').classList.add('open');
            actualizarColorPreview();
        }

        function openEdit(u) {
            modoEdicion = true;
            limpiarModal();
            document.getElementById('modalUsuarioTitle').textContent = 'Editar Usuario';
            document.getElementById('passHint').style.display = 'inline';
            document.getElementById('uId').value = u.usu_id;
            document.getElementById('uNombre').value = u.nombre;
            document.getElementById('uUsuario').value = u.usuario;
            document.getElementById('uRol').value = u.rol_id;
            document.getElementById('uColor').value = u.color || 'bg-gray';
            // El Super-Admin no lleva roles adicionales: ya puede cambiar a cualquiera
            mostrarExtras(parseInt(u.usu_id) !== SUPER_ID);
            const extras = EXTRAS_POR_USUARIO[u.usu_id] || [];
            document.querySelectorAll('.chkExtra').forEach(c => c.checked = extras.includes(parseInt(c.value)));
            onRolChange();
            document.getElementById('uTecnico').value = u.tecnico_id ? String(u.tecnico_id) : '';
            document.getElementById('modalUsuario').classList.add('open');
            actualizarColorPreview();
        }

        function mostrarExtras(visible) {
            const w = document.getElementById('wrapExtras');
            if (w) w.style.display = visible ? 'block' : 'none';
        }

        function cerrarModal() {
            document.getElementById('modalUsuario').classList.remove('open');
        }

        function limpiarModal() {
            ['uNombre', 'uUsuario', 'uPassword'].forEach(id => document.getElementById(id).value = '');
            document.getElementById('uRol').value = '1';
            document.getElementById('uTecnico').value = '';
            document.getElementById('uColor').value = 'bg-gray';
            document.querySelectorAll('.chkExtra').forEach(c => { c.checked = false; c.disabled = false; });
            const fb = document.getElementById('usuFeedback');
            fb.className = 'feedback'; fb.textContent = '';
        }

        function actualizarColorPreview() {
            const val = document.getElementById('uColor').value;
            const box = document.getElementById('colorPreviewBox');
            box.style.backgroundColor = COLOR_HEX[val] || '#ccc';
            document.getElementById('colorPreviewLabel').textContent = val;
        }

        async function guardarUsuario() {
            const id = document.getElementById('uId').value;
            const rol = parseInt(document.getElementById('uRol').value);
            const extras = (ES_SUPER && parseInt(id || 0) !== SUPER_ID) ? extrasMarcados() : [];
            const tieneTec = rol === ROL_TECNICO || extras.includes(ROL_TECNICO) ||
                (!ES_SUPER && modoEdicion && (EXTRAS_POR_USUARIO[id] || []).includes(ROL_TECNICO));
            const tecSel = document.getElementById('uTecnico').value;
            const payload = {
                usu_id: id ? parseInt(id) : null,
                nombre: document.getElementById('uNombre').value.trim(),
                usuario: document.getElementById('uUsuario').value.trim(),
                password: document.getElementById('uPassword').value,
                rol_id: rol,
                color: document.getElementById('uColor').value,
                tecnico_id: (tieneTec && tecSel) ? parseInt(tecSel) : null,
            };
            // Solo el Super-Admin envía roles adicionales; para un Administrador normal el servidor conserva los existentes
            if (ES_SUPER && parseInt(id || 0) !== SUPER_ID) payload.roles_extra = extras;

            if (!payload.nombre || !payload.usuario) {
                mostrarFeedback('Nombre y usuario son obligatorios.', 'error'); return;
            }
            if (!modoEdicion && !payload.password) {
                mostrarFeedback('La contraseña es obligatoria para nuevos usuarios.', 'error'); return;
            }
            if (tieneTec && !payload.tecnico_id) {
                mostrarFeedback('Elige el técnico al que corresponde este usuario.', 'error'); return;
            }

            const action = modoEdicion ? 'admin.usuario.update' : 'admin.usuario.store';
            const res = await fetch(`${BASE_URL}?action=${action}`, {
                method: 'POST', headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify(payload),
            });
            const json = await res.json();

            if (json.success) {
                mostrarFeedback('✓ Guardado correctamente. Recargando...', 'success');
                setTimeout(() => location.reload(), 800);
            } else {
                mostrarFeedback(json.message || 'Error al guardar.', 'error');
            }
        }

        async function confirmDelete(id, nombre) {
            if (!confirm(`¿Eliminar al usuario "${nombre}"?\nEsta acción no se puede deshacer.`)) return;
            const res = await fetch(`${BASE_URL}?action=admin.usuario.delete`, {
                method: 'POST', headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ usu_id: id }),
            });
            const json = await res.json();
            if (json.success) location.reload();
            else alert(json.message || 'Error al eliminar.');
        }

        function mostrarFeedback(msg, tipo) {
            const el = document.getElementById('usuFeedback');
            el.textContent = msg; el.className = 'feedback ' + tipo;
        }

        // Inicializar preview al cargar
        actualizarColorPreview();
    </script>
</body>

</html>