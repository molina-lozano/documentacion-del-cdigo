<?php
include '../includes/sesion.php';
include '../includes/conexion.php';

// Obtener todos los productos para el select
$sql_productos = "SELECT id, nombre, codigo, stock FROM productos ORDER BY nombre ASC";
$result_productos = $conn->query($sql_productos);

$mensaje_exito = '';
$mensaje_error = '';

// Procesar el formulario cuando se envía
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $producto_id = $_POST['producto_id'] ?? '';
    $nuevo_stock = $_POST['nuevo_stock'] ?? '';
    $motivo = $_POST['motivo'] ?? '';
    
    if (!empty($producto_id) && is_numeric($nuevo_stock)) {
        // Obtener el stock actual del producto
        $sql_actual = "SELECT stock, nombre FROM productos WHERE id = ?";
        $stmt_actual = $conn->prepare($sql_actual);
        $stmt_actual->bind_param("i", $producto_id);
        $stmt_actual->execute();
        $result_actual = $stmt_actual->get_result();
        
        if ($producto = $result_actual->fetch_assoc()) {
            $stock_actual = $producto['stock'];
            $nombre_producto = $producto['nombre'];
            $diferencia = $nuevo_stock - $stock_actual;
            
            // Actualizar el stock
            $sql_update = "UPDATE productos SET stock = ? WHERE id = ?";
            $stmt_update = $conn->prepare($sql_update);
            $stmt_update->bind_param("ii", $nuevo_stock, $producto_id);
            
            if ($stmt_update->execute()) {
                // Intentar registrar en el historial de movimientos (si la tabla existe)
                try {
                    $tipo_movimiento = $diferencia > 0 ? 'Entrada' : 'Salida';
                    $sql_movimiento = "INSERT INTO movimientos_stock 
                                     (producto_id, tipo_movimiento, cantidad, stock_anterior, stock_nuevo, motivo, usuario_id, fecha) 
                                     VALUES (?, ?, ?, ?, ?, ?, ?, NOW())";
                    $stmt_movimiento = $conn->prepare($sql_movimiento);
                    $stmt_movimiento->bind_param("isiiisi", $producto_id, $tipo_movimiento, abs($diferencia), $stock_actual, $nuevo_stock, $motivo, $_SESSION['usuario_id']);
                    $stmt_movimiento->execute();
                    $stmt_movimiento->close();
                } catch (Exception $e) {
                    // Si la tabla no existe, simplemente continuamos
                    // Podemos agregar un log aquí si es necesario
                }
                
                $mensaje_exito = "✅ Stock actualizado correctamente. Diferencia: " . ($diferencia > 0 ? "+" : "") . $diferencia . " unidades";
            } else {
                $mensaje_error = "❌ Error al actualizar el stock";
            }
            $stmt_update->close();
        } else {
            $mensaje_error = "❌ Producto no encontrado";
        }
        $stmt_actual->close();
    } else {
        $mensaje_error = "❌ Por favor complete todos los campos correctamente";
    }
}
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Ajuste de Stock - Full Motos Parts</title>
    <link rel="stylesheet" href="../css/estilo.css">
    <style>
        .ajuste-container {
            max-width: 600px;
            margin: 0 auto;
            background: white;
            padding: 2rem;
            border-radius: 10px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
        }
        
        .producto-info {
            background: #f8f9fa;
            padding: 15px;
            border-radius: 5px;
            margin: 15px 0;
            border-left: 4px solid #667eea;
        }
        
        .diferencia {
            font-weight: bold;
            padding: 12px;
            border-radius: 5px;
            text-align: center;
            margin: 10px 0;
        }
        
        .diferencia-positiva {
            background: #d4edda;
            color: #155724;
            border: 1px solid #c3e6cb;
        }
        
        .diferencia-negativa {
            background: #f8d7da;
            color: #721c24;
            border: 1px solid #f5c6cb;
        }
        
        .diferencia-neutral {
            background: #fff3cd;
            color: #856404;
            border: 1px solid #ffeaa7;
        }
    </style>
</head>
<body>
    <?php include '../includes/header.php'; ?>
    
    <div class="main-container">
        <?php include '../includes/sidebar.php'; ?>
        
        <div class="main-content">
            <div class="action-bar">
                <h2>🔧 Ajuste de Stock</h2>
                <a href="../dashboard.php" class="btn-secondary">← Volver al Dashboard</a>
            </div>

            <?php if ($mensaje_exito): ?>
                <div class="success-message">
                    <?php echo $mensaje_exito; ?>
                </div>
            <?php endif; ?>

            <?php if ($mensaje_error): ?>
                <div class="error-message">
                    <?php echo $mensaje_error; ?>
                </div>
            <?php endif; ?>

            <div class="ajuste-container">
                <form method="POST" id="formAjuste">
                    <div class="form-group">
                        <label for="producto_id">Producto:</label>
                        <select name="producto_id" id="producto_id" required onchange="actualizarInfoProducto()">
                            <option value="">Seleccione un producto</option>
                            <?php if ($result_productos->num_rows > 0): ?>
                                <?php while($producto = $result_productos->fetch_assoc()): ?>
                                    <option value="<?php echo $producto['id']; ?>" 
                                            data-stock="<?php echo $producto['stock']; ?>"
                                            data-nombre="<?php echo htmlspecialchars($producto['nombre']); ?>"
                                            data-codigo="<?php echo htmlspecialchars($producto['codigo'] ?? ''); ?>">
                                        <?php echo htmlspecialchars($producto['nombre']); ?> 
                                        <?php if (!empty($producto['codigo'])): ?>
                                            (Código: <?php echo htmlspecialchars($producto['codigo']); ?>)
                                        <?php endif; ?>
                                        - Stock: <?php echo $producto['stock']; ?>
                                    </option>
                                <?php endwhile; ?>
                            <?php else: ?>
                                <option value="">No hay productos disponibles</option>
                            <?php endif; ?>
                        </select>
                    </div>

                    <div id="infoProducto" style="display: none;">
                        <div class="producto-info">
                            <strong>📦 Producto seleccionado:</strong> 
                            <span id="nombreProducto"></span><br>
                            <strong>📊 Stock actual:</strong> 
                            <span id="stockActual"></span> unidades
                        </div>

                        <div class="form-group">
                            <label for="nuevo_stock">Nueva cantidad de stock:</label>
                            <input type="number" name="nuevo_stock" id="nuevo_stock" min="0" required oninput="calcularDiferencia()">
                        </div>

                        <div id="infoDiferencia" class="diferencia" style="display: none;">
                            <strong>📈 Diferencia:</strong> 
                            <span id="textoDiferencia"></span>
                        </div>

                        <div class="form-group">
                            <label for="motivo">Motivo del ajuste:</label>
                            <select name="motivo" id="motivo" required>
                                <option value="">Seleccione un motivo</option>
                                <option value="conteo_fisico">Conteo físico</option>
                                <option value="averia">Avería/Desperfecto</option>
                                <option value="devolucion">Devolución de cliente</option>
                                <option value="donacion">Donación</option>
                                <option value="merma">Merma natural</option>
                                <option value="error_sistema">Error del sistema</option>
                                <option value="otro">Otro</option>
                            </select>
                        </div>

                        <div class="form-actions">
                            <button type="submit" class="btn-primary">✅ Aplicar Ajuste</button>
                            <button type="reset" class="btn-secondary" onclick="limpiarFormulario()">🔄 Limpiar</button>
                        </div>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <script>
        function actualizarInfoProducto() {
            const select = document.getElementById('producto_id');
            const infoDiv = document.getElementById('infoProducto');
            const selectedOption = select.options[select.selectedIndex];
            
            if (select.value && select.value !== "") {
                document.getElementById('nombreProducto').textContent = selectedOption.getAttribute('data-nombre');
                document.getElementById('stockActual').textContent = selectedOption.getAttribute('data-stock');
                infoDiv.style.display = 'block';
                
                // Establecer el nuevo stock como el stock actual por defecto
                document.getElementById('nuevo_stock').value = selectedOption.getAttribute('data-stock');
                calcularDiferencia();
            } else {
                infoDiv.style.display = 'none';
                document.getElementById('infoDiferencia').style.display = 'none';
            }
        }

        function calcularDiferencia() {
            const select = document.getElementById('producto_id');
            const nuevoStockInput = document.getElementById('nuevo_stock');
            const nuevoStock = parseInt(nuevoStockInput.value) || 0;
            const stockActual = parseInt(select.options[select.selectedIndex].getAttribute('data-stock')) || 0;
            const diferenciaDiv = document.getElementById('infoDiferencia');
            const textoDiferencia = document.getElementById('textoDiferencia');
            
            const diferencia = nuevoStock - stockActual;
            
            if (select.value && !isNaN(diferencia)) {
                let texto = Math.abs(diferencia) + ' unidades (';
                texto += diferencia > 0 ? 'Incremento' : (diferencia < 0 ? 'Decremento' : 'Sin cambio');
                texto += ')';
                
                textoDiferencia.textContent = texto;
                
                // Aplicar estilos según la diferencia
                if (diferencia > 0) {
                    diferenciaDiv.className = 'diferencia diferencia-positiva';
                } else if (diferencia < 0) {
                    diferenciaDiv.className = 'diferencia diferencia-negativa';
                } else {
                    diferenciaDiv.className = 'diferencia diferencia-neutral';
                }
                
                diferenciaDiv.style.display = 'block';
            } else {
                diferenciaDiv.style.display = 'none';
            }
        }

        function limpiarFormulario() {
            document.getElementById('infoProducto').style.display = 'none';
            document.getElementById('infoDiferencia').style.display = 'none';
            setTimeout(() => {
                document.getElementById('producto_id').selectedIndex = 0;
            }, 100);
        }

        // Inicializar el formulario
        document.addEventListener('DOMContentLoaded', function() {
            actualizarInfoProducto();
        });
    </script>

    <?php 
    // Cerrar conexión
    $conn->close();
    ?>
</body>
</html>