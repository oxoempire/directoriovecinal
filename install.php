<?php
session_start();

// --- LÓGICA DE INSTALACIÓN ---
$error = '';
$success = '';
$step = isset($_GET['step']) ? (int)$_GET['step'] : 1;

// Si ya existe config, advertir (aunque permitimos reinstalar si el usuario quiere)
// Si ya existe config, BLOQUEAR la instalación para evitar sobrescritura accidental o maliciosa
$configFile = __DIR__ . '/includes/config.php';
$isInstalled = file_exists($configFile);

if ($isInstalled) {
    // Si el usuario intenta acceder al instalador y YA está instalado
?>
    <!DOCTYPE html>
    <html lang="es">

    <head>
        <meta charset="UTF-8">
        <meta name="viewport" content="width=device-width, initial-scale=1.0">
        <title>Instalación Bloqueada</title>
        <link href="https://fonts.googleapis.com/css2?family=Outfit:wght@300;400;600;700&display=swap" rel="stylesheet">
        <style>
            body {
                font-family: 'Outfit', sans-serif;
                background: #f3f4f6;
                display: flex;
                align-items: center;
                justify-content: center;
                height: 100vh;
                margin: 0;
            }

            .card {
                background: white;
                padding: 40px;
                border-radius: 15px;
                box-shadow: 0 10px 25px rgba(0, 0, 0, 0.1);
                max-width: 400px;
                text-align: center;
            }

            h1 {
                color: #e74c3c;
                margin-top: 0;
            }

            p {
                color: #555;
                line-height: 1.6;
            }

            .btn {
                display: inline-block;
                padding: 12px 24px;
                background: #3498db;
                color: white;
                text-decoration: none;
                border-radius: 8px;
                margin-top: 20px;
                font-weight: bold;
            }
        </style>
    </head>

    <body>
        <div class="card">
            <h1>Sistema ya Instalado</h1>
            <p>Se ha detectado una configuración existente.</p>
            <p>Por seguridad, el instalador está bloqueado. Si necesitas reinstalar, elimina manualmente el fichero <code>includes/config.php</code> de tu servidor.</p>
            <a href="index.php" class="btn">Ir al Inicio</a>
        </div>
    </body>

    </html>
<?php
    exit; // Detener ejecución del script aquí
}

if ($step === 1 && isset($_POST['start'])) {
    header("Location: install.php?step=2");
    exit;
}

// PASO 2: PROCESAR DATOS DE BD
if ($step === 2 && $_SERVER['REQUEST_METHOD'] === 'POST') {
    $_SESSION['install_db_host'] = trim($_POST['db_host']);
    $_SESSION['install_db_name'] = trim($_POST['db_name']);
    $_SESSION['install_db_user'] = trim($_POST['db_user']);
    $_SESSION['install_db_pass'] = $_POST['db_pass']; // Puede estar vacía

    try {
        // Intentar conectar solo al servidor (sin seleccionar DB aún para poder crearla si no existe)
        $dsn = "mysql:host=" . $_SESSION['install_db_host'] . ";charset=utf8mb4";
        $pdo = new PDO($dsn, $_SESSION['install_db_user'], $_SESSION['install_db_pass'], [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION
        ]);

        // Crear DB si no existe
        $pdo->exec("CREATE DATABASE IF NOT EXISTS `" . $_SESSION['install_db_name'] . "` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");

        // Ahora conectar a la DB específica para testear privilegios
        $dsn_db = "mysql:host=" . $_SESSION['install_db_host'] . ";dbname=" . $_SESSION['install_db_name'] . ";charset=utf8mb4";
        $pdo_db = new PDO($dsn_db, $_SESSION['install_db_user'], $_SESSION['install_db_pass'], [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION
        ]);

        header("Location: install.php?step=3");
        exit;
    } catch (PDOException $e) {
        $error = "Error de conexión: " . $e->getMessage();
    }
}

// PASO 3: PROCESAR ADMIN Y FINALIZAR
if ($step === 3 && $_SERVER['REQUEST_METHOD'] === 'POST') {
    $adminUser = trim($_POST['admin_user']);
    $adminPass = $_POST['admin_pass'];
    $adminPhone = trim($_POST['admin_phone']); // Nuevo campo

    if (empty($adminUser) || strlen($adminPass) < 6) {
        $error = "El usuario es obligatorio y la contraseña debe tener al menos 6 caracteres.";
    } elseif (!preg_match('/^[0-9]{8,11}$/', $adminPhone)) {
        $error = "El teléfono debe contener solo números (entre 8 y 11 dígitos).";
    } else {
        try {
            // 1. Conectar
            $dsn = "mysql:host=" . $_SESSION['install_db_host'] . ";dbname=" . $_SESSION['install_db_name'] . ";charset=utf8mb4";
            $pdo = new PDO($dsn, $_SESSION['install_db_user'], $_SESSION['install_db_pass'], [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION
            ]);

            // 2. Leer y ejecutar SQL Schema
            $sqlFile = __DIR__ . '/database_schema.sql';
            if (!file_exists($sqlFile)) {
                throw new Exception("No se encontró el archivo database_schema.sql");
            }
            $sql = file_get_contents($sqlFile);

            // Ejecutar queries múltiples
            $pdo->exec($sql);

            // 3. Crear Usuario Admin
            // Limpiar usuarios existentes primero para asegurar ID 1 o simplemente insertar
            $pdo->exec("TRUNCATE TABLE usuarios"); // ¡Cuidado! Esto borra usuarios previos. En install "de cero" es esperado.

            $stmt = $pdo->prepare("INSERT INTO usuarios (nombre_usuario, password_hash) VALUES (?, ?)");
            $stmt->execute([$adminUser, password_hash($adminPass, PASSWORD_DEFAULT)]);

            // 4. Crear archivo config.php
            $configContent = "<?php\n";
            $configContent .= "// Archivo generado por el instalador\n";
            $configContent .= "\$host = '" . addslashes($_SESSION['install_db_host']) . "';\n";
            $configContent .= "\$db    = '" . addslashes($_SESSION['install_db_name']) . "';\n";
            $configContent .= "\$user = '" . addslashes($_SESSION['install_db_user']) . "';\n";
            $configContent .= "\$pass = '" . addslashes($_SESSION['install_db_pass']) . "';\n";
            $configContent .= "\n// Configuración del sitio\n";
            $configContent .= "define('ADMIN_PHONE', '" . addslashes($adminPhone) . "');\n";

            if (file_put_contents($configFile, $configContent)) {
                // Limpiar sesión
                session_destroy();
                header("Location: install.php?step=4");
                exit;
            } else {
                $error = "No se pudo escribir el archivo includes/config.php. Verifica permisos.";
            }
        } catch (Exception $e) {
            $error = "Error durante la instalación: " . $e->getMessage();
        }
    }
}

?>
<!DOCTYPE html>
<html lang="es">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Instalación Directorio Vecinal</title>
    <link href="https://fonts.googleapis.com/css2?family=Outfit:wght@300;400;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.2/css/all.min.css">
    <style>
        :root {
            --primary: #4f46e5;
            --primary-hover: #4338ca;
            --bg: #f3f4f6;
            --card-bg: #ffffff;
            --text-main: #1f2937;
            --text-muted: #6b7280;
            --border: #e5e7eb;
            --success: #10b981;
            --error: #ef4444;
        }

        body {
            font-family: 'Outfit', sans-serif;
            background: var(--bg);
            color: var(--text-main);
            margin: 0;
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 20px;
        }

        .installer-container {
            background: var(--card-bg);
            width: 100%;
            max-width: 500px;
            border-radius: 20px;
            box-shadow: 0 20px 40px rgba(0, 0, 0, 0.08);
            overflow: hidden;
            animation: fadeIn 0.5s ease-out;
        }

        @keyframes fadeIn {
            from {
                opacity: 0;
                transform: translateY(20px);
            }

            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        .header {
            background: linear-gradient(135deg, var(--primary), #818cf8);
            color: white;
            padding: 30px;
            text-align: center;
        }

        .header i {
            font-size: 2.5rem;
            margin-bottom: 15px;
        }

        .header h1 {
            margin: 0;
            font-size: 1.5rem;
            font-weight: 700;
        }

        .header p {
            margin: 5px 0 0;
            opacity: 0.9;
            font-size: 0.95rem;
        }

        .content {
            padding: 30px;
        }

        .steps-indicator {
            display: flex;
            justify-content: center;
            margin-bottom: 30px;
            gap: 8px;
        }

        .step-dot {
            width: 10px;
            height: 10px;
            border-radius: 50%;
            background: var(--border);
            transition: all 0.3s;
        }

        .step-dot.active {
            background: var(--primary);
            transform: scale(1.2);
        }

        .step-dot.completed {
            background: var(--success);
        }

        .form-group {
            margin-bottom: 20px;
        }

        .form-group label {
            display: block;
            font-weight: 600;
            margin-bottom: 8px;
            font-size: 0.9rem;
            color: var(--text-main);
        }

        .form-group input {
            width: 100%;
            padding: 12px 15px;
            border: 2px solid var(--border);
            border-radius: 10px;
            font-size: 1rem;
            transition: border-color 0.3s;
            box-sizing: border-box;
            outline: none;
        }

        .form-group input:focus {
            border-color: var(--primary);
        }

        .btn {
            display: block;
            width: 100%;
            padding: 14px;
            border: none;
            border-radius: 10px;
            background: var(--primary);
            color: white;
            font-size: 1rem;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.2s;
            text-align: center;
            text-decoration: none;
        }

        .btn:hover {
            background: var(--primary-hover);
            transform: translateY(-2px);
        }

        .btn-secondary {
            background: white;
            color: var(--text-muted);
            border: 2px solid var(--border);
            margin-top: 10px;
        }

        .btn-secondary:hover {
            background: #f9fafb;
            color: var(--text-main);
            transform: none;
        }

        .alert {
            padding: 15px;
            border-radius: 10px;
            margin-bottom: 20px;
            font-size: 0.9rem;
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .alert-error {
            background: #fee2e2;
            color: #991b1b;
        }

        .alert-warning {
            background: #ffedd5;
            color: #9a3412;
        }

        .alert-success {
            background: #d1fae5;
            color: #065f46;
            text-align: center;
            justify-content: center;
        }

        .feature-list {
            list-style: none;
            padding: 0;
            margin: 0 0 20px 0;
        }

        .feature-list li {
            padding: 10px 0;
            border-bottom: 1px solid #f0f0f0;
            display: flex;
            align-items: center;
            gap: 10px;
            font-size: 0.95rem;
        }

        .feature-list li i {
            color: var(--success);
        }

        .feature-list li:last-child {
            border-bottom: none;
        }
    </style>
</head>

<body>

    <div class="installer-container">
        <div class="header">
            <i class="fa-solid fa-wand-magic-sparkles"></i>
            <h1>Instalador Vecinal</h1>
            <p>Configura tu directorio en minutos</p>
        </div>

        <div class="content">
            <?php if ($step < 4): ?>
                <div class="steps-indicator">
                    <div class="step-dot <?= $step >= 1 ? 'active' : '' ?> <?= $step > 1 ? 'completed' : '' ?>"></div>
                    <div class="step-dot <?= $step >= 2 ? 'active' : '' ?> <?= $step > 2 ? 'completed' : '' ?>"></div>
                    <div class="step-dot <?= $step >= 3 ? 'active' : '' ?>"></div>
                </div>
            <?php endif; ?>

            <?php if ($error): ?>
                <div class="alert alert-error"><i class="fa fa-circle-exclamation"></i> <?= htmlspecialchars($error) ?></div>
            <?php endif; ?>

            <?php if ($step === 1): ?>
                <h2 style="margin-top:0;">Bienvenido</h2>
                <p style="color: var(--text-muted);">Este asistente te guiará para configurar la base de datos y crear tu cuenta de administrador.</p>

                <?php if ($isInstalled): ?>
                    <div class="alert alert-warning">
                        <i class="fa fa-triangle-exclamation"></i>
                        <strong>Atención:</strong> Ya existe una instalación detectada. Continuar sobrescribirá la configuración actual.
                    </div>
                <?php endif; ?>

                <ul class="feature-list">
                    <li><i class="fa fa-check"></i> Comprobación de requisitos</li>
                    <li><i class="fa fa-check"></i> Conexión a Base de Datos</li>
                    <li><i class="fa fa-check"></i> Creación automática de tablas</li>
                    <li><i class="fa fa-check"></i> Configuración de Admin</li>
                </ul>

                <form method="POST">
                    <button type="submit" name="start" class="btn">Comenzar Instalación <i class="fa fa-arrow-right" style="margin-left:8px;"></i></button>
                </form>

            <?php elseif ($step === 2): ?>
                <h2 style="margin-top:0;">Base de Datos</h2>
                <p style="color: var(--text-muted); margin-bottom: 20px;">Ingresa las credenciales de tu servidor MySQL.</p>

                <form method="POST">
                    <div class="form-group">
                        <label>Servidor (Host)</label>
                        <input type="text" name="db_host" value="localhost" required>
                    </div>
                    <div class="form-group">
                        <label>Usuario BD</label>
                        <input type="text" name="db_user" value="root" required>
                    </div>
                    <div class="form-group">
                        <label>Contraseña BD</label>
                        <input type="password" name="db_pass" placeholder="Deja vacío si no tiene">
                    </div>
                    <div class="form-group">
                        <label>Nombre de la Base de Datos</label>
                        <input type="text" name="db_name" value="directoriovecinal" required>
                    </div>
                    <button type="submit" class="btn">Conectar y Continuar</button>
                    <a href="?step=1" class="btn btn-secondary">Volver</a>
                </form>

            <?php elseif ($step === 3): ?>
                <h2 style="margin-top:0;">Cuenta de Admin</h2>
                <p style="color: var(--text-muted); margin-bottom: 20px;">Crea el usuario principal para gestionar el sitio.</p>

                <form method="POST">
                    <div class="form-group">
                        <label>Usuario Administrador</label>
                        <input type="text" name="admin_user" value="admin" required>
                    </div>
                    <div class="form-group">
                        <label>Contraseña</label>
                        <input type="password" name="admin_pass" placeholder="Mínimo 6 caracteres" required>
                    </div>
                    <div class="form-group">
                        <label>Teléfono de Administrador (para WhatsApp)</label>
                        <input type="text" name="admin_phone" placeholder="Ej: 569XXXXXXXX (solo números)" pattern="[0-9]{8,11}" maxlength="11" required>
                    </div>
                    <button type="submit" class="btn"><i class="fa fa-rocket"></i> Instalar Sistema</button>
                </form>

            <?php elseif ($step === 4): ?>
                <div style="text-align: center;">
                    <div style="width: 80px; height: 80px; background: #d1fae5; color: #10b981; border-radius: 50%; display: flex; align-items: center; justify-content: center; font-size: 40px; margin: 0 auto 20px auto;">
                        <i class="fa fa-check"></i>
                    </div>
                    <h2 style="margin: 0 0 10px 0; color: #065f46;">¡Instalación Exitosa!</h2>
                    <p style="color: var(--text-muted);">El sistema ha sido configurado correctamente.</p>

                    <div class="alert alert-warning" style="text-align: left; margin-top: 20px;">
                        <i class="fa fa-lock"></i>
                        <div>
                            <strong>Seguridad:</strong>
                            - Ingresa el **Número de WhatsApp del Administrador** (solo números, ej: `569XXXXXXXX`). Este número recibirá las sugerencias de nuevos negocios desde el sitio público.
                        </div>
                    </div>

                    <a href="login.php" class="btn">Ir al Panel de Administración</a>
                    <a href="index.php" class="btn btn-secondary" target="_blank">Ver Sitio Público</a>
                </div>
            <?php endif; ?>
        </div>
    </div>

</body>

</html>