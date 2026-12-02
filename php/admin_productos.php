<?php
session_start();

// 1. Candado RBAC: solo entra si es admin
if (!isset($_SESSION['id_usuario']) || ($_SESSION['rol'] ?? 'cliente') !== 'admin') {
    header("Location: ../html/index.php");
    exit();
}

require_once 'connect.php';

$alerta_tipo    = "";
$alerta_titulo  = "";
$alerta_mensaje = "";

// ==========================================
// 2. CREAR O EDITAR PRODUCTO (CREATE / UPDATE)
// ==========================================
if (isset($_POST['btn_guardar'])) {
    $id_editar   = (int)($_POST['id_producto'] ?? 0);
    $nombre      = trim($_POST['nombre'] ?? '');
    $precio      = (float)($_POST['precio'] ?? 0);
    $categoria   = trim($_POST['categoria'] ?? 'taco');
    $disponible  = isset($_POST['disponible']) ? 1 : 0;
    $descripcion = $_POST['descripcion'] ?? '';

    if (empty($nombre) || $precio <= 0) {
        $alerta_tipo    = "warning";
        $alerta_titulo  = "Datos incompletos";
        $alerta_mensaje = "El nombre y un precio mayor a 0 son obligatorios.";
    } else {
        $ruta_imagen = null;
        $ruta_pdf    = null;

        try {
            // A) Validar y guardar IMAGEN (si subio una nueva)
            if (isset($_FILES['imagen']) && $_FILES['imagen']['error'] !== UPLOAD_ERR_NO_FILE) {
                if ($_FILES['imagen']['error'] !== UPLOAD_ERR_OK) {
                    throw new Exception("No se pudo subir la imagen (revisa el tamaño o archivo).");
                }
                if ($_FILES['imagen']['size'] > 3 * 1024 * 1024) {
                    throw new Exception("La imagen supera el límite de 3 MB.");
                }

                $tmpImg  = $_FILES['imagen']['tmp_name'];
                $mimeImg = mime_content_type($tmpImg);

                if ($mimeImg !== 'image/jpeg' && $mimeImg !== 'image/png' && $mimeImg !== 'image/webp') {
                    throw new Exception("Formato de imagen no válido. Usa JPG, PNG o WEBP.");
                }

                $ext = ($mimeImg === 'image/png') ? 'png' : (($mimeImg === 'image/webp') ? 'webp' : 'jpg');
                $carpetaImg = __DIR__ . "/../img/productos";
                if (!is_dir($carpetaImg)) {
                    mkdir($carpetaImg, 0755, true);
                }

                $nombreImg = "prod_" . time() . "." . $ext;
                if (!@move_uploaded_file($tmpImg, $carpetaImg . "/" . $nombreImg)) {
                    throw new Exception("Error del servidor al guardar la imagen.");
                }
                $ruta_imagen = "img/productos/" . $nombreImg;
            }

            // B) Validar y guardar PDF (si subio uno nuevo)
            if (isset($_FILES['archivo_pdf']) && $_FILES['archivo_pdf']['error'] !== UPLOAD_ERR_NO_FILE) {
                if ($_FILES['archivo_pdf']['error'] !== UPLOAD_ERR_OK) {
                    throw new Exception("No se pudo subir el PDF (revisa el tamaño o archivo).");
                }
                if ($_FILES['archivo_pdf']['size'] > 5 * 1024 * 1024) {
                    throw new Exception("El PDF supera el límite de 5 MB.");
                }

                $tmpPdf  = $_FILES['archivo_pdf']['tmp_name'];
                $mimePdf = mime_content_type($tmpPdf);

                if ($mimePdf !== 'application/pdf') {
                    throw new Exception("El archivo adjunto debe ser un documento PDF válido.");
                }

                $carpetaPdf = __DIR__ . "/../uploads/pdf";
                if (!is_dir($carpetaPdf)) {
                    mkdir($carpetaPdf, 0755, true);
                }

                $nombrePdf = "ficha_" . time() . ".pdf";
                if (!@move_uploaded_file($tmpPdf, $carpetaPdf . "/" . $nombrePdf)) {
                    throw new Exception("Error del servidor al guardar el PDF.");
                }
                $ruta_pdf = "uploads/pdf/" . $nombrePdf;
            }

            // C) Guardar en MySQL usando PDO
            if ($id_editar > 0) {
                $stmtOld = $pdo->prepare("SELECT imagen, archivo_pdf FROM productos WHERE id_producto = ?");
                $stmtOld->execute([$id_editar]);
                $viejo = $stmtOld->fetch();

                if ($ruta_imagen === null) $ruta_imagen = $viejo['imagen'] ?? null;
                if ($ruta_pdf === null)    $ruta_pdf    = $viejo['archivo_pdf'] ?? null;

                $sql = "UPDATE productos SET nombre = ?, precio = ?, descripcion = ?, categoria = ?, disponible = ?, imagen = ?, archivo_pdf = ? WHERE id_producto = ?";
                $stmt = $pdo->prepare($sql);
                $stmt->execute([$nombre, $precio, $descripcion, $categoria, $disponible, $ruta_imagen, $ruta_pdf, $id_editar]);

                $alerta_tipo = "success"; $alerta_titulo = "¡Actualizado!"; $alerta_mensaje = "Platillo modificado con éxito.";
            } else {
                $sql = "INSERT INTO productos (nombre, precio, descripcion, categoria, disponible, imagen, archivo_pdf) VALUES (?, ?, ?, ?, ?, ?, ?)";
                $stmt = $pdo->prepare($sql);
                $stmt->execute([$nombre, $precio, $descripcion, $categoria, $disponible, $ruta_imagen, $ruta_pdf]);

                $alerta_tipo = "success"; $alerta_titulo = "¡Agregado!"; $alerta_mensaje = "Nuevo platillo guardado.";
            }
        } catch (PDOException $e) {
            $alerta_tipo = "error"; $alerta_titulo = "Error de base de datos"; $alerta_mensaje = "No se pudo guardar en la base de datos.";
        } catch (Exception $e) {
            $alerta_tipo = "error"; $alerta_titulo = "Error al subir archivo"; $alerta_mensaje = $e->getMessage();
        }
    }
}

// ==========================================
// 3. ELIMINAR PRODUCTO (DELETE)
// ==========================================
if (isset($_POST['btn_eliminar'])) {
    $id_borrar = (int)($_POST['id_eliminar'] ?? 0);
    try {
        $stmt = $pdo->prepare("DELETE FROM productos WHERE id_producto = ?");
        $stmt->execute([$id_borrar]);
        $alerta_tipo = "success"; $alerta_titulo = "Eliminado"; $alerta_mensaje = "Platillo borrado del menú.";
    } catch (PDOException $e) {
        $alerta_tipo = "warning"; $alerta_titulo = "No se puede borrar"; $alerta_mensaje = "Este taco ya tiene ventas registradas. Mejor desactiva 'Disponible'.";
    }
}

// ==========================================
// 4. LEER PRODUCTOS (READ)
// ==========================================
$producto_editar = null;
if (isset($_GET['editar'])) {
    try {
        $stmtEdit = $pdo->prepare("SELECT * FROM productos WHERE id_producto = ?");
        $stmtEdit->execute([(int)$_GET['editar']]);
        $producto_editar = $stmtEdit->fetch();
    } catch (PDOException $e) {
        $producto_editar = null;
    }
}

$productos = [];
try {
    $productos = $pdo->query("SELECT * FROM productos ORDER BY id_producto DESC")->fetchAll();
} catch (PDOException $e) {
    $alerta_tipo = "error"; $alerta_titulo = "Error"; $alerta_mensaje = "No se pudo cargar la lista.";
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Panel Admin · Tacos Andablo</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Bowlby+One&family=Nunito:wght@400;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <!-- Summernote Lite (Editor de texto enriquecido sin API key) -->
    <link href="https://cdn.jsdelivr.net/npm/summernote@0.8.20/dist/summernote-lite.min.css" rel="stylesheet">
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
                    <li class="nav-item"><a class="nav-link" href="../html/pedidos.php">Pedidos</a></li>
                    <li class="nav-item"><a class="nav-link active" href="admin_productos.php"><i class="fa-solid fa-toolbox me-1"></i>Administrar Menú</a></li>
                    <li class="nav-item"><a class="nav-link" href="admin_pedidos.php"><i class="fa-solid fa-clipboard-list me-1"></i>Pedidos</a></li>
                    <li class="nav-item"><a class="nav-link" href="perfil.php"><i class="fa-solid fa-user me-1"></i>Mi Perfil</a></li>
                </ul>
            </div>
        </div>
    </nav>
</header>

<main class="container my-5">
    <div class="d-flex flex-wrap justify-content-between align-items-center mb-4">
        <div>
            <h1 class="h2 fw-bold mb-1"><i class="fa-solid fa-toolbox text-danger me-2"></i>Administración del Menú</h1>
            <p class="text-muted mb-0">Gestiona platillos, precios, descripciones enriquecidas, fotos y fichas PDF.</p>
        </div>
        <div class="d-flex align-items-center gap-2">
            <a href="admin_pedidos.php" class="btn btn-outline-danger fw-bold rounded-pill px-3">
                <i class="fa-solid fa-clipboard-list me-1"></i> Ver Pedidos
            </a>
            <span class="badge bg-warning text-dark fs-6 px-3 py-2">Rol: Administrador</span>
        </div>
    </div>

    <div class="row g-4">
        <!-- FORMULARIO CREATE / UPDATE -->
        <div class="col-12 col-lg-5">
            <div class="card-perfil p-4">
                <h2 class="h5 fw-bold text-danger mb-3">
                    <?= $producto_editar ? 'Editar Platillo #' . $producto_editar['id_producto'] : 'Nuevo Platillo' ?>
                </h2>

                <form action="admin_productos.php" method="POST" enctype="multipart/form-data">
                    <input type="hidden" name="id_producto" value="<?= $producto_editar['id_producto'] ?? 0 ?>">

                    <div class="mb-3">
                        <label for="nombre" class="form-label fw-bold small">Nombre del platillo *</label>
                        <input type="text" class="form-control" id="nombre" name="nombre"
                            value="<?= htmlspecialchars($producto_editar['nombre'] ?? '') ?>" required>
                    </div>

                    <div class="row g-2 mb-3">
                        <div class="col-6">
                            <label for="precio" class="form-label fw-bold small">Precio (MXN) *</label>
                            <input type="number" step="0.01" min="1" class="form-control" id="precio" name="precio"
                                value="<?= htmlspecialchars($producto_editar['precio'] ?? '') ?>" required>
                        </div>
                        <div class="col-6">
                            <label for="categoria" class="form-label fw-bold small">Categoría</label>
                            <select class="form-select" id="categoria" name="categoria">
                                <?php $catActual = strtolower($producto_editar['categoria'] ?? 'taco'); ?>
                                <option value="taco" <?= (!str_contains($catActual, 'combo') && !str_contains($catActual, 'bebida')) ? 'selected' : '' ?>>Taco</option>
                                <option value="combo" <?= str_contains($catActual, 'combo') ? 'selected' : '' ?>>Combo</option>
                                <option value="bebida" <?= str_contains($catActual, 'bebida') ? 'selected' : '' ?>>Bebida</option>
                            </select>
                        </div>
                    </div>

                    <div class="mb-3">
                        <label for="summernote" class="form-label fw-bold small">Descripción enriquecida *</label>
                        <textarea id="summernote" name="descripcion"><?= $producto_editar['descripcion'] ?? '' ?></textarea>
                    </div>

                    <div class="mb-3">
                        <label for="imagen" class="form-label fw-bold small">Imagen del platillo (JPG/PNG/WEBP, máx 3MB)</label>
                        <input type="file" class="form-control" id="imagen" name="imagen" accept="image/jpeg,image/png,image/webp">
                        <?php if (!empty($producto_editar['imagen'])): ?>
                            <small class="text-muted">Actual: <?= htmlspecialchars($producto_editar['imagen']) ?></small>
                        <?php endif; ?>
                    </div>

                    <div class="mb-3">
                        <label for="archivo_pdf" class="form-label fw-bold small">Ficha técnica / Menú PDF (opcional, máx 5MB)</label>
                        <input type="file" class="form-control" id="archivo_pdf" name="archivo_pdf" accept="application/pdf">
                        <?php if (!empty($producto_editar['archivo_pdf'])): ?>
                            <small class="text-muted">Actual: <?= htmlspecialchars($producto_editar['archivo_pdf']) ?></small>
                        <?php endif; ?>
                    </div>

                    <div class="form-check form-switch mb-4">
                        <input class="form-check-input" type="checkbox" id="disponible" name="disponible"
                            <?= (!isset($producto_editar) || $producto_editar['disponible']) ? 'checked' : '' ?>>
                        <label class="form-check-label fw-bold small" for="disponible">Disponible en el menú</label>
                    </div>

                    <div class="d-flex gap-2">
                        <button type="submit" name="btn_guardar" class="btn btn-crunch flex-grow-1 fw-bold">
                            <i class="fa-solid fa-floppy-disk me-1"></i>
                            <?= $producto_editar ? 'Guardar Cambios' : 'Agregar Platillo' ?>
                        </button>
                        <?php if ($producto_editar): ?>
                            <a href="admin_productos.php" class="btn btn-outline-secondary fw-bold">Cancelar</a>
                        <?php endif; ?>
                    </div>
                </form>
            </div>
        </div>

        <!-- TABLA READ / DELETE -->
        <div class="col-12 col-lg-7">
            <div class="card-perfil p-4">
                <h2 class="h5 fw-bold text-danger mb-3">Platillos Registrados (<?= count($productos) ?>)</h2>
                <div class="table-responsive">
                    <table class="table align-middle">
                        <thead>
                            <tr>
                                <th>Platillo</th>
                                <th>Precio</th>
                                <th>PDF</th>
                                <th>Estado</th>
                                <th class="text-end">Acciones</th>
                            </tr>
                        </thead>
                        <tbody>
                        <?php foreach ($productos as $p): ?>
                            <tr>
                                <td>
                                    <div class="d-flex align-items-center gap-2">
                                        <?php if (!empty($p['imagen'])): ?>
                                            <img src="../<?= htmlspecialchars($p['imagen']) ?>" alt="<?= htmlspecialchars($p['nombre']) ?>"
                                                style="width:45px; height:45px; object-fit:cover; border-radius:8px;">
                                        <?php endif; ?>
                                        <div>
                                            <strong><?= htmlspecialchars($p['nombre']) ?></strong>
                                            <div class="small text-muted"><?= strip_tags($p['descripcion']) ?></div>
                                        </div>
                                    </div>
                                </td>
                                <td class="fw-bold text-danger">$<?= number_format((float)$p['precio'], 2) ?></td>
                                <td>
                                    <?php if (!empty($p['archivo_pdf'])): ?>
                                        <a href="../<?= htmlspecialchars($p['archivo_pdf']) ?>" target="_blank" class="btn btn-sm btn-outline-danger">
                                            <i class="fa-solid fa-file-pdf"></i>
                                        </a>
                                    <?php else: ?>
                                        <span class="text-muted small">—</span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <span class="badge <?= $p['disponible'] ? 'bg-success' : 'bg-secondary' ?>">
                                        <?= $p['disponible'] ? 'Activo' : 'Oculto' ?>
                                    </span>
                                </td>
                                <td class="text-end">
                                    <a href="admin_productos.php?editar=<?= $p['id_producto'] ?>" class="btn btn-sm btn-outline-warning" title="Editar">
                                        <i class="fa-solid fa-pen"></i>
                                    </a>
                                    <form action="admin_productos.php" method="POST" class="d-inline form-eliminar">
                                        <input type="hidden" name="id_eliminar" value="<?= $p['id_producto'] ?>">
                                        <input type="hidden" name="btn_eliminar" value="1">
                                        <button type="submit" class="btn btn-sm btn-outline-danger" title="Eliminar">
                                            <i class="fa-solid fa-trash"></i>
                                        </button>
                                    </form>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</main>

<footer>
    <div class="container text-center">
        <p class="mb-0"><strong>Tacos Andablo</strong> &copy; <?= date('Y') ?> · Panel Administrativo</p>
    </div>
</footer>

<script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/js/bootstrap.bundle.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/summernote@0.8.20/dist/summernote-lite.min.js"></script>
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