<?php
session_start();
include '../includes/conexion.php';

// Obtener tu usuario actual de la sesión
$tu_usuario = $_SESSION['usuario'] ?? '';

if (empty($tu_usuario)) {
    die("No hay usuario en sesión. Debes iniciar sesión primero.");
}

echo "<h2>Haciendo administrador a: $tu_usuario</h2>";

// Actualizar tu rol a admin
$sql = "UPDATE usuarios SET rol = 'admin' WHERE usuario = ?";
$stmt = $conn->prepare($sql);
$stmt->bind_param("s", $tu_usuario);

if ($stmt->execute()) {
    // Actualizar también la sesión
    $_SESSION['rol'] = 'admin';
    
    echo "<div style='background: green; color: white; padding: 20px;'>";
    echo "✅ ¡Ahora eres administrador!<br>";
    echo "Usuario: $tu_usuario<br>";
    echo "Nuevo rol: admin";
    echo "</div>";
    
    echo "<p><a href='index.php'>Ir a Gestión de Usuarios</a></p>";
} else {
    echo "<div style='background: red; color: white; padding: 20px;'>";
    echo "❌ Error: " . $conn->error;
    echo "</div>";
}

$stmt->close();
$conn->close();
?>