<?php
session_start();
include '../includes/conexion.php';

echo "<h2>DEBUG - Información de Sesión</h2>";
echo "<pre>";
print_r($_SESSION);
echo "</pre>";

// Ver todos los usuarios
$sql = "SELECT * FROM usuarios";
$result = $conn->query($sql);

echo "<h3>Todos los usuarios en la base de datos:</h3>";
echo "<table border='1' style='border-collapse: collapse;'>";
echo "<tr><th>ID</th><th>Usuario</th><th>Nombre</th><th>Rol</th><th>Estado</th><th>Email</th></tr>";
while ($row = $result->fetch_assoc()) {
    $highlight = (isset($_SESSION['usuario']) && $_SESSION['usuario'] == $row['usuario']) ? 'style="background-color: yellow;"' : '';
    echo "<tr $highlight>";
    echo "<td>" . $row['id'] . "</td>";
    echo "<td><strong>" . $row['usuario'] . "</strong></td>";
    echo "<td>" . $row['nombre'] . "</td>";
    echo "<td>" . $row['rol'] . "</td>";
    echo "<td>" . $row['estado'] . "</td>";
    echo "<td>" . $row['email'] . "</td>";
    echo "</tr>";
}
echo "</table>";

$conn->close();
?>