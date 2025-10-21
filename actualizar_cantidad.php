<?php
session_start();
require_once 'conexion.php';

header('Content-Type: application/json');

if (!isset($_POST['producto_id']) || !isset($_POST['change'])) {
    echo json_encode(['status' => 'error', 'message' => 'Datos incompletos']);
    exit;
}

$producto_id = intval($_POST['producto_id']);
$change = intval($_POST['change']);

// Verificar que el producto exista en el carrito
if (!isset($_SESSION['carrito'][$producto_id])) {
    echo json_encode(['status' => 'error', 'message' => 'Producto no encontrado en carrito']);
    exit;
}

// Obtener stock actual
$stmt = $conexion->prepare("SELECT stock FROM productos WHERE id = ?");
$stmt->bind_param("i", $producto_id);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows === 0) {
    echo json_encode(['status' => 'error', 'message' => 'Producto no encontrado']);
    exit;
}

$producto = $result->fetch_assoc();
$stock_disponible = $producto['stock'];

// Calcular nueva cantidad
$nueva_cantidad = $_SESSION['carrito'][$producto_id]['cantidad'] + $change;

// Validaciones
if ($nueva_cantidad <= 0) {
    echo json_encode(['status' => 'error', 'message' => 'La cantidad no puede ser menor a 1']);
    exit;
}

if ($change > 0 && $stock_disponible < $change) {
    echo json_encode(['status' => 'error', 'message' => 'No hay suficiente stock disponible']);
    exit;
}

// Actualizar cantidad en el carrito
$_SESSION['carrito'][$producto_id]['cantidad'] = $nueva_cantidad;

// Actualizar stock en la base de datos
$stmt = $conexion->prepare("UPDATE productos SET stock = stock - ? WHERE id = ?");
$stmt->bind_param("ii", $change, $producto_id);
$stmt->execute();

// Actualizar tiempo del carrito
$_SESSION['tiempo_carrito'] = time() + 600;

echo json_encode([
    'status' => 'success',
    'message' => 'Cantidad actualizada'
]);

$stmt->close();
$conexion->close();
?>