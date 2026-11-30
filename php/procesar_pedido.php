<?php
// Configurar cabecera para respuesta JSON
header('Content-Type: application/json; charset=utf-8');

// Iniciar sesión para acceder al id_usuario si no está activa
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Conexión a la base de datos
require_once 'connect.php';

// 1. Candado de seguridad: El usuario debe estar logueado para pedir
if (!isset($_SESSION['id_usuario'])) {
    echo json_encode([
        'status' => 'error_auth',
        'mensaje' => 'Debes iniciar sesión con tu cuenta para confirmar tu pedido.'
    ]);
    exit();
}

$id_usuario = (int)$_SESSION['id_usuario'];

// 2. Leemos los datos que envió el formulario por POST
$id_producto      = (int)($_POST['id_producto'] ?? 0);
$cantidad         = (int)($_POST['cantidad'] ?? 1);
$tipo_de_servicio = trim($_POST['tipo_entrega'] ?? 'recoger');
$notas            = trim($_POST['notas'] ?? 'Sin notas especiales');

// Validación de cantidad y producto
if ($id_producto <= 0 || $cantidad <= 0) {
    echo json_encode([
        'status' => 'error',
        'mensaje' => 'Por favor selecciona un platillo y una cantidad válida.'
    ]);
    exit();
}

// 3. Consultamos el precio real en la base de datos (seguridad contra manipulación de precios)
$stmt_prod = $conn->prepare("SELECT nombre, precio FROM productos WHERE id_producto = ? AND disponible = 1");
$stmt_prod->bind_param("i", $id_producto);
$stmt_prod->execute();
$res_prod = $stmt_prod->get_result();

if ($res_prod->num_rows === 0) {
    echo json_encode([
        'status' => 'error',
        'mensaje' => 'El platillo seleccionado no está disponible en este momento.'
    ]);
    exit();
}

$producto        = $res_prod->fetch_assoc();
$precio_unitario = (float)$producto['precio'];
$total           = $precio_unitario * $cantidad;
$stmt_prod->close();

// 4. INSERT en la tabla VENTA (Cabecera del pedido)
$stmt_venta = $conn->prepare("INSERT INTO venta (id_usuario, total, tipo_de_servicio, notas, estado, fecha_venta) VALUES (?, ?, ?, ?, 'pendiente', NOW())");
$stmt_venta->bind_param("idss", $id_usuario, $total, $tipo_de_servicio, $notas);

if ($stmt_venta->execute()) {
    // Obtenemos el folio generado automáticamente por MySQL
    $id_venta = $conn->insert_id;
    $stmt_venta->close();

    // 5. INSERT en la tabla DETALLE_VENTA (Los platillos de la orden)
    $stmt_detalle = $conn->prepare("INSERT INTO detalle_venta (id_venta, id_producto, cantidad, precio_unitario, subtotal) VALUES (?, ?, ?, ?, ?)");
    $stmt_detalle->bind_param("iiidd", $id_venta, $id_producto, $cantidad, $precio_unitario, $total);
    $stmt_detalle->execute();
    $stmt_detalle->close();

    // 6. Respuesta exitosa en JSON para el frontend
    echo json_encode([
        'status'   => 'success',
        'folio'    => $id_venta,
        'platillo' => $producto['nombre'],
        'cantidad' => $cantidad,
        'total'    => number_format($total, 2),
        'servicio' => $tipo_de_servicio === 'domicilio' ? 'Servicio a domicilio' : 'Pasar a recoger'
    ]);
} else {
    echo json_encode([
        'status' => 'error',
        'mensaje' => 'Error al guardar la venta: ' . $conn->error
    ]);
}
?>
