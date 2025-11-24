<?php
include '../includes/sesion.php';
include '../includes/conexion.php';

// Paginación
$pagina = isset($_GET['pagina']) ? (int)$_GET['pagina'] : 1;
$por_pagina = 10;
$inicio = ($pagina > 1) ? ($pagina * $por_pagina - $por_pagina) : 0;

// Contar total de usuarios
$sql_total = "SELECT COUNT(*) as total FROM usuarios";
$resultado_total = $conn->query($sql_total);
$total_usuarios = $resultado_total->fetch_assoc()['total'];
$total_paginas = ceil($total_usuarios / $por_pagina);

// Obtener usuarios con paginación
$sql = "SELECT * FROM usuarios ORDER BY id DESC LIMIT $inicio, $por_pagina";
$result = $conn->query($sql);

// Verificar si hay error en la consulta
if (!$result) {
    die("Error en la consulta: " . $conn->error);
}
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Gestión de Usuarios - Full Motos Parts</title>
    <link rel="stylesheet" href="../css/estilo.css">
    <style>
        .badge {
            padding: 4px 8px;
            border-radius: 4px;
            font-size: 12px;
            font-weight: bold;
        }
        .badge-admin {
            background: #dc3545;
            color: white;
        }
        .badge-user {
            background: #28a745;
            color: white;
        }
        .badge-active {
            background: #28a745;
            color: white;
        }
        .badge-inactive {
            background: #6c757d;
            color: white;
        }
        .btn-edit, .btn-delete {
            padding: 4px 8px;
            margin: 2px;
            text-decoration: none;
            border-radius: 3px;
            font-size: 12px;
            display: inline-block;
        }
        .btn-edit {
            background: #ffc107;
            color: black;
        }
        .btn-delete {
            background: #dc3545;
            color: white;
        }
    </style>
</head>
<body>
    <?php include '../includes/header.php'; ?>
    
    <div class="sidebar">
        <h3>Menú Principal</h3>
        <ul>
            <li><a href="../dashboard.php">Dashboard</a></li>
            <li class="active"><a href="index.php">Gestión de Usuarios</a></li>
        </ul>
    </div>
    
    <div class="main-content">
        <h2>Gestión de Usuarios</h2>
        
        <div class="action-bar">
            <a href="crear.php" class="btn-primary">➕ Nuevo Usuario</a>
            <span class="total-registros">Total: <?php echo $total_usuarios; ?> usuarios</span>
        </div>
        
        <?php if (isset($_GET['success'])): ?>
            <div class="success-message"><?php echo htmlspecialchars($_GET['success']); ?></div>
        <?php endif; ?>
        
        <?php if (isset($_GET['error'])): ?>
            <div class="error-message"><?php echo htmlspecialchars($_GET['error']); ?></div>
        <?php endif; ?>
        
        <?php if ($result->num_rows > 0): ?>
        <div class="table-container">
            <table>
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Nombre</th>
                        <th>Usuario</th>
                        <th>Email</th>
                        <th>Teléfono</th>
                        <th>Rol</th>
                        <th>Estado</th>
                        <th>Fecha Creación</th>
                        <th>Acciones</th>
                    </tr>
                </thead>
                <tbody>
                    <?php while($row = $result->fetch_assoc()): ?>
                    <tr>
                        <td><?php echo $row['id']; ?></td>
                        <td><?php echo htmlspecialchars($row['nombre'] ?? 'N/A'); ?></td>
                        <td><?php echo htmlspecialchars($row['usuario'] ?? 'N/A'); ?></td>
                        <td><?php echo htmlspecialchars($row['email'] ?? 'N/A'); ?></td>
                        <td><?php echo htmlspecialchars($row['telefono'] ?? 'N/A'); ?></td>
                        <td>
                            <td>
                        <?php 
                        $rol = $row['rol'] ?? 'user';
                        // Mostrar exactamente lo que hay en la base de datos
                        $rol_text = $rol;
                        $rol_class = ($rol == 'admin') ? 'badge-admin' : 'badge-user';
                        ?>
                        <span class="badge <?php echo $rol_class; ?>">
                            <?php echo $rol; ?>
                        </span>
                    </td>
                            <span class="badge <?php echo $rol_class; ?>">
                                <?php echo $rol_text; ?>
                            </span>
                        </td>
                        <td>
                            <?php 
                            $estado = $row['estado'] ?? 'activo';
                            $estado_class = ($estado == 'activo') ? 'badge-active' : 'badge-inactive';
                            ?>
                            <span class="badge <?php echo $estado_class; ?>">
                                <?php echo ucfirst($estado); ?>
                            </span>
                        </td>
                        <td>
                            <?php 
                            if (!empty($row['fecha_creacion'])) {
                                echo date('d/m/Y', strtotime($row['fecha_creacion']));
                            } else {
                                echo 'N/A';
                            }
                            ?>
                        </td>
                        <td class="actions">
                            <a href="editar.php?id=<?php echo $row['id']; ?>" class="btn-edit">✏️ Editar</a>
                            <?php if ($row['id'] != ($_SESSION['usuario_id'] ?? 0)): ?>
                            <a href="eliminar.php?id=<?php echo $row['id']; ?>" class="btn-delete" onclick="return confirm('¿Está seguro de eliminar este usuario?')">🗑️ Eliminar</a>
                            <?php endif; ?>
                        </td>
                    </tr>
                    <?php endwhile; ?>
                </tbody>
            </table>
            
            <!-- Paginación -->
            <?php if ($total_paginas > 1): ?>
            <div class="pagination">
                <?php if ($pagina > 1): ?>
                    <a href="?pagina=<?php echo $pagina - 1; ?>">&laquo; Anterior</a>
                <?php endif; ?>
                
                <?php for ($i = 1; $i <= $total_paginas; $i++): ?>
                    <a href="?pagina=<?php echo $i; ?>" class="<?php echo $pagina == $i ? 'active' : ''; ?>">
                        <?php echo $i; ?>
                    </a>
                <?php endfor; ?>
                
                <?php if ($pagina < $total_paginas): ?>
                    <a href="?pagina=<?php echo $pagina + 1; ?>">Siguiente &raquo;</a>
                <?php endif; ?>
            </div>
            <?php endif; ?>
        </div>
        <?php else: ?>
        <div class="no-data">
            <p>No se encontraron usuarios.</p>
            <a href="crear.php" class="btn-primary">➕ Crear primer usuario</a>
        </div>
        <?php endif; ?>
    </div>
    
    <?php $conn->close(); ?>
</body>
</html>