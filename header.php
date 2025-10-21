<?php
session_start();
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>The Sense of Youth</title>
    <link rel="stylesheet" href="estilos.css">
    <link rel="icon" href="productos/logo.png">
    <link href="https://fonts.googleapis.com/css2?family=Fredericka+the+Great&display=swap" rel="stylesheet">
</head>
<body>
<header>
    <div class="logo">The Sense of Youth</div>
    <nav>
        <ul>
            <li><a href="index.php">Inicio</a></li>
            <li><a href="#">Cuenta</a></li>
            <li>
                <a href="carrito.php" id="carrito-icono">
                    <img src="iconos/carrito.png" class="carrito-animado" alt="Carrito">
                    <span id="contador">
                        <?= isset($_SESSION['carrito']) ? array_sum(array_column($_SESSION['carrito'], 'cantidad')) : 0 ?>
                    </span>
                </a>
            </li>
        </ul>
    </nav>
</header>