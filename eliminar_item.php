<?php
session_start();
require_once 'conexion.php';

if(!isset($_GET['id'])) {
    header('Location: carrito.php');
    exit;
}

$producto_id = intval($_GET['id']);

if(isset($_SESSION['carrito'][$producto_id])) {
    // Devolver stock
    $cantidad = $_SESSION['carrito'][$producto_id]['cantidad'];
    $stmt = $conexion->prepare("UPDATE productos SET stock = stock + ? WHERE id = ?");
    $stmt->bind_param("ii", $cantidad, $producto_id);
    $stmt->execute();
    $stmt->close();
    
    // Eliminar del carrito
    unset($_SESSION['carrito'][$producto_id]);
    
    // Si el carrito queda vacío
    if(empty($_SESSION['carrito'])) {
        unset($_SESSION['tiempo_carrito']);
    }
}

header('Location: carrito.php');
?>