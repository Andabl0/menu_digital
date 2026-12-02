<?php
session_start();
require_once '../php/connect.php';

$esta_logueado  = isset($_SESSION['id_usuario']);
$nombre_usuario = $_SESSION['nombre'] ?? '';
$foto_usuario   = $_SESSION['foto_perfil'] ?? null;
$rol_usuario    = $_SESSION['rol'] ?? 'cliente';

// Consultar combos/promociones disponibles con PDO + try-catch
$combos = [];
try {
    $stmt = $pdo->prepare("SELECT * FROM productos WHERE categoria = ? AND disponible = 1 ORDER BY id_producto ASC");
    $stmt->execute(['combo']);
    $combos = $stmt->fetchAll();
} catch (PDOException $e) {
    $combos = [];
}
?>
<!DOCTYPE html>
<html lang="es">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Tacos Andablo · Promociones</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/css/bootstrap.min.css" rel="stylesheet"
        integrity="sha384-sRIl4kxILFvY47J16cr9ZwB07vP4J8+LH7qKQnuqkuIAvNWLzeN8tE5YBujZqJLB" crossorigin="anonymous">
    <link href="https://fonts.googleapis.com/css2?family=Bowlby+One&family=Nunito:wght@400;700;800&display=swap"
        rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="../css/style.css?v=2.4">
</head>

<body>

    <header>
        <nav class="navbar navbar-expand-lg navbar-custom py-3">
            <div class="container">
                <a class="navbar-brand d-flex align-items-center gap-2" href="index.php">
                    <img src="../img/logo.png" alt="Logo Tacos Andablo" height="40">
                    <span>Tacos Andablo</span>
                </a>
                <button class="navbar-toggler text-white border-0" type="button" data-bs-toggle="collapse"
                    data-bs-target="#menuPrincipal" aria-controls="menuPrincipal" aria-expanded="false" aria-label="Abrir menú">
                    <i class="fa-solid fa-bars fa-lg text-white"></i>
                </button>
                <div class="collapse navbar-collapse" id="menuPrincipal">
                    <ul class="navbar-nav ms-auto gap-2 align-items-lg-center">
                        <li class="nav-item"><a class="nav-link" href="index.php">Inicio</a></li>
                        <li class="nav-item"><a class="nav-link" href="menu.php">Menú</a></li>
                        <li class="nav-item"><a class="nav-link active" href="promociones.php">Promociones</a></li>
                        <li class="nav-item"><a class="nav-link" href="pedidos.php">Pedidos</a></li>
                        <li class="nav-item"><a class="nav-link" href="nosotros.php">Nosotros</a></li>
                        <?php if ($esta_logueado && $rol_usuario === 'admin'): ?>
                            <li class="nav-item">
                                <a class="nav-link text-warning fw-bold" href="../php/admin_productos.php">
                                    <i class="fa-solid fa-shield-halved me-1"></i> Panel Admin
                                </a>
                            </li>
                        <?php endif; ?>

                        <?php if ($esta_logueado): ?>
                            <li class="nav-item dropdown">
                                <a class="nav-link dropdown-toggle text-warning fw-bold d-flex align-items-center gap-2" href="#" role="button" data-bs-toggle="dropdown" aria-expanded="false">
                                    <?php if (!empty($foto_usuario)): ?>
                                        <img src="../<?= htmlspecialchars($foto_usuario) ?>" alt="Avatar" class="nav-avatar-mini">
                                    <?php else: ?>
                                        <i class="fa-solid fa-user me-1"></i>
                                    <?php endif; ?>
                                    <span>¡Hola, <?= htmlspecialchars($nombre_usuario) ?>!</span>
                                </a>
                                <ul class="dropdown-menu dropdown-menu-end shadow border-2">
                                    <li>
                                        <a class="dropdown-item py-2" href="../php/perfil.php">
                                            <i class="fa-solid fa-id-badge me-2 text-danger"></i>Mi Perfil
                                        </a>
                                    </li>
                                    <li><hr class="dropdown-divider"></li>
                                    <li>
                                        <a class="dropdown-item py-2 text-danger fw-bold" href="../php/logout.php">
                                            <i class="fa-solid fa-right-from-bracket me-2"></i>Cerrar Sesión
                                        </a>
                                    </li>
                                </ul>
                            </li>
                        <?php else: ?>
                            <li class="nav-item">
                                <a class="nav-link btn-crunch px-3 py-1 text-white ms-lg-2" href="../php/login.php">
                                    <i class="fa-solid fa-right-to-bracket me-1"></i> Iniciar Sesión
                                </a>
                            </li>
                        <?php endif; ?>
                    </ul>
                </div>
            </div>
        </nav>
    </header>

    <main class="container my-5">
        <div class="text-center mb-5">
            <h1 class="display-5 fw-bold">Combos y Promociones</h1>
            <p class="lead">Disfruta de más sabor por menos lana. Válidas toda la semana.</p>
        </div>

        <section class="row g-4">
            <?php if (empty($combos)): ?>
                <div class="col-12">
                    <div class="alert alert-warning text-center">Por el momento no hay promociones o combos disponibles.</div>
                </div>
            <?php else: ?>
                <?php foreach ($combos as $c):
                    $imgCombo = !empty($c['imagen']) ? "../" . $c['imagen'] : "../img/comboTacos.webp";
                ?>
                    <div class="col-12 col-md-6">
                        <article class="card-taco p-4 text-center border-warning border-3 h-100 d-flex flex-column justify-content-between">
                            <div>
                                <img src="<?= htmlspecialchars($imgCombo) ?>" style="width: 40vh;" alt="<?= htmlspecialchars($c['nombre']) ?>"><br>
                                <div class="badge bg-warning text-dark fs-6 mb-2">Promoción Activa</div>
                                <h2><?= htmlspecialchars($c['nombre']) ?></h2>
                                <div class="text-muted mb-3"><?= $c['descripcion'] ?></div>
                            </div>
                            <div>
                                <p class="display-6 fw-bold text-danger">$<?= number_format((float)$c['precio'], 2) ?> MXN</p>
                                <div class="d-flex justify-content-center gap-2 flex-wrap">
                                    <a href="pedidos.php" class="btn btn-crunch">Ordenar este combo</a>
                                    <?php if (!empty($c['archivo_pdf'])): ?>
                                        <a href="../<?= htmlspecialchars($c['archivo_pdf']) ?>" target="_blank" class="btn btn-outline-danger">
                                            <i class="fa-solid fa-file-pdf me-1"></i>Ver Ficha PDF
                                        </a>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </article>
                    </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </section>
    </main>

    <footer>
        <div class="container text-center">
            <p class="mb-1"><strong>Tacos Andablo</strong> &copy; 2026 - Tradición y Sabor Taquero</p>
        </div>
    </footer>

    <!-- Bootstrap JavaScript -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/js/bootstrap.bundle.min.js"
        integrity="sha384-FKyoEForCGlyvwx9Hj09JcYn3nv7wiPVlz7YYwJrWVcXK/BmnVDxM+D2scQbITxI"
        crossorigin="anonymous"></script>
    <!-- Script principal de Tacos Andablo (Modo Oscuro) -->
    <script src="../js/script.js?v=3.2"></script>
</body>

</html>
