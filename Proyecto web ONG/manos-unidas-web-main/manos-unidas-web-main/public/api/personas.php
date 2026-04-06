<?php
/**
 * SISTEMA: ONG MANOS UNIDAS - VM GOOGLE CLOUD
 * ARCHIVO: Gestión de Personas (Donadores y Voluntarios)
 * DUEÑO: Jose Izaguirre
 */

// Traigo mi conexión local que ya tiene la clave hary2024
require_once 'config/database.php';

// Conecto a mi MySQL local
$database = new Database();
$db = $database->getConnection();

// Veo qué acción quiere hacer el usuario (Ver, Crear, Editar o Borrar)
$method = $_SERVER['REQUEST_METHOD'];

switch ($method) {
    case 'GET':
        // Consultar mi lista de personas
        getPersonas($db);
        break;
    case 'POST':
        // Registrar a alguien nuevo en mi base de datos
        createPersona($db);
        break;
    case 'PUT':
        // Actualizar datos de alguien que ya existe
        updatePersona($db);
        break;
    case 'DELETE':
        // Desactivar a una persona (sin borrarla de la tabla)
        deletePersona($db);
        break;
    default:
        jsonResponse(['success' => false, 'message' => 'Acción no permitida en mi servidor'], 405);
}

/**
 * Función para traer a la gente de mi tabla 'personas'
 */
function getPersonas($db) {
    try {
        // Si me pasan un ID, busco solo a esa persona
        $id = isset($_GET['id']) ? intval($_GET['id']) : null;
        
        if ($id) {
            $query = "SELECT * FROM personas WHERE id = :id";
            $stmt = $db->prepare($query);
            $stmt->bindParam(':id', $id);
            $stmt->execute();
            
            $persona = $stmt->fetch();
            
            if ($persona) {
                jsonResponse(['success' => true, 'data' => $persona]);
            } else {
                jsonResponse(['success' => false, 'message' => 'No encontré a esa persona en mi sistema'], 404);
            }
        } else {
            // Si no hay ID, traigo a todos los que he registrado
            $limit = isset($_GET['limit']) ? intval($_GET['limit']) : 100;
            $offset = isset($_GET['offset']) ? intval($_GET['offset']) : 0;
            
            $query = "SELECT * FROM personas ORDER BY fecha_registro DESC LIMIT :limit OFFSET :offset";
            $stmt = $db->prepare($query);
            $stmt->bindParam(':limit', $limit, PDO::PARAM_INT);
            $stmt->bindParam(':offset', $offset, PDO::PARAM_INT);
            $stmt->execute();
            
            $personas = $stmt->fetchAll();
            
            // Cuento cuántos tengo en total en mi tabla
            $countQuery = "SELECT COUNT(*) as total FROM personas";
            $countStmt = $db->query($countQuery);
            $total = $countStmt->fetch()['total'];
            
            jsonResponse([
                'success' => true,
                'data' => $personas,
                'total' => $total,
                'limit' => $limit,
                'offset' => $offset
            ]);
        }
        
    } catch (PDOException $e) {
        error_log("Error en mi getPersonas: " . $e->getMessage());
        jsonResponse(['success' => false, 'message' => 'Problema al leer mis datos', 'error' => $e->getMessage()], 500);
    }
}

/**
 * Función para insertar un nuevo registro en Manos Unidas
 */
function createPersona($db) {
    $data = json_decode(file_get_contents("php://input"), true);
    
    if (!$data) {
        jsonResponse(['success' => false, 'message' => 'No llegaron datos para el registro'], 400);
    }

    // Valido que nombre, email y clave sean obligatorios
    $missing = validateRequired($data, ['nombre_completo', 'email', 'password']);
    if (!empty($missing)) {
        jsonResponse([
            'success' => false,
            'message' => 'Faltan estos campos obligatorios: ' . implode(', ', $missing)
        ], 400);
    }

    try {
        $query = "INSERT INTO personas 
                  (nombre_completo, email, password, telefono, ciudad, direccion, acepta_privacidad, recibe_newsletter) 
                  VALUES 
                  (:nombre, :email, :password, :telefono, :ciudad, :direccion, :privacidad, :newsletter)";

        $stmt = $db->prepare($query);
        
        // Limpio los datos y encripto la contraseña por seguridad
        $nombre = sanitizeInput($data['nombre_completo']);
        $email = sanitizeInput($data['email']);
        $passwordHash = password_hash($data['password'], PASSWORD_DEFAULT);
        $telefono = isset($data['telefono']) ? sanitizeInput($data['telefono']) : null;
        $ciudad = isset($data['ciudad']) ? sanitizeInput($data['ciudad']) : null;
        $direccion = isset($data['direccion']) ? sanitizeInput($data['direccion']) : null;
        $privacidad = isset($data['acepta_privacidad']) ? 1 : 0;
        $newsletter = isset($data['recibe_newsletter']) ? 1 : 0;

        $stmt->bindParam(':nombre', $nombre);
        $stmt->bindParam(':email', $email);
        $stmt->bindParam(':password', $passwordHash);
        $stmt->bindParam(':telefono', $telefono);
        $stmt->bindParam(':ciudad', $ciudad);
        $stmt->bindParam(':direccion', $direccion);
        $stmt->bindParam(':privacidad', $privacidad);
        $stmt->bindParam(':newsletter', $newsletter);

        $stmt->execute();
        
        $newId = $db->lastInsertId();

        jsonResponse([
            'success' => true,
            'message' => '¡Persona guardada con éxito en mi base de datos!',
            'id' => $newId
        ], 201);

    } catch (PDOException $e) {
        error_log("Error al crear persona: " . $e->getMessage());
        
        // Reviso si el correo ya existe para avisar al usuario
        if ($e->getCode() == 23000) {
            jsonResponse(['success' => false, 'message' => 'Ese correo ya lo tengo registrado'], 409);
        }
        
        jsonResponse(['success' => false, 'message' => 'Error interno al guardar'], 500);
    }
}

/**
 * Función para editar datos de mi tabla personas
 */
function updatePersona($db) {
    $data = json_decode(file_get_contents("php://input"), true);
    
    if (!$data || !isset($data['id'])) {
        jsonResponse(['success' => false, 'message' => 'Necesito el ID para saber a quién editar'], 400);
    }

    try {
        $id = intval($data['id']);
        $updates = [];
        $params = [':id' => $id];
        
        // Solo actualizo los campos que me manden en el JSON
        if (isset($data['nombre_completo'])) {
            $updates[] = "nombre_completo = :nombre";
            $params[':nombre'] = sanitizeInput($data['nombre_completo']);
        }
        if (isset($data['telefono'])) {
            $updates[] = "telefono = :telefono";
            $params[':telefono'] = sanitizeInput($data['telefono']);
        }
        if (isset($data['ciudad'])) {
            $updates[] = "ciudad = :ciudad";
            $params[':ciudad'] = sanitizeInput($data['ciudad']);
        }
        if (isset($data['direccion'])) {
            $updates[] = "direccion = :direccion";
            $params[':direccion'] = sanitizeInput($data['direccion']);
        }
        if (isset($data['activo'])) {
            $updates[] = "activo = :activo";
            $params[':activo'] = $data['activo'] ? 1 : 0;
        }
        
        if (empty($updates)) {
            jsonResponse(['success' => false, 'message' => 'No mandaste nada nuevo para cambiar'], 400);
        }
        
        $query = "UPDATE personas SET " . implode(', ', $updates) . " WHERE id = :id";
        $stmt = $db->prepare($query);
        $stmt->execute($params);
        
        jsonResponse(['success' => true, 'message' => 'Datos actualizados correctamente en mi sistema']);

    } catch (PDOException $e) {
        error_log("Error al actualizar: " . $e->getMessage());
        jsonResponse(['success' => false, 'message' => 'Error al procesar los cambios'], 500);
    }
}

/**
 * Función para desactivar a alguien (Soft Delete)
 */
function deletePersona($db) {
    $id = isset($_GET['id']) ? intval($_GET['id']) : null;
    
    if (!$id) {
        jsonResponse(['success' => false, 'message' => 'Dime el ID de la persona a desactivar'], 400);
    }

    try {
        // No borro el registro, solo lo pongo como inactivo (activo = 0)
        $query = "UPDATE personas SET activo = 0 WHERE id = :id";
        $stmt = $db->prepare($query);
        $stmt->bindParam(':id', $id);
        $stmt->execute();
        
        if ($stmt->rowCount() > 0) {
            jsonResponse(['success' => true, 'message' => 'Persona dada de baja en mi sistema']);
        } else {
            jsonResponse(['success' => false, 'message' => 'No encontré ese ID para desactivar'], 404);
        }

    } catch (PDOException $e) {
        error_log("Error al desactivar: " . $e->getMessage());
        jsonResponse(['success' => false, 'message' => 'Problema al intentar dar de baja'], 500);
    }
}