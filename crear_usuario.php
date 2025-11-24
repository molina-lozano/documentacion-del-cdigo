<?php
// Configuración de la base de datos
$host = 'localhost';
$db_name = 'calculadora_materiales';
$username = 'root';
$password = '';

try {
    // Conectar a la base de datos
    $db = new PDO("mysql:host=$host;dbname=$db_name;charset=utf8mb4", $username, $password);
    $db->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    
    echo "<h1>🔧 Crear Usuario Pili</h1>";
    
    // Datos del usuario
    $nombre = "Pili";
    $email = "pili@ejemplo.com";
    $password_texto = "pilar";
    
    // Verificar si el usuario ya existe
    $query = "SELECT id FROM usuarios WHERE email = :email";
    $stmt = $db->prepare($query);
    $stmt->bindParam(':email', $email);
    $stmt->execute();
    
    if ($stmt->rowCount() > 0) {
        echo "<div style='background: #d4edda; color: #155724; padding: 15px; border-radius: 5px; margin: 10px 0;'>";
        echo "✅ El usuario <strong>$email</strong> ya existe en la base de datos.";
        echo "</div>";
    } else {
        // Crear usuario nuevo
        $hashed_password = password_hash($password_texto, PASSWORD_DEFAULT);
        $query = "INSERT INTO usuarios (nombre, email, password) VALUES (:nombre, :email, :password)";
        $stmt = $db->prepare($query);
        $stmt->bindParam(':nombre', $nombre);
        $stmt->bindParam(':email', $email);
        $stmt->bindParam(':password', $hashed_password);
        
        if ($stmt->execute()) {
            echo "<div style='background: #d4edda; color: #155724; padding: 15px; border-radius: 5px; margin: 10px 0;'>";
            echo "✅ Usuario creado EXITOSAMENTE!";
            echo "</div>";
        } else {
            echo "<div style='background: #f8d7da; color: #721c24; padding: 15px; border-radius: 5px; margin: 10px 0;'>";
            echo "❌ Error al crear el usuario";
            echo "</div>";
        }
    }
    
    // Mostrar credenciales
    echo "<div style='background: #fff3cd; color: #856404; padding: 15px; border-radius: 5px; margin: 10px 0;'>";
    echo "<h3>🔑 Credenciales para iniciar sesión:</h3>";
    echo "<p><strong>Email:</strong> $email</p>";
    echo "<p><strong>Contraseña:</strong> $password_texto</p>";
    echo "</div>";
    
    // Mostrar todos los usuarios existentes
    echo "<div style='background: #e2e3e5; padding: 15px; border-radius: 5px; margin: 10px 0;'>";
    echo "<h3>👥 Usuarios existentes en la base de datos:</h3>";
    
    $query = "SELECT id, nombre, email FROM usuarios ORDER BY id";
    $stmt = $db->prepare($query);
    $stmt->execute();
    $usuarios = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    if (count($usuarios) > 0) {
        echo "<table border='1' style='width: 100%; border-collapse: collapse;'>";
        echo "<tr style='background: #007bff; color: white;'>";
        echo "<th>ID</th><th>Nombre</th><th>Email</th>";
        echo "</tr>";
        foreach ($usuarios as $usuario) {
            echo "<tr style='background: white;'>";
            echo "<td>{$usuario['id']}</td>";
            echo "<td>{$usuario['nombre']}</td>";
            echo "<td>{$usuario['email']}</td>";
            echo "</tr>";
        }
        echo "</table>";
    } else {
        echo "<p>No hay usuarios en la base de datos.</p>";
    }
    echo "</div>";
    
    echo "<div style='margin-top: 20px;'>";
    echo "<a href='login.php' style='background: #007bff; color: white; padding: 10px 20px; text-decoration: none; border-radius: 5px;'>🚀 Ir al Login</a>";
    echo "</div>";
    
} catch (PDOException $e) {
    echo "<div style='background: #f8d7da; color: #721c24; padding: 15px; border-radius: 5px; margin: 10px 0;'>";
    echo "<h3>❌ Error de conexión a la base de datos:</h3>";
    echo "<p><strong>Mensaje:</strong> " . $e->getMessage() . "</p>";
    echo "<p><strong>Soluciones:</strong></p>";
    echo "<ul>";
    echo "<li>Verifica que MySQL esté ejecutándose</li>";
    echo "<li>Verifica el nombre de la base de datos: 'calculadora_materiales'</li>";
    echo "<li>Verifica usuario y contraseña de MySQL</li>";
    echo "</ul>";
    echo "</div>";
}
?>