<?php
include '../includes/sesion.php';
include '../includes/conexion.php';

echo "<h2>Información del Usuario en Sesión</h2>";
echo "<pre>";
echo "SESSION ID: " . ($_SESSION['usuario_id'] ?? 'No definido') . "\n";
echo "SESSION Rol: " . ($_SESSION['rol'] ?? 'No definido') . "\n";
echo "SESSION Usuario: " . ($_SESSION['usuario'] ?? 'No definido') . "\n";
echo "</pre>";

// Ver todos los usuarios y sus roles
$sql = "SELECT id, usuario, nombre, rol, estado FROM usuarios";
$result = $conn->query($sql);

echo "<h3>Usuarios en la base de datos:</h3>";
echo "<table border='1'>";
echo "<tr><th>ID</th><th>Usuario</th><th>Nombre</th><th>Rol</th><th>Estado</th></tr>";
while ($row = $result->fetch_assoc()) {
    echo "<tr>";
    echo "<td>" . $row['id'] . "</td>";
    echo "<td>" . $row['usuario'] . "</td>";
    echo "<td>" . $row['nombre'] . "</td>";
    echo "<td>" . $row['rol'] . "</td>";
    echo "<td>" . $row['estado'] . "</td>";
    echo "</tr>";
}
echo "</table>";

$conn->close();
?>