<?php
include '../includes/sesion.php';
include '../includes/conexion.php';

// Verificar conexión
if ($conn->connect_error) {
    die("Error de conexión: " . $conn->connect_error);
}

// Obtener movimientos recientes de caja - ADAPTADO A TU ESTRUCTURA
$sql = "SELECT m.*, p.nombre as producto_nombre, u.nombre as usuario_nombre 
        FROM movimientos_inventario m 
        JOIN productos p ON m.producto_id = p.id 
        JOIN usuarios u ON m.usuario_id = u.id 
        ORDER BY m.fecha_movimiento DESC 
        LIMIT 50";

$result = $conn->query($sql);

// VERIFICAR SI LA CONSULTA FALLÓ
if ($result === false) {
    die("Error en la consulta: " . $conn->error);
}

// Obtener total de ventas del día (solo tipo 'salida')
$sql_ventas_hoy = "SELECT COUNT(*) as ventas_hoy FROM movimientos_inventario 
                   WHERE DATE(fecha_movimiento) = CURDATE() AND tipo = 'salida'";
$result_ventas_hoy = $conn->query($sql_ventas_hoy);

if ($result_ventas_hoy === false) {
    $ventas_hoy = 0;
} else {
    $row_ventas_hoy = $result_ventas_hoy->fetch_assoc();
    $ventas_hoy = $row_ventas_hoy['ventas_hoy'] ?? 0;
}

// Obtener total de movimientos del mes
$sql_movimientos_mes = "SELECT COUNT(*) as movimientos_mes FROM movimientos_inventario 
                       WHERE MONTH(fecha_movimiento) = MONTH(CURDATE()) 
                       AND YEAR(fecha_movimiento) = YEAR(CURDATE())";
$result_movimientos_mes = $conn->query($sql_movimientos_mes);

if ($result_movimientos_mes === false) {
    $movimientos_mes = 0;
} else {
    $row_movimientos_mes = $result_movimientos_mes->fetch_assoc();
    $movimientos_mes = $row_movimientos_mes['movimientos_mes'] ?? 0;
}
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Caja - Full Motos Parts</title>
    <link rel="stylesheet" href="../css/estilo.css">
    <style>
        .caja-header {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 20px;
            border-radius: 10px;
            margin-bottom: 20px;
            text-align: center;
        }
        .caja-actions {
            display: flex;
            gap: 15px;
            margin-bottom: 20px;
            justify-content: center;
        }
        .btn-entrada {
            background: #28a745;
            color: white;
            padding: 12px 25px;
            text-decoration: none;
            border-radius: 5px;
            font-weight: bold;
        }
        .btn-salida {
            background: #dc3545;
            color: white;
            padding: 12px 25px;
            text-decoration: none;
            border-radius: 5px;
            font-weight: bold;
        }
        .btn-ajuste {
            background: #ffc107;
            color: black;
            padding: 12px 25px;
            text-decoration: none;
            border-radius: 5px;
            font-weight: bold;
        }
        .movimiento-entrada {
            border-left: 4px solid #28a745;
            background: #f8fff9;
        }
        .movimiento-salida {
            border-left: 4px solid #dc3545;
            background: #fff8f8;
        }
        .movimiento-ajuste {
            border-left: 4px solid #ffc107;
            background: #fffef0;
        }
        .stats-ventas {
            display: flex;
            gap: 20px;
            margin-bottom: 20px;
        }
        .stat-venta {
            flex: 1;
            background: white;
            padding: 20px;
            border-radius: 8px;
            box-shadow: 0 2px 4px rgba(0,0,0,0.1);
            text-align: center;
        }
        .stat-venta h4 {
            margin: 0 0 10px 0;
            color: #666;
        }
        .stat-venta .monto {
            font-size: 24px;
            font-weight: bold;
            color: #28a745;
        }
        .stock-info {
            font-size: 12px;
            color: #666;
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
            <li class="active"><a href="index.php">📦 Caja</a></li>
            <li><a href="../reportes/index.php">Reportes</a></li>
            <li><a href="../usuario/index.php">Usuarios</a></li>
        </ul>
    </div>
    
    <div class="main-content">
        <div class="caja-header">
            <h2>📦 Control de Inventario</h2>
            <p>Gestión de movimientos de stock</p>
        </div>
        
        <!-- Estadísticas -->
        <div class="stats-ventas">
            <div class="stat-venta">
                <h4>Ventas Hoy</h4>
                <div class="monto"><?php echo $ventas_hoy; ?></div>
                <small>movimientos de salida</small>
            </div>
            <div class="stat-venta">
                <h4>Movimientos Este Mes</h4>
                <div class="monto"><?php echo $movimientos_mes; ?></div>
                <small>total de operaciones</small>
            </div>
        </div>
        
        <div class="caja-actions">
            <a href="entrada.php" class="btn-entrada">➕ Entrada</a>
            <a href="salida.php" class="btn-salida">➖ Salida</a>
            <a href="ajuste.php" class="btn-ajuste">📊 Ajuste</a>
        </div>
        
        <div class="table-container">
            <h3>📋 Historial de Movimientos</h3>
            
            <?php if ($result->num_rows > 0): ?>
            <table>
                <thead>
                    <tr>
                        <th>Fecha</th>
                        <th>Producto</th>
                        <th>Tipo</th>
                        <th>Cantidad</th>
                        <th>Stock Anterior</th>
                        <th>Stock Nuevo</th>
                        <th>Motivo</th>
                        <th>Usuario</th>
                    </tr>
                </thead>
                <tbody>
                    <?php while($row = $result->fetch_assoc()): ?>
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
                        <td>
                            <?php echo abs($row['cantidad']); ?> unidades
                            <?php if($row['tipo'] == 'salida'): ?>
                                <div class="stock-info">➖ Salida</div>
                            <?php elseif($row['tipo'] == 'entrada'): ?>
                                <div class="stock-info">➕ Entrada</div>
                            <?php else: ?>
                                <div class="stock-info">⚡ Ajuste</div>
                            <?php endif; ?>
                        </td>
                        <td><?php echo $row['stock_anterior']; ?> unidades</td>
                        <td><strong><?php echo $row['stock_nuevo']; ?> unidades</strong></td>
                        <td><?php echo htmlspecialchars($row['motivo']); ?></td>
                        <td><?php echo htmlspecialchars($row['usuario_nombre']); ?></td>
                    </tr>
                    <?php endwhile; ?>
                </tbody>
            </table>
            <?php else: ?>
                <div style="background: #f8f9fa; padding: 20px; text-align: center; border-radius: 5px;">
                    <h4>📭 No hay movimientos registrados</h4>
                    <p>Comienza registrando una entrada, salida o ajuste de productos.</p>
                </div>
            <?php endif; ?>
        </div>
        
    </div>
</body>
</html>
<?php
$conn->close();
?>