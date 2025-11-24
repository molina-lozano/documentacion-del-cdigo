<?php
include '../includes/sesion.php';
include '../includes/conexion.php';

// Verificar si los archivos incluidos existen
if (!file_exists('../includes/sesion.php') || !file_exists('../includes/conexion.php')) {
    die("❌ Error: No se pueden cargar los archivos necesarios");
}

// Filtros con valores por defecto
$fecha_inicio = isset($_GET['fecha_inicio']) ? $_GET['fecha_inicio'] : date('Y-m-01');
$fecha_fin = isset($_GET['fecha_fin']) ? $_GET['fecha_fin'] : date('Y-m-d');

// Validar fechas
if (!strtotime($fecha_inicio)) $fecha_inicio = date('Y-m-01');
if (!strtotime($fecha_fin)) $fecha_fin = date('Y-m-d');

// Configurar headers para descarga
if (isset($_GET['descargar'])) {
    header('Content-Type: application/vnd.ms-excel');
    header('Content-Disposition: attachment; filename="reporte_movimientos_' . date('Y-m-d') . '.xls"');
}

// Consulta principal
$sql = "SELECT m.*, p.nombre as producto_nombre, p.codigo_barras, p.categoria, u.usuario 
        FROM movimientos_inventario m 
        LEFT JOIN productos p ON m.producto_id = p.id 
        LEFT JOIN usuarios u ON m.usuario_id = u.id 
        WHERE DATE(m.fecha_movimiento) BETWEEN '$fecha_inicio' AND '$fecha_fin'
        ORDER BY m.fecha_movimiento DESC";

$result = $conn->query($sql);

// Consulta para estadísticas
$sql_stats = "SELECT 
    COUNT(*) as total_movimientos,
    SUM(CASE WHEN tipo = 'entrada' THEN cantidad ELSE 0 END) as total_entradas,
    SUM(CASE WHEN tipo = 'salida' THEN cantidad ELSE 0 END) as total_salidas
    FROM movimientos_inventario 
    WHERE DATE(fecha_movimiento) BETWEEN '$fecha_inicio' AND '$fecha_fin'";

$result_stats = $conn->query($sql_stats);
$stats = $result_stats ? $result_stats->fetch_assoc() : ['total_movimientos' => 0, 'total_entradas' => 0, 'total_salidas' => 0];

// Obtener tipos de movimiento para filtro
$tipos_movimiento = $conn->query("SELECT DISTINCT tipo FROM movimientos_inventario");
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Reporte de Movimientos - Full Motos Parts</title>
    <link rel="stylesheet" href="../css/estilo.css">
    <style>
        /* Estilos específicos para el reporte de movimientos */
        .report-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 20px;
            flex-wrap: wrap;
            gap: 15px;
        }
        
        .report-actions {
            display: flex;
            gap: 10px;
            flex-wrap: wrap;
        }
        
        .btn-excel { 
            background: #28a745; 
            color: white; 
            padding: 10px 15px; 
            text-decoration: none; 
            border-radius: 5px; 
            display: inline-flex; 
            align-items: center; 
            gap: 5px; 
            font-size: 14px;
        }
        
        .btn-excel:hover {
            background: #218838;
        }
        
        .filtros-container { 
            background: #f8f9fa; 
            padding: 20px; 
            border-radius: 8px; 
            margin-bottom: 20px; 
        }
        
        .filtros-form { 
            display: grid; 
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); 
            gap: 15px; 
            align-items: end; 
        }
        
        .form-group { 
            display: flex; 
            flex-direction: column; 
        }
        
        .form-group label { 
            font-weight: bold; 
            margin-bottom: 5px; 
        }
        
        .table-container {
            overflow-x: auto;
        }
        
        .badge { 
            padding: 4px 8px; 
            border-radius: 4px; 
            font-size: 12px; 
            font-weight: bold; 
        }
        
        .badge-success { 
            background: #28a745; 
            color: white; 
        }
        
        .badge-warning { 
            background: #ffc107; 
            color: black; 
        }
        
        .no-data {
            text-align: center;
            padding: 40px 20px;
            background: #f8f9fa;
            border-radius: 8px;
            margin: 20px 0;
        }
        
        @media (max-width: 768px) {
            .report-header {
                flex-direction: column;
                align-items: flex-start;
            }
            
            .report-actions {
                width: 100%;
                justify-content: flex-start;
            }
            
            .filtros-form {
                grid-template-columns: 1fr;
            }
        }
    </style>
</head>
<body>
    <?php include '../includes/header.php'; ?>
    
    <div class="main-container">
        <!-- MENÚ LATERAL -->
        <div class="sidebar">
            <h3>Menú Principal</h3>
            <ul>
                <li><a href="../dashboard.php">📊 Dashboard</a></li>
                <li><a href="../productos/index.php">📦 Gestión de Productos</a></li>
                <li><a href="../caja/index.php">💰 Caja</a></li>
                <li><a href="index.php" class="active">📈 Reportes</a></li>
            </div>
        
        <div class="main-content">
            <div class="report-header">
                <h2>🔄 Reporte de Movimientos</h2>
                <div class="report-actions">
                    <a href="?descargar=1&fecha_inicio=<?php echo $fecha_inicio; ?>&fecha_fin=<?php echo $fecha_fin; ?>" 
                       class="btn-excel">📥 Descargar Excel</a>
                    <a href="index.php" class="btn-secondary">← Volver a Reportes</a>
                </div>
            </div>

            <!-- Filtros -->
            <div class="filtros-container">
                <h3>🔍 Filtros de Búsqueda</h3>
                <form method="GET" class="filtros-form">
                    <div class="form-group">
                        <label for="fecha_inicio">Fecha Inicio:</label>
                        <input type="date" name="fecha_inicio" value="<?php echo $fecha_inicio; ?>" required>
                    </div>
                    <div class="form-group">
                        <label for="fecha_fin">Fecha Fin:</label>
                        <input type="date" name="fecha_fin" value="<?php echo $fecha_fin; ?>" required>
                    </div>
                    <div class="form-group">
                        <button type="submit" class="btn-primary">🔍 Aplicar Filtros</button>
                        <a href="reporte-ventas.php" class="btn-secondary">🔄 Limpiar Filtros</a>
                    </div>
                </form>
            </div>
            
            <!-- Estadísticas -->
            <div class="stats-container">
                <div class="stat-card">
                    <h3>📊 Total Movimientos</h3>
                    <p class="stat-number"><?php echo number_format($stats['total_movimientos']); ?></p>
                </div>
                <div class="stat-card success">
                    <h3>📥 Entradas</h3>
                    <p class="stat-number">+<?php echo number_format($stats['total_entradas']); ?></p>
                </div>
                <div class="stat-card warning">
                    <h3>📤 Salidas</h3>
                    <p class="stat-number">-<?php echo number_format($stats['total_salidas']); ?></p>
                </div>
            </div>

            <!-- Tabla de movimientos -->
            <?php if ($result && $result->num_rows > 0): ?>
            <div class="table-container">
                <table>
                    <thead>
                        <tr>
                            <th>📅 Fecha/Hora</th>
                            <th>🏷️ Código</th>
                            <th>📦 Producto</th>
                            <th>📁 Categoría</th>
                            <th>🔄 Tipo</th>
                            <th>📊 Cantidad</th>
                            <th>👤 Usuario</th>
                            <th>💬 Motivo</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php while($movimiento = $result->fetch_assoc()): ?>
                        <tr>
                            <td><strong><?php echo date('d/m/Y H:i', strtotime($movimiento['fecha_movimiento'])); ?></strong></td>
                            <td><code><?php echo htmlspecialchars($movimiento['codigo_barras'] ?? 'N/A'); ?></code></td>
                            <td><?php echo htmlspecialchars($movimiento['producto_nombre'] ?? 'N/A'); ?></td>
                            <td><?php echo htmlspecialchars($movimiento['categoria'] ?? 'N/A'); ?></td>
                            <td>
                                <span class="badge <?php echo ($movimiento['tipo'] == 'entrada') ? 'badge-success' : 'badge-warning'; ?>">
                                    <?php echo ucfirst($movimiento['tipo']); ?>
                                </span>
                            </td>
                            <td><strong><?php echo number_format($movimiento['cantidad']); ?></strong></td>
                            <td><?php echo htmlspecialchars($movimiento['usuario'] ?? 'N/A'); ?></td>
                            <td><?php echo htmlspecialchars($movimiento['motivo']); ?></td>
                        </tr>
                        <?php endwhile; ?>
                    </tbody>
                </table>
            </div>
            
            <!-- Resumen final -->
            <div class="stats-container" style="margin-top: 20px;">
                <div class="stat-card">
                    <h3>📅 Período Analizado</h3>
                    <p class="stat-number"><?php echo date('d/m/Y', strtotime($fecha_inicio)); ?> - <?php echo date('d/m/Y', strtotime($fecha_fin)); ?></p>
                </div>
                <div class="stat-card">
                    <h3>⏰ Fecha de Reporte</h3>
                    <p class="stat-number"><?php echo date('d/m/Y'); ?></p>
                </div>
                <div class="stat-card">
                    <h3>🕒 Hora de Generación</h3>
                    <p class="stat-number"><?php echo date('H:i:s'); ?></p>
                </div>
            </div>
            
            <?php else: ?>
            <div class="no-data">
                <h3>📭 No hay movimientos registrados</h3>
                <p>No se encontraron movimientos en el período seleccionado</p>
                <p><strong><?php echo date('d/m/Y', strtotime($fecha_inicio)); ?> al <?php echo date('d/m/Y', strtotime($fecha_fin)); ?></strong></p>
                <div style="margin-top: 20px;">
                    <a href="../productos/index.php" class="btn-primary">📦 Gestionar Productos</a>
                    <a href="reporte-inventario.php" class="btn-secondary">📊 Ver Inventario</a>
                </div>
            </div>
            <?php endif; ?>
        </div>
    </div>
    
    <?php $conn->close(); ?>
</body>
</html>