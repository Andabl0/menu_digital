<?php
session_start();

// Candado RBAC: solo entra si es admin
if (!isset($_SESSION['id_usuario']) || ($_SESSION['rol'] ?? 'cliente') !== 'admin') {
    header("Location: ../html/index.php");
    exit();
}

require_once 'connect.php';

$alerta_tipo    = "";
$alerta_titulo  = "";
$alerta_mensaje = "";

// Marcar pedido como entregado (UPDATE con PDO + try-catch)
if (isset($_POST['btn_entregar'])) {
    $id_venta = (int)($_POST['id_venta'] ?? 0);
    if ($id_venta > 0) {
        try {
            $stmt = $pdo->prepare("UPDATE venta SET estado = 'entregado' WHERE id_venta = ? AND estado = 'pendiente'");
            $stmt->execute([$id_venta]);
            if ($stmt->rowCount() > 0) {
                $alerta_tipo    = "success";
                $alerta_titulo  = "¡Pedido #$id_venta Entregado!";
                $alerta_mensaje = "La comanda se marcó como entregada.";
            } else {
                $alerta_tipo    = "warning";
                $alerta_titulo  = "Sin cambios";
                $alerta_mensaje = "El pedido #$id_venta no existe o ya había sido entregado.";
            }
        } catch (PDOException $e) {
            $alerta_tipo    = "error";
            $alerta_titulo  = "Error";
            $alerta_mensaje = "No se pudo actualizar el estado del pedido.";
        }
    }
}

// Consultar todos los pedidos (primero pendientes, luego los mas recientes)
$pedidos = [];
try {
    $sql = "SELECT v.*, u.nombre, u.apellido_paterno, u.telefono
            FROM venta v
            INNER JOIN usuarios u ON v.id_usuario = u.id_usuario
            ORDER BY (v.estado = 'pendiente') DESC, v.fecha_venta DESC";
    $pedidos = $pdo->query($sql)->fetchAll();

    // Preparar consulta para traer los platillos de cada venta
    $stmtDet = $pdo->prepare("SELECT d.cantidad, d.subtotal, p.nombre
                              FROM detalle_venta d
                              INNER JOIN productos p ON d.id_producto = p.id_producto
                              WHERE d.id_venta = ?");

    foreach ($pedidos as $i => $ped) {
        $stmtDet->execute([$ped['id_venta']]);
        $pedidos[$i]['items'] = $stmtDet->fetchAll();
    }
} catch (PDOException $e) {
    $alerta_tipo    = "error";
    $alerta_titulo  = "Error";
    $alerta_mensaje = "No se pudieron cargar los pedidos.";
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Pedidos Pendientes · Tacos Andablo</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Bowlby+One&family=Nunito:wght@400;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="../css/style.css?v=2.4">
</head>
<body>

<header>
    <nav class="navbar navbar-expand-lg navbar-custom py-3">
        <div class="container">
            <a class="navbar-brand d-flex align-items-center gap-2" href="../html/index.php">
                <img src="../img/logo.png" alt="Logo Tacos Andablo" height="40">
                <span>Tacos Andablo</span>
            </a>
            <button class="navbar-toggler text-white border-0" type="button" data-bs-toggle="collapse"
                data-bs-target="#menuPrincipal" aria-controls="menuPrincipal" aria-expanded="false" aria-label="Abrir menu">
                <i class="fa-solid fa-bars fa-lg text-white"></i>
            </button>
            <div class="collapse navbar-collapse" id="menuPrincipal">
                <ul class="navbar-nav ms-auto gap-2 align-items-lg-center">
                    <li class="nav-item"><a class="nav-link" href="../html/index.php">Inicio</a></li>
                    <li class="nav-item"><a class="nav-link" href="../html/menu.php">Menú</a></li>
                    <li class="nav-item"><a class="nav-link" href="admin_productos.php"><i class="fa-solid fa-toolbox me-1"></i>Administrar Menú</a></li>
                    <li class="nav-item"><a class="nav-link active" href="admin_pedidos.php"><i class="fa-solid fa-clipboard-list me-1"></i>Pedidos</a></li>
                    <li class="nav-item"><a class="nav-link" href="perfil.php"><i class="fa-solid fa-user me-1"></i>Mi Perfil</a></li>
                </ul>
            </div>
        </div>
    </nav>
</header>

<main class="container my-5">
    <div class="d-flex flex-wrap justify-content-between align-items-center mb-4 gap-2">
        <div>
            <h1 class="h2 fw-bold mb-1"><i class="fa-solid fa-clipboard-list text-danger me-2"></i>Comandas de Cocina</h1>
            <p class="text-muted mb-0">Revisa los pedidos pendientes y márcalos como entregados cuando salgan.</p>
        </div>
        <a href="admin_productos.php" class="btn btn-outline-danger fw-bold rounded-pill px-4">
            <i class="fa-solid fa-utensils me-1"></i> Ir a Platillos
        </a>
    </div>

    <?php if (empty($pedidos)): ?>
        <div class="alert alert-info text-center p-4 rounded-4">
            Aún no hay pedidos registrados en el sistema.
        </div>
    <?php else: ?>
        <div class="row g-4">
            <?php foreach ($pedidos as $ped):
                $esPendiente = ($ped['estado'] === 'pendiente');
            ?>
                <div class="col-12 col-md-6">
                    <div class="card-perfil p-4 h-100 d-flex flex-column justify-content-between <?= $esPendiente ? 'border-warning border-3' : 'opacity-75' ?>">
                        <div>
                            <div class="d-flex justify-content-between align-items-center mb-2 pb-2 border-bottom">
                                <h2 class="h5 fw-bold m-0">Comanda #<?= $ped['id_venta'] ?></h2>
                                <span class="badge <?= $esPendiente ? 'bg-warning text-dark' : 'bg-success' ?> fs-6">
                                    <?= $esPendiente ? '⏳ Pendiente' : '✅ Entregado' ?>
                                </span>
                            </div>

                            <p class="mb-1 small"><strong>Cliente:</strong> <?= htmlspecialchars($ped['nombre'] . ' ' . $ped['apellido_paterno']) ?></p>
                            <p class="mb-1 small"><strong>Teléfono:</strong> <?= htmlspecialchars($ped['telefono']) ?></p>
                            <p class="mb-1 small"><strong>Servicio:</strong> <?= $ped['tipo_de_servicio'] === 'domicilio' ? 'A Domicilio' : 'Pasar a Recoger' ?></p>
                            <p class="mb-2 small text-muted"><i class="fa-regular fa-clock me-1"></i><?= date('d/m/Y H:i', strtotime($ped['fecha_venta'])) ?></p>

                            <div class="p-2 rounded-3 bg-light mb-2">
                                <strong class="small d-block mb-1 text-dark">Platillos:</strong>
                                <ul class="mb-0 ps-3 small text-dark">
                                    <?php foreach ($ped['items'] as $it): ?>
                                        <li><strong><?= (int)$it['cantidad'] ?>x</strong> <?= htmlspecialchars($it['nombre']) ?> — $<?= number_format((float)$it['subtotal'], 2) ?></li>
                                    <?php endforeach; ?>
                                </ul>
                            </div>

                            <?php if (!empty($ped['notas']) && $ped['notas'] !== 'Sin notas especiales'): ?>
                                <p class="small fst-italic text-muted mb-2"><strong>Notas:</strong> <?= htmlspecialchars($ped['notas']) ?></p>
                            <?php endif; ?>
                        </div>

                        <div class="d-flex justify-content-between align-items-center pt-2 border-top mt-2">
                            <span class="fs-5 fw-bold text-danger">Total: $<?= number_format((float)$ped['total'], 2) ?> MXN</span>

                            <?php if ($esPendiente): ?>
                                <form action="admin_pedidos.php" method="POST">
                                    <input type="hidden" name="id_venta" value="<?= $ped['id_venta'] ?>">
                                    <button type="submit" name="btn_entregar" class="btn btn-success fw-bold px-3">
                                        <i class="fa-solid fa-check me-1"></i>Marcar Entregado
                                    </button>
                                </form>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</main>

<footer>
    <div class="container text-center">
        <p class="mb-0"><strong>Tacos Andablo</strong> &copy; <?= date('Y') ?> · Panel Administrativo</p>
    </div>
</footer>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/js/bootstrap.bundle.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
<script src="../js/script.js?v=3.2"></script>

<?php if (!empty($alerta_tipo)): ?>
    <div id="alerta-admin" class="d-none"
         data-tipo="<?= htmlspecialchars($alerta_tipo) ?>"
         data-titulo="<?= htmlspecialchars($alerta_titulo) ?>"
         data-mensaje="<?= htmlspecialchars($alerta_mensaje) ?>">
    </div>
<?php endif; ?>

</body>
</html>
