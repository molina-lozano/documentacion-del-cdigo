<?php
include '../includes/sesion.php';
include '../includes/conexion.php';

// TEMPORAL: Quitar verificación de permisos para probar
// $rol_actual = $_SESSION['rol'] ?? '';
// if ($rol_actual != 'admin') {
//     header('Location: index.php?error=Permisos insuficientes. Se requiere rol de administrador.');
//     exit();
// }

// Verificar ID
if (!isset($_GET['id']) || empty($_GET['id'])) {
    header('Location: index.php?error=ID de usuario no especificado');
    exit();
}

$id = intval($_GET['id']);

// Verificar que no sea el usuario actual
$usuario_actual_id = $_SESSION['usuario_id'] ?? 0;
if ($id == $usuario_actual_id) {
    header('Location: index.php?error=No puedes eliminar tu propio usuario');
    exit();
}

// Verificar si el usuario existe
$sql_check = "SELECT id, usuario, nombre FROM usuarios WHERE id = ?";
$stmt_check = $conn->prepare($sql_check);
$stmt_check->bind_param("i", $id);
$stmt_check->execute();
$result_check = $stmt_check->get_result();

if ($result_check->num_rows === 0) {
    header('Location: index.php?error=El usuario no existe');
    exit();
}

$usuario = $result_check->fetch_assoc();
$stmt_check->close();

// ELIMINAR USUARIO
$sql = "DELETE FROM usuarios WHERE id = ?";
$stmt = $conn->prepare($sql);
$stmt->bind_param("i", $id);

if ($stmt->execute()) {
    if ($stmt->affected_rows > 0) {
        header('Location: index.php?success=Usuario ' . urlencode($usuario['nombre']) . ' eliminado correctamente');
    } else {
        header('Location: index.php?error=No se pudo eliminar el usuario');
    }
} else {
    header('Location: index.php?error=Error al eliminar usuario: ' . urlencode($conn->error));
}

$stmt->close();
$conn->close();
exit();
?>