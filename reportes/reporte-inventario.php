<?php
include '../includes/sesion.php';
include '../includes/conexion.php';

// Configurar headers para descarga Excel
if (isset($_GET['descargar'])) {
    header('Content-Type: application/vnd.ms-excel');
    header('Content-Disposition: attachment; filename="reporte_inventario_' . date('Y-m-d') . '.xls"');
    header('Pragma: no-cache');
    header('Expires: 0');
}

// Filtros
$categoria = $_GET['categoria'] ?? '';
$marca = $_GET['marca'] ?? '';
$stock_filter = $_GET['stock_filter'] ?? '';

// Construir consulta base con filtros
$sql_where = " WHERE 1=1";
$params = [];
$types = '';

if (!empty($categoria)) {
    $sql_where .= " AND categoria = ?";
    $params[] = $categoria;
    $types .= 's';
}

if (!empty($marca)) {
    $sql_where .= " AND marca = ?";
    $params[] = $marca;
    $types .= 's';
}

if ($stock_filter === 'bajo') {
    $sql_where .= " AND stock <= stock_minimo";
} elseif ($stock_filter === 'medio') {
    $sql_where .= " AND stock > stock_minimo AND stock <= (stock_minimo * 2)";
} elseif ($stock_filter === 'alto') {
    $sql_where .= " AND stock > (stock_minimo * 2)";
}

// Consulta para productos
$sql = "SELECT * FROM productos" . $sql_where . " ORDER BY nombre ASC";

// Preparar y ejecutar consulta
if (!empty($params)) {
    $stmt = $conn->prepare($sql);
    if ($types) {
        $stmt->bind_param($types, ...$params);
    }
    $stmt->execute();
    $result = $stmt->get_result();
} else {
    $result = $conn->query($sql);
}

// INICIALIZAR VARIABLES DE TOTALES
$total_valor_filtrado = 0;
$total_stock_filtrado = 0;

// Estadísticas del inventario CON FILTROS
$sql_stats = "SELECT 
    COUNT(*) as total_productos,
    COALESCE(SUM(stock), 0) as total_unidades,
    COALESCE(SUM(precio * stock), 0) as valor_total,
    SUM(CASE WHEN stock <= stock_minimo THEN 1 ELSE 0 END) as productos_bajo_stock,
    COALESCE(AVG(precio), 0) as precio_promedio
    FROM productos" . $sql_where;

if (!empty($params)) {
    $stmt_stats = $conn->prepare($sql_stats);
    if ($types) {
        $stmt_stats->bind_param($types, ...$params);
    }
    $stmt_stats->execute();
    $stats_result = $stmt_stats->get_result();
    $stats = $stats_result->fetch_assoc();
    $stmt_stats->close();
} else {
    $stats_result = $conn->query($sql_stats);
    $stats = $stats_result->fetch_assoc();
}

// Obtener categorías y marcas para los filtros
$categorias = $conn->query("SELECT DISTINCT categoria FROM productos WHERE categoria != '' ORDER BY categoria");
$marcas = $conn->query("SELECT DISTINCT marca FROM productos WHERE marca != '' ORDER BY marca");

// Si es descarga Excel, mostrar solo tabla simple
if (isset($_GET['descargar'])) {
    ?>
    <table border="1">
        <tr>
            <th>Código</th>
            <th>Producto</th>
            <th>Categoría</th>
            <th>Marca</th>
            <th>Precio</th>
            <th>Stock Actual</th>
            <th>Stock Mínimo</th>
            <th>Estado</th>
            <th>Valor Total</th>
        </tr>
        <?php if ($result->num_rows > 0): ?>
            <?php 
            $excel_total_stock = 0;
            $excel_total_valor = 0;
            ?>
            <?php while($producto = $result->fetch_assoc()): 
                // Asegurar que todos los campos existan
                $producto['codigo'] = $producto['codigo'] ?? 'N/A';
                $producto['nombre'] = $producto['nombre'] ?? 'Sin nombre';
                $producto['categoria'] = $producto['categoria'] ?? 'Sin categoría';
                $producto['marca'] = $producto['marca'] ?? 'Sin marca';
                $producto['precio'] = $producto['precio'] ?? 0;
                $producto['stock'] = $producto['stock'] ?? 0;
                $producto['stock_minimo'] = $producto['stock_minimo'] ?? 0;
                
                $valor_total = $producto['precio'] * $producto['stock'];
                $excel_total_stock += $producto['stock'];
                $excel_total_valor += $valor_total;
                
                if ($producto['stock'] <= $producto['stock_minimo']) {
                    $estado_stock = 'Bajo Stock';
                } elseif ($producto['stock'] <= ($producto['stock_minimo'] * 2)) {
                    $estado_stock = 'Stock Medio';
                } else {
                    $estado_stock = 'Stock Óptimo';
                }
            ?>
            <tr>
                <td><?php echo htmlspecialchars($producto['codigo']); ?></td>
                <td><?php echo htmlspecialchars($producto['nombre']); ?></td>
                <td><?php echo htmlspecialchars($producto['categoria']); ?></td>
                <td><?php echo htmlspecialchars($producto['marca']); ?></td>
                <td>$<?php echo number_format($producto['precio'], 2); ?></td>
                <td><?php echo $producto['stock']; ?></td>
                <td><?php echo $producto['stock_minimo']; ?></td>
                <td><?php echo $estado_stock; ?></td>
                <td>$<?php echo number_format($valor_total, 2); ?></td>
            </tr>
            <?php endwhile; ?>
            <tr style="background: #343a40; color: white; font-weight: bold;">
                <td colspan="5">TOTALES</td>
                <td><?php echo number_format($excel_total_stock); ?></td>
                <td>-</td>
                <td>-</td>
                <td>$<?php echo number_format($excel_total_valor, 2); ?></td>
            </tr>
        <?php else: ?>
            <tr>
                <td colspan="9">No se encontraron productos con los filtros aplicados</td>
            </tr>
            <tr style="background: #343a40; color: white; font-weight: bold;">
                <td colspan="5">TOTALES</td>
                <td>0</td>
                <td>-</td>
                <td>-</td>
                <td>$0.00</td>
            </tr>
        <?php endif; ?>
    </table>
    <?php
    exit;
}
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Reporte de Inventario - Full Motos Parts</title>
    <link rel="stylesheet" href="../css/estilo.css">
    <style>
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
        .stock-bajo { background: #fee !important; }
        .stock-optimo { background: #efe !important; }
        .badge { 
            padding: 4px 8px; 
            border-radius: 4px; 
            font-size: 12px; 
            font-weight: bold; 
        }
        .badge-success { background: #28a745; color: white; }
        .badge-warning { background: #ffc107; color: black; }
        .badge-danger { background: #dc3545; color: white; }
        
        /* Estilos específicos para el reporte */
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
        
        .table-container {
            overflow-x: auto;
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
                <h2>📦 Reporte Completo de Inventario</h2>
                <div class="report-actions">
                    <a href="?<?php echo http_build_query($_GET); ?>&descargar=1" class="btn-excel">
                        📥 Descargar Excel
                    </a>
                    <a href="index.php" class="btn-secondary">← Volver a Reportes</a>
                </div>
            </div>

            <!-- Estadísticas -->
            <div class="stats-container">
                <div class="stat-card">
                    <h3>Total Productos</h3>
                    <p class="stat-number"><?php echo $stats['total_productos']; ?></p>
                </div>
                <div class="stat-card">
                    <h3>Total Unidades</h3>
                    <p class="stat-number"><?php echo number_format($stats['total_unidades']); ?></p>
                </div>
                <div class="stat-card">
                    <h3>Valor Total</h3>
                    <p class="stat-number">$<?php echo number_format($stats['valor_total'], 2); ?></p>
                </div>
                <div class="stat-card <?php echo $stats['productos_bajo_stock'] > 0 ? 'warning' : ''; ?>">
                    <h3>Bajo Stock</h3>
                    <p class="stat-number"><?php echo $stats['productos_bajo_stock']; ?></p>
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
                                <option value="<?php echo $cat['categoria']; ?>" <?php echo ($categoria == $cat['categoria']) ? 'selected' : ''; ?>>
                                    <?php echo htmlspecialchars($cat['categoria']); ?>
                                </option>
                            <?php endwhile; ?>
                        </select>
                    </div>
                    
                    <div class="form-group">
                        <label for="marca">Marca:</label>
                        <select name="marca" id="marca">
                            <option value="">Todas las marcas</option>
                            <?php while($mar = $marcas->fetch_assoc()): ?>
                                <option value="<?php echo $mar['marca']; ?>" <?php echo ($marca == $mar['marca']) ? 'selected' : ''; ?>>
                                    <?php echo htmlspecialchars($mar['marca']); ?>
                                </option>
                            <?php endwhile; ?>
                        </select>
                    </div>
                    
                    <div class="form-group">
                        <label for="stock_filter">Nivel de Stock:</label>
                        <select name="stock_filter" id="stock_filter">
                            <option value="">Todos</option>
                            <option value="bajo" <?php echo ($stock_filter == 'bajo') ? 'selected' : ''; ?>>Bajo Stock</option>
                            <option value="medio" <?php echo ($stock_filter == 'medio') ? 'selected' : ''; ?>>Stock Medio</option>
                            <option value="alto" <?php echo ($stock_filter == 'alto') ? 'selected' : ''; ?>>Stock Alto</option>
                        </select>
                    </div>
                    
                    <div class="form-group">
                        <button type="submit" class="btn-primary">🔍 Aplicar Filtros</button>
                        <a href="reporte-inventario.php" class="btn-secondary">🔄 Limpiar</a>
                    </div>
                </form>
            </div>

            <!-- Tabla de productos -->
            <div class="table-container">
                <table>
                    <thead>
                        <tr>
                            <th>Código</th>
                            <th>Producto</th>
                            <th>Categoría</th>
                            <th>Marca</th>
                            <th>Precio</th>
                            <th>Stock Actual</th>
                            <th>Stock Mínimo</th>
                            <th>Estado</th>
                            <th>Valor Total</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if ($result->num_rows > 0): ?>
                            <?php while($producto = $result->fetch_assoc()): 
                                // Asegurar que todos los campos existan
                                $producto['codigo'] = $producto['codigo'] ?? 'N/A';
                                $producto['nombre'] = $producto['nombre'] ?? 'Sin nombre';
                                $producto['categoria'] = $producto['categoria'] ?? 'Sin categoría';
                                $producto['marca'] = $producto['marca'] ?? 'Sin marca';
                                $producto['precio'] = $producto['precio'] ?? 0;
                                $producto['stock'] = $producto['stock'] ?? 0;
                                $producto['stock_minimo'] = $producto['stock_minimo'] ?? 0;
                                
                                $valor_total = $producto['precio'] * $producto['stock'];
                                $total_valor_filtrado += $valor_total;
                                $total_stock_filtrado += $producto['stock'];
                                $estado_stock = '';
                                $clase_fila = '';
                                $badge_class = '';
                                
                                if ($producto['stock'] <= $producto['stock_minimo']) {
                                    $estado_stock = 'Bajo Stock';
                                    $clase_fila = 'stock-bajo';
                                    $badge_class = 'badge-danger';
                                } elseif ($producto['stock'] <= ($producto['stock_minimo'] * 2)) {
                                    $estado_stock = 'Stock Medio';
                                    $badge_class = 'badge-warning';
                                } else {
                                    $estado_stock = 'Stock Óptimo';
                                    $clase_fila = 'stock-optimo';
                                    $badge_class = 'badge-success';
                                }
                            ?>
                            <tr class="<?php echo $clase_fila; ?>">
                                <td><?php echo htmlspecialchars($producto['codigo']); ?></td>
                                <td><?php echo htmlspecialchars($producto['nombre']); ?></td>
                                <td><?php echo htmlspecialchars($producto['categoria']); ?></td>
                                <td><?php echo htmlspecialchars($producto['marca']); ?></td>
                                <td>$<?php echo number_format($producto['precio'], 2); ?></td>
                                <td><?php echo $producto['stock']; ?></td>
                                <td><?php echo $producto['stock_minimo']; ?></td>
                                <td>
                                    <span class="badge <?php echo $badge_class; ?>">
                                        <?php echo $estado_stock; ?>
                                    </span>
                                </td>
                                <td>$<?php echo number_format($valor_total, 2); ?></td>
                            </tr>
                            <?php endwhile; ?>
                        <?php else: ?>
                            <tr>
                                <td colspan="9" style="text-align: center; padding: 20px;">
                                    No se encontraron productos con los filtros aplicados
                                </td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                    <tfoot>
                        <tr style="background: #343a40; color: white; font-weight: bold;">
                            <td colspan="5">TOTALES</td>
                            <td><?php echo number_format($total_stock_filtrado); ?></td>
                            <td>-</td>
                            <td>-</td>
                            <td>$<?php echo number_format($total_valor_filtrado, 2); ?></td>
                        </tr>
                    </tfoot>
                </table>
            </div>

            <!-- Resumen -->
            <div class="stats-container" style="margin-top: 20px;">
                <div class="stat-card">
                    <h3>Productos Listados</h3>
                    <p class="stat-number"><?php echo $result->num_rows; ?></p>
                </div>
                <div class="stat-card">
                    <h3>Precio Promedio</h3>
                    <p class="stat-number">$<?php echo number_format($stats['precio_promedio'], 2); ?></p>
                </div>
                <div class="stat-card">
                    <h3>Fecha de Reporte</h3>
                    <p class="stat-number"><?php echo date('d/m/Y'); ?></p>
                </div>
            </div>
        </div>
    </div>

    <?php 
    // Cerrar conexión
    if (isset($stmt)) $stmt->close();
    $conn->close(); 
    ?>
</body>
</html>