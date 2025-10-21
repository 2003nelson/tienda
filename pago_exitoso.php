<?php
session_start();
require_once 'conexion.php';

if(!isset($_GET['transaction_id'])) {
    header('Location: index.php');
    exit;
}

// Obtener detalles de la venta
$stmt = $conexion->prepare("SELECT * FROM ventas WHERE transaction_id = ?");
$stmt->bind_param("s", $_GET['transaction_id']);
$stmt->execute();
$venta = $stmt->get_result()->fetch_assoc();
$stmt->close();
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Compra Exitosa - The Sense of Youth</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        .receipt {
            max-width: 600px;
            margin: 2rem auto;
            padding: 2rem;
            background: #fff;
            box-shadow: 0 0 20px rgba(0,0,0,0.1);
            border-radius: 10px;
        }
        .receipt-header {
            text-align: center;
            margin-bottom: 2rem;
        }
        .receipt-title {
            color: #2ecc71;
            font-size: 2rem;
        }
        .receipt-details {
            margin: 1.5rem 0;
        }
        .receipt-items {
            margin: 1.5rem 0;
        }
        .receipt-item {
            display: flex;
            justify-content: space-between;
            margin-bottom: 0.5rem;
        }
        .receipt-total {
            font-size: 1.2rem;
            font-weight: bold;
            border-top: 2px solid #eee;
            padding-top: 1rem;
            margin-top: 1rem;
        }
    </style>
</head>
<body>
    <?php include 'header.php'; ?>
    
    <div class="receipt">
        <div class="receipt-header">
            <i class="fas fa-check-circle" style="color:#2ecc71;font-size:4rem;"></i>
            <h1 class="receipt-title">¡Pago Completado!</h1>
            <p>Gracias por tu compra en The Sense of Youth</p>
        </div>
        
        <div class="receipt-details">
            <h2>Detalles de la Transacción</h2>
            <p><strong>ID de Transacción:</strong> <?= $venta['transaction_id'] ?></p>
            <p><strong>Fecha:</strong> <?= date('d/m/Y H:i', strtotime($venta['fecha'])) ?></p>
        </div>
        
        <div class="receipt-items">
            <h2>Productos</h2>
            <?php 
            $productos = json_decode($venta['productos'], true);
            foreach($productos as $item): ?>
            <div class="receipt-item">
                <span><?= $item['cantidad'] ?> x <?= $item['nombre'] ?></span>
                <span>$<?= number_format($item['precio'] * $item['cantidad'], 2) ?></span>
            </div>
            <?php endforeach; ?>
        </div>
        
        <div class="receipt-total">
            <span>Total:</span>
            <span>$<?= number_format($venta['total'], 2) ?></span>
        </div>
    </div>
</body>
</html>