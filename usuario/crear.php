<?php
include '../includes/sesion.php';
include '../includes/conexion.php';

if ($_POST) {
    $nombre = $_POST['nombre'] ?? '';
    $usuario = $_POST['usuario'] ?? '';
    $email = $_POST['email'] ?? '';
    $telefono = $_POST['telefono'] ?? '';
    $password = password_hash($_POST['password'] ?? '', PASSWORD_DEFAULT);
    $rol = $_POST['rol'] ?? 'user';
    $estado = $_POST['estado'] ?? 'activo';
    
    $sql = "INSERT INTO usuarios (nombre, usuario, contrasena, email, telefono, rol, estado, fecha_creacion) 
            VALUES (?, ?, ?, ?, ?, ?, ?, CURDATE())";
    
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("sssssss", $nombre, $usuario, $password, $email, $telefono, $rol, $estado);
    
    if ($stmt->execute()) {
        header("Location: index.php?success=1");
        exit();
    } else {
        $error = "Error al crear el usuario: " . $conn->error;
    }
}
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Crear Usuario</title>
    <link rel="stylesheet" href="../css/estilo.css">
</head>
<body>
    <?php include '../includes/header.php'; ?>
    
    <div class="main-content">
        <h2>Crear Nuevo Usuario</h2>
        
        <?php if (isset($error)): ?>
            <div class="alert error"><?php echo $error; ?></div>
        <?php endif; ?>
        
        <form method="POST" class="user-form">
            <div class="form-group">
                <label>Nombre:</label>
                <input type="text" name="nombre" required>
            </div>
            
            <div class="form-group">
                <label>Usuario:</label>
                <input type="text" name="usuario" required>
            </div>
            
            <div class="form-group">
                <label>Email:</label>
                <input type="email" name="email" required>
            </div>
            
            <div class="form-group">
                <label>Teléfono:</label>
                <input type="text" name="telefono" required>
            </div>
            
            <div class="form-group">
                <label>Contraseña:</label>
                <input type="password" name="password" required>
            </div>
            
            <div class="form-group">
                <label>Rol:</label>
                <select name="rol">
                    <option value="user">Usuario</option>
                    <option value="admin">Administrador</option>
                </select>
            </div>
            
            <div class="form-group">
                <label>Estado:</label>
                <select name="estado">
                    <option value="activo">Activo</option>
                    <option value="inactive">Inactivo</option>
                </select>
            </div>
            
            <div class="form-actions">
                <button type="submit" class="btn-primary">Crear Usuario</button>
                <a href="index.php" class="btn-cancelar">Cancelar</a>
            </div>
        </form>
    </div>
</body>
</html>