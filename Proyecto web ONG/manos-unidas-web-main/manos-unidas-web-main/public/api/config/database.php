<?php
/**
 * SISTEMA: ONG MANOS UNIDAS - VM GOOGLE CLOUD
 * ARCHIVO: Configuración del motor de la Base de Datos
 * ELABORADO POR: Jose Izaguirre
 */

/**
 * Función para enviar respuestas al Frontend (JSON)
 */
function jsonResponse($data, $status = 200) {
    http_response_code($status);
    header('Content-Type: application/json; charset=UTF-8');
    header('Access-Control-Allow-Origin: *');
    header('Access-Control-Allow-Methods: GET, POST, PUT, DELETE, OPTIONS');
    header('Access-Control-Allow-Headers: Content-Type, Authorization');
    echo json_encode($data, JSON_UNESCAPED_UNICODE);
    exit();
}

/**
 * Validar que los campos del formulario no vengan vacíos
 */
function validateRequired($data, $required_fields) {
    $missing = [];
    foreach ($required_fields as $field) {
        if (!isset($data[$field]) || (is_string($data[$field]) && empty(trim($data[$field]))) || (is_array($data[$field]) && empty($data[$field]))) {
            $missing[] = $field;
        }
    }
    return $missing;
}

/**
 * Limpiar datos para evitar ataques XSS
 */
function sanitizeInput($data) {
    if ($data === null) return null;
    return htmlspecialchars(strip_tags(trim($data)), ENT_QUOTES, 'UTF-8');
}

// Configuración de cabeceras para que mi API acepte peticiones
header("Access-Control-Allow-Origin: *");
header("Access-Control-Allow-Methods: GET, POST, PUT, DELETE, OPTIONS");
header("Access-Control-Allow-Headers: Content-Type, Authorization");
header("Content-Type: application/json; charset=UTF-8");

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit();
}

// --- MIS CREDENCIALES LOCALES DE MI VM ---
define('DB_HOST', 'localhost');    // Mi base de datos está en este mismo servidor
define('DB_PORT', '3306');         // Puerto estándar de MySQL
define('DB_NAME', 'ong_manos_unidas'); // Nombre de mi base de datos creada en MySQL
define('DB_USER', 'root');         // Mi usuario administrador
define('DB_PASS', 'hary2024');     // Mi contraseña personal de acceso
define('DB_CHARSET', 'utf8mb4');

/**
 * Mi Clase para gestionar la conexión PDO
 */
class Database {
    private $host;
    private $db_name;
    private $username;
    private $password;
    private $port;
    public $conn;

    public function __construct() {
        $this->host = DB_HOST;
        $this->db_name = DB_NAME;
        $this->username = DB_USER;
        $this->password = DB_PASS;
        $this->port = DB_PORT;
    }

    /**
     * Método para conectar a mi base de datos ong_manos_unidas
     */
    public function getConnection() {
        $this->conn = null;
        try {
            $dsn = "mysql:host=" . $this->host . 
                   ";port=" . $this->port . 
                   ";dbname=" . $this->db_name . 
                   ";charset=" . DB_CHARSET;
            
            // Configuración para que PDO sea seguro y profesional
            $options = [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, // Que me avise si hay errores
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC, // Que me traiga los datos como arreglos
                PDO::ATTR_EMULATE_PREPARES => false, // Seguridad contra inyección SQL
            ];

            $this->conn = new PDO($dsn, $this->username, $this->password, $options);
            
        } catch(PDOException $exception) {
            // Si algo falla, lo guardo en el log de mi servidor Linux
            error_log("Error de conexión: " . $exception->getMessage());
            jsonResponse([
                'success' => false,
                'message' => 'Error al conectar con mi base de datos en Google Cloud',
                'error' => $exception->getMessage()
            ], 500);
        }
        return $this->conn;
    }

    public function closeConnection() {
        $this->conn = null;
    }
}