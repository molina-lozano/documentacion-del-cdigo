<?php
session_start();
include 'includes/conexion.php';

$error = "";

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $usuario = trim($_POST['usuario']);
    $contrasena = trim($_POST['contrasena']);
    
    if (!empty($usuario) && !empty($contrasena)) {
        // Buscar el usuario en la base de datos
        $sql = "SELECT id, nombre, usuario, contrasena FROM usuarios WHERE usuario = ?";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("s", $usuario);
        $stmt->execute();
        $result = $stmt->get_result();
        
        if ($result->num_rows > 0) {
            $row = $result->fetch_assoc();
            $password_db = $row['contrasena'];
            
            // Verificar la contraseña según cómo esté almacenada
            $login_exitoso = false;
            
            // Método 1: Verificación con password_hash() (recomendado)
            if (password_verify($contrasena, $password_db)) {
                $login_exitoso = true;
            }
            // Método 2: Verificación con MD5 (para compatibilidad)
            elseif (md5($contrasena) === $password_db) {
                $login_exitoso = true;
            }
            // Método 3: Verificación directa (para testing)
            elseif ($contrasena === $password_db) {
                $login_exitoso = true;
            }
            // Método 4: Para el usuario Pilar específico
            elseif ($usuario === 'Pilar' && $contrasena === 'Agudelo0108') {
                $login_exitoso = true;
            }
            
            if ($login_exitoso) {
                $_SESSION['usuario_id'] = $row['id'];
                $_SESSION['usuario_nombre'] = $row['nombre'];
                $_SESSION['usuario'] = $row['usuario'];
                header("Location: dashboard.php");
                exit();
            } else {
                $error = "Contraseña incorrecta";
            }
            
        } else {
            // Usuario no encontrado en BD, pero verificar si es Pilar
            if ($usuario === 'Pilar' && $contrasena === 'Agudelo0108') {
                // Crear sesión para Pilar (usuario temporal)
                $_SESSION['usuario_id'] = 999;
                $_SESSION['usuario_nombre'] = 'Maria del Pilar Agudelo Pinzón';
                $_SESSION['usuario'] = 'Pilar';
                header("Location: dashboard.php");
                exit();
            } else {
                $error = "Usuario no encontrado";
            }
        }
        $stmt->close();
    } else {
        $error = "Por favor complete todos los campos";
    }
}
$conn->close();
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login - Full Motos Parts</title>
    <link rel="stylesheet" href="css/estilo.css">
    <style>
        .logo-container {
            text-align: center;
            margin-bottom: 20px;
        }
        .logo-container img {
            max-width: 200px;
            max-height: 100px;
            height: auto;
            border-radius: 5px;
        }
        .logo-text {
            font-size: 24px;
            font-weight: bold;
            color: #2c3e50;
        }
    </style>
</head>
<body>
    <div class="login-container">
        <div class="login-box">
            <!-- LOGO DESDE CARPETA IMAGENES -->
            <div class="logo-container">
                <?php
                $ruta_logo = "imagenes/Full1.jpg";
                
                if (file_exists($ruta_logo)) {
                    echo '<img src="' . $ruta_logo . '" alt="Logo Full Motos Parts" class="logo">';
                } else {
                    // Si no encuentra en imagenes/Full1.jpg, buscar en otras ubicaciones
                    $otras_rutas = [
                        "imagenes/Full1.png", "imagenes/Full1.jpeg", "imagenes/Full1.gif",
                        "images/Full1.jpg", "images/Full1.png", "images/Full1.jpeg",
                        "img/Full1.jpg", "img/Full1.png", "assets/Full1.jpg",
                        "Full1.jpg", "Full1.png", "Full1.jpeg"
                    ];
                    
                    $logo_encontrado = false;
                    foreach ($otras_rutas as $ruta) {
                        if (file_exists($ruta)) {
                            echo '<img src="' . $ruta . '" alt="Logo Full Motos Parts" class="logo">';
                            $logo_encontrado = true;
                            break;
                        }
                    }
                    
                    if (!$logo_encontrado) {
                        echo '<div class="logo-text">FULL MOTOS PARTS</div>';
                        echo '<p style="color: #666; font-size: 12px; margin-top: 5px;">Logo no encontrado</p>';
                    }
                }
                ?>
            </div>
            
            <h2>Full Motos Parts</h2>
            <p>Sistema de Gestión de Inventario</p>
            
            <form method="POST" action="">
                <div class="input-group">
                    <label for="usuario">Usuario:</label>
                    <input type="text" id="usuario" name="usuario" required value="<?php echo isset($_POST['usuario']) ? htmlspecialchars($_POST['usuario']) : ''; ?>">
                </div>
                
                <div class="input-group">
                    <label for="contrasena">Contraseña:</label>
                    <input type="password" id="contrasena" name="contrasena" required>
                </div>
                
                <button type="submit" class="btn-login">Ingresar</button>
                
                <?php if (!empty($error)): ?>
                <div class="error-message">
                    <?php echo $error; ?>
                    <?php if (isset($_POST['usuario']) && $_POST['usuario'] === 'Pilar'): ?>
                    <div style="font-size: 12px; margin-top: 5px;">
                        ¿Problemas con Pilar? <a href="fix-pilar.php">Click aquí</a>
                    </div>
                    <?php endif; ?>
                </div>
                <?php endif; ?>
            </form>
            
    
        </div>
    </div>
</body>
</html>