<?php
require_once 'includes/db.php';

// Aseguramos que la respuesta siempre sea JSON limpia
header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $negocio_id = $_POST['negocio_id'] ?? null;
    $nombre = trim($_POST['nombre'] ?? '');
    $estrellas = $_POST['estrellas'] ?? 0;
    $mensaje = trim($_POST['mensaje'] ?? '');

    // --- FILTRO DE PALABRAS PROHIBIDAS ---
    // Como el archivo está en la raíz, entramos a la carpeta 'includes'
    $rutaJson = __DIR__ . '/includes/prohibidas.json'; 

    if (file_exists($rutaJson)) {
        $jsonContent = file_get_contents($rutaJson);
        $data = json_decode($jsonContent, true);
        
        // Verificamos que el JSON se decodificó correctamente
        if (json_last_error() === JSON_ERROR_NONE && isset($data['palabras'])) {
            foreach ($data['palabras'] as $palabra) {
                $palabraLimpia = trim($palabra);
                // Si la palabra no está vacía y se encuentra en el mensaje
                if ($palabraLimpia !== '' && mb_stripos($mensaje, $palabraLimpia) !== false) {
                    echo json_encode([
                        'status' => 'error', 
                        'message' => 'Tu comentario contiene lenguaje no permitido.'
                    ]);
                    exit;
                }
            }
        }
    }

    // --- VALIDACIONES DE CONTENIDO ---
    if (mb_strlen($mensaje) > 100) {
        echo json_encode(['status' => 'error', 'message' => 'El comentario supera los 100 caracteres.']);
        exit;
    }

    if (empty($nombre) || $estrellas == 0 || empty($negocio_id)) {
        echo json_encode(['status' => 'error', 'message' => 'Por favor, completa todos los campos.']);
        exit;
    }

    // --- INSERCIÓN EN BASE DE DATOS ---
    try {
        $stmt = $pdo->prepare("INSERT INTO comentarios (negocio_id, nombre_usuario, estrellas, mensaje, aprobado) VALUES (?, ?, ?, ?, 0)");
        $stmt->execute([$negocio_id, $nombre, $estrellas, $mensaje]);
        
        echo json_encode([
            'status' => 'success', 
            'message' => '¡Gracias! Tu opinión ha sido enviada y está pendiente de moderación.'
        ]);
        exit;
    } catch (PDOException $e) {
        echo json_encode(['status' => 'error', 'message' => 'Error al guardar en la base de datos.']);
        exit;
    }
} else {
    echo json_encode(['status' => 'error', 'message' => 'Acceso denegado.']);
}