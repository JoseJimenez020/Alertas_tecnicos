<?php
define('BASE_PATH', __DIR__);
define('BASE_URL', 'http://alertas.local.com/');
//define('BASE_URL', 'https://alertas.fast-net.net/');

require_once BASE_PATH . '/config/Security.php';
require_once BASE_PATH . '/config/Roles.php';
Security::configureSession();
session_start();

header('X-Frame-Options: DENY');
header('X-Content-Type-Options: nosniff');
header('X-XSS-Protection: 1; mode=block');
header('Referrer-Policy: strict-origin-when-cross-origin');
header("Content-Security-Policy: default-src 'self'; style-src 'self' 'unsafe-inline'; script-src 'self' 'unsafe-inline' https://cdnjs.cloudflare.com; connect-src 'self' wss://alertas.fast-net.net:3001");

require_once BASE_PATH . '/config/WsNotifier.php';
require_once BASE_PATH . '/config/database.php';
require_once BASE_PATH . '/models/TicketModel.php';
require_once BASE_PATH . '/models/TecnicoModel.php';
require_once BASE_PATH . '/models/HorarioModel.php';
require_once BASE_PATH . '/models/UsuarioModel.php';
require_once BASE_PATH . '/models/LlamadaModel.php';
require_once BASE_PATH . '/models/BloqueModel.php';
require_once BASE_PATH . '/controller/AuthController.php';
require_once BASE_PATH . '/controller/TicketController.php';
require_once BASE_PATH . '/controller/TableroController.php';
require_once BASE_PATH . '/controller/AdminController.php';
require_once BASE_PATH . '/controller/TecnicoController.php';
require_once BASE_PATH . '/controller/HorarioController.php';
require_once BASE_PATH . '/controller/NotifController.php';
require_once BASE_PATH . '/controller/BloqueController.php';
require_once BASE_PATH . '/controller/CambioController.php';
require_once BASE_PATH . '/models/MaterialModel.php';
require_once BASE_PATH . '/controller/MaterialController.php';
require_once BASE_PATH . '/models/CambioModel.php';
require_once BASE_PATH . '/models/MttoModel.php';
require_once BASE_PATH . '/controller/MttoController.php';

// ── >>> GUARDA_ROL_TECNICO (inicio) ───────────────────────────────────────
/**
 * Guarda de acceso del rol Técnico (11).
 * El técnico entra a Mantenimiento (lo que Mesa/Almacén le dejan hacer lo valida
 * MttoController) y conserva el tablero en SOLO LECTURA (Home ya lo trata así con
 * ES_TECNICO). Todo lo demás —altas/bajas/ediciones, administración, Almacén,
 * horarios, técnicos, bloqueos, materiales, reportes— queda cerrado aunque
 * escriba la URL a mano.
 *
 * @return string|null null = permitido, 'redirect' = ir a Mantenimiento (páginas),
 *                     'json' = 403 JSON (peticiones fetch / POST)
 */
function guardaRolTecnico(int $rol, string $action, string $method): ?string
{
    if ($rol !== 11) {
        return null;
    }
    // Cambio de rol: el técnico (con otros roles asignados) debe poder volver a ellos.
    // AuthController::cambiarRol valida contra la BD qué roles tiene realmente.
    if ($action === 'auth.cambiarRol') {
        return null;
    }
    // Solo lectura del tablero
    $lecturaTablero = ['tablero', 'tablero.estado', 'ticket.show', 'ticket.search'];
    if (in_array($action, $lecturaTablero, true)) {
        return $method === 'GET' ? null : 'json';
    }
    // Módulo Mantenimiento (el detalle de permisos lo valida MttoController)
    if ($action === 'mantenimiento' || strncmp($action, 'mtto.', 5) === 0) {
        return null;
    }
    // Páginas completas: se devuelve al técnico a su vista en vez de mostrar JSON
    $paginas = ['admin.usuarios', 'admin.reporte', 'tecnicos.panel', 'horarios.panel', 'cambios', 'almacen'];
    if ($method === 'GET' && in_array($action, $paginas, true)) {
        return 'redirect';
    }
    return 'json';
}
// ── <<< GUARDA_ROL_TECNICO (fin) ──────────────────────────────────────────

$action = $_GET['action'] ?? 'tablero';
$ip = Security::clientIp();

if ($action === 'login') {
    (new AuthController())->login();
    exit;
}
if ($action === 'logout') {
    (new AuthController())->logout();
    exit;
}

if (!Security::validateSession($ip)) {
    $msg = isset($_SESSION['usuario']) ? '?action=login&msg=expired' : '?action=login';
    Security::destroySession();
    session_start();
    header('Location: ' . BASE_URL . $msg);
    exit;
}

// ── Roles múltiples: re-sincronizar con la BD en cada petición ─────────────
// Así, si un administrador quita un rol (o cambia el principal) mientras el usuario
// está dentro, el cambio surte efecto de inmediato. Si el rol activo ya no está
// otorgado, se regresa al rol principal. Si el usuario fue eliminado, se cierra la sesión.
$__um   = new UsuarioModel();
$__fila = $__um->findById((int) ($_SESSION['usuario']['id'] ?? 0));
if (!$__fila) {
    Security::destroySession();
    session_start();
    header('Location: ' . BASE_URL . '?action=login');
    exit;
}
$__rolBase = (int) $__fila['rol_id'];
$__roles   = $__um->rolesDisponibles((int) $__fila['usu_id'], $__rolBase);
$__activo  = (int) ($_SESSION['usuario']['rol_id'] ?? 0);
if (!in_array($__activo, $__roles, true)) {
    $__activo = $__rolBase;
}
$_SESSION['usuario']['rol_id']     = $__activo;
$_SESSION['usuario']['rol_base']   = $__rolBase;
$_SESSION['usuario']['roles']      = $__roles;
$_SESSION['usuario']['tecnico_id'] = $__fila['tecnico_id'] !== null ? (int) $__fila['tecnico_id'] : null;
unset($__um, $__fila, $__rolBase, $__roles, $__activo);

// Guarda de acceso por rol (Técnico)
$veredicto = guardaRolTecnico((int) ($_SESSION['usuario']['rol_id'] ?? 0), (string) $action, $_SERVER['REQUEST_METHOD'] ?? 'GET');
if ($veredicto === 'redirect') {
    header('Location: ' . BASE_URL . '?action=mantenimiento');
    exit;
}
if ($veredicto === 'json') {
    http_response_code(403);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode(['success' => false, 'message' => 'Tu rol no tiene permiso para esta acción.']);
    exit;
}

switch ($action) {
    case 'auth.cambiarRol':
        (new AuthController())->cambiarRol();
        break;

    case 'tablero':
        (new TableroController())->index();
        break;

    case 'ticket.updateCajaPuerto':
        (new TicketController())->updateCajaPuerto();
        break;

    case 'almacen':        // se conserva el nombre de la URL
    case 'cambios':
        (new CambioController())->index();
        break;
    case 'cambio.store':
        (new CambioController())->store();
        break;
    case 'cambio.update':
        (new CambioController())->update();
        break;

    // ── Mantenimiento (fibra óptica aérea) ────────────────────────
    case 'mantenimiento':
        (new MttoController())->index();
        break;
    case 'mtto.store':
        (new MttoController())->store();
        break;
    case 'mtto.update':
        (new MttoController())->update();
        break;
    case 'mtto.delete':
        (new MttoController())->delete();
        break;
    case 'mtto.formato':
        (new MttoController())->formato();
        break;
    case 'mtto.materiales':
        (new MttoController())->materiales();
        break;
    case 'mtto.item.add':
        (new MttoController())->itemAdd();
        break;
    case 'mtto.item.remove':
        (new MttoController())->itemRemove();
        break;
    case 'mtto.solicitud.save':
        (new MttoController())->solicitudSave();
        break;
    case 'mtto.entrega.save':
        (new MttoController())->entregaSave();
        break;
    case 'mtto.devolucion.save':
        (new MttoController())->devolucionSave();
        break;
    case 'mtto.herramientas':
        (new MttoController())->herramientas();
        break;
    case 'mtto.herramientas.save':
        (new MttoController())->herramientasSave();
        break;
    case 'mtto.herramientas.faltantes':
        (new MttoController())->herramientasFaltantes();
        break;

    // ── Polling en vivo ───────────────────────────────────────────
    case 'tablero.estado':
        (new TableroController())->estado();
        break;

    case 'ticket.store':
        (new TicketController())->store();
        break;
    case 'ticket.search':
        (new TicketController())->search();
        break;
    case 'ticket.show':
        (new TicketController())->show();
        break;
    case 'ticket.update':
        (new TicketController())->update();
        break;
    case 'ticket.delete':
        (new TicketController())->delete();
        break;
    case 'ticket.reschedule':
        (new TicketController())->reschedule();
        break;
    case 'ticket.getSlots':
        (new TicketController())->getSlots();
        break;
    case 'ticket.setEstado':
        (new TicketController())->setEstado();
        break;

    case 'llamada.upsert':
        (new TicketController())->upsertLlamada();
        break;

    case 'notif.tickets':
        (new NotifController())->tickets();
        break;

    case 'admin.usuarios':
        (new AdminController())->usuarios();
        break;
    case 'admin.reporte':
        (new AdminController())->reporte();
        break;
    case 'admin.usuario.store':
        (new AdminController())->storeUsuario();
        break;
    case 'admin.usuario.update':
        (new AdminController())->updateUsuario();
        break;
    case 'admin.usuario.delete':
        (new AdminController())->deleteUsuario();
        break;

    case 'tecnicos.panel':
        (new TecnicoController())->panel();
        break;
    case 'tecnico.store':
        (new TecnicoController())->store();
        break;
    case 'tecnico.update':
        (new TecnicoController())->update();
        break;
    case 'tecnico.status':
        (new TecnicoController())->setStatus();
        break;
    case 'tecnico.delete':
        (new TecnicoController())->delete();
        break;

    case 'horarios.panel':
        (new HorarioController())->panel();
        break;
    case 'horario.store':
        (new HorarioController())->store();
        break;
    case 'horario.delete':
        (new HorarioController())->delete();
        break;

    case 'bloqueo.list':
        (new BloqueController())->list();
        break;
    case 'bloqueo.store':
        (new BloqueController())->store();
        break;
    case 'bloqueo.update':
        (new BloqueController())->update();
        break;
    case 'bloqueo.delete':
        (new BloqueController())->delete();
        break;
    case 'mtto.comentario.add':
        (new MttoController())->comentarioAdd();
        break;

    default:
        http_response_code(404);
        echo 'Página no encontrada';
}