<?php
// install_completo.php - Instalador simplificado
$servername = "localhost";
$username = "root";
$password = "Agudelo0108"; // Tu contraseña real

function mostrarMensaje($titulo, $mensaje, $tipo = 'info') {
    $colores = [
        'success' => '#d4edda',
        'error' => '#f8d7da', 
        'info' => '#d1ecf1',
        'warning' => '#fff3cd'
    ];
    $color = $colores[$tipo] ?? '#d1ecf1';
    
    echo "<div style='background: $color; padding: 15px; border-radius: 5px; margin: 15px 0;'>";
    echo "<h3>$titulo</h3>";
    echo "<p>$mensaje</p>";
    echo "</div>";
}

// Verificar si el archivo SQL existe
$sql_file_path = 'database/schema_completo.sql';
if (!file_exists($sql_file_path)) {
    mostrarMensaje('❌ Error', "No se encuentra el archivo: $sql_file_path", 'error');
    exit;
}

try {
    // Conectar a MySQL
    $conn = new mysqli($servername, $username, $password);
    
    if ($conn->connect_error) {
        throw new Exception("Error de conexión MySQL: " . $conn->connect_error);
    }

    // Leer y ejecutar el archivo SQL completo
    $sql_content = file_get_contents($sql_file_path);
    if ($conn->multi_query($sql_content)) {
        do {
            if ($result = $conn->store_result()) {
                $result->free();
            }
        } while ($conn->more_results() && $conn->next_result());
        
        mostrarMensaje('✅ Instalación Exitosa', 'Base de datos y tablas creadas correctamente', 'success');
        
        // Verificar tablas creadas
        $conn->select_db("full_motos_parts");
        $result = $conn->query("SHOW TABLES");
        $tables = [];
        while ($row = $result->fetch_array()) {
            $tables[] = $row[0];
        }
        
        echo "<h3>📊 Tablas Creadas:</h3>";
        echo "<ul>";
        foreach ($tables as $table) {
            echo "<li><strong>$table</strong></li>";
        }
        echo "</ul>";
        
    } else {
        throw new Exception("Error ejecutando SQL: " . $conn->error);
    }
    
    $conn->close();
    
} catch (Exception $e) {
    mostrarMensaje('❌ Error', $e->getMessage(), 'error');
}
?>

<!DOCTYPE html>
<html>
<head>
    <title>Instalador - Full Motos Parts</title>
    <style>
        body { font-family: Arial, sans-serif; margin: 40px; background: #f8f9fa; }
        .container { max-width: 800px; margin: 0 auto; background: white; padding: 30px; border-radius: 10px; }
        h1 { color: #667eea; text-align: center; }
    </style>
</head>
<body>
    <div class="container">
        <h1>🛠️ Instalador de Base de Datos</h1>
        <p>Este instalador creará la base de datos completa con tus credenciales.</p>
        
        <div style='background: #d1ecf1; padding: 15px; border-radius: 5px; margin: 20px 0;'>
            <h3>🔑 Credenciales usadas:</h3>
            <ul>
                <li>Usuario: <strong>root</strong></li>
                <li>Contraseña: <strong>Agudelo0108</strong></li>
                <li>Base de datos: <strong>full_motos_parts</strong></li>
            </ul>
        </div>
        
        <?php // Los resultados se mostrarán aquí ?>
        
        <div style='margin-top: 20px;'>
            <a href='login.php' style='background: #28a745; color: white; padding: 12px 20px; text-decoration: none; border-radius: 5px;'>🚀 Ir al Login</a>
        </div>
    </div>
</body>
</html>