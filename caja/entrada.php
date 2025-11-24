<?php
include '../includes/sesion.php';
include '../includes/conexion.php';

$error = "";
$success = "";

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $producto_id = $_POST['producto_id'];
    $cantidad = $_POST['cantidad'];
    $motivo = trim($_POST['motivo']);
    
    if (!empty($producto_id) && !empty($cantidad) && !empty($motivo)) {
        
        // Obtener stock actual
        $sql_stock = "SELECT stock, nombre FROM productos WHERE id = ?";
        $stmt_stock = $conn->prepare($sql_stock);
        $stmt_stock->bind_param("i", $producto_id);
        $stmt_stock->execute();
        $result_stock = $stmt_stock->get_result();
        $producto = $result_stock->fetch_assoc();
        
        $stock_anterior = $producto['stock'];
        $stock_nuevo = $stock_anterior + $cantidad;
        
        // Registrar movimiento de entrada
        $sql = "INSERT INTO movimientos_inventario (producto_id, tipo, cantidad, stock_anterior, stock_nuevo, motivo, usuario_id) 
                VALUES (?, 'entrada', ?, ?, ?, ?, ?)";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("iiiisi", $producto_id, $cantidad, $stock_anterior, $stock_nuevo, $motivo, $_SESSION['usuario_id']);
        
        if ($stmt->execute()) {
            // Actualizar stock del producto
            $sql_update = "UPDATE productos SET stock = stock + ? WHERE id = ?";
            $stmt_update = $conn->prepare($sql_update);
            $stmt_update->bind_param("ii", $cantidad, $producto_id);
            $stmt_update->execute();
            
            $success = "✅ Entrada registrada correctamente. Stock actualizado: $stock_nuevo unidades";
        } else {
            $error = "❌ Error al registrar la entrada: " . $conn->error;
        }
    } else {
        $error = "❌ Por favor complete todos los campos";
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
    <title>Entrada de Stock - Caja</title>
    <link rel="stylesheet" href="../css/estilo.css">
</head>
<body>
    <!-- Mismo header y sidebar que index.php -->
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
        <h2>➕ Entrada de Stock</h2>
        
        <?php if (!empty($error)): ?>
            <div class="error-message"><?php echo $error; ?></div>
        <?php endif; ?>
        
        <?php if (!empty($success)): ?>
            <div class="success-message"><?php echo $success; ?></div>
        <?php endif; ?>
        
        <form method="POST" action="" class="form-container">
            <div class="input-group">
                <label for="producto_id">Producto:</label>
                <select id="producto_id" name="producto_id" required>
                    <option value="">Seleccione un producto</option>
                    <?php while($producto = $result_productos->fetch_assoc()): ?>
                        <option value="<?php echo $producto['id']; ?>">
                            <?php echo htmlspecialchars($producto['nombre']); ?> (Stock: <?php echo $producto['stock']; ?>)
                        </option>
                    <?php endwhile; ?>
                </select>
            </div>
            
            <div class="input-group">
                <label for="cantidad">Cantidad a ingresar:</label>
                <input type="number" id="cantidad" name="cantidad" min="1" required>
            </div>
            
            <div class="input-group">
                <label for="motivo">Motivo de entrada:</label>
                <select id="motivo" name="motivo" required>
                    <option value="">Seleccione motivo</option>
                    <option value="Compra a proveedor">Compra a proveedor</option>
                    <option value="Devolución de cliente">Devolución de cliente</option>
                    <option value="Ajuste de inventario">Ajuste de inventario</option>
                    <option value="Transferencia entre sucursales">Transferencia entre sucursales</option>
                    <option value="Otro">Otro</option>
                </select>
            </div>
            
            <button type="submit" class="btn-success">Registrar Entrada</button>
            <a href="index.php" class="btn-secondary">Cancelar</a>
        </form>
    </div>
</body>
</html>
<?php
$conn->close();
?>