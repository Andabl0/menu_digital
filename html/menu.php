<?php
session_start();
require_once '../php/connect.php';

$esta_logueado  = isset($_SESSION['id_usuario']);
$nombre_usuario = $_SESSION['nombre'] ?? '';
$foto_usuario   = $_SESSION['foto_perfil'] ?? null;
$rol_usuario    = $_SESSION['rol'] ?? 'cliente';

// Consultar tacos y bebidas disponibles desde MySQL usando PDO + try-catch
$tacos   = [];
$bebidas = [];

try {
    $stmt = $pdo->query("SELECT * FROM productos WHERE disponible = 1 ORDER BY id_producto ASC");
    $todos = $stmt->fetchAll();

    foreach ($todos as $prod) {
        $cat = strtolower($prod['categoria'] ?? 'taco');
        if (str_contains($cat, 'bebida')) {
            $bebidas[] = $prod;
        } elseif (!str_contains($cat, 'combo')) {
            $tacos[] = $prod;
        }
    }
} catch (PDOException $e) {
    $tacos   = [];
    $bebidas = [];
}
?>
<!DOCTYPE html>
<html lang="es">

<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Tacos Andablo · Menú Completo</title>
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
            <li class="nav-item"><a class="nav-link active" href="menu.php">Menú</a></li>
            <li class="nav-item"><a class="nav-link" href="promociones.php">Promociones</a></li>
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
      <h1 class="display-5 fw-bold">Nuestro Menú Taquero</h1>
      <p class="lead">Preparados al instante con ingredientes frescos y carne de la mejor calidad.</p>
    </div>

    <!-- Menu de Tacos -->
    <section class="mb-5">
      <h2 class="border-bottom border-danger pb-2 mb-4"><i
          class="fa-solid fa-fire-burner me-2 text-danger"></i>Especialidades en Taco (<?= count($tacos) ?>)</h2>
      <div class="row g-4">
        <?php if (empty($tacos)): ?>
          <div class="col-12">
            <div class="alert alert-warning text-center">Por el momento no hay tacos disponibles en el menú.</div>
          </div>
        <?php else: ?>
          <?php foreach ($tacos as $t):
            $imgTaco = !empty($t['imagen']) ? "../" . $t['imagen'] : "../img/tacopastor.png";
          ?>
            <div class="col-12 col-md-6 col-lg-4">
              <article class="card-taco p-3 h-100 d-flex flex-column justify-content-between">
                <div>
                  <img src="<?= htmlspecialchars($imgTaco) ?>" alt="<?= htmlspecialchars($t['nombre']) ?>" class="rounded mb-2">
                  <h4><?= htmlspecialchars($t['nombre']) ?></h4>
                  <div class="mb-2"><?= $t['descripcion'] ?></div>
                </div>
                <div class="d-flex justify-content-between align-items-center mt-2">
                  <span class="fw-bold text-danger fs-5 mb-0">$<?= number_format((float)$t['precio'], 2) ?> MXN</span>
                  <?php if (!empty($t['archivo_pdf'])): ?>
                    <a href="../<?= htmlspecialchars($t['archivo_pdf']) ?>" target="_blank" class="btn btn-sm btn-outline-danger">
                      <i class="fa-solid fa-file-pdf me-1"></i>Ver Ficha
                    </a>
                  <?php endif; ?>
                </div>
              </article>
            </div>
          <?php endforeach; ?>
        <?php endif; ?>
      </div>
    </section>

    <!-- Sección Bebidas y Acompañamientos -->
    <section class="mb-5">
      <h2 class="border-bottom border-danger pb-2 mb-4"><i class="fa-solid fa-glass-water me-2 text-danger"></i>Bebidas
        y Complementos (<?= count($bebidas) ?>)</h2>
      <div class="row g-4">
        <?php if (empty($bebidas)): ?>
          <div class="col-12">
            <div class="alert alert-warning text-center">Por el momento no hay bebidas disponibles.</div>
          </div>
        <?php else: ?>
          <?php foreach ($bebidas as $b):
            $imgBebida = !empty($b['imagen']) ? "../" . $b['imagen'] : "../img/bebida2.png";
          ?>
            <div class="col-12 col-md-6">
              <article class="card-taco p-3 h-100 d-flex flex-column justify-content-between">
                <div>
                  <img src="<?= htmlspecialchars($imgBebida) ?>" alt="<?= htmlspecialchars($b['nombre']) ?>" class="rounded mb-2">
                  <h4><?= htmlspecialchars($b['nombre']) ?></h4>
                  <div class="mb-2"><?= $b['descripcion'] ?></div>
                </div>
                <div class="d-flex justify-content-between align-items-center mt-2">
                  <span class="badge bg-warning text-dark fs-6">$<?= number_format((float)$b['precio'], 2) ?> MXN</span>
                  <?php if (!empty($b['archivo_pdf'])): ?>
                    <a href="../<?= htmlspecialchars($b['archivo_pdf']) ?>" target="_blank" class="btn btn-sm btn-outline-danger">
                      <i class="fa-solid fa-file-pdf me-1"></i>Ver Ficha
                    </a>
                  <?php endif; ?>
                </div>
              </article>
            </div>
          <?php endforeach; ?>
        <?php endif; ?>
      </div>
    </section>
  </main>

  <a href="https://wa.me/525611977446?text=Hola%20Tacos%20Andablo,%20quiero%20hacer%20un%20pedido" class="btn-whatsapp"
    target="_blank" aria-label="Contactar por WhatsApp">
    <i class="fa-brands fa-whatsapp"></i>
  </a>

  <footer>
    <div class="container text-center">
      <p class="mb-1"><strong>Tacos Andablo</strong> &copy; 2026 - Tradición y Sabor Taquero</p>
    </div>
  </footer>

  <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/js/bootstrap.bundle.min.js"
    integrity="sha384-FKyoEForCGlyvwx9Hj09JcYn3nv7wiPVlz7YYwJrWVcXK/BmnVDxM+D2scQbITxI"
    crossorigin="anonymous"></script>
  <!-- Script principal de Tacos Andablo (Modo Oscuro) -->
  <script src="../js/script.js?v=3.2"></script>
</body>

</html>
