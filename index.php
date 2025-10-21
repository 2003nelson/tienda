<?php
session_start();
require_once 'conexion.php';

$sql = "SELECT * FROM productos WHERE stock > 0";
$resultado = $conexion->query($sql);
$productos = $resultado->fetch_all(MYSQLI_ASSOC);
$conexion->close();
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>The Sense of Youth</title>
    <link rel="stylesheet" href="estilos.css">
    <link rel="icon" href="productos/logo.png">
    <link href="https://fonts.googleapis.com/css2?family=Fredericka+the+Great&display=swap" rel="stylesheet">
    <style>
        .producto {
            transition: all 0.3s ease;
        }
        .producto:hover {
            transform: translateY(-5px);
            box-shadow: 0 10px 20px rgba(0,0,0,0.1);
        }
        .btn-agregar:disabled {
            opacity: 0.6;
            cursor: not-allowed;
        }
    </style>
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
                        <span id="contador"><?= isset($_SESSION['carrito']) ? array_sum(array_column($_SESSION['carrito'], 'cantidad')) : 0 ?></span>
                    </a>
                </li>
            </ul>
        </nav>
    </header>

    <main>
        <h2>Nuestra Colección</h2>
        <div class="contenedor-productos">
            <?php foreach ($productos as $producto): ?>
            <div class="producto" data-id="<?= $producto['id'] ?>">
                <img src="productos/<?= $producto['imagen'] ?>" alt="<?= $producto['nombre'] ?>">
                <h3><?= $producto['nombre'] ?></h3>
                <p><?= $producto['descripcion'] ?></p>
                <p class="precio">$<?= number_format($producto['precio'], 2) ?></p>
                <p class="stock">Disponibles: <?= $producto['stock'] ?></p>
                <button class="btn-agregar" <?= $producto['stock'] <= 0 ? 'disabled' : '' ?>>
                    <?= $producto['stock'] <= 0 ? 'Agotado' : 'Agregar al carrito' ?>
                </button>
            </div>
            <?php endforeach; ?>
        </div>
    </main>

    <div id="temporizador">
        <?php if (isset($_SESSION['tiempo_carrito'])): ?>
            ⏳ Tiempo restante: <span id="tiempo-restante"></span>
        <?php endif; ?>
    </div>

    <footer>
        <p>&copy; <?= date('Y') ?> The Sense of Youth. Todos los derechos reservados.</p>
    </footer>

    <script>
    // Temporizador del carrito
    let countdown = <?= isset($_SESSION['tiempo_carrito']) ? ($_SESSION['tiempo_carrito'] - time()) : 0 ?>;
    
    function actualizarTemporizador() {
        if (countdown <= 0) {
            document.getElementById('temporizador').innerHTML = '';
            return;
        }
        
        const minutos = Math.floor(countdown / 60);
        const segundos = countdown % 60;
        document.getElementById('tiempo-restante').textContent = 
            `${minutos}:${segundos.toString().padStart(2, '0')}`;
    }

    if (countdown > 0) {
        actualizarTemporizador();
        setInterval(() => {
            countdown--;
            actualizarTemporizador();
            if (countdown <= 0) {
                window.location.reload();
            }
        }, 1000);
    }

    // Manejo del carrito
    document.querySelectorAll('.btn-agregar').forEach(btn => {
        btn.addEventListener('click', async function() {
            if (this.disabled) return;
            
            const producto = this.closest('.producto');
            const productoId = producto.dataset.id;
            
            this.disabled = true;
            this.textContent = 'Procesando...';
            
            try {
                const response = await fetch('actualizar_stock.php', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/x-www-form-urlencoded',
                    },
                    body: `producto_id=${productoId}`
                });
                
                const data = await response.json();
                
                if (data.status === 'success') {
                    document.getElementById('contador').textContent = data.count;
                    
                    // Animación
                    const carrito = document.querySelector('.carrito-animado');
                    carrito.classList.add('agregado');
                    setTimeout(() => carrito.classList.remove('agregado'), 500);
                    
                    // Actualizar stock visual
                    const stockElement = producto.querySelector('.stock');
                    const currentStock = parseInt(stockElement.textContent.split(': ')[1]);
                    stockElement.textContent = `Disponibles: ${currentStock - 1}`;
                    
                    if (currentStock - 1 <= 0) {
                        this.textContent = 'Agotado';
                    } else {
                        this.textContent = 'Agregado ✓';
                        setTimeout(() => {
                            this.textContent = 'Agregar al carrito';
                            this.disabled = false;
                        }, 2000);
                    }
                    
                    // Reiniciar temporizador
                    if (countdown <= 0) {
                        countdown = 600;
                        actualizarTemporizador();
                    }
                } else {
                    throw new Error(data.message || 'Error al agregar producto');
                }
            } catch (error) {
                console.error('Error:', error);
                alert(error.message);
                this.textContent = 'Agregar al carrito';
                this.disabled = false;
            }
        });
    });
    </script>
</body>
</html>