<?php
session_start();
require_once 'includes/db.php';

$error = "";
$max_attempts = 5;      // Intentos permitidos
$lockout_time = 15;     // Minutos de bloqueo
$ip = $_SERVER['REMOTE_ADDR'];

try {
    // 1. Verificar si la IP está actualmente bloqueada
    $stmt_check = $pdo->prepare("SELECT attempts, last_attempt FROM login_attempts WHERE ip_address = ?");
    $stmt_check->execute([$ip]);
    $login_fail = $stmt_check->fetch();

    if ($login_fail && $login_fail['attempts'] >= $max_attempts) {
        $last_attempt = strtotime($login_fail['last_attempt']);
        $diff = (time() - $last_attempt) / 60;

        if ($diff < $lockout_time) {
            $espera = ceil($lockout_time - $diff);
            die("Demasiados intentos fallidos. Tu IP está bloqueada temporalmente. Intenta en $espera minutos.");
        } else {
            // Ya pasó el tiempo de castigo, limpiamos para dejarlo intentar
            $pdo->prepare("DELETE FROM login_attempts WHERE ip_address = ?")->execute([$ip]);
            $login_fail = false;
        }
    }

    if ($_SERVER["REQUEST_METHOD"] == "POST") {
        $userInput = trim($_POST['usuario']);
        $passInput = trim($_POST['password']);

        // 2. Buscamos al usuario
        $stmt = $pdo->prepare("SELECT * FROM usuarios WHERE nombre_usuario = ?");
        $stmt->execute([$userInput]);
        $user = $stmt->fetch();

        // 3. Verificamos si existe y si la clave coincide
        if ($user && password_verify($passInput, $user['password_hash'])) {
            // ÉXITO: Limpiar historial de fallos de esta IP
            $pdo->prepare("DELETE FROM login_attempts WHERE ip_address = ?")->execute([$ip]);
            
            $_SESSION['user_id'] = $user['id'];
            $_SESSION['user_nom'] = $user['nombre_usuario'];
            
            // Generar token CSRF para el panel admin si no existe
            $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
            
            header("Location: admin.php");
            exit;
        } else {
            // FALLO: Registrar o incrementar intento fallido
            if ($login_fail) {
                $pdo->prepare("UPDATE login_attempts SET attempts = attempts + 1 WHERE ip_address = ?")->execute([$ip]);
            } else {
                $pdo->prepare("INSERT INTO login_attempts (ip_address, attempts) VALUES (?, 1)")->execute([$ip]);
            }
            
            // Retraso de 1 seg para ralentizar ataques automatizados
            sleep(1);
            $error = "Usuario o contraseña incorrectos.";
        }
    }
} catch (PDOException $e) {
    // En producción, es mejor loguear el error y no mostrar detalles del sistema
    error_log($e->getMessage());
    $error = "Error de sistema. Inténtalo más tarde.";
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Acceso Admin - Directorio Vecinal</title>
    <link rel="stylesheet" href="css/admin.css">
    <style>
        body { height: 100vh; display: flex; align-items: center; justify-content: center; background: #f0f2f5; margin: 0; font-family: sans-serif; }
        .login-card { background: white; padding: 40px; border-radius: 15px; box-shadow: 0 10px 25px rgba(0,0,0,0.1); width: 350px; }
        .error-msg { background: #fee2e2; color: #dc2626; padding: 10px; border-radius: 5px; margin-bottom: 15px; text-align: center; border: 1px solid #fecaca; font-size: 0.9rem; }
        input { width: 100%; padding: 12px; margin-bottom: 15px; border: 1px solid #ddd; border-radius: 8px; box-sizing: border-box; }
        button { width: 100%; padding: 12px; background: #3498db; color: white; border: none; border-radius: 8px; cursor: pointer; font-weight: bold; transition: background 0.3s; }
        button:hover { background: #2980b9; }
    </style>
</head>
<body>
    <div class="login-card">
        <h2 style="text-align:center; margin-bottom:20px;">Panel de Control</h2>
        <?php if($error): ?>
            <div class="error-msg"><?= $error ?></div>
        <?php endif; ?>
        <form method="POST">
            <input type="text" name="usuario" placeholder="Usuario" required autofocus>
            <input type="password" name="password" placeholder="Contraseña" required>
            <button type="submit">Entrar</button>
        </form>
    </div>
</body>
</html>