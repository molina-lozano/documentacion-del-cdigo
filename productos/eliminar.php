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

// Procesar eliminación (sin verificación de permisos)
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    
    // ELIMINADA LA VERIFICACIÓN DE PERMISOS
    // Cualquier usuario autenticado puede eliminar productos
    
    // Eliminar producto
    $sql = "DELETE FROM productos WHERE id = ?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("i", $id);
    
    if ($stmt->execute()) {
        $success = "Producto '".htmlspecialchars($producto['nombre'])."' eliminado correctamente";
        // Redirigir después de 2 segundos
        header("refresh:2;url=index.php");
    } else {
        $error = "Error al eliminar el producto: " . $conn->error;
    }
    $stmt->close();
}

$conn->close();
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Eliminar Producto - Full Motos Parts</title>
    <link rel="stylesheet" href="../css/estilo.css">
</head>
<body>
    <?php include '../includes/header.php'; ?>
    
    <div class="sidebar">
        <h3>Menú Principal</h3>
        <ul>
            <li><a href="../dashboard.php">Dashboard</a></li>
         </ul>
    </div>
    
    <div class="main-content">
        <h2>Eliminar Producto</h2>
        
        <?php if (!empty($error)): ?>
        <div class="error-message">
            <?php echo $error; ?>
        </div>
        <?php endif; ?>
        
        <?php if (!empty($success)): ?>
        <div class="success-message">
            <?php echo $success; ?>
            <p>Redirigiendo a la lista de productos...</p>
        </div>
        <?php endif; ?>
        
        <?php if (empty($success) && $_SERVER["REQUEST_METHOD"] != "POST"): ?>
        <div class="confirmation-warning">
            <h3>¿Está seguro de eliminar este producto?</h3>
            <div class="product-details">
                <p><strong>ID:</strong> <?php echo $producto['id']; ?></p>
                <p><strong>Nombre:</strong> <?php echo htmlspecialchars($producto['nombre']); ?></p>
                <p><strong>Marca:</strong> <?php echo htmlspecialchars($producto['marca']); ?></p>
                <p><strong>Categoría:</strong> <?php echo htmlspecialchars($producto['categoria']); ?></p>
                <p><strong>Precio:</strong> $<?php echo number_format($producto['precio'], 2); ?></p>
                <p><strong>Stock:</strong> <?php echo $producto['stock']; ?></p>
            </div>
            
            <form method="POST" action="" class="delete-form">
                <div class="form-actions">
                    <button type="submit" class="btn-delete" onclick="return confirm('¿Está completamente seguro? Esta acción no se puede deshacer.')">Sí, Eliminar Producto</button>
                    <a href="index.php" class="btn-secondary">Cancelar</a>
                </div>
            </form>
        </div>
        <?php endif; ?>
    </div>
</body>
</html>