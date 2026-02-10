<?php
// Configuración de la base de datos
// 1. Intentar cargar configuración del instalador
$configFile = __DIR__ . '/config.php';

if (file_exists($configFile)) {
    require_once $configFile;
} else {
    // 2. Si no hay configuración, redirigir al instalador si existe
    if (file_exists(__DIR__ . '/../install.php')) {
        // Redirigir asegurando ruta relativa correcta desde el script ejecutado (usualmente index.php)
        header("Location: install.php");
        exit;
    } else {
        die("Error Crítico: Archivo de configuración 'includes/config.php' no encontrado y el instalador no está disponible.");
    }
}
$charset = 'utf8mb4';

// Teléfono por defecto para evitar errores si no se re-instala
if (!defined('ADMIN_PHONE')) {
    define('ADMIN_PHONE', '569XXXXXXXX');
}

$dsn = "mysql:host=$host;dbname=$db;charset=$charset";
$options = [
    PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    PDO::ATTR_EMULATE_PREPARES   => false,
];

try {
    $pdo = new PDO($dsn, $user, $pass, $options);
} catch (\PDOException $e) {
    // En producción es mejor no mostrar el mensaje de error real al usuario
    error_log($e->getMessage());
    die("Error de conexión al Directorio. Inténtalo más tarde.");
}
