<?php
session_start();
require_once 'conexion.php';

// Configurar cabeceras para respuesta JSON
header('Content-Type: application/json');

// =============================================
// 1. VALIDACIONES INICIALES
// =============================================

// Verificar método de solicitud
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['status' => 'error', 'message' => 'Método no permitido. Se requiere POST']);
    exit;
}

// Verificar si hay datos JSON
$jsonInput = file_get_contents('php://input');
if (empty($jsonInput)) {
    http_response_code(400);
    echo json_encode(['status' => 'error', 'message' => 'No se recibieron datos JSON']);
    exit;
}

// Decodificar JSON
$data = json_decode($jsonInput, true);
if (json_last_error() !== JSON_ERROR_NONE) {
    http_response_code(400);
    echo json_encode(['status' => 'error', 'message' => 'JSON inválido: ' . json_last_error_msg()]);
    exit;
}

// Validar campos esenciales de PayPal
$requiredFields = ['orderID', 'payerID', 'paymentSource'];
foreach ($requiredFields as $field) {
    if (empty($data[$field])) {
        http_response_code(400);
        echo json_encode(['status' => 'error', 'message' => "Campo requerido faltante: $field"]);
        exit;
    }
}

// Validar carrito de compras
if (empty($_SESSION['carrito'])) {
    http_response_code(400);
    echo json_encode(['status' => 'error', 'message' => 'Carrito de compras vacío o sesión expirada']);
    exit;
}

// =============================================
// 2. PREPARACIÓN DE DATOS
// =============================================

// Calcular total y preparar items
$total = 0;
$items = [];

foreach ($_SESSION['carrito'] as $id => $item) {
    // Validar item del carrito
    if (!isset($item['precio']) || !isset($item['cantidad']) || !isset($item['nombre'])) {
        http_response_code(400);
        echo json_encode(['status' => 'error', 'message' => 'Estructura del carrito inválida']);
        exit;
    }

    $subtotal = $item['precio'] * $item['cantidad'];
    $total += $subtotal;
    
    $items[] = [
        'producto_id' => $id,
        'nombre' => $item['nombre'],
        'precio' => $item['precio'],
        'cantidad' => $item['cantidad'],
        'subtotal' => $subtotal
    ];
}

// Obtener email de PayPal (con valor por defecto si no existe)
$payerEmail = $data['paymentSource']['paypal']['email_address'] ?? 'no-email@example.com';

// =============================================
// 3. PROCESAMIENTO DE LA TRANSACCIÓN
// =============================================

// Iniciar transacción para integridad de datos
$conexion->begin_transaction();

try {
    // --------------------------------------------------
    // 3.1. REGISTRAR VENTA PRINCIPAL
    // --------------------------------------------------
    $stmtVenta = $conexion->prepare("INSERT INTO ventas 
        (transaction_id, fecha, total, status, payer_id, payment_source) 
        VALUES (?, NOW(), ?, 'completed', ?, ?)");
    
    if (!$stmtVenta) {
        throw new Exception("Error al preparar consulta de venta: " . $conexion->error);
    }
    
    $stmtVenta->bind_param("sdss", 
        $data['orderID'],
        $total,
        $data['payerID'],
        $payerEmail);

    if (!$stmtVenta->execute()) {
        throw new Exception("Error al registrar venta: " . $stmtVenta->error);
    }
    
    $venta_id = $conexion->insert_id;
    $stmtVenta->close();

    // --------------------------------------------------
    // 3.2. REGISTRAR ITEMS DE LA VENTA
    // --------------------------------------------------
    $stmtItems = $conexion->prepare("INSERT INTO venta_items 
        (venta_id, producto_id, nombre, precio, cantidad, subtotal) 
        VALUES (?, ?, ?, ?, ?, ?)");
    
    if (!$stmtItems) {
        throw new Exception("Error al preparar consulta de items: " . $conexion->error);
    }
    
    foreach ($items as $item) {
        $stmtItems->bind_param("iisdid", 
            $venta_id,
            $item['producto_id'],
            $item['nombre'],
            $item['precio'],
            $item['cantidad'],
            $item['subtotal']);
        
        if (!$stmtItems->execute()) {
            throw new Exception("Error al registrar item: " . $stmtItems->error);
        }
    }
    
    $stmtItems->close();

    // --------------------------------------------------
    // 3.3. ACTUALIZAR STOCK DE PRODUCTOS
    // --------------------------------------------------
    $stmtStock = $conexion->prepare("UPDATE productos SET stock = stock - ? WHERE id = ?");
    
    if (!$stmtStock) {
        throw new Exception("Error al preparar consulta de stock: " . $conexion->error);
    }
    
    foreach ($_SESSION['carrito'] as $id => $item) {
        $stmtStock->bind_param("ii", $item['cantidad'], $id);
        
        if (!$stmtStock->execute()) {
            throw new Exception("Error al actualizar stock: " . $stmtStock->error);
        }
        
        // Verificar que no haya stock negativo
        $result = $conexion->query("SELECT stock FROM productos WHERE id = $id");
        if ($result && $row = $result->fetch_assoc()) {
            if ($row['stock'] < 0) {
                throw new Exception("Stock insuficiente para el producto ID: $id");
            }
        }
        $result->free();
    }
    
    $stmtStock->close();

    // --------------------------------------------------
    // 3.4. CONFIRMAR TRANSACCIÓN
    // --------------------------------------------------
    $conexion->commit();

    // Limpiar carrito solo si todo fue exitoso
    unset($_SESSION['carrito']);
    unset($_SESSION['tiempo_carrito']);

    // Registrar éxito en log
    error_log("Venta #$venta_id procesada correctamente. Transaction ID: " . $data['orderID']);
    
    // Respuesta exitosa
    echo json_encode([
        'status' => 'success',
        'venta_id' => $venta_id,
        'transaction_id' => $data['orderID'],
        'total' => $total,
        'fecha' => date('Y-m-d H:i:s')
    ]);

} catch (Exception $e) {
    // Revertir transacción en caso de error
    $conexion->rollback();
    
    http_response_code(500);
    echo json_encode([
        'status' => 'error',
        'message' => 'Error al procesar el pago',
        'error_details' => $e->getMessage()
    ]);
    
    // Registrar error en log
    error_log("Error en procesar_pago: " . $e->getMessage() . "\nDatos: " . print_r($data, true));
}

// Cerrar conexión
$conexion->close();
?>