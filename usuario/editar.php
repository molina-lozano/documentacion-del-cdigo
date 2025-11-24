<?php
include '../includes/sesion.php';
include '../includes/conexion.php';

$id = $_GET['id'] ?? 0;
$usuario = null;

// Obtener datos del usuario
$sql = "SELECT * FROM usuarios WHERE id = ?";
$stmt = $conn->prepare($sql);
$stmt->bind_param("i", $id);
$stmt->execute();
$result = $stmt->get_result();
$usuario = $result->fetch_assoc();

if (!$usuario) {
    header("Location: index.php");
    exit();
}

if ($_POST) {
    $nombre = $_POST['nombre'] ?? '';
    $usuario_val = $_POST['usuario'] ?? '';
    $email = $_POST['email'] ?? '';
    $telefono = $_POST['telefono'] ?? '';
    $rol = $_POST['rol'] ?? 'user';
    $estado = $_POST['estado'] ?? 'activo';
    
    // Si se proporciona nueva contraseña
    if (!empty($_POST['password'])) {
        $password = password_hash($_POST['password'], PASSWORD_DEFAULT);
        $sql = "UPDATE usuarios SET nombre=?, usuario=?, contrasena=?, email=?, telefono=?, rol=?, estado=? WHERE id=?";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("sssssssi", $nombre, $usuario_val, $password, $email, $telefono, $rol, $estado, $id);
    } else {
        $sql = "UPDATE usuarios SET nombre=?, usuario=?, email=?, telefono=?, rol=?, estado=? WHERE id=?";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("ssssssi", $nombre, $usuario_val, $email, $telefono, $rol, $estado, $id);
    }
    
    if ($stmt->execute()) {
        header("Location: index.php?success=1");
        exit();
    } else {
        $error = "Error al actualizar el usuario: " . $conn->error;
    }
}
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Editar Usuario</title>
    <link rel="stylesheet" href="../css/estilo.css">
</head>
<body>
    <?php include '../includes/header.php'; ?>
    
    <div class="main-content">
        <h2>Editar Usuario</h2>
        
        <?php if (isset($error)): ?>
            <div class="alert error"><?php echo $error; ?></div>
        <?php endif; ?>
        
        <form method="POST" class="user-form">
            <div class="form-group">
                <label>Nombre:</label>
                <input type="text" name="nombre" value="<?php echo htmlspecialchars($usuario['nombre']); ?>" required>
            </div>
            
            <div class="form-group">
                <label>Usuario:</label>
                <input type="text" name="usuario" value="<?php echo htmlspecialchars($usuario['usuario']); ?>" required>
            </div>
            
            <div class="form-group">
                <label>Email:</label>
                <input type="email" name="email" value="<?php echo htmlspecialchars($usuario['email'] ?? ''); ?>">
            </div>
            
            <div class="form-group">
                <label>Teléfono:</label>
                <input type="text" name="telefono" value="<?php echo htmlspecialchars($usuario['telefono'] ?? ''); ?>">
            </div>
            
            <div class="form-group">
                <label>Nueva Contraseña (dejar en blanco para no cambiar):</label>
                <input type="password" name="password">
            </div>
            
            <div class="form-group">
                <label>Rol:</label>
                <select name="rol">
                    <option value="user" <?php echo ($usuario['rol'] == 'user') ? 'selected' : ''; ?>>Usuario</option>
                    <option value="admin" <?php echo ($usuario['rol'] == 'admin') ? 'selected' : ''; ?>>Administrador</option>
                </select>
            </div>
            
            <div class="form-group">
                <label>Estado:</label>
                <select name="estado">
                    <option value="activo" <?php echo ($usuario['estado'] == 'activo') ? 'selected' : ''; ?>>Activo</option>
                    <option value="inactive" <?php echo ($usuario['estado'] == 'inactive') ? 'selected' : ''; ?>>Inactivo</option>
                </select>
            </div>
            
            <div class="form-actions">
                <button type="submit" class="btn-primary">Actualizar Usuario</button>
                <a href="index.php" class="btn-cancelar">Cancelar</a>
            </div>
        </form>
    </div>
</body>
</html>