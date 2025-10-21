<?php
$host = 'localhost';
$usuario = 'root';
$contrasena = '';
$base_datos = 'tienda';

$conexion = new mysqli($host, $usuario, $contrasena);

if ($conexion->connect_error) {
    die("Error de conexión: " . $conexion->connect_error);
}

// Crear base de datos si no existe
$conexion->query("CREATE DATABASE IF NOT EXISTS $base_datos");
$conexion->select_db($base_datos);

// Crear tabla productos
$sql = "CREATE TABLE IF NOT EXISTS productos (
    id INT AUTO_INCREMENT PRIMARY KEY,
    nombre VARCHAR(100) NOT NULL,
    descripcion VARCHAR(255) NOT NULL,
    precio DECIMAL(10,2) NOT NULL,
    imagen VARCHAR(100) NOT NULL,
    stock INT NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4";

$conexion->query($sql);

// Insertar datos iniciales
$result = $conexion->query("SELECT COUNT(*) as total FROM productos");
$row = $result->fetch_assoc();
if ($row['total'] == 0) {
    $sql = "INSERT INTO productos (nombre, descripcion, precio, imagen, stock) VALUES
        ('Camisa blanca', 'Camisa de algodón para hombre', 199.99, 'camisablanca.png', 13),
        ('Camisa negra', 'Camisa de alta calidad juvenil', 299.99, 'camisanegra.png', 10),
        ('Camisa negra premium', 'Versión premium de camisa juvenil', 499.99, 'camisanegra.png', 7),
        ('Camisa negra deluxe', 'Edición deluxe de camisa juvenil', 499.99, 'camisanegra.png', 6)";
    $conexion->query($sql);
}

$conexion->set_charset("utf8");
?>