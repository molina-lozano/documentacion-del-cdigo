<?php
include '../includes/conexion.php';

echo "<h2>Verificación de Base de Datos</h2>";

// Ver estructura de la tabla
$sql_structure = "DESCRIBE usuarios";
$result_structure = $conn->query($sql_structure);

echo "<h3>Estructura de la tabla usuarios:</h3>";
echo "<table border='1'>";
echo "<tr><th>Campo</th><th>Tipo</th><th>Null</th><th>Key</th><th>Default</th><th>Extra</th></tr>";
while ($row = $result_structure->fetch_assoc()) {
    echo "<tr>";
    echo "<td>" . $row['Field'] . "</td>";
    echo "<td>" . $row['Type'] . "</td>";
    echo "<td>" . $row['Null'] . "</td>";
    echo "<td>" . $row['Key'] . "</td>";
    echo "<td>" . $row['Default'] . "</td>";
    echo "<td>" . $row['Extra'] . "</td>";
    echo "</tr>";
}
echo "</table>";

// Ver datos actuales
$sql_data = "SELECT * FROM usuarios";
$result_data = $conn->query($sql_data);

echo "<h3>Datos actuales en la tabla:</h3>";
echo "<table border='1'>";
if ($result_data->num_rows > 0) {
    // Obtener nombres de columnas
    $fields = $result_data->fetch_fields();
    echo "<tr>";
    foreach ($fields as $field) {
        echo "<th>" . $field->name . "</th>";
    }
    echo "</tr>";
    
    // Reiniciar el resultado para leer los datos
    $result_data->data_seek(0);
    
    while ($row = $result_data->fetch_assoc()) {
        echo "<tr>";
        foreach ($row as $value) {
            echo "<td>" . htmlspecialchars($value) . "</td>";
        }
        echo "</tr>";
    }
} else {
    echo "<tr><td colspan='10'>No hay usuarios</td></tr>";
}
echo "</table>";

$conn->close();
?>