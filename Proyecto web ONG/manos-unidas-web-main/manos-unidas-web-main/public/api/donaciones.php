<?php
/**
 * SISTEMA: ONG MANOS UNIDAS - VM GOOGLE CLOUD
 * ARCHIVO: Gestión de Donaciones (Monetarias y Especies)
 * DUEÑO: Jose Izaguirre
 */

// Conexión a mi base de datos local ong_manos_unidas
require_once 'config/database.php';

$database = new Database();
$db = $database->getConnection();

$method = $_SERVER['REQUEST_METHOD'];

switch ($method) {
    case 'GET':
        // Consultar historial de donaciones
        getDonaciones($db);
        break;
    case 'POST':
        // Registrar una nueva donación con sus detalles
        createDonacion($db);
        break;
    case 'PUT':
        // Actualizar el estado (Pendiente, Completada, Cancelada)
        updateDonacion($db);
        break;
    default:
        jsonResponse(['success' => false, 'message' => 'Método no permitido en mi servidor'], 405);
}

/**
 * Obtener donaciones con sus detalles uniendo tablas
 */
function getDonaciones($db) {
    try {
        $id = isset($_GET['id']) ? intval($_GET['id']) : null;
        
        if ($id) {
            // Busco una donación específica con los datos de la persona
            $query = "SELECT d.*, p.nombre_completo, p.email, p.telefono
                      FROM donaciones d
                      JOIN personas p ON p.id = d.id_persona
                      WHERE d.id = :id";
            
            $stmt = $db->prepare($query);
            $stmt->bindParam(':id', $id);
            $stmt->execute();
            $donacion = $stmt->fetch();
            
            if ($donacion) {
                // Traigo los detalles (qué donó exactamente: comida, dinero, ropa...)
                $queryDetalle = "SELECT dd.*, td.nombre as tipo_nombre, td.unidad, td.es_monetaria
                                 FROM detalle_donacion dd
                                 JOIN tipos_donacion td ON td.id = dd.id_tipo_donacion
                                 WHERE dd.id_donacion = :id";
                
                $stmtDetalle = $db->prepare($queryDetalle);
                $stmtDetalle->bindParam(':id', $id);
                $stmtDetalle->execute();
                $donacion['detalles'] = $stmtDetalle->fetchAll();
                
                jsonResponse(['success' => true, 'data' => $donacion]);
            } else {
                jsonResponse(['success' => false, 'message' => 'Donación no encontrada en mi sistema'], 404);
            }
            
        } else {
            // Traigo el listado general para mi dashboard
            $limit = isset($_GET['limit']) ? intval($_GET['limit']) : 50;
            $offset = isset($_GET['offset']) ? intval($_GET['offset']) : 0;
            
            $query = "SELECT d.id, d.id_persona, p.nombre_completo, d.estado, d.fecha_donacion,
                             COUNT(dd.id) as total_items
                      FROM donaciones d
                      JOIN personas p ON p.id = d.id_persona
                      LEFT JOIN detalle_donacion dd ON dd.id_donacion = d.id
                      GROUP BY d.id
                      ORDER BY d.fecha_donacion DESC
                      LIMIT :limit OFFSET :offset";
            
            $stmt = $db->prepare($query);
            $stmt->bindParam(':limit', $limit, PDO::PARAM_INT);
            $stmt->bindParam(':offset', $offset, PDO::PARAM_INT);
            $stmt->execute();
            
            jsonResponse([
                'success' => true,
                'data' => $stmt->fetchAll(),
                'total_registros' => $stmt->rowCount()
            ]);
        }
        
    } catch (PDOException $e) {
        error_log("Error en mi getDonaciones: " . $e->getMessage());
        jsonResponse(['success' => false, 'message' => 'Error al leer las donaciones'], 500);
    }
}

/**
 * Crear nueva donación usando Transacciones (Todo o nada)
 */
function createDonacion($db) {
    $data = json_decode(file_get_contents("php://input"), true);
    
    if (!$data || !isset($data['id_persona']) || empty($data['detalles'])) {
        jsonResponse(['success' => false, 'message' => 'Datos incompletos para registrar la donación'], 400);
    }

    try {
        // Inicio la transacción para proteger la integridad de mis datos
        $db->beginTransaction();

        $query = "INSERT INTO donaciones (id_persona, estado, observaciones) 
                  VALUES (:id_persona, :estado, :observaciones)";
        
        $stmt = $db->prepare($query);
        $estado = $data['estado'] ?? 'pendiente';
        
        $stmt->bindParam(':id_persona', $data['id_persona']);
        $stmt->bindParam(':estado', $estado);
        $stmt->bindParam(':observaciones', $data['observaciones']);
        $stmt->execute();
        
        $donacionId = $db->lastInsertId();

        // Inserto cada artículo o monto del detalle
        $queryDetalle = "INSERT INTO detalle_donacion 
                        (id_donacion, id_tipo_donacion, cantidad, monto_lempiras, notas)
                        VALUES (:id_donacion, :id_tipo, :cantidad, :monto, :notas)";
        
        $stmtDetalle = $db->prepare($queryDetalle);

        foreach ($data['detalles'] as $detalle) {
            $stmtDetalle->execute([
                ':id_donacion' => $donacionId,
                ':id_tipo'     => $detalle['id_tipo_donacion'],
                ':cantidad'    => $detalle['cantidad'],
                ':monto'       => $detalle['monto_lempiras'] ?? null,
                ':notas'       => $detalle['notas'] ?? null
            ]);
        }

        // Si todo salió bien, guardo los cambios permanentemente
        $db->commit();

        jsonResponse([
            'success' => true,
            'message' => '¡Donación registrada con éxito en Manos Unidas!',
            'id' => $donacionId
        ], 201);

    } catch (PDOException $e) {
        // Si algo falló, deshago todo para no dejar datos basura
        $db->rollBack();
        error_log("Error en mi createDonacion: " . $e->getMessage());
        jsonResponse(['success' => false, 'message' => 'No pude guardar la donación', 'error' => $e->getMessage()], 500);
    }
}

/**
 * Actualizar estado de la donación
 */
function updateDonacion($db) {
    $data = json_decode(file_get_contents("php://input"), true);
    
    if (!$data || !isset($data['id'])) {
        jsonResponse(['success' => false, 'message' => 'Necesito el ID de la donación'], 400);
    }

    try {
        $query = "UPDATE donaciones SET estado = :estado, observaciones = :obs WHERE id = :id";
        $stmt = $db->prepare($query);
        $stmt->execute([
            ':estado' => $data['estado'],
            ':obs'    => $data['observaciones'] ?? null,
            ':id'      => $data['id']
        ]);
        
        jsonResponse(['success' => true, 'message' => 'Estado de donación actualizado']);

    } catch (PDOException $e) {
        error_log("Error al actualizar donación: " . $e->getMessage());
        jsonResponse(['success' => false, 'message' => 'Error al procesar el cambio de estado'], 500);
    }
}