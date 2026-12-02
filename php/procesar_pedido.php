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
        'status'  => 'error_auth',
        'mensaje' => 'Debes iniciar sesión con tu cuenta para confirmar tu pedido.'
    ]);
    exit();
}

$id_usuario       = (int)$_SESSION['id_usuario'];
$tipo_de_servicio = trim($_POST['tipo_entrega'] ?? 'recoger');
$notas            = trim($_POST['notas'] ?? 'Sin notas especiales');

// 2. Leer el array de productos enviado: productos[id_producto] => cantidad
$productos_post = $_POST['productos'] ?? [];

// Filtrar solo los que tienen cantidad > 0
$items_validos = [];
foreach ($productos_post as $id_prod => $cant) {
    $id_prod = (int)$id_prod;
    $cant    = (int)$cant;
    if ($id_prod > 0 && $cant > 0) {
        if ($cant > 20) {
            echo json_encode([
                'status'  => 'error',
                'mensaje' => 'El máximo permitido por platillo es de 20 unidades.'
            ]);
            exit();
        }
        $items_validos[$id_prod] = $cant;
    }
}

// 3. Validar que haya al menos un platillo seleccionado
if (empty($items_validos)) {
    echo json_encode([
        'status'  => 'error',
        'mensaje' => 'Debes seleccionar al menos un taco o platillo antes de confirmar.'
    ]);
    exit();
}

try {
    // 4. Consultar los precios REALES de la BD
    $ids          = array_keys($items_validos);
    $placeholders = implode(',', array_fill(0, count($ids), '?'));
    $tipos        = str_repeat('i', count($ids));

    $stmt_prod = $conn->prepare("SELECT id_producto, nombre, precio FROM productos WHERE id_producto IN ($placeholders) AND disponible = 1");
    $stmt_prod->bind_param($tipos, ...$ids);
    $stmt_prod->execute();
    $res_prod = $stmt_prod->get_result();

    $catalogo = [];
    while ($row = $res_prod->fetch_assoc()) {
        $catalogo[(int)$row['id_producto']] = [
            'nombre' => $row['nombre'],
            'precio' => (float)$row['precio']
        ];
    }
    $stmt_prod->close();

    foreach (array_keys($items_validos) as $id_check) {
        if (!isset($catalogo[$id_check])) {
            echo json_encode([
                'status'  => 'error',
                'mensaje' => 'Uno o más platillos no están disponibles en este momento.'
            ]);
            exit();
        }
    }

    // 5. Calcular el total general con precios de la BD
    $total_general = 0.0;
    $desglose      = [];

    foreach ($items_validos as $id_prod => $cant) {
        $precio_u        = $catalogo[$id_prod]['precio'];
        $subtotal_item   = $precio_u * $cant;
        $total_general  += $subtotal_item;

        $desglose[] = [
            'id_producto'     => $id_prod,
            'nombre'          => $catalogo[$id_prod]['nombre'],
            'cantidad'        => $cant,
            'precio_unitario' => $precio_u,
            'subtotal'        => $subtotal_item
        ];
    }

    // 6. INSERT en VENTA
    $stmt_venta = $conn->prepare(
        "INSERT INTO venta (id_usuario, total, tipo_de_servicio, notas, estado, fecha_venta) VALUES (?, ?, ?, ?, 'pendiente', NOW())"
    );
    $stmt_venta->bind_param("idss", $id_usuario, $total_general, $tipo_de_servicio, $notas);
    $stmt_venta->execute();
    $id_venta = $conn->insert_id;
    $stmt_venta->close();

    // 7. INSERT en DETALLE_VENTA
    $stmt_det = $conn->prepare(
        "INSERT INTO detalle_venta (id_venta, id_producto, cantidad, precio_unitario, subtotal) VALUES (?, ?, ?, ?, ?)"
    );

    foreach ($desglose as $item) {
        $stmt_det->bind_param(
            "iiidd",
            $id_venta,
            $item['id_producto'],
            $item['cantidad'],
            $item['precio_unitario'],
            $item['subtotal']
        );
        $stmt_det->execute();
    }
    $stmt_det->close();

    echo json_encode([
        'status'   => 'success',
        'folio'    => $id_venta,
        'total'    => number_format($total_general, 2),
        'servicio' => $tipo_de_servicio === 'domicilio' ? 'Servicio a domicilio' : 'Pasar a recoger',
        'items'    => $desglose
    ]);
} catch (mysqli_sql_exception $e) {
    echo json_encode([
        'status'  => 'error',
        'mensaje' => 'Error al procesar el pedido en la base de datos.'
    ]);
}
?>
