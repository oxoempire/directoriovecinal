<?php
require_once 'includes/db.php';
require_once 'includes/functions.php';

$rubros_select = obtenerRubrosConConteo($pdo);
?>
<!DOCTYPE html>
<html lang="es">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Página no encontrada - Directorio</title>
    <link rel="stylesheet" href="css/styles.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.2/css/all.min.css">
</head>

<body>
    <header class="hero min">
        <div class="search-box">
            <h1><a href="index.php" style="color:white; text-decoration:none;">Directorio del Barrio</a></h1>
            <form class="search-form" method="GET" action="index.php">
                <select name="r" class="search-select">
                    <option value="">Todas las categorías</option>
                    <?php foreach ($rubros_select as $rub): ?>
                        <option value="<?= $rub['id'] ?>"><?= htmlspecialchars($rub['nombre']) ?></option>
                    <?php endforeach; ?>
                </select>
                <input type="text" name="q" placeholder="¿Qué buscas?">
                <button type="submit"><i class="fa-solid fa-magnifying-glass"></i></button>
            </form>
        </div>
    </header>

    <main class="container" style="display: flex; flex-direction: column; align-items: center; justify-content: center; min-height: 60vh; text-align: center; padding: 40px 20px;">
        <div style="background: white; padding: 50px; border-radius: 20px; box-shadow: 0 10px 25px rgba(0,0,0,0.05); max-width: 500px; width: 100%;">
            <i class="fa-solid fa-magnifying-glass-location" style="font-size: 4rem; color: #3498db; margin-bottom: 20px; opacity: 0.3;"></i>

            <h2 style="font-size: 3rem; color: #2c3e50; margin: 0;">404</h2>
            <h3 style="font-size: 1.5rem; color: #34495e; margin-bottom: 15px;">Página no encontrada</h3>

            <p style="color: #7f8c8d; line-height: 1.6; margin-bottom: 30px;">
                El negocio con el número <strong><?= htmlspecialchars(basename($_SERVER['REQUEST_URI'])) ?></strong> no está registrado o el enlace es incorrecto.
            </p>

            <div style="display: flex; flex-direction: column; gap: 10px;">
                <a href="index.php" class="btn-ver-mas" style="text-decoration: none; background: #3498db; color: white; justify-content: center; margin: 0;">
                    <i class="fa-solid fa-house"></i> Volver al Inicio
                </a>
                <a href="https://wa.me/<?= ADMIN_PHONE ?>" class="btn-ws" target="_blank" style="text-decoration: none; justify-content: center;">
                    <i class="fa-brands fa-whatsapp"></i> Consultar por este negocio
                </a>
            </div>
        </div>
    </main>

    <footer style="width: 100%; padding: 40px 0; margin-top: 30px; border-top: 1px solid #eee; text-align: center; color: #666; font-size: 0.85rem; line-height: 1.8;">
        <div style="max-width: 800px; margin: 0 auto; padding: 0 20px;">
            <p style="margin: 0;">(2026) • Directorio Vecinal • Todos los derechos reservados.</p>
            <p style="margin: 0;">Pensado con foco en la economía circular.</p>
            <p style="margin: 0;">Desarrollado por <strong>Manu Cabello</strong>.</p>
        </div>
    </footer>

</body>

</html>