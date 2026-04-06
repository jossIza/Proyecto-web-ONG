<?php
/**
 * SISTEMA: ONG MANOS UNIDAS - VM GOOGLE CLOUD
 * RUTA REAL: /home/joseizaguirre/web/public/api/login.php
 * DUEÑO: Jose Izaguirre
 */

// Como estoy dentro de la carpeta 'api', busco la carpeta 'config' que está a mi par
require_once 'config/database.php';

// Inicio mi conexión a mi base de datos local
$database = new Database();
$db = $database->getConnection();

$method = $_SERVER['REQUEST_METHOD'];

switch ($method) {
    case 'POST':
        // Intento validar al usuario que viene del frontend
        login($db);
        break;
    default:
        jsonResponse(['success' => false, 'message' => 'Mi servidor solo acepta POST aquí'], 405);
}

/**
 * Mi función de acceso seguro
 */
function login($db) {
    // Leo los datos (email y password) que me envían
    $data = json_decode(file_get_contents("php://input"), true);
    
    if (!$data) {
        jsonResponse(['success' => false, 'message' => 'No recibí datos en el JSON'], 400);
    }

    // Reviso que no me manden campos vacíos
    $missing = validateRequired($data, ['email', 'password']);
    if (!empty($missing)) {
        jsonResponse([
            'success' => false,
            'message' => 'Campos obligatorios faltantes: ' . implode(', ', $missing)
        ], 400);
    }

    $email = sanitizeInput($data['email']);
    $password = $data['password'];

    try {
        // Busco al usuario en mi tabla de personas
        $query = "SELECT p.id, p.nombre_completo, p.email, p.password, p.rol, p.activo,
                    CASE WHEN v.id IS NOT NULL THEN 'voluntario' ELSE 'donador' END as tipo_usuario
                FROM personas p
                LEFT JOIN voluntarios v ON v.id_persona = p.id
                WHERE p.email = :email AND p.activo = 1
                LIMIT 1";

        $stmt = $db->prepare($query);
        $stmt->bindParam(':email', $email);
        $stmt->execute();

        $user = $stmt->fetch();

        // Si lo encontré, verifico su clave secreta
        if ($user && password_verify($password, $user['password'])) {
            jsonResponse([
                'success' => true,
                'message' => '¡Acceso concedido! Bienvenido',
                'user' => [
                    'id' => $user['id'],
                    'nombre' => $user['nombre_completo'],
                    'rol' => $user['rol'],
                    'tipo' => $user['tipo_usuario']
                ]
            ]);
        } else {
            // Mensaje de seguridad para no dar pistas a extraños
            jsonResponse(['success' => false, 'message' => 'Credenciales no válidas en mi sistema'], 401);
        }

    } catch (PDOException $e) {
        // Si mi MySQL falla, lo escribo en mi error.log
        error_log("Error en mi login local: " . $e->getMessage());
        jsonResponse(['success' => false, 'message' => 'Error interno en mi base de datos'], 500);
    }
}