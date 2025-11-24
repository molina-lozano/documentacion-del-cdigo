<?php
include '../includes/sesion.php';
include '../includes/conexion.php';

$error = "";
$success = "";

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $producto_id = $_POST['producto_id'];
    $nuevo_stock = $_POST['nuevo_stock'];
    $motivo = trim($_POST['motivo']);
    
    if (!empty($producto_id) && !empty($nuevo_stock) && $nuevo_stock >= 0 && !empty($motivo)) {
        
        // Obtener stock actual
        $sql_stock = "SELECT stock, nombre FROM productos WHERE id = ?";
        $stmt_stock = $conn->prepare($sql_stock);
        $stmt_stock->bind_param("i", $producto_id);
        $stmt_stock->execute();
        $result_stock = $stmt_stock->get_result();
        $producto = $result_stock->fetch_assoc();
        
        $stock_anterior = $producto['stock'];
        $diferencia = $nuevo_stock - $stock_anterior;
        
        // Registrar movimiento de ajuste
        $sql = "INSERT INTO movimientos_inventario (producto_id, tipo, cantidad, stock_anterior, stock_nuevo, motivo, usuario_id) 
                VALUES (?, 'ajuste', ?, ?, ?, ?, ?)";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("iiiisi", $producto_id, $diferencia, $stock_anterior, $nuevo_stock, $motivo, $_SESSION['usuario_id']);
        
        if ($stmt->execute()) {
            // Actualizar stock del producto
            $sql_update = "UPDATE productos SET stock = ? WHERE id = ?";
            $stmt_update = $conn->prepare($sql_update);
            $stmt_update->bind_param("ii", $nuevo_stock, $producto_id);
            $stmt_update->execute();
            
            $tipo_ajuste = $diferencia > 0 ? "incremento" : "disminución";
            $success = "✅ Ajuste registrado correctamente. Stock actualizado de $stock_anterior a $nuevo_stock unidades ($tipo_ajuste de " . abs($diferencia) . " unidades)";
        } else {
            $error = "❌ Error al registrar el ajuste: " . $conn->error;
        }
    } else {
        $error = "❌ Por favor complete todos los campos correctamente";
    }
}

// Obtener lista de productos
$sql_productos = "SELECT id, nombre, stock FROM productos ORDER BY nombre";
$result_productos = $conn->query($sql_productos);
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Ajuste de Stock - Caja</title>
    <link rel="stylesheet" href="../css/estilo.css">
    <style>
        .stock-info {
            background: #e9f7ef;
            padding: 10px;
            border-radius: 5px;
            margin: 10px 0;
            border-left: 4px solid #28a745;
        }
        .diferencia {
            background: #fff3cd;
            padding: 10px;
            border-radius: 5px;
            margin: 10px 0;
            text-align: center;
            font-weight: bold;
        }
        .positivo {
            color: #28a745;
        }
        .negativo {
            color: #dc3545;
        }
    </style>
</head>
<body>
    <div class="header">
        <h1>Full Motos Parts</h1>
        <div class="user-info">
            Bienvenido, <?php echo $_SESSION['usuario_nombre']; ?> | 
            <a href="../logout.php">Cerrar Sesión</a>
        </div>
    </div>
    
    <div class="sidebar">
        <h3>Menú Principal</h3>
        <ul>
            <li><a href="../dashboard.php">Dashboard</a></li>
            <li><a href="index.php">📦 Caja</a></li>
            <li><a href="../reportes/index.php">Reportes</a></li>
            <li><a href="../usuario/index.php">Usuarios</a></li>
        </ul>
    </div>
    
    <div class="main-content">
        <h2>📊 Ajuste de Stock</h2>
        <p>Corrección manual del inventario</p>
        
        <?php if (!empty($error)): ?>
            <div class="error-message"><?php echo $error; ?></div>
        <?php endif; ?>
        
        <?php if (!empty($success)): ?>
            <div class="success-message"><?php echo $success; ?></div>
        <?php endif; ?>
        
        <form method="POST" action="" class="form-container" id="ajusteForm">
            <div class="input-group">
                <label for="producto_id">Producto:</label>
                <select id="producto_id" name="producto_id" required onchange="actualizarStockActual()">
                    <option value="">Seleccione un producto</option>
                    <?php while($producto = $result_productos->fetch_assoc()): ?>
                        <option value="<?php echo $producto['id']; ?>" data-stock="<?php echo $producto['stock']; ?>">
                            <?php echo htmlspecialchars($producto['nombre']); ?> 
                        </option>
                    <?php endwhile; ?>
                </select>
            </div>
            
            <div class="stock-info" id="stockActualContainer" style="display: none;">
                <strong>Stock actual:</strong> <span id="stockActual">0</span> unidades
            </div>
            
            <div class="input-group">
                <label for="nuevo_stock">Nuevo stock:</label>
                <input type="number" id="nuevo_stock" name="nuevo_stock" min="0" required onkeyup="calcularDiferencia()" onchange="calcularDiferencia()">
                <small>Ingrese la cantidad correcta de stock</small>
            </div>
            
            <div class="diferencia" id="diferenciaContainer" style="display: none;">
                <strong>Diferencia:</strong> 
                <span id="diferenciaTexto">0 unidades</span>
            </div>
            
            <div class="input-group">
                <label for="motivo">Motivo del ajuste:</label>
                <select id="motivo" name="motivo" required>
                    <option value="">Seleccione motivo</option>
                    <option value="Conteo físico">Conteo físico</option>
                    <option value="Error en registro">Error en registro</option>
                    <option value="Producto dañado">Producto dañado</option>
                    <option value="Merma normal">Merma normal</option>
                    <option value="Robo o extravío">Robo o extravío</option>
                    <option value="Donación">Donación</option>
                    <option value="Otro">Otro</option>
                </select>
            </div>
            
            <div class="input-group" id="otro_motivo_container" style="display: none;">
                <label for="otro_motivo">Especificar motivo:</label>
                <input type="text" id="otro_motivo" name="otro_motivo">
            </div>
            
            <button type="submit" class="btn-warning">📊 Aplicar Ajuste</button>
            <a href="index.php" class="btn-secondary">Cancelar</a>
        </form>
    </div>

    <script>
        function actualizarStockActual() {
            var productoSelect = document.getElementById('producto_id');
            var stockActual = document.getElementById('stockActual');
            var stockContainer = document.getElementById('stockActualContainer');
            var nuevoStock = document.getElementById('nuevo_stock');
            
            if (productoSelect.value) {
                var stockBase = productoSelect.options[productoSelect.selectedIndex].getAttribute('data-stock');
                stockActual.textContent = stockBase;
                stockContainer.style.display = 'block';
                nuevoStock.value = stockBase;
                calcularDiferencia();
            } else {
                stockContainer.style.display = 'none';
                nuevoStock.value = '';
            }
        }
        
        function calcularDiferencia() {
            var stockActual = document.getElementById('stockActual');
            var nuevoStock = document.getElementById('nuevo_stock');
            var diferenciaContainer = document.getElementById('diferenciaContainer');
            var diferenciaTexto = document.getElementById('diferenciaTexto');
            
            if (stockActual.textContent && nuevoStock.value) {
                var actual = parseInt(stockActual.textContent);
                var nuevo = parseInt(nuevoStock.value);
                var diferencia = nuevo - actual;
                
                diferenciaContainer.style.display = 'block';
                
                if (diferencia > 0) {
                    diferenciaTexto.innerHTML = '<span class="positivo">+' + diferencia + ' unidades (Incremento)</span>';
                } else if (diferencia < 0) {
                    diferenciaTexto.innerHTML = '<span class="negativo">' + diferencia + ' unidades (Disminución)</span>';
                } else {
                    diferenciaTexto.innerHTML = '0 unidades (Sin cambios)';
                }
            } else {
                diferenciaContainer.style.display = 'none';
            }
        }
        
        document.getElementById('motivo').addEventListener('change', function() {
            var otroContainer = document.getElementById('otro_motivo_container');
            if (this.value === 'Otro') {
                otroContainer.style.display = 'block';
            } else {
                otroContainer.style.display = 'none';
            }
        });
        
        // Inicializar
        document.addEventListener('DOMContentLoaded', function() {
            actualizarStockActual();
        });
    </script>
</body>
</html>
<?php
$conn->close();
?>