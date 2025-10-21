<?php
session_start();
require_once 'conexion.php';

if (isset($_SESSION['carrito'])) {
    // Devolver productos al stock
    foreach ($_SESSION['carrito'] as $id => $item) {
        $stmt = $conexion->prepare("UPDATE productos SET stock = stock + ? WHERE id = ?");
        $stmt->bind_param("ii", $item['cantidad'], $id);
        $stmt->execute();
        $stmt->close();
    }
    
    unset($_SESSION['carrito']);
    unset($_SESSION['tiempo_carrito']);
}

header('Location: index.php');
exit;
?>