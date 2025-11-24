<?php
include '../includes/sesion.php';
include '../includes/conexion.php';

// Procesar eliminación múltiple
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['eliminar_seleccionados'])) {
    if (isset($_POST['productos_seleccionados']) && is_array($_POST['productos_seleccionados'])) {
        $ids_eliminar = array_map('intval', $_POST['productos_seleccionados']);
        $ids_string = implode(',', $ids_eliminar);
        
        $sql = "DELETE FROM productos WHERE id IN ($ids_string)";
        if ($conn->query($sql)) {
            $success_message = count($ids_eliminar) . " producto(s) eliminado(s) correctamente.";
            // Redirigir para evitar reenvío
            header("Location: index.php?success=1&count=" . count($ids_eliminar));
            exit();
        } else {
            $error_message = "Error al eliminar los productos: " . $conn->error;
        }
    } else {
        $error_message = "No se seleccionaron productos para eliminar.";
    }
}

// Mostrar mensaje de éxito después de redirección
if (isset($_GET['success']) && $_GET['success'] == 1) {
    $count = isset($_GET['count']) ? intval($_GET['count']) : 0;
    $success_message = $count . " producto(s) eliminado(s) correctamente.";
}

// Búsqueda y filtrado
$busqueda = "";
$where = "";

if (isset($_GET['busqueda']) && !empty($_GET['busqueda'])) {
    $busqueda = $conn->real_escape_string($_GET['busqueda']);
    $where = "WHERE nombre LIKE '%$busqueda%' OR marca LIKE '%$busqueda%' OR categoria LIKE '%$busqueda%'";
}

// Ordenamiento
$orden = isset($_GET['orden']) ? $_GET['orden'] : 'nombre';
$orden_valido = ['nombre', 'marca', 'categoria', 'precio', 'stock', 'fecha_creacion'];
$orden = in_array($orden, $orden_valido) ? $orden : 'nombre';

$sql = "SELECT * FROM productos $where ORDER BY $orden";
$result = $conn->query($sql);
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Gestión de Productos - Full Motos Parts</title>
    <link rel="stylesheet" href="../css/estilo.css">
    <style>
        .bulk-actions {
            background: #f8f9fa;
            padding: 15px;
            margin-bottom: 20px;
            border-radius: 5px;
            border: 1px solid #ddd;
        }
        .select-all-container {
            margin-bottom: 10px;
            display: flex;
            align-items: center;
            gap: 10px;
        }
        .checkbox-column {
            width: 40px;
            text-align: center;
        }
        #contadorSeleccionados {
            font-weight: bold;
            color: #d9534f;
            margin-left: 10px;
        }
        .btn-bulk {
            padding: 10px 20px;
            background: #d9534f;
            color: white;
            border: none;
            border-radius: 4px;
            cursor: pointer;
            font-size: 14px;
        }
        .btn-bulk:hover {
            background: #c9302c;
        }
        .btn-bulk:disabled {
            background: #cccccc;
            cursor: not-allowed;
        }
        .bulk-form {
            display: flex;
            align-items: center;
            gap: 15px;
            flex-wrap: wrap;
        }
    </style>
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
    
    <div class="main-content">
        <h2>Gestión de Productos</h2>
        
        <!-- Mensajes de éxito/error -->
        <?php if (isset($success_message)): ?>
            <div class="success-message">
                <?php echo $success_message; ?>
            </div>
        <?php endif; ?>
        
        <?php if (isset($error_message)): ?>
            <div class="error-message">
                <?php echo $error_message; ?>
            </div>
        <?php endif; ?>
        
        <div class="action-bar">
            <a href="crear.php" class="btn-primary">Nuevo Producto</a>
            
            <form method="GET" action="" class="search-form">
                <input type="text" name="busqueda" placeholder="Buscar productos..." value="<?php echo htmlspecialchars($busqueda); ?>">
                <button type="submit">Buscar</button>
            </form>
        </div>
        
        <?php if ($result->num_rows > 0): ?>
        <!-- Acciones grupales -->
        <div class="bulk-actions">
            <div class="bulk-form">
                <div class="select-all-container">
                    <input type="checkbox" id="selectAll">
                    <label for="selectAll"><strong>Seleccionar todos</strong></label>
                    <span id="contadorSeleccionados"></span>
                </div>
                
                <form method="POST" action="" id="bulkForm" style="display: inline;">
                    <button type="submit" name="eliminar_seleccionados" value="1" id="btnEliminar" class="btn-bulk" disabled>
                        🗑️ Eliminar seleccionados
                    </button>
                </form>
            </div>
        </div>
        
        <div class="table-container">
            <form method="POST" action="" id="mainForm">
                <table>
                    <thead>
                        <tr>
                            <th class="checkbox-column">
                                <input type="checkbox" id="selectAllHeader">
                            </th>
                            <th>ID</th>
                            <th><a href="?orden=nombre">Nombre</a></th>
                            <th><a href="?orden=marca">Marca</a></th>
                            <th><a href="?orden=categoria">Categoría</a></th>
                            <th><a href="?orden=precio">Precio</a></th>
                            <th><a href="?orden=stock">Stock</a></th>
                            <th>Acciones</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php while($row = $result->fetch_assoc()): ?>
                        <tr>
                            <td class="checkbox-column">
                                <input type="checkbox" name="productos_seleccionados[]" value="<?php echo $row['id']; ?>" class="product-checkbox">
                            </td>
                            <td><?php echo $row['id']; ?></td>
                            <td><?php echo htmlspecialchars($row['nombre']); ?></td>
                            <td><?php echo htmlspecialchars($row['marca']); ?></td>
                            <td><?php echo htmlspecialchars($row['categoria']); ?></td>
                            <td>$<?php echo number_format($row['precio'], 2); ?></td>
                            <td>
                                <span class="<?php echo $row['stock'] <= 5 ? 'low-stock' : 'ok-stock'; ?>">
                                    <?php echo $row['stock']; ?>
                                </span>
                            </td>
                            <td class="actions">
                                <a href="editar.php?id=<?php echo $row['id']; ?>" class="btn-edit">Editar</a>
                                <a href="eliminar.php?id=<?php echo $row['id']; ?>" class="btn-delete">Eliminar</a>
                            </td>
                        </tr>
                        <?php endwhile; ?>
                    </tbody>
                </table>
            </form>
        </div>
        <?php else: ?>
        <div class="no-data">
            <p>No se encontraron productos.</p>
        </div>
        <?php endif; ?>
    </div>
    
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            const selectAllHeader = document.getElementById('selectAllHeader');
            const selectAll = document.getElementById('selectAll');
            const checkboxes = document.querySelectorAll('.product-checkbox');
            const btnEliminar = document.getElementById('btnEliminar');
            const contador = document.getElementById('contadorSeleccionados');
            const mainForm = document.getElementById('mainForm');
            const bulkForm = document.getElementById('bulkForm');

            // Función para actualizar contador y botón
            function actualizarEstado() {
                const seleccionados = document.querySelectorAll('.product-checkbox:checked').length;
                
                contador.textContent = seleccionados > 0 ? seleccionados + ' producto(s) seleccionado(s)' : '';
                btnEliminar.disabled = seleccionados === 0;
                
                // Actualizar checkboxes "Seleccionar todos"
                const allChecked = seleccionados === checkboxes.length;
                selectAll.checked = allChecked;
                selectAllHeader.checked = allChecked;
            }

            // Seleccionar/deseleccionar todos desde el header
            selectAllHeader.addEventListener('change', function() {
                checkboxes.forEach(checkbox => {
                    checkbox.checked = this.checked;
                });
                actualizarEstado();
            });

            // Seleccionar/deseleccionar todos desde el label
            selectAll.addEventListener('change', function() {
                checkboxes.forEach(checkbox => {
                    checkbox.checked = this.checked;
                });
                actualizarEstado();
            });

            // Evento para checkboxes individuales
            checkboxes.forEach(checkbox => {
                checkbox.addEventListener('change', actualizarEstado);
            });

            // Manejar el envío del formulario de eliminación
            bulkForm.addEventListener('submit', function(e) {
                const seleccionados = document.querySelectorAll('.product-checkbox:checked').length;
                
                if (seleccionados === 0) {
                    e.preventDefault();
                    alert('Por favor selecciona al menos un producto.');
                    return;
                }
                
                if (!confirm(`¿Estás seguro de que deseas eliminar ${seleccionados} producto(s)?\n\nEsta acción no se puede deshacer.`)) {
                    e.preventDefault();
                }
            });

            // Copiar los checkboxes seleccionados al formulario de eliminación
            bulkForm.addEventListener('submit', function(e) {
                const seleccionados = document.querySelectorAll('.product-checkbox:checked');
                seleccionados.forEach(checkbox => {
                    const hiddenInput = document.createElement('input');
                    hiddenInput.type = 'hidden';
                    hiddenInput.name = 'productos_seleccionados[]';
                    hiddenInput.value = checkbox.value;
                    bulkForm.appendChild(hiddenInput);
                });
            });

            // Inicializar estado
            actualizarEstado();

            // Debug: mostrar en consola los checkboxes
            console.log('Checkboxes encontrados:', checkboxes.length);
        });
    </script>
    
    <?php $conn->close(); ?>
</body>
</html>