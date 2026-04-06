<?php
/**
 * SISTEMA: ONG MANOS UNIDAS - VM GOOGLE CLOUD
 * ARCHIVO: Gestión de Voluntariado
 * DUEÑO: Jose Izaguirre
 */

require_once 'config/database.php';

$database = new Database();
$db = $database->getConnection();

$method = $_SERVER['REQUEST_METHOD'];

switch ($method) {
    case 'GET':
        // Ver quiénes son mis voluntarios activos
        getVoluntarios($db);
        break;
    case 'POST':
        // Convertir a una persona existente en voluntario
        createVoluntario($db);
        break;
    case 'PUT':
        // Actualizar disponibilidad o estado (Activo/Inactivo)
        updateVoluntario($db);
        break;
    default:
        jsonResponse(['success' => false, 'message' => 'Acción no permitida'], 405);
}

/**
 * Obtener lista de voluntarios con sus datos personales
 */
function getVoluntarios($db) {
    try {
        // Unimos voluntarios con personas para tener nombres y correos
        $query = "SELECT v.id, v.id_persona, p.nombre_completo, p.email, 
                         v.disponibilidad, v.estado, v.fecha_inicio
                  FROM voluntarios v
                  JOIN personas p ON p.id = v.id_persona
                  WHERE v.estado = 'activo'
                  ORDER BY v.fecha_inicio DESC";

        $stmt = $db->prepare($query);
        $stmt->execute();
        $voluntarios = $stmt->fetchAll();

        jsonResponse([
            'success' => true,
            'data' => $voluntarios,
            'total' => count($voluntarios)
        ]);

    } catch (PDOException $e) {
        error_log("Error en mi getVoluntarios: " . $e->getMessage());
        jsonResponse(['success' => false, 'message' => 'Error al traer voluntarios'], 500);
    }
}

/**
 * Registrar a alguien como voluntario
 */
function createVoluntario($db) {
    $data = json_decode(file_get_contents("php://input"), true);

    if (!$data || !isset($data['id_persona'])) {
        jsonResponse(['success' => false, 'message' => 'Faltan datos (id_persona)'], 400);
    }

    try {
        $query = "INSERT INTO voluntarios (id_persona, disponibilidad, estado) 
                  VALUES (:id_persona, :disponibilidad, :estado)";
        
        $stmt = $db->prepare($query);
        $dispo = $data['disponibilidad'] ?? 'Fines de semana';
        $estado = 'activo';

        $stmt->bindParam(':id_persona', $data['id_persona']);
        $stmt->bindParam(':disponibilidad', $dispo);
        $stmt->bindParam(':estado', $estado);
        $stmt->execute();

        jsonResponse([
            'success' => true, 
            'message' => '¡Nuevo voluntario registrado en mi sistema!',
            'id' => $db->lastInsertId()
        ]);

    } catch (PDOException $e) {
        // Si ya es voluntario, el índice único de la BD saltará aquí
        if ($e->getCode() == 23000) {
            jsonResponse(['success' => false, 'message' => 'Esta persona ya es voluntaria'], 409);
        }
        jsonResponse(['success' => false, 'message' => 'Error al registrar voluntario'], 500);
    }
}

/**
 * Actualizar estado o disponibilidad
 */
function updateVoluntario($db) {
    $data = json_decode(file_get_contents("php://input"), true);

    if (!$data || !isset($data['id'])) {
        jsonResponse(['success' => false, 'message' => 'ID de voluntario requerido'], 400);
    }

    try {
        $query = "UPDATE voluntarios SET disponibilidad = :dispo, estado = :estado WHERE id = :id";
        $stmt = $db->prepare($query);
        $stmt->execute([
            ':dispo' => $data['disponibilidad'],
            ':estado' => $data['estado'],
            ':id' => $data['id']
        ]);

        jsonResponse(['success' => true, 'message' => 'Datos de voluntario actualizados']);

    } catch (PDOException $e) {
        jsonResponse(['success' => false, 'message' => 'Error al actualizar'], 500);
    }
}