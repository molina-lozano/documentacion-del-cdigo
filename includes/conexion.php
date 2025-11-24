<?php
class Database {
    // Configuración: los valores se cargan desde includes/config.php (no comiteado)
    private $host;
    private $user;
    private $pass;
    private $dbname;

    public $conn;

    // Configuración alternativa (para el usuario dedicado)
    private $alt_user;
    private $alt_pass;
    
    public function __construct() {
        // Cargar configuración desde includes/config.php si existe, sino usar example
        $cfgPath = __DIR__ . '/config.php';
        $examplePath = __DIR__ . '/config.example.php';

        $cfg = [];
        if (file_exists($cfgPath)) {
            $cfg = include $cfgPath;
        } elseif (file_exists($examplePath)) {
            $cfg = include $examplePath;
        }

        // Asignar valores (con fallback seguros)
        $this->host = isset($cfg['host']) ? $cfg['host'] : 'localhost';
        $this->user = isset($cfg['user']) ? $cfg['user'] : 'root';
        $this->pass = isset($cfg['pass']) ? $cfg['pass'] : '';
        $this->dbname = isset($cfg['dbname']) ? $cfg['dbname'] : 'full_motos_parts';
        $this->alt_user = isset($cfg['alt_user']) ? $cfg['alt_user'] : 'fullmotos_user';
        $this->alt_pass = isset($cfg['alt_pass']) ? $cfg['alt_pass'] : '';

        $this->connect();
    }
    
    private function connect() {
        // Primero intentar con la conexión PRINCIPAL (root)
        $this->conn = new mysqli($this->host, $this->user, $this->pass, $this->dbname);
        
        // Si falla, intentar con la conexión ALTERNATIVA
            if ($this->conn->connect_error) {
                // intentar con usuario alternativo si está configurado
                if (!empty($this->alt_user)) {
                    $this->conn = new mysqli($this->host, $this->alt_user, $this->alt_pass, $this->dbname);
                }

                // Si sigue fallando, mostrar mensaje general sin exponer credenciales
                if ($this->conn->connect_error) {
                    $this->showError($this->conn->connect_error);
                } else {
                    error_log("Conexión establecida con usuario alternativo");
                }
            }
        }
        
        $this->conn->set_charset("utf8mb4");
    }
    
    private function showError($error) {
        die("<div style='padding: 20px; background: #fee; border: 1px solid #fcc; margin: 20px;'>
            <h3>Error de conexión con la base de datos</h3>
            <p>Por favor verifica que:</p>
            <ul>
                <li>MySQL esté ejecutándose</li>
                <li>La base de datos 'full_motos_parts' exista</li>
                <li>Las credenciales sean correctas</li>
            </ul>
            <p>Por razones de seguridad, las credenciales exactas no se muestran en público.</p>
            <p><a href='install_completo.php' style='background: #667eea; color: white; padding: 10px 15px; text-decoration: none; border-radius: 5px;'>Ejecutar Instalador</a></p>
            <p><small>Detalle técnico: " . htmlspecialchars($error) . "</small></p>
        </div>");
    }
    
    public function getConnection() {
        return $this->conn;
    }
    
    public function closeConnection() {
        if ($this->conn) {
            $this->conn->close();
        }
    }
    
    // Método para crear el usuario dedicado (se ejecuta desde el instalador)
    public function createAppUser() {
        $root_conn = new mysqli($this->host, $this->user, $this->pass);
        
        if ($root_conn->connect_error) {
            return false;
        }
        
        // Crear usuario dedicado para la aplicación
        $sqls = [
            "CREATE USER IF NOT EXISTS '{$this->alt_user}'@'localhost' IDENTIFIED BY '{$this->alt_pass}'",
            "GRANT SELECT, INSERT, UPDATE, DELETE ON {$this->dbname}.* TO '{$this->alt_user}'@'localhost'",
            "FLUSH PRIVILEGES"
        ];
        
        foreach ($sqls as $sql) {
            if (!$root_conn->query($sql)) {
                error_log("Error creando usuario app: " . $root_conn->error);
                $root_conn->close();
                return false;
            }
        }
        
        $root_conn->close();
        return true;
    }
}

// Inicializar conexión
try {
    $database = new Database();
    $conn = $database->getConnection();
    
    // Verificar si las tablas esenciales existen
    $check_tables = $conn->query("SHOW TABLES LIKE 'usuarios'");
    if ($check_tables->num_rows == 0) {
        throw new Exception("La base de datos no tiene las tablas necesarias.");
    }
    
} catch (Exception $e) {
    die("<div style='padding: 20px; background: #fea; border: 1px solid #fc8; margin: 20px;'>
        <h3>Configuración requerida</h3>
        <p>" . $e->getMessage() . "</p>
        <p><a href='install_completo.php' style='background: #667eea; color: white; padding: 10px 15px; text-decoration: none; border-radius: 5px;'>Ejecutar Instalador</a></p>
    </div>");
}
?>