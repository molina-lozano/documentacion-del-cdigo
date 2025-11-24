<?php
include '../includes/sesion.php';
include '../includes/conexion.php';

// Filtros adicionales
$categoria = $_GET['categoria'] ?? '';
$nivel_alerta = $_GET['nivel_alerta'] ?? '';

// Construir consulta base
$sql = "SELECT * FROM productos WHERE stock <= stock_minimo";

// Aplicar filtros
if (!empty($categoria)) {
    $sql .= " AND categoria = '" . $conn->real_escape_string($categoria) . "'";
}

// Filtro por nivel de alerta
if ($nivel_alerta === 'critico') {
    $sql .= " AND stock <= (stock_minimo * 0.5)";
} elseif ($nivel_alerta === 'alto') {
    $sql .= " AND stock > (stock_minimo * 0.5) AND stock <= (stock_minimo * 0.8)";
} elseif ($nivel_alerta === 'medio') {
    $sql .= " AND stock > (stock_minimo * 0.8)";
}

$sql .= " ORDER BY (stock_minimo - stock) DESC, stock ASC";

$result = $conn->query($sql);

// Configurar headers para descarga
if (isset($_GET['descargar'])) {
    header('Content-Type: application/vnd.ms-excel');
    header('Content-Disposition: attachment; filename="reporte_stock_bajo_' . date('Y-m-d') . '.xls"');
}

// Obtener categorías para filtro
$categorias = $conn->query("SELECT DISTINCT categoria FROM productos WHERE categoria != '' ORDER BY categoria");

// Estadísticas
$sql_stats = "SELECT 
    COUNT(*) as total, 
    SUM(stock_minimo - stock) as total_faltante,
    SUM((stock_minimo - stock) * precio) as valor_faltante
    FROM productos WHERE stock <= stock_minimo";

$stats = $conn->query($sql_stats)->fetch_assoc();
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Reporte de Stock Bajo - Full Motos Parts</title>
    <link rel="stylesheet" href="../css/estilo.css">
    <style>
        .nivel-critico { background: #fee !important; }
        .nivel-alto { background: #ffeaa7 !important; }
        .nivel-medio { background: #fff9e6 !important; }
        .badge-critico { background: #e53e3e; color: white; }
        .badge-alto { background: #ed8936; color: white; }
        .badge-medio { background: #f6e05e; color: black; }
        .filtros-container { background: #fff3cd; padding: 15px; border-radius: 8px; margin-bottom: 20px; }
        .filtros-form { display: flex; gap: 15px; align-items: end; flex-wrap: wrap; }
        .form-group { display: flex; flex-direction: column; }
        .btn-excel { background: #28a745; }
        .urgente { animation: pulse 2s infinite; }
        @keyframes pulse {
            0% { background-color: #fee; }
            50% { background-color: #fdd; }
            100% { background-color: #fee; }
        }
    </style>
</head>
<body>
    <?php include '../includes/header.php'; ?>
    
    <div class="sidebar">
        <h3>Menú Principal</h3>
        <ul>
            <li><a href="../dashboard.php">📊 Dashboard</a></li>
            <li><a href="../productos/index.php">📦 Gestión de Productos</a></li>
            <li><a href="index.php">📈 Reportes</a></li>
        </ul>
    </div>
    
    <div class="main-content">
        <div class="report-header">
            <h2>⚠️ Reporte de Stock Bajo</h2>
            <div class="report-actions">
                <a href="?<?php echo http_build_query($_GET); ?>&descargar=1" class="btn-primary btn-excel">
                    📥 Descargar Excel
                </a>
                <a href="index.php" class="btn-secondary">← Volver a Reportes</a>
            </div>
        </div>

        <!-- Filtros -->
        <div class="filtros-container">
            <h3>🔍 Filtros de Búsqueda</h3>
            <form method="GET" class="filtros-form">
                <div class="form-group">
                    <label for="categoria">Categoría:</label>
                    <select name="categoria" id="categoria">
                        <option value="">Todas las categorías</option>
                        <?php while($cat = $categorias->fetch_assoc()): ?>
                            <option value="<?php echo $cat['categoria']; ?>" 
                                <?php echo ($categoria == $cat['categoria']) ? 'selected' : ''; ?>>
                                <?php echo htmlspecialchars($cat['categoria']); ?>
                            </option>
                        <?php endwhile; ?>
                    </select>
                </div>
                
                <div class="form-group">
                    <label for="nivel_alerta">Nivel de Alerta:</label>
                    <select name="nivel_alerta" id="nivel_alerta">
                        <option value="">Todos los niveles</option>
                        <option value="critico" <?php echo ($nivel_alerta == 'critico') ? 'selected' : ''; ?>>🟥 Crítico (< 50%)</option>
                        <option value="alto" <?php echo ($nivel_alerta == 'alto') ? 'selected' : ''; ?>>🟨 Alto (50% - 80%)</option>
                        <option value="medio" <?php echo ($nivel_alerta == 'medio') ? 'selected' : ''; ?>>🟡 Medio (> 80%)</option>
                    </select>
                </div>
                
                <div class="form-group">
                    <button type="submit" class="btn-primary">🔍 Aplicar Filtros</button>
                    <a href="reporte-productos.php" class="btn-secondary">🔄 Limpiar</a>
                </div>
            </form>
        </div>
        
        <!-- Estadísticas -->
        <div class="stats-container">
            <div class="stat-card warning">
                <h3>Productos con Stock Bajo</h3>
                <p class="stat-number"><?php echo $stats['total']; ?></p>
            </div>
            <div class="stat-card danger">
                <h3>Unidades Faltantes</h3>
                <p class="stat-number"><?php echo $stats['total_faltante']; ?></p>
            </div>
            <div class="stat-card">
                <h3>Valor Faltante</h3>
                <p class="stat-number">$<?php echo number_format($stats['valor_faltante'], 2); ?></p>
            </div>
            <div class="stat-card">
                <h3>Fecha del Reporte</h3>
                <p class="stat-number"><?php echo date('d/m/Y'); ?></p>
            </div>
        </div>

        <!-- Alertas -->
        <?php if ($stats['total'] > 10): ?>
        <div class="alert alert-danger">
            ⚠️ <strong>Alerta:</strong> Tienes <?php echo $stats['total']; ?> productos con stock bajo. 
            Considera realizar un pedido de reabastecimiento.
        </div>
        <?php elseif ($stats['total'] > 0): ?>
        <div class="alert alert-warning">
            ℹ️ <strong>Información:</strong> Tienes <?php echo $stats['total']; ?> productos que requieren atención.
        </div>
        <?php endif; ?>

        <!-- Tabla de productos -->
        <?php if ($result->num_rows > 0): ?>
        <div class="table-container">
            <table>
                <thead>
                    <tr>
                        <th>#</th>
                        <th>Código</th>
                        <th>Producto</th>
                        <th>Categoría</th>
                        <th>Marca</th>
                        <th>Stock Actual</th>
                        <th>Stock Mínimo</th>
                        <th>Faltante</th>
                        <th>Nivel</th>
                        <th>Precio Unit.</th>
                        <th>Acción Requerida</th>
                    </tr>
                </thead>
                <tbody>
                    <?php 
                    $contador = 0;
                    while($producto = $result->fetch_assoc()): 
                        $contador++;
                        $faltante = $producto['stock_minimo'] - $producto['stock'];
                        $porcentaje = ($producto['stock'] / $producto['stock_minimo']) * 100;
                        $valor_faltante = $faltante * $producto['precio'];
                        
                        // Determinar nivel de alerta
                        if ($porcentaje <= 50) {
                            $nivel = 'Crítico';
                            $clase_fila = 'nivel-critico';
                            $badge_class = 'badge-critico';
                            $accion = 'URGENTE - Reabastecer inmediatamente';
                            $clase_urgente = 'urgente';
                        } elseif ($porcentaje <= 80) {
                            $nivel = 'Alto';
                            $clase_fila = 'nivel-alto';
                            $badge_class = 'badge-alto';
                            $accion = 'Reabastecer pronto';
                            $clase_urgente = '';
                        } else {
                            $nivel = 'Medio';
                            $clase_fila = 'nivel-medio';
                            $badge_class = 'badge-medio';
                            $accion = 'Monitorear';
                            $clase_urgente = '';
                        }
                    ?>
                    <tr class="<?php echo $clase_fila . ' ' . $clase_urgente; ?>">
                        <td><?php echo $contador; ?></td>
                        <td><strong><?php echo htmlspecialchars($producto['codigo']); ?></strong></td>
                        <td><?php echo htmlspecialchars($producto['nombre']); ?></td>
                        <td><?php echo htmlspecialchars($producto['categoria']); ?></td>
                        <td><?php echo htmlspecialchars($producto['marca']); ?></td>
                        <td><strong><?php echo $producto['stock']; ?></strong></td>
                        <td><?php echo $producto['stock_minimo']; ?></td>
                        <td>
                            <span style="color: #e53e3e; font-weight: bold;">
                                -<?php echo $faltante; ?>
                            </span>
                        </td>
                        <td>
                            <span class="badge <?php echo $badge_class; ?>">
                                <?php echo number_format($porcentaje, 1); ?>%
                            </span>
                            <br>
                            <small><?php echo $nivel; ?></small>
                        </td>
                        <td>$<?php echo number_format($producto['precio'], 2); ?></td>
                        <td>
                            <small><?php echo $accion; ?></small>
                            <br>
                            <small><strong>Valor: $<?php echo number_format($valor_faltante, 2); ?></strong></small>
                        </td>
                    </tr>
                    <?php endwhile; ?>
                </tbody>
                <tfoot>
                    <tr style="background: #343a40; color: white; font-weight: bold;">
                        <td colspan="7">TOTALES</td>
                        <td>-<?php echo $stats['total_faltante']; ?></td>
                        <td>-</td>
                        <td>-</td>
                        <td>$<?php echo number_format($stats['valor_faltante'], 2); ?></td>
                    </tr>
                </tfoot>
            </table>
        </div>

        <!-- Resumen de acciones -->
        <div class="stats-container" style="margin-top: 20px;">
            <div class="stat-card danger">
                <h3>Productos Críticos</h3>
                <p class="stat-number">
                    <?php 
                    $criticos = $conn->query("SELECT COUNT(*) as total FROM productos WHERE stock <= (stock_minimo * 0.5)")->fetch_assoc()['total'];
                    echo $criticos;
                    ?>
                </p>
            </div>
            <div class="stat-card warning">
                <h3>Productos en Alerta Alta</h3>
                <p class="stat-number">
                    <?php 
                    $altos = $conn->query("SELECT COUNT(*) as total FROM productos WHERE stock > (stock_minimo * 0.5) AND stock <= (stock_minimo * 0.8)")->fetch_assoc()['total'];
                    echo $altos;
                    ?>
                </p>
            </div>
            <div class="stat-card">
                <h3>Productos en Observación</h3>
                <p class="stat-number">
                    <?php 
                    $medios = $conn->query("SELECT COUNT(*) as total FROM productos WHERE stock > (stock_minimo * 0.8) AND stock <= stock_minimo")->fetch_assoc()['total'];
                    echo $medios;
                    ?>
                </p>
            </div>
        </div>

        <?php else: ?>
        <div class="no-data">
            <div style="text-align: center; padding: 40px; background: #d4edda; border-radius: 8px;">
                <h3 style="color: #155724;">✅ ¡Excelente!</h3>
                <p style="font-size: 18px; color: #155724;">No hay productos con stock bajo en este momento.</p>
                <p><small>El inventario se encuentra en niveles óptimos.</small></p>
            </div>
        </div>
        <?php endif; ?>
    </div>
    
    <?php $conn->close(); ?>
</body>
</html>