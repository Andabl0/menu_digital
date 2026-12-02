<?php
session_start();

// 1. Candado de seguridad: Redirigir si no está logueado
if (!isset($_SESSION['id_usuario'])) {
    header("Location: ../php/login.php");
    exit();
}

require_once '../php/connect.php';
$id_usuario = (int)$_SESSION['id_usuario'];

// 2. Consultar datos oficiales del usuario para auto-llenar y bloquear
$stmt_u = $conn->prepare("SELECT nombre, apellido_paterno, telefono, foto_perfil FROM usuarios WHERE id_usuario = ?");
$stmt_u->bind_param("i", $id_usuario);
$stmt_u->execute();
$res_u = $stmt_u->get_result();
$user_info = $res_u->fetch_assoc();
$nombre_cliente = trim(($user_info['nombre'] ?? '') . ' ' . ($user_info['apellido_paterno'] ?? ''));
$telefono_cliente = $user_info['telefono'] ?? '';
$foto_usuario = $user_info['foto_perfil'] ?? null;
$_SESSION['foto_perfil'] = $foto_usuario;
$stmt_u->close();

// 3. Consultar todos los productos disponibles del menú
$res_productos = $conn->query("SELECT id_producto, nombre, precio, descripcion, categoria FROM productos WHERE disponible = 1 ORDER BY id_producto ASC");
$productos = $res_productos->fetch_all(MYSQLI_ASSOC);
?>

<!DOCTYPE html>
<html lang="es">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Tacos Andablo - Haz tu Pedido</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/css/bootstrap.min.css" rel="stylesheet"
        integrity="sha384-sRIl4kxILFvY47J16cr9ZwB07vP4J8+LH7qKQnuqkuIAvNWLzeN8tE5YBujZqJLB" crossorigin="anonymous">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="../css/style.css?v=2.3">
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
                    data-bs-target="#menuPrincipal">
                    <i class="fa-solid fa-bars fa-lg text-white"></i>
                </button>
                <div class="collapse navbar-collapse" id="menuPrincipal">
                    <ul class="navbar-nav ms-auto gap-2">
                        <li class="nav-item"><a class="nav-link" href="index.php">Inicio</a></li>
                        <li class="nav-item"><a class="nav-link" href="menu.php">Menú</a></li>
                        <li class="nav-item"><a class="nav-link" href="promociones.php">Promociones</a></li>
                        <li class="nav-item"><a class="nav-link active" href="pedidos.php">Pedidos</a></li>
                        <li class="nav-item"><a class="nav-link" href="nosotros.php">Nosotros</a></li>
                        <?php if (($_SESSION['rol'] ?? 'cliente') === 'admin'): ?>
                        <li class="nav-item">
                            <a class="nav-link text-warning fw-bold" href="../php/admin_productos.php">
                                <i class="fa-solid fa-shield-halved me-1"></i> Panel Admin
                            </a>
                        </li>
                        <?php endif; ?>
                        <li class="nav-item">
                            <a class="nav-link" href="../php/perfil.php">
                                <?php if (!empty($foto_usuario)): ?>
                                    <img src="../<?= htmlspecialchars($foto_usuario) ?>" alt="Avatar" class="nav-avatar-mini me-1">
                                <?php else: ?>
                                    <i class="fa-solid fa-user me-1"></i>
                                <?php endif; ?>
                                Mi Perfil
                            </a>
                        </li>
                    </ul>
                </div>
            </div>
        </nav>
    </header>

    <main class="container my-5">
        <!-- Encabezado de la página -->
        <div class="text-center mb-5">
            <h1 class="display-5 fw-bold"><i class="fa-solid fa-utensils text-danger me-2"></i>Arma tu Pedido Taquero</h1>
            <p class="lead">Preparados al momento con ingredientes frescos, tortillas calientitas y las salsas de la casa.</p>
        </div>

        <form id="form-pedido" novalidate>
            <div class="row g-4">

                <!-- Columna izquierda: formulario de pedido -->
                <div class="col-12 col-lg-7">

                    <!-- SECCIÓN 1: DATOS DE ENTREGA -->
                    <div class="card-taco p-4 mb-4">
                        <div class="d-flex align-items-center gap-2 mb-3 pb-2 border-bottom">
                            <span class="badge bg-danger rounded-circle p-0" style="width: 28px; height: 28px; display: inline-flex; align-items: center; justify-content: center; font-size: 0.9rem;">1</span>
                            <h2 class="h5 fw-bold m-0 text-danger">Datos de Entrega y Contacto</h2>
                        </div>

                        <!-- Selector Visual de Entrega (Tarjetas Interactivas) -->
                        <label class="form-label fw-bold small text-muted mb-2">Selecciona el tipo de servicio *</label>
                        <div class="row g-3 mb-4">
                            <div class="col-12 col-sm-6">
                                <div class="delivery-card active" data-type="recoger">
                                    <div class="delivery-icon">
                                        <i class="fa-solid fa-bag-shopping"></i>
                                    </div>
                                    <div>
                                        <strong class="d-block">Pasar a Recoger</strong>
                                        <span class="small text-muted">Listo en 15-20 min · Sin fila</span>
                                    </div>
                                    <input type="radio" name="tipo_entrega" value="recoger" checked class="d-none">
                                </div>
                            </div>

                            <div class="col-12 col-sm-6">
                                <div class="delivery-card" data-type="domicilio">
                                    <div class="delivery-icon">
                                        <i class="fa-solid fa-motorcycle"></i>
                                    </div>
                                    <div>
                                        <strong class="d-block">A Domicilio</strong>
                                        <span class="small text-muted">Llega directo a tu mesa</span>
                                    </div>
                                    <input type="radio" name="tipo_entrega" value="domicilio" class="d-none">
                                </div>
                            </div>
                        </div>

                        <!-- Campos de Nombre y Teléfono (Auto-llenados desde MySQL) -->
                        <div class="row g-3">
                            <div class="col-12 col-md-6">
                                <label for="nombre" class="form-label fw-bold small">Nombre de quien recibe *</label>
                                <div class="input-group">
                                    <span class="input-group-text"><i class="fa-solid fa-user"></i></span>
                                    <input type="text" class="form-control" id="nombre" name="nombre" value="<?= htmlspecialchars($nombre_cliente) ?>" required>
                                </div>
                                <div class="form-text small text-muted">Nombre del titular de la cuenta.</div>
                            </div>

                            <div class="col-12 col-md-6">
                                <label for="telefono" class="form-label fw-bold small">Teléfono celular de contacto *</label>
                                <div class="input-group">
                                    <span class="input-group-text"><i class="fa-solid fa-phone"></i></span>
                                    <input type="tel" class="form-control" id="telefono" name="telefono" value="<?= htmlspecialchars($telefono_cliente) ?>" readonly style="background-color: #f4ede3; cursor: not-allowed; font-weight: 700;">
                                    <span class="input-group-text text-muted" title="Número fijo verificado"><i class="fa-solid fa-lock"></i></span>
                                </div>
                                <div class="form-text small text-muted">Teléfono verificado de tu cuenta (fijo por seguridad).</div>
                            </div>
                        </div>
                    </div>

                    <!-- SECCIÓN 2: SELECCIÓN DE PLATILLOS (MULTI-PRODUCTO) -->
                    <div class="card-taco p-4 mb-4">
                        <div class="d-flex align-items-center gap-2 mb-3 pb-2 border-bottom">
                            <span class="badge bg-danger rounded-circle p-0" style="width: 28px; height: 28px; display: inline-flex; align-items: center; justify-content: center; font-size: 0.9rem;">2</span>
                            <h2 class="h5 fw-bold m-0 text-danger">Elige tu Antojo Taquero</h2>
                        </div>

                        <p class="text-muted small mb-3">
                            <i class="fa-solid fa-circle-info text-danger me-1"></i>
                            Puedes pedir varios platillos distintos en una sola orden. Usa los botones <strong>+ / −</strong> para ajustar la cantidad de cada uno.
                        </p>

                        <!-- Lista dinámica de productos con steppers -->
                        <div id="lista-productos">
                            <?php
                            $emojis = [
                                'taco'   => '🌮',
                                'combo'  => '🎉',
                                'bebida' => '🥤',
                            ];
                            foreach ($productos as $p):
                                $id  = (int)$p['id_producto'];
                                $nom = htmlspecialchars($p['nombre']);
                                $pre = number_format((float)$p['precio'], 2);
                                $cat = strtolower($p['categoria'] ?? 'taco');
                                // Elegir emoji por categoría
                                if (str_contains($cat, 'bebida') || str_contains($cat, 'agua') || str_contains($cat, 'refresco')) {
                                    $emoji = '🥤';
                                } elseif (str_contains($cat, 'combo')) {
                                    $emoji = '🎉';
                                } else {
                                    $emoji = '🌮';
                                }
                            ?>
                            <div class="producto-row d-flex align-items-center justify-content-between gap-3 py-3 border-bottom"
                                 data-id="<?= $id ?>"
                                 data-nombre="<?= $nom ?>"
                                 data-precio="<?= (float)$p['precio'] ?>">

                                <!-- Info del producto -->
                                <div class="flex-grow-1">
                                    <div class="fw-bold"><?= $emoji ?> <?= $nom ?></div>
                                    <small class="text-muted">$<?= $pre ?> MXN c/u</small>
                                </div>

                                <!-- Stepper horizontal -->
                                <div class="input-group shadow-sm" style="width: 130px; flex-shrink: 0;">
                                    <button type="button"
                                            class="btn btn-outline-danger fw-bold btn-item-minus"
                                            data-id="<?= $id ?>"
                                            style="border-width: 2px;">
                                        <i class="fa-solid fa-minus"></i>
                                    </button>
                                    <input type="number"
                                           class="form-control text-center fw-bold item-qty-input"
                                           name="productos[<?= $id ?>]"
                                           data-id="<?= $id ?>"
                                           data-nombre="<?= $nom ?>"
                                           data-precio="<?= (float)$p['precio'] ?>"
                                           value="0"
                                           min="0"
                                           max="20"
                                           readonly
                                           style="border-width: 2px; border-color: #C8281E;">
                                    <button type="button"
                                            class="btn btn-outline-danger fw-bold btn-item-plus"
                                            data-id="<?= $id ?>"
                                            style="border-width: 2px;">
                                        <i class="fa-solid fa-plus"></i>
                                    </button>
                                </div>
                            </div>
                            <?php endforeach; ?>
                        </div>

                        <!-- Chips / Badges Rápidos de Salsa e Ingredientes -->
                        <div class="mt-4 mb-3">
                            <label class="form-label fw-bold small d-block mb-2">
                                <i class="fa-solid fa-pepper-hot text-danger me-1"></i>Salsas y preparación rápida (Clic para agregar):
                            </label>
                            <div class="d-flex flex-wrap gap-2 mb-3">
                                <span class="salsa-chip badge rounded-pill border py-2 px-3 text-dark bg-white shadow-sm" data-salsa="Con salsa verde 🌶️" style="cursor: pointer; font-size: 0.85rem; font-weight: 700;">🌶️ Salsa verde</span>
                                <span class="salsa-chip badge rounded-pill border py-2 px-3 text-dark bg-white shadow-sm" data-salsa="Con salsa roja bien brava 🔥" style="cursor: pointer; font-size: 0.85rem; font-weight: 700;">🔥 Salsa roja</span>
                                <span class="salsa-chip badge rounded-pill border py-2 px-3 text-dark bg-white shadow-sm" data-salsa="Con mucha piña asada 🍍" style="cursor: pointer; font-size: 0.85rem; font-weight: 700;">🍍 Mucha piña</span>
                                <span class="salsa-chip badge rounded-pill border py-2 px-3 text-dark bg-white shadow-sm" data-salsa="Con todo (cebolla y cilantro) 🧅" style="cursor: pointer; font-size: 0.85rem; font-weight: 700;">🧅 Con todo</span>
                                <span class="salsa-chip badge rounded-pill border py-2 px-3 text-dark bg-white shadow-sm" data-salsa="Limones extra 🍋" style="cursor: pointer; font-size: 0.85rem; font-weight: 700;">🍋 Limones extra</span>
                                <span class="salsa-chip badge rounded-pill border py-2 px-3 text-dark bg-white shadow-sm" data-salsa="Sin verdura 🚫" style="cursor: pointer; font-size: 0.85rem; font-weight: 700;">🚫 Sin verdura</span>
                            </div>

                            <!-- Notas Adicionales -->
                            <label for="notas" class="form-label fw-bold small">Indicaciones especiales (Opcional)</label>
                            <textarea class="form-control" id="notas" name="notas" rows="2"
                                placeholder="Tus notas o salsas seleccionadas aparecerán aquí..."></textarea>
                        </div>

                    </div>

                </div>

                <!-- Columna derecha: ticket en vivo -->
                <div class="col-12 col-lg-5">
                    <div class="ticket-card">
                        <!-- Cabecera del Ticket -->
                        <div class="ticket-header">
                            <h3 class="h5 fw-bold m-0 d-flex align-items-center justify-content-center gap-2">
                                <i class="fa-solid fa-receipt"></i> Comanda en Vivo
                            </h3>
                            <small class="opacity-75">Tacos Andablo · Sucursal Matriz</small>
                        </div>

                        <!-- Cuerpo del Ticket -->
                        <div class="ticket-body">
                            <!-- Tipo de Entrega en el Ticket -->
                            <div class="d-flex justify-content-between align-items-center mb-3">
                                <span class="text-muted small">Modalidad:</span>
                                <span class="badge bg-danger rounded-pill px-3 py-1" id="ticket-servicio">
                                    <i class="fa-solid fa-bag-shopping me-1"></i> Pasar a Recoger
                                </span>
                            </div>

                            <div class="ticket-divider"></div>

                            <!-- Lista dinámica de items seleccionados -->
                            <div id="ticket-items-container" class="mb-2">
                                <!-- JS inyectará aquí cada línea: "2x Tacos de Suadero ... $40.00" -->
                            </div>

                            <!-- Mensaje vacío (visible cuando no hay items) -->
                            <div id="ticket-empty-msg" class="text-center text-muted py-3">
                                <i class="fa-solid fa-utensils fa-2x mb-2 opacity-25"></i>
                                <p class="small mb-0">Selecciona un platillo usando el <strong>+</strong></p>
                            </div>

                            <!-- Notas en el Ticket -->
                            <div class="mb-3 p-2 bg-light rounded-3" id="ticket-notas-box" style="display: none;">
                                <small class="d-block text-muted fw-bold">Preparación:</small>
                                <small class="text-dark fst-italic" id="ticket-notas-text">Sin notas</small>
                            </div>

                            <div class="ticket-divider"></div>

                            <!-- Desglose de Totales -->
                            <div class="d-flex justify-content-between text-muted small mb-1">
                                <span>Subtotal:</span>
                                <strong id="ticket-subtotal">$0.00 MXN</strong>
                            </div>
                            <div class="d-flex justify-content-between text-muted small mb-3">
                                <span>Costo de envío:</span>
                                <span class="text-success fw-bold">¡GRATIS!</span>
                            </div>

                            <!-- Caja del Total Destacada -->
                            <div class="ticket-total-box text-center mb-4">
                                <span class="text-muted small d-block text-uppercase fw-bold">Total a Pagar</span>
                                <span class="display-6 fw-bold text-danger" id="ticket-total">$0.00</span>
                                <small class="d-block text-muted">Precios con IVA incluido (MXN)</small>
                            </div>

                            <!-- Botón de Envío -->
                            <button type="submit" class="btn btn-crunch w-100 py-3 fw-bold fs-5 shadow" id="btn-enviar-pedido" disabled>
                                <i class="fa-solid fa-paper-plane me-2"></i>Confirmar y Pedir
                            </button>
                            <p class="text-center text-muted small mt-2 mb-0" id="btn-hint">
                                <i class="fa-solid fa-circle-info me-1"></i>Agrega al menos un platillo para continuar
                            </p>
                        </div>
                    </div>
                </div>

            </div>

            <!-- Contenedor donde JS inyectará el resumen confirmado (a lo ancho, sin chocar con el ticket sticky) -->
            <div id="resumen-pedido"></div>
        </form>
    </main>


    <footer>
        <div class="container text-center">
            <p class="mb-1"><strong>Tacos Andablo</strong> &copy; 2026 - Tradición y Sabor Taquero</p>
        </div>
    </footer>

    <!-- Librería SweetAlert2 para modales interactivos -->
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>

    <!-- Bootstrap JavaScript -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/js/bootstrap.bundle.min.js"
        integrity="sha384-FKyoEForCGlyvwx9Hj09JcYn3nv7wiPVlz7YYwJrWVcXK/BmnVDxM+D2scQbITxI"
        crossorigin="anonymous"></script>

    <script src="../js/script.js?v=3.0"></script>
</body>

</html>
