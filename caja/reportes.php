<?php
include '../includes/sesion.php';
include '../includes/conexion.php';

// Parámetros de filtro
$fecha_inicio = $_GET['fecha_inicio'] ?? date('Y-m-01');
$fecha_fin = $_GET['fecha_fin'] ?? date('Y-m-d');
$tipo = $_GET['tipo'] ?? 'todos';

// Consulta base con filtros
$where = "WHERE m.fecha_movimiento BETWEEN ? AND ?";
$params = [$fecha_inicio, $fecha_fin . ' 23:59:59'];
$param_types = "ss";

if ($tipo !== 'todos') {
    $where .= " AND m.tipo = ?";
    $params[] = $tipo;
    $param_types .= "s";
}

// Total de movimientos
$sql_total = "SELECT COUNT(*) as total, 
                     SUM(CASE WHEN m.tipo = 'entrada' THEN 1 ELSE 0 END) as entradas,
                     SUM(CASE WHEN m.tipo = 'salida' THEN 1 ELSE 0 END) as salidas,
                     SUM(CASE WHEN m.tipo = 'ajuste' THEN 1 ELSE 0 END) as ajustes
              FROM movimientos_inventario m 
              $where";

$stmt_total = $conn->prepare($sql_total);
$stmt_total->bind_param($param_types, ...$params);
$stmt_total->execute();
$result_total = $stmt_total->get_result();
$totales = $result_total->fetch_assoc();

// Movimientos detallados
$sql_detalle = "SELECT m.*, p.nombre as producto_nombre, u.nombre as usuario_nombre 
                FROM movimientos_inventario m 
                JOIN productos p ON m.producto_id = p.id 
                JOIN usuarios u ON m.usuario_id = u.id 
                $where 
                ORDER BY m.fecha_movimiento DESC";

$stmt_detalle = $conn->prepare($sql_detalle);
$stmt_detalle->bind_param($param_types, ...$params);
$stmt_detalle->execute();
$result_detalle = $stmt_detalle->get_result();
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Reportes de Caja - Full Motos Parts</title>
    <link rel="stylesheet" href="../css/estilo.css">
    <style>
        .reporte-header {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 20px;
            border-radius: 10px;
            margin-bottom: 20px;
        }
        .filtros {
            background: #f8f9fa;
            padding: 20px;
            border-radius: 8px;
            margin-bottom: 20px;
        }
        .stats-container {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 15px;
            margin-bottom: 20px;
        }
        .stat-card {
            background: white;
            padding: 20px;
            border-radius: 8px;
            text-align: center;
            box-shadow: 0 2px 4px rgba(0,0,0,0.1);
        }
        .stat-number {
            font-size: 24px;
            font-weight: bold;
            margin: 10px 0;
        }
        .entrada-stat { border-left: 4px solid #28a745; }
        .salida-stat { border-left: 4px solid #dc3545; }
        .ajuste-stat { border-left: 4px solid #ffc107; }
        .total-stat { border-left: 4px solid #007bff; }
        .btn-export {
            background: #28a745;
            color: white;
            padding: 10px 15px;
            text-decoration: none;
            border-radius: 5px;
            margin-left: 10px;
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
            <li class="active"><a href="reportes.php">📊 Reportes Caja</a></li>
            <li><a href="../reportes/index.php">Reportes Generales</a></li>
            <li><a href="../usuario/index.php">Usuarios</a></li>
        </ul>
    </div>
    
    <div class="main-content">
        <div class="reporte-header">
            <h2>📊 Reportes de Caja</h2>
            <p>Análisis detallado de movimientos de inventario</p>
        </div>

        <!-- Filtros -->
        <div class="filtros">
            <form method="GET" action="">
                <div style="display: grid; grid-template-columns: 1fr 1fr 1fr auto; gap: 15px; align-items: end;">
                    <div class="input-group">
                        <label for="fecha_inicio">Fecha Inicio:</label>
                        <input type="date" id="fecha_inicio" name="fecha_inicio" value="<?php echo $fecha_inicio; ?>" required>
                    </div>
                    
                    <div class="input-group">
                        <label for="fecha_fin">Fecha Fin:</label>
                        <input type="date" id="fecha_fin" name="fecha_fin" value="<?php echo $fecha_fin; ?>" required>
                    </div>
                    
                    <div class="input-group">
                        <label for="tipo">Tipo de Movimiento:</label>
                        <select id="tipo" name="tipo">
                            <option value="todos" <?php echo $tipo == 'todos' ? 'selected' : ''; ?>>Todos</option>
                            <option value="entrada" <?php echo $tipo == 'entrada' ? 'selected' : ''; ?>>Entradas</option>
                            <option value="salida" <?php echo $tipo == 'salida' ? 'selected' : ''; ?>>Salidas</option>
                            <option value="ajuste" <?php echo $tipo == 'ajuste' ? 'selected' : ''; ?>>Ajustes</option>
                        </select>
                    </div>
                    
                    <div>
                        <button type="submit" class="btn-primary">🔍 Filtrar</button>
                        <a href="reportes.php" class="btn-secondary">🔄 Limpiar</a>
                    </div>
                </div>
            </form>
        </div>

        <!-- Estadísticas -->
        <div class="stats-container">
            <div class="stat-card total-stat">
                <h4>Total Movimientos</h4>
                <div class="stat-number"><?php echo $totales['total']; ?></div>
                <small>En el período</small>
            </div>
            
            <div class="stat-card entrada-stat">
                <h4>Entradas</h4>
                <div class="stat-number"><?php echo $totales['entradas']; ?></div>
                <small>Ingresos de stock</small>
            </div>
            
            <div class="stat-card salida-stat">
                <h4>Salidas</h4>
                <div class="stat-number"><?php echo $totales['salidas']; ?></div>
                <small>Retiros de stock</small>
            </div>
            
            <div class="stat-card ajuste-stat">
                <h4>Ajustes</h4>
                <div class="stat-number"><?php echo $totales['ajustes']; ?></div>
                <small>Correcciones</small>
            </div>
        </div>

        <!-- Botón Exportar -->
        <div style="text-align: right; margin-bottom: 15px;">
            <a href="exportar_reporte.php?<?php echo http_build_query($_GET); ?>" class="btn-export">
                📄 Exportar a Excel
            </a>
        </div>

        <!-- Tabla de resultados -->
        <div class="table-container">
            <h3>Movimientos Detallados</h3>
            
            <?php if ($result_detalle->num_rows > 0): ?>
            <table>
                <thead>
                    <tr>
                        <th>Fecha/Hora</th>
                        <th>Producto</th>
                        <th>Tipo</th>
                        <th>Cantidad</th>
                        <th>Stock Ant.</th>
                        <th>Stock Nuevo</th>
                        <th>Motivo</th>
                        <th>Usuario</th>
                    </tr>
                </thead>
                <tbody>
                    <?php while($row = $result_detalle->fetch_assoc()): ?>
                    <tr class="<?php 
                        echo $row['tipo'] == 'entrada' ? 'movimiento-entrada' : 
                             ($row['tipo'] == 'salida' ? 'movimiento-salida' : 'movimiento-ajuste'); 
                    ?>">
                        <td><?php echo date('d/m/Y H:i', strtotime($row['fecha_movimiento'])); ?></td>
                        <td><strong><?php echo htmlspecialchars($row['producto_nombre']); ?></strong></td>
                        <td>
                            <span class="badge <?php 
                                echo $row['tipo'] == 'entrada' ? 'badge-success' : 
                                     ($row['tipo'] == 'salida' ? 'badge-danger' : 'badge-warning'); 
                            ?>">
                                <?php echo strtoupper($row['tipo']); ?>
                            </span>
                        </td>
                        <td><?php echo abs($row['cantidad']); ?> unidades</td>
                        <td><?php echo $row['stock_anterior']; ?></td>
                        <td><strong><?php echo $row['stock_nuevo']; ?></strong></td>
                        <td><?php echo htmlspecialchars($row['motivo']); ?></td>
                        <td><?php echo htmlspecialchars($row['usuario_nombre']); ?></td>
                    </tr>
                    <?php endwhile; ?>
                </tbody>
            </table>
            <?php else: ?>
                <div style="background: #f8f9fa; padding: 40px; text-align: center; border-radius: 5px;">
                    <h4>📭 No hay movimientos en este período</h4>
                    <p>No se encontraron movimientos con los filtros seleccionados.</p>
                </div>
            <?php endif; ?>
        </div>
    </div>
</body>
</html>
<?php
$conn->close();
?>