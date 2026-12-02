<?php
// 1. Iniciamos o retomamos la sesión existente
session_start();

// 2. Revisamos si hay un usuario logueado en la memoria del servidor
$esta_logueado  = isset($_SESSION['id_usuario']);
$nombre_usuario = $_SESSION['nombre'] ?? '';
$foto_usuario   = $_SESSION['foto_perfil'] ?? null;
$rol_usuario    = $_SESSION['rol'] ?? 'cliente';
?>
<!DOCTYPE html>
<html lang="es">

<head>
    <meta charset="UTF-8">
        
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Tacos Andablo · Inicio</title>
    <!-- Bootstrap 5 CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/css/bootstrap.min.css" rel="stylesheet"
        integrity="sha384-sRIl4kxILFvY47J16cr9ZwB07vP4J8+LH7qKQnuqkuIAvNWLzeN8tE5YBujZqJLB" crossorigin="anonymous">
    <!-- Google Fonts -->
    <link href="https://fonts.googleapis.com/css2?family=Bowlby+One&family=Nunito:wght@400;700;800&display=swap"
        rel="stylesheet">
    <!-- FontAwesome -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">

    <link rel="stylesheet" href="../css/style.css?v=2.4">
</head>

<body>

    <!-- Cabecera y Menú semántico -->
    <header>
        <nav class="navbar navbar-expand-lg navbar-custom py-3">
            <div class="container">
                <a class="navbar-brand d-flex align-items-center gap-2" href="index.php">
                    <img src="../img/logo.png" alt="Logo Tacos Andablo" height="40vh">
                    <span>Tacos Andablo</span>
                </a>

                <!-- Hamburguesa -->
                <button class="navbar-toggler text-white border-0" type="button" data-bs-toggle="collapse"
                    data-bs-target="#menuPrincipal">
                    <i class="fa-solid fa-bars fa-lg text-white"></i>
                </button>

                <div class="collapse navbar-collapse" id="menuPrincipal">
                  <ul class="navbar-nav ms-auto gap-2 align-items-lg-center">
                    <li class="nav-item"><a class="nav-link active" href="index.php">Inicio</a></li>
                    <li class="nav-item"><a class="nav-link" href="menu.php">Menú</a></li>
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
        <!-- Usuario logueado -->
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
                <?php if ($rol_usuario === 'admin'): ?>
                <li>
                    <a class="dropdown-item py-2" href="../php/admin_productos.php">
                        <i class="fa-solid fa-toolbox me-2 text-warning"></i>Administrar Menú
                    </a>
                </li>
                <li>
                    <a class="dropdown-item py-2" href="../php/admin_pedidos.php">
                        <i class="fa-solid fa-clipboard-list me-2 text-warning"></i>Pedidos Pendientes
                    </a>
                </li>
                <?php endif; ?>
                <li><hr class="dropdown-divider"></li>
                <li>
                    <a class="dropdown-item py-2 text-danger fw-bold" href="../php/logout.php">
                        <i class="fa-solid fa-right-from-bracket me-2"></i>Cerrar Sesión
                    </a>
                </li>
            </ul>
        </li>

    <?php else: ?>
        <!-- Visitante sin sesion -->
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

    <!-- Contenido principal -->
    <main class="container my-5">
        <!-- Hero Banner -->
        <section class="hero-box row align-items-center mb-5">
            <div class="col-12 col-md-7 mb-4 mb-md-0">
                <h1 class="display-4 fw-bold">¡Hoy se antoja algo con todo el sabor!</h1>
                <p class="lead mt-3">Los mejores tacos de pastor, bistec, suadero y longaniza preparados al momento con
                    tortillas calientitas y salsa de la casa.</p>
                <div class="d-flex flex-wrap gap-3 mt-4">
                    <a href="menu.php" class="btn btn-crunch"><i class="fa-solid fa-utensils me-2"></i>Ver el menú</a>
                    <a href="pedidos.php" class="btn btn-crunch-amarillo"><i
                            class="fa-solid fa-motorcycle me-2"></i>Hacer pedido</a>
                </div>
            </div>
            <div class="col-12 col-md-5 text-center">
                <img src="../img/tacopastor.png" alt="Plato con ricos tacos al pastor tradicionales"
                    class="img-fluid rounded-4 shadow">
            </div>
        </section>

        <!-- Sección de recomendación con articles -->
        <section class="my-5">
            <h2 class="text-center mb-4">Los Consentidos de la Casa!</h2>
            <div class="row g-4">
                <div class="col-12 col-md-4">
                    <article class="card-taco p-3 h-100 d-flex flex-column justify-content-between">
                        <img src="../img/tacopastor.png" alt="Tacos al pastor doraditos con piña"
                            class="rounded mb-3">
                        <h3>Tacos al Pastor</h3>
                        <p>Carne marinada con receta secreta, piña asada, cebolla, cilantro y limón al gusto.</p>
                        <span class="badge bg-danger fs-6 align-self-start">$18.00 MX</span>
                    </article>
                </div>

                <div class="col-12 col-md-4">
                    <article class="card-taco p-3 h-100 d-flex flex-column justify-content-between">
                        <img src="../img/taco1.png" alt="Tacos de bistec asado con queso" class="rounded mb-3">
                        <h3>Tacos de Bistec</h3>
                        <p>Bistec de res fresco a la plancha con cebollitas cambray y frijolitos charros.</p>
                        <span class="badge bg-danger fs-6 align-self-start">$22.00 MX</span>
                    </article>
                </div>

                <div class="col-12 col-md-4">
                    <article class="card-taco p-3 h-100 d-flex flex-column justify-content-between">
                        <img src="../img/taco2.png" alt="Taco de suadero suave y jugoso" class="rounded mb-3">
                        <h3>Tacos de Suadero</h3>
                        <p>Suave, jugoso y dorado en su punto exacto. El clásico de las noches de taquería.</p>
                        <span class="badge bg-danger fs-6 align-self-start">$20.00 MX</span>
                    </article>
                </div>
            </div>
            
        </section>
    </main>
    <!-- Botón flotante de WhatsApp -->
    <a href="https://wa.me/525611977446?text=Hola%20Tacos%20Andablo,%20quiero%20hacer%20un%20pedido"
        class="btn-whatsapp" target="_blank" aria-label="Contactar por WhatsApp">
        <i class="fa-brands fa-whatsapp"></i>
    </a>
    <!-- Footer -->
    <footer>
        <div class="container text-center">
            <p class="mb-1"><strong>Tacos Andablo</strong> &copy; 2026 - Tradición y Sabor Taquero</p>

        </div>
    </footer>

    <!-- Bootstrap JavaScript -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/js/bootstrap.bundle.min.js"
        integrity="sha384-FKyoEForCGlyvwx9Hj09JcYn3nv7wiPVlz7YYwJrWVcXK/BmnVDxM+D2scQbITxI"
        crossorigin="anonymous"></script>
    <!-- Script principal de Tacos Andablo (Modo Oscuro y funciones) -->
    <script src="../js/script.js?v=3.2"></script>
</body>

</html>
