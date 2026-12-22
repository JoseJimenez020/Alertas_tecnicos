<?php
/**
 * views/partials/cambiar_rol.php — Selector de rol activo.
 *
 * Uso:   <?php $modo = 'menu';   require BASE_PATH . '/views/partials/cambiar_rol.php'; ?>   (dentro del ☰ Menú del tablero)
 *        <?php $modo = 'select'; require BASE_PATH . '/views/partials/cambiar_rol.php'; ?>   (barra superior de Mantenimiento)
 *
 * No pinta nada si el usuario solo tiene un rol disponible.
 * Los roles vienen de $_SESSION['usuario']['roles'] (los re-sincroniza index.php con la BD en cada petición)
 * y AuthController::cambiarRol vuelve a validarlos en el servidor.
 */
$modo      = $modo ?? 'menu';
$rolesDisp = array_map('intval', $_SESSION['usuario']['roles'] ?? []);
$rolActivo = (int) ($_SESSION['usuario']['rol_id'] ?? 0);

// Solo una vez por página, aunque la vista incluya el partial más de una vez
if (count($rolesDisp) < 2 || !empty($GLOBALS['__cambiar_rol_pintado'])) {
    return;
}
$GLOBALS['__cambiar_rol_pintado'] = true;
?>
<?php if ($modo === 'select'): ?>
    <label style="font-size:12px;display:inline-flex;align-items:center;gap:5px;">
        🔀 Rol:
        <select onchange="cambiarRol(this.value)" style="padding:5px 8px;font-size:12px;">
            <?php foreach ($rolesDisp as $r): ?>
                <option value="<?= $r ?>" <?= $r === $rolActivo ? 'selected' : '' ?>><?= htmlspecialchars(Roles::nombre($r)) ?></option>
            <?php endforeach; ?>
        </select>
    </label>
<?php else: ?>
    <div class="menu-section">Cambiar de rol</div>
    <?php foreach ($rolesDisp as $r): ?>
        <?php if ($r === $rolActivo): ?>
            <button class="menu-btn" type="button" disabled style="font-weight:bold;cursor:default;">
                ✔ <?= htmlspecialchars(Roles::nombre($r)) ?> (activo)
            </button>
        <?php else: ?>
            <button class="menu-btn" type="button" onclick="cambiarRol(<?= $r ?>)">
                🔀 <?= htmlspecialchars(Roles::nombre($r)) ?>
            </button>
        <?php endif; ?>
    <?php endforeach; ?>
<?php endif; ?>
<script>
    async function cambiarRol(rolId) {
        try {
            const res = await fetch('<?= BASE_URL ?>?action=auth.cambiarRol', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({
                    rol_id: parseInt(rolId),
                    // página actual: si el nuevo rol también la puede ver, el servidor no te saca de ella
                    desde: new URLSearchParams(location.search).get('action') || 'tablero',
                }),
            });
            const json = await res.json();
            if (json.success) location.href = json.data.redirect;
            else alert(json.message || 'No se pudo cambiar de rol.');
        } catch (e) {
            alert('Error de conexión al cambiar de rol.');
        }
    }
</script>