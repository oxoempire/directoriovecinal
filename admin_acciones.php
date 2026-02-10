<?php
session_start();
require_once 'includes/db.php';

// 1. SEGURIDAD: Validar que solo un administrador logueado acceda
if (!isset($_SESSION['user_id'])) { 
    header("Location: login.php"); 
    exit; 
}

// 2. SEGURIDAD: Validar el Token CSRF para evitar acciones maliciosas externas
if (!isset($_GET['token']) || $_GET['token'] !== $_SESSION['csrf_token']) {
    die("Error de validación de seguridad (CSRF). Acción denegada.");
}

if (isset($_GET['accion']) && isset($_GET['id'])) {
    $id = (int)$_GET['id']; // Forzamos que sea un entero para mayor seguridad
    
    if ($_GET['accion'] === 'aprobar') {
        $stmt = $pdo->prepare("UPDATE comentarios SET aprobado = 1 WHERE id = ?");
        $stmt->execute([$id]);
    } elseif ($_GET['accion'] === 'eliminar') {
        $stmt = $pdo->prepare("DELETE FROM comentarios WHERE id = ?");
        $stmt->execute([$id]);
    }
    
    header("Location: admin.php?status=ok");
    exit;
} else {
    header("Location: admin.php");
    exit;
}