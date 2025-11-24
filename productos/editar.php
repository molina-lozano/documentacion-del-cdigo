<?php
include '../includes/sesion.php';
include '../includes/conexion.php';

// Verificar si se proporcionó un ID válido
if (!isset($_GET['id']) || !is_numeric($_GET['id'])) {
    header("Location: index.php");
    exit();
}

$id = intval($_GET['id']);
$error = "";
$success = "";

// Obtener datos actuales del producto
$sql = "SELECT * FROM productos WHERE id = ?";
$stmt = $conn->prepare($sql);
$stmt->bind_param("i", $id);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows === 0) {
    header("Location: index.php");
    exit();
}

$producto = $result->fetch_assoc();
$stmt->close();

// Procesar actualización
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $nombre = trim($_POST['nombre']);
    $marca = trim($_POST['marca']);
    $categoria = trim($_POST['categoria']);
    $precio = floatval($_POST['precio']);
    $stock = intval($_POST['stock']);
    $descripcion = trim($_POST['descripcion']);
    
    if (!empty($nombre) && !empty($marca) && $precio > 0) {
        $sql = "UPDATE productos SET nombre = ?, marca = ?, categoria = ?, 
                precio = ?, stock = ?, descripcion = ? WHERE id = ?";
        
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("sssdisi", $nombre, $marca, $categoria, $precio, $stock, $descripcion, $id);
        
        if ($stmt->execute()) {
            $success = "Producto actualizado correctamente";
            // Actualizar datos locales
            $producto['nombre'] = $nombre;
            $producto['marca'] = $marca;
            $producto['categoria'] = $categoria;
            $producto['precio'] = $precio;
            $producto['stock'] = $stock;
            $producto['descripcion'] = $descripcion;
        } else {
            $error = "Error al actualizar el producto: " . $conn->error;
        }
        $stmt->close();
    } else {
        $error = "Por favor complete todos los campos requeridos";
    }
}
$conn->close();
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Editar Producto - Full Motos Parts</title>
    <link rel="stylesheet" href="../css/estilo.css">
</head>
<body>
    <?php include '../includes/header.php'; ?>
    
    <div class="sidebar">
        <h3>Menú Principal</h3>
        <ul>
            <li><a href="../dashboard.php">Dashboard</a></li>
            <li class="active"><a href="index.php">Gestión de Productos</a></li>
         </ul>
    </div>
    </div>
    
    <div class="main-content">
        <h2>Editar Producto</h2>
        
        <?php if (!empty($error)): ?>
        <div class="error-message">
            <?php echo $error; ?>
        </div>
        <?php endif; ?>
        
        <?php if (!empty($success)): ?>
        <div class="success-message">
            <?php echo $success; ?>
        </div>
        <?php endif; ?>
        
        <form method="POST" action="" class="product-form">
            <div class="form-group">
                <label for="nombre">Nombre del Producto:*</label>
                <input type="text" id="nombre" name="nombre" value="<?php echo htmlspecialchars($producto['nombre']); ?>" required>
            </div>
            
            <div class="form-group">
                <label for="marca">Marca:*</label>
                <input type="text" id="marca" name="marca" value="<?php echo htmlspecialchars($producto['marca']); ?>" required>
            </div>
            
            <div class="form-group">
                <label for="categoria">Categoría:*</label>
                <input type="text" id="categoria" name="categoria" value="<?php echo htmlspecialchars($producto['categoria']); ?>" required>
            </div>
            
            <div class="form-row">
                <div class="form-group">
                    <label for="precio">Precio:*</label>
                    <input type="number" id="precio" name="precio" step="0.01" min="0" value="<?php echo $producto['precio']; ?>" required>
                </div>
                
                <div class="form-group">
                    <label for="stock">Stock:*</label>
                    <input type="number" id="stock" name="stock" min="0" value="<?php echo $producto['stock']; ?>" required>
                </div>
            </div>
            
            <div class="form-group">
                <label for="descripcion">Descripción:</label>
                <textarea id="descripcion" name="descripcion" rows="4"><?php echo htmlspecialchars($producto['descripcion']); ?></textarea>
            </div>
            
            <div class="form-actions">
                <button type="submit" class="btn-primary">Actualizar Producto</button>
                <a href="index.php" class="btn-secondary">Cancelar</a>
            </div>
        </form>
    </div>
</body>
</html>