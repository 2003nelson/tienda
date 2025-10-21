<?php
session_start();
require_once 'conexion.php';

header('Content-Type: application/json');

if (!isset($_POST['producto_id'])) {
    echo json_encode(['status' => 'error', 'message' => 'ID de producto no recibido']);
    exit;
}

$producto_id = intval($_POST['producto_id']);

// Obtener información del producto
$stmt = $conexion->prepare("SELECT nombre, precio, stock FROM productos WHERE id = ?");
$stmt->bind_param("i", $producto_id);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows === 0) {
    echo json_encode(['status' => 'error', 'message' => 'Producto no encontrado']);
    exit;
}

$producto = $result->fetch_assoc();

// Verificar stock
if ($producto['stock'] <= 0) {
    echo json_encode(['status' => 'error', 'message' => 'Producto agotado']);
    exit;
}

// Inicializar carrito si no existe
if (!isset($_SESSION['carrito'])) {
    $_SESSION['carrito'] = [];
}

// Inicializar temporizador
if (!isset($_SESSION['tiempo_carrito'])) {
    $_SESSION['tiempo_carrito'] = time() + 600; // 10 minutos
}

// Agregar producto al carrito
if (isset($_SESSION['carrito'][$producto_id])) {
    $_SESSION['carrito'][$producto_id]['cantidad'] += 1;
} else {
    $_SESSION['carrito'][$producto_id] = [
        'nombre' => $producto['nombre'],
        'precio' => $producto['precio'],
        'cantidad' => 1
    ];
}

// Actualizar stock en la base de datos
$stmt = $conexion->prepare("UPDATE productos SET stock = stock - 1 WHERE id = ? AND stock > 0");
$stmt->bind_param("i", $producto_id);
$stmt->execute();

if ($stmt->affected_rows === 0) {
    // Revertir cambios si no se pudo actualizar el stock
    $_SESSION['carrito'][$producto_id]['cantidad'] -= 1;
    if ($_SESSION['carrito'][$producto_id]['cantidad'] <= 0) {
        unset($_SESSION['carrito'][$producto_id]);
    }
    echo json_encode(['status' => 'error', 'message' => 'No hay suficiente stock']);
    exit;
}

// Actualizar tiempo del carrito
$_SESSION['tiempo_carrito'] = time() + 600;

echo json_encode([
    'status' => 'success',
    'count' => array_sum(array_column($_SESSION['carrito'], 'cantidad'))
]);

$stmt->close();
$conexion->close();
?>