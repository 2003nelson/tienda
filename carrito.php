<?php
session_start();
require_once 'conexion.php';

// Verificar expiración del carrito
if (isset($_SESSION['tiempo_carrito']) && time() > $_SESSION['tiempo_carrito']) {
    // Devolver productos al stock
    if (isset($_SESSION['carrito'])) {
        foreach ($_SESSION['carrito'] as $id => $item) {
            $stmt = $conexion->prepare("UPDATE productos SET stock = stock + ? WHERE id = ?");
            $stmt->bind_param("ii", $item['cantidad'], $id);
            $stmt->execute();
            $stmt->close();
        }
    }
    unset($_SESSION['carrito']);
    unset($_SESSION['tiempo_carrito']);
    $mensaje = "Tu carrito ha expirado y ha sido vaciado.";
} elseif (empty($_SESSION['carrito'])) {
    $mensaje = "Tu carrito está vacío.";
}

// Calcular total
$total = 0;
if (isset($_SESSION['carrito'])) {
    foreach ($_SESSION['carrito'] as $item) {
        $total += $item['precio'] * $item['cantidad'];
    }
}

// Procesar éxito de pago (si viene de retorno de PayPal)
if (isset($_GET['payment_status']) && $_GET['payment_status'] === 'completed') {
    // Registrar la transacción en la base de datos
    registrarTransaccion($_SESSION['carrito'], $total, $_GET['payment_id']);
    
    // Vaciar el carrito
    unset($_SESSION['carrito']);
    unset($_SESSION['tiempo_carrito']);
    
    // Redirigir a página de éxito
    header("Location: pago_exitoso.php?transaction_id=".$_GET['payment_id']);
    exit();
}

function registrarTransaccion($carrito, $total, $transactionId) {
    global $conexion;
    
    // 1. Insertar la orden principal
    $stmt = $conexion->prepare("INSERT INTO ordenes (transaction_id, total, fecha, estado) VALUES (?, ?, NOW(), 'completado')");
    $stmt->bind_param("sd", $transactionId, $total);
    $stmt->execute();
    $orden_id = $conexion->insert_id;
    $stmt->close();
    
    // 2. Insertar los items de la orden
    foreach ($carrito as $id => $item) {
        $stmt = $conexion->prepare("INSERT INTO orden_items (orden_id, producto_id, cantidad, precio_unitario) VALUES (?, ?, ?, ?)");
        $stmt->bind_param("iiid", $orden_id, $id, $item['cantidad'], $item['precio']);
        $stmt->execute();
        $stmt->close();
        
        // Actualizar stock
        $stmt = $conexion->prepare("UPDATE productos SET stock = stock - ? WHERE id = ?");
        $stmt->bind_param("ii", $item['cantidad'], $id);
        $stmt->execute();
        $stmt->close();
    }
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Carrito de Compras - The Sense of Youth</title>
    <link rel="stylesheet" href="estilos.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <link rel="icon" href="productos/logo.png">
    <style>
        /* Estilos previos se mantienen igual */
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

    <div class="checkout-container">
        <?php if (isset($mensaje)): ?>
            <div class="empty-cart">
                <p class="empty-cart-message"><?= $mensaje ?></p>
                <a href="index.php" class="btn btn-continue">Volver a la tienda</a>
            </div>
        <?php else: ?>
            <div class="cart-summary">
                <div class="cart-header">
                    <h1 class="cart-title">Tu Carrito</h1>
                    <span id="contador"><?= array_sum(array_column($_SESSION['carrito'], 'cantidad')) ?> artículos</span>
                </div>
                
                <table class="cart-items">
                    <thead>
                        <tr>
                            <th>Producto</th>
                            <th>Precio</th>
                            <th>Cantidad</th>
                            <th>Subtotal</th>
                            <th></th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($_SESSION['carrito'] as $id => $item): 
                            $subtotal = $item['precio'] * $item['cantidad'];
                        ?>
                            <tr>
                                <td>
                                    <div class="product-info">
                                        <img src="productos/<?= $item['imagen'] ?? 'default.png' ?>" alt="<?= $item['nombre'] ?>" class="product-img">
                                        <div>
                                            <div class="product-name"><?= htmlspecialchars($item['nombre']) ?></div>
                                            <div class="product-desc"><?= htmlspecialchars($item['descripcion'] ?? '') ?></div>
                                        </div>
                                    </div>
                                </td>
                                <td class="price">$<?= number_format($item['precio'], 2) ?></td>
                                <td>
                                    <div class="quantity-control">
                                        <button class="quantity-btn" onclick="updateQuantity(<?= $id ?>, -1)">-</button>
                                        <span class="quantity-input"><?= $item['cantidad'] ?></span>
                                        <button class="quantity-btn" onclick="updateQuantity(<?= $id ?>, 1)">+</button>
                                    </div>
                                </td>
                                <td class="subtotal">$<?= number_format($subtotal, 2) ?></td>
                                <td>
                                    <button class="remove-btn" onclick="removeItem(<?= $id ?>)">
                                        <i class="fas fa-trash-alt"></i> Eliminar
                                    </button>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
                
                <div class="summary-total">
                    <span>Total:</span>
                    <span class="total-amount">$<?= number_format($total, 2) ?></span>
                </div>
                
                <div class="action-buttons">
                    <a href="index.php" class="btn btn-continue"><i class="fas fa-arrow-left"></i> Seguir comprando</a>
                    <a href="vaciar_carrito.php" class="btn btn-clear"><i class="fas fa-trash"></i> Vaciar carrito</a>
                </div>
            </div>
            
            <div class="payment-section">
                <h2 class="payment-title"><i class="fab fa-cc-paypal"></i> Pago con PayPal</h2>
                <p>Complete su compra de forma segura con PayPal</p>
                
                <div id="paypal-button-container" style="min-height: 200px;"></div>
                
                <p class="secure-payment">
                    <i class="fas fa-lock"></i> Pago seguro procesado por PayPal
                </p>
            </div>
            
        <?php endif; ?>
    </div>

    <!-- SDK PayPal -->
    <script src="https://www.paypal.com/sdk/js?client-id=AeVFjv1zKPg8igNpCjAR3P-GStxcFvt3Y_qt7OUog7oZxeim-XNjjw-lwC1DOq3GqFlu2BIDIGIIy8ur&currency=USD"></script>
    
    <script>
    // Función para actualizar cantidad
    function updateQuantity(productId, change) {
        fetch('actualizar_cantidad.php', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/x-www-form-urlencoded',
            },
            body: `producto_id=${productId}&change=${change}`
        })
        .then(response => response.json())
        .then(data => {
            if (data.status === 'success') {
                window.location.reload();
            } else {
                alert(data.message || 'Error al actualizar cantidad');
            }
        })
        .catch(error => {
            console.error('Error:', error);
            alert('Ocurrió un error al actualizar la cantidad');
        });
    }

    // Función para eliminar producto
    function removeItem(productId) {
        if (confirm('¿Estás seguro de que quieres eliminar este producto de tu carrito?')) {
            fetch('eliminar_item.php?id=' + productId)
            .then(response => {
                if (response.ok) {
                    window.location.reload();
                } else {
                    alert('Error al eliminar el producto');
                }
            })
            .catch(error => {
                console.error('Error:', error);
                alert('Ocurrió un error al eliminar el producto');
            });
        }
    }

    // Integración PayPal
    paypal.Buttons({
        style: {
            layout: 'vertical',
            color: 'blue',
            shape: 'rect',
            label: 'paypal'
        },
        createOrder: function(data, actions) {
            return actions.order.create({
                purchase_units: [{
                    amount: {
                        value: '<?= number_format($total, 2, '.', '') ?>',
                        currency_code: 'USD',
                        breakdown: {
                            item_total: {
                                value: '<?= number_format($total, 2, '.', '') ?>',
                                currency_code: 'USD'
                            }
                        }
                    },
                    items: [
                        <?php foreach ($_SESSION['carrito'] as $id => $item): ?>
                        {
                            name: '<?= addslashes($item['nombre']) ?>',
                            unit_amount: {
                                value: '<?= number_format($item['precio'], 2, '.', '') ?>',
                                currency_code: 'USD'
                            },
                            quantity: '<?= $item['cantidad'] ?>'
                        },
                        <?php endforeach; ?>
                    ]
                }]
            });
        },
        onApprove: function(data, actions) {
            return actions.order.capture().then(function(details) {
                // Enviar datos al servidor para procesar el pago
                fetch('procesar_pago.php', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                    },
                    body: JSON.stringify({
                        orderID: data.orderID,
                        payerID: details.payer.payer_id,
                        paymentSource: details.payment_source,
                        carrito: <?= json_encode($_SESSION['carrito']) ?>,
                        total: <?= $total ?>
                    })
                }).then(response => {
                    if (response.ok) {
                        window.location.href = 'pago_exitoso.php?transaction_id=' + data.orderID;
                    } else {
                        alert('Error al procesar el pago');
                    }
                });
            });
        },
        onError: function(err) {
            console.error('Error en PayPal:', err);
            alert('Ocurrió un error al procesar el pago con PayPal. Por favor, inténtelo de nuevo.');
        }
    }).render('#paypal-button-container');
    </script>
</body>
</html>