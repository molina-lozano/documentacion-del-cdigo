<?php
include '../includes/sesion.php';
include '../includes/conexion.php';

// Obtener estadísticas - NOMBRE EXACTO DE LA TABLA
$sql_estadisticas = "
    SELECT 
        (SELECT COUNT(*) FROM productos) as total_productos,
        (SELECT COUNT(*) FROM usuarios) as total_usuarios,
        (SELECT SUM(stock) FROM productos) as total_stock,
        (SELECT COUNT(*) FROM productos WHERE stock <= stock_minimo) as productos_bajo_stock,
        (SELECT SUM(precio * stock) FROM productos) as valor_inventario,
        (SELECT COUNT(*) FROM movimientos_inventario WHERE DATE(fecha_movimiento) = CURDATE()) as movimientos_hoy
";

$result_estadisticas = $conn->query($sql_estadisticas);
$estadisticas = $result_estadisticas->fetch_assoc();

// Productos con stock bajo
$sql_bajo_stock = "SELECT * FROM productos WHERE stock <= stock_minimo ORDER BY stock ASC";
$result_bajo_stock = $conn->query($sql_bajo_stock);

// Últimos movimientos - NOMBRE EXACTO DE LA TABLA
$sql_movimientos = "SELECT m.*, p.nombre as producto_nombre, u.usuario 
                    FROM movimientos_inventario m 
                    JOIN productos p ON m.producto_id = p.id 
                    JOIN usuarios u ON m.usuario_id = u.id 
                    ORDER BY m.fecha_movimiento DESC LIMIT 10";
$result_movimientos = $conn->query($sql_movimientos);
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Reportes - Full Motos Parts</title>
    <link rel="stylesheet" href="../css/estilo.css">
</head>
<body>
    <?php include '../includes/header.php'; ?>
    
    <div class="sidebar">
        <h3>Menú Principal</h3>
        <ul>
            <li><a href="../dashboard.php">Dashboard</a></li>
            <li><a href="../productos/index.php">Gestión de Productos</a></li>
        </ul>
    </div>
    
    <div class="main-content">
        <h2>📊 Reportes y Estadísticas</h2>
        
        <!-- Estadísticas generales -->
        <div class="stats-container">
            <div class="stat-card">
                <h3>Total Productos</h3>
                <p class="stat-number"><?php echo $estadisticas['total_productos']; ?></p>
            </div>
            
            <div class="stat-card">
                <h3>Total Usuarios</h3>
                <p class="stat-number"><?php echo $estadisticas['total_usuarios']; ?></p>
            </div>
            
            <div class="stat-card">
                <h3>Valor Inventario</h3>
                <p class="stat-number">$<?php echo number_format($estadisticas['valor_inventario'], 2); ?></p>
            </div>
            
            <div class="stat-card warning">
                <h3>Bajo Stock</h3>
                <p class="stat-number"><?php echo $estadisticas['productos_bajo_stock']; ?></p>
            </div>
        </div>
        
        <!-- Productos con stock bajo -->
        <div class="report-section">
            <h3>⚠️ Productos con Stock Bajo</h3>
            <?php if ($result_bajo_stock->num_rows > 0): ?>
            <div class="table-container">
                <table>
                    <thead>
                        <tr>
                            <th>Producto</th>
                            <th>Marca</th>
                            <th>Stock Actual</th>
                            <th>Stock Mínimo</th>
                            <th>Diferencia</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php while($producto = $result_bajo_stock->fetch_assoc()): ?>
                        <tr class="danger">
                            <td><?php echo htmlspecialchars($producto['nombre']); ?></td>
                            <td><?php echo htmlspecialchars($producto['marca']); ?></td>
                            <td><?php echo $producto['stock']; ?></td>
                            <td><?php echo $producto['stock_minimo']; ?></td>
                            <td>
                                <span style="color: #e53e3e; font-weight: bold;">
                                    -<?php echo $producto['stock_minimo'] - $producto['stock']; ?>
                                </span>
                            </td>
                        </tr>
                        <?php endwhile; ?>
                    </tbody>
                </table>
            </div>
            <?php else: ?>
            <div class="no-data">
                <p>✅ No hay productos con stock bajo</p>
            </div>
            <?php endif; ?>
        </div>
        
        <!-- Últimos movimientos -->
        <div class="report-section">
            <h3>🔄 Últimos Movimientos de Inventario</h3>
            <?php if ($result_movimientos->num_rows > 0): ?>
            <div class="table-container">
                <table>
                    <thead>
                        <tr>
                            <th>Fecha</th>
                            <th>Producto</th>
                            <th>Tipo</th>
                            <th>Cantidad</th>
                            <th>Usuario</th>
                            <th>Motivo</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php while($movimiento = $result_movimientos->fetch_assoc()): ?>
                        <tr>
                            <td><?php echo date('d/m/Y H:i', strtotime($movimiento['fecha_movimiento'])); ?></td>
                            <td><?php echo htmlspecialchars($movimiento['producto_nombre']); ?></td>
                            <td>
                                <span class="badge <?php echo $movimiento['tipo'] == 'entrada' ? 'badge-success' : 'badge-warning'; ?>">
                                    <?php echo ucfirst($movimiento['tipo']); ?>
                                </span>
                            </td>
                            <td><?php echo $movimiento['cantidad']; ?></td>
                            <td><?php echo htmlspecialchars($movimiento['usuario']); ?></td>
                            <td><?php echo htmlspecialchars($movimiento['motivo']); ?></td>
                        </tr>
                        <?php endwhile; ?>
                    </tbody>
                </table>
            </div>
            <?php else: ?>
            <div class="no-data">
                <p>No hay movimientos registrados</p>
            </div>
            <?php endif; ?>
        </div>
        
        <!-- Reportes adicionales -->
       <!-- En la sección de Reportes adicionales -->
<div class="report-actions">
    <h3>📈 Generar Reportes</h3>
    <div class="action-buttons">
        <a href="reporte-inventario.php" class="btn-primary">📦 Reporte de Inventario</a>
        <a href="reporte-ventas.php" class="btn-secondary">🔄 Reporte de Movimientos</a>
        <a href="reporte-productos.php" class="btn-primary">⚠️ Reporte de Stock Bajo</a>
    </div>
</div>
    
    <?php $conn->close(); ?>
</body>
</html>