<?php
include 'includes/sesion.php';
include 'includes/conexion.php';

// Obtener estadísticas
$sql_productos = "SELECT COUNT(*) as total FROM productos";
$result_productos = $conn->query($sql_productos);
$total_productos = $result_productos->fetch_assoc()['total'];

$sql_bajostock = "SELECT COUNT(*) as bajos FROM productos WHERE stock <= 5";
$result_bajostock = $conn->query($sql_bajostock);
$bajos_stock = $result_bajostock->fetch_assoc()['bajos'];



$conn->close();
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard - Full Motos Parts</title>
    <link rel="stylesheet" href="css/estilo.css">
</head>
<body>
    <div class="header">
        <h1>Full Motos Parts</h1>
        <div class="user-info">
            Bienvenido, <?php echo $_SESSION['usuario_nombre']; ?> | 
            <a href="logout.php">Cerrar Sesión</a>
        </div>
    </div>
    
    <!-- MENU PRINCIPAL -->
<div class="sidebar">
    <h3>Menú Principal</h3>
    <ul>
        <li class="active"><a href="dashboard.php">Dashboard</a></li>
        <li><a href="caja/index.php">📦 Caja</a></li> <!-- CAJA-->
        <li><a href="reportes/index.php">Reportes</a></li>
        <li><a href="usuario/index.php">Usuarios</a></li>
    </ul>
</div>
    
    <div class="main-content">
        <h2>Panel de Control</h2>
        
        <div class="stats-container">
            <div class="stat-card">
                <h3>Total Productos</h3>
                <p class="stat-number"><?php echo $total_productos; ?></p>
            </div>
            
            <div class="stat-card warning">
                <h3>Productos con Stock Bajo</h3>
                <p class="stat-number"><?php echo $bajos_stock; ?></p>
            </div>
            
            <div class="stat-card">
                <h3>Usuarios Activos</h3>
                <p class="stat-number">1</p>
            </div>
        </div>
        
        <div class="quick-actions">
            <h3>Acciones Rápidas</h3>
            <div class="action-buttons">
                <a href="productos/crear.php" class="btn-primary">Agregar Producto</a>
                <a href="productos/index.php" class="btn-secondary">Ver Todos los Productos</a>
            </div>
        </div>
    </div>
</body>
</html>
