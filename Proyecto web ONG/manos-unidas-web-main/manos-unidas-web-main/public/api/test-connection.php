<?php
/**
 * ARCHIVO: Prueba de Fuego del Servidor
 * OBJETIVO: Verificar que mi PHP de Google Cloud entra a mi MySQL sin problemas
 * DUEÑO: Jose Izaguirre
 */

header("Access-Control-Allow-Origin: *");
header("Content-Type: application/json; charset=UTF-8");

// Traigo la configuración de mi carpeta config (la que ya tiene mi clave y mi BD)
require_once 'config/database.php';

try {
    // Uso mi objeto Database para intentar abrir la conexión
    $database = new Database();
    $db = $database->getConnection();

    if ($db) {
        // Le pido a MySQL que me diga qué versión tiene instalada mi VM
        $version = $db->query('SELECT VERSION()')->fetchColumn();
        
        // Si sale este mensaje en el navegador, es que mi configuración está al 100%
        jsonResponse([
            "success" => true,
            "message" => "¡Excelente! Mi servidor ya reconoce mi base de datos ong_manos_unidas",
            "mysql_version" => $version,
            "proyecto" => "ONG Manos Unidas - Backend Local",
            "autor" => "Jose Izaguirre"
        ]);
    } else {
        // Si entra aquí, algo falló en los permisos de mi usuario root
        jsonResponse([
            "success" => false, 
            "message" => "Error: No pude entrar a mi base de datos local"
        ], 500);
    }
} catch (Exception $e) {
    // Si hay un error de código o de ruta, aquí me va a decir qué pasó exactamente
    jsonResponse([
        "success" => false, 
        "message" => "Error crítico en mi script: " . $e->getMessage()
    ], 500);
}