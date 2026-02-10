<?php
require_once 'includes/db.php';
require_once 'includes/functions.php';

// --- LÓGICA: DETECTAR ENLACE DIRECTO POR WHATSAPP ---
$wa_directo = '';
$negocio_encontrado = null;

if (isset($_GET['wa'])) {
    $wa_raw = trim($_GET['wa']);
    if (preg_match('/^[0-9]{8,15}$/', $wa_raw)) {
        $wa_directo = $wa_raw;
        $stmt = $pdo->prepare("SELECT n.*, 
            (SELECT AVG(estrellas) FROM comentarios WHERE negocio_id = n.id AND aprobado = 1) as promedio,
            (SELECT COUNT(*) FROM comentarios WHERE negocio_id = n.id AND aprobado = 1) as total_votos
            FROM negocios n 
            WHERE (n.telefono_puro = ? OR n.telefono_puro LIKE ?) 
            AND n.activo = 1 LIMIT 1");
        $stmt->execute([$wa_directo, "%$wa_directo%"]);
        $negocio_encontrado = $stmt->fetch();
    }
}

// --- LÓGICA DE BÚSQUEDA NORMAL ---
$q = isset($_GET['q']) ? trim($_GET['q']) : '';
$r_id = isset($_GET['r']) ? $_GET['r'] : '';
// CAMBIO: Ahora el orden por defecto es 'mejor_valorado'
$orden = isset($_GET['o']) ? $_GET['o'] : 'mejor_valorado';

$busquedaRealizada = ($q !== '' || $r_id !== '' || $negocio_encontrado);

if ($negocio_encontrado) {
    $resultados = [$negocio_encontrado];
} else {
    $resultados = $busquedaRealizada ? obtenerResultados($pdo, $q, $r_id, $orden) : [];
}

$rubros_select = obtenerRubrosConConteo($pdo);
$msj_wa = urlencode("Hola, te contacto por el anuncio en el directorio");
?>
<!DOCTYPE html>
<html lang="es">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Directorio Vecinal | Economía Circular</title>
    <link rel="stylesheet" href="css/styles.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.2/css/all.min.css">
</head>

<body>
    <header class="hero <?= $busquedaRealizada ? 'min' : '' ?>">
        <div class="search-box">
            <h1>Directorio Vecinal</h1>
            <form class="search-form" method="GET" action="index.php">
                <select name="r" class="search-select">
                    <option value="">Todas las categorías</option>
                    <?php foreach ($rubros_select as $rub): ?>
                        <option value="<?= $rub['id'] ?>" <?= ($r_id == $rub['id']) ? 'selected' : '' ?>>
                            <?= htmlspecialchars($rub['nombre']) ?> (<?= $rub['total'] ?>)
                        </option>
                    <?php endforeach; ?>
                </select>
                <input type="text" name="q" placeholder="¿Qué buscas?" value="<?= htmlspecialchars($q) ?>">
                <button type="submit"><i class="fa-solid fa-magnifying-glass"></i></button>
            </form>
        </div>
    </header>

    <main class="container">
        <?php if ($busquedaRealizada): ?>
            <?php if ($resultados): ?>
                <div class="filter-bar" style="grid-column: 1 / -1; display: flex; justify-content: space-between; align-items: center; margin-bottom: 25px; background: white; padding: 15px; border-radius: 12px; box-shadow: 0 4px 6px rgba(0,0,0,0.05);">
                    <span style="font-size: 0.9rem;">Resultados: <strong><?= count($resultados) ?></strong></span>
                    <form method="GET" style="display: flex; align-items: center; gap: 10px;">
                        <input type="hidden" name="q" value="<?= htmlspecialchars($q) ?>">
                        <input type="hidden" name="r" value="<?= htmlspecialchars($r_id) ?>">
                        <label style="font-size: 0.8rem; font-weight: bold;">Ordenar por:</label>
                        <select name="o" onchange="this.form.submit()" style="padding: 6px; border-radius: 8px; border: 1px solid #ddd; cursor: pointer;">
                            <option value="mejor_valorado" <?= $orden == 'mejor_valorado' ? 'selected' : '' ?>>Mejor Valorado</option>
                            <option value="mas_calificaciones" <?= $orden == 'mas_calificaciones' ? 'selected' : '' ?>>Más Popular</option>
                            <option value="nombre" <?= $orden == 'nombre' ? 'selected' : '' ?>>Nombre A-Z</option>
                        </select>
                    </form>
                </div>

                <?php foreach ($resultados as $n):
                    $redes = obtenerRedes($pdo, $n['id']);
                    $especialidades = obtenerRubrosDeNegocio($pdo, $n['id']);
                    $promedio = round($n['promedio'], 1);
                    $total_votos = $n['total_votos'];
                ?>
                    <article class="card">
                        <div class="badges-row">
                            <?php foreach ($especialidades as $esp): ?>
                                <span class="badge"><?= htmlspecialchars($esp) ?></span>
                            <?php endforeach; ?>
                        </div>
                        <h3><?= htmlspecialchars($n['nombre']) ?></h3>
                        <div class="stars-preview" style="margin-bottom: 12px; display: flex; align-items: center; gap: 6px;">
                            <span style="color:#f1c40f;">
                                <?= ($promedio > 0) ? str_repeat('★', floor($promedio)) . str_repeat('☆', 5 - floor($promedio)) : '☆☆☆☆☆' ?>
                            </span>
                            <span style="font-size: 0.9rem;">
                                <strong><?= ($promedio > 0) ? $promedio : '0' ?></strong>
                                <small style="color: #888;">(<?= $total_votos ?>)</small>
                            </span>
                        </div>
                        <p class="desc line-clamp"><?= htmlspecialchars($n['descripcion']) ?></p>
                        <button class="btn-ver-mas" onclick="abrirModal('modal-<?= $n['id'] ?>')">
                            <i class="fa-solid fa-plus"></i> Ver más detalle
                        </button>
                        <div class="info-extra">
                            <p><i class="fa-solid fa-location-dot"></i> <?= htmlspecialchars($n['direccion']) ?></p>
                            <p><i class="fa-solid fa-phone"></i> +56 <?= htmlspecialchars($n['telefono_puro']) ?></p>
                        </div>
                        <div class="redes-row">
                            <?php foreach ($redes as $red): ?>
                                <a href="<?= $red['url'] ?>" target="_blank" class="red-icon" title="<?= htmlspecialchars($red['plataforma']) ?>">
                                    <i class="<?= $red['icono'] ?>"></i>
                                </a>
                            <?php endforeach; ?>
                        </div>
                        <a href="https://wa.me/56<?= $n['telefono_puro'] ?>?text=<?= $msj_wa ?>" class="btn-ws" target="_blank">
                            <i class="fa-brands fa-whatsapp"></i> Contactar
                        </a>

                        <dialog id="modal-<?= $n['id'] ?>" class="modal-detalle">
                            <div class="modal-content">
                                <button class="btn-close" onclick="this.closest('dialog').close()">&times;</button>
                                <span class="badge-modal"><?= implode(' • ', $especialidades) ?></span>
                                <h2><?= htmlspecialchars($n['nombre']) ?></h2>
                                <div class="desc-full"><?= nl2br(htmlspecialchars($n['descripcion'])) ?></div>
                                <hr style="margin: 20px 0; border: 0; border-top: 1px solid #eee;">
                                <div class="seccion-rating">
                                    <div class="rating-header" style="display:flex; justify-content:space-between; align-items:center;">
                                        <div class="stars-display">
                                            <span style="color: #f1c40f; font-size: 1.2rem;">★</span>
                                            <strong><?= $promedio ?> / 5 (<?= $total_votos ?> opiniones)</strong>
                                        </div>
                                        <button class="btn-ver-mas" style="margin:0;" onclick="document.getElementById('form-calificar-<?= $n['id'] ?>').classList.toggle('hidden')">
                                            <i class="fa-solid fa-star"></i> Calificar
                                        </button>
                                    </div>
                                    <div id="form-calificar-<?= $n['id'] ?>" class="form-comentario hidden" style="background: #f8f9fa; padding: 15px; border-radius: 12px; margin-top:15px;">
                                        <div id="status-msg-<?= $n['id'] ?>"></div>
                                        <form onsubmit="enviarCalificacion(event, <?= $n['id'] ?>)">
                                            <input type="hidden" name="negocio_id" value="<?= $n['id'] ?>">
                                            <div class="rating-input">
                                                <?php for ($i = 5; $i >= 1; $i--): ?>
                                                    <input type="radio" name="estrellas" value="<?= $i ?>" id="s-<?= $n['id'] ?>-<?= $i ?>" required>
                                                    <label for="s-<?= $n['id'] ?>-<?= $i ?>">★</label>
                                                <?php endfor; ?>
                                            </div>
                                            <input type="text" name="nombre" placeholder="Tu nombre" required style="width:100%; padding:8px; margin:10px 0; border-radius:5px; border:1px solid #ddd;">
                                            <textarea name="mensaje" placeholder="Tu experiencia..." maxlength="100" required style="width:100%; padding:8px; height:60px; border-radius:5px; border:1px solid #ddd;"></textarea>
                                            <button type="submit" class="btn-ws" style="width:100%; border:none; cursor:pointer; margin-top:10px;">Enviar Opinión</button>
                                        </form>
                                    </div>
                                    <div class="opiniones-vecinos" style="margin-top: 25px;">
                                        <?php $coms = obtenerComentariosAprobados($pdo, $n['id']);
                                        if ($coms): foreach ($coms as $c): ?>
                                                <div class="comentario-item" style="border-bottom: 1px solid #eee; padding: 10px 0;">
                                                    <div style="display:flex; justify-content:space-between;">
                                                        <strong><?= htmlspecialchars($c['nombre_usuario']) ?></strong>
                                                        <span style="color:#f1c40f;"><?= str_repeat('★', $c['estrellas']) ?></span>
                                                    </div>
                                                    <p style="font-size: 0.9rem; color:#555;"><?= htmlspecialchars($c['mensaje']) ?></p>
                                                </div>
                                            <?php endforeach;
                                        else: ?>
                                            <p style="font-size:0.9rem; color:#888;">No hay opiniones aprobadas aún.</p>
                                        <?php endif; ?>
                                    </div>
                                </div>
                            </div>
                        </dialog>
                    </article>
                <?php endforeach; ?>
            <?php else: ?>
                <div class="no-results" style="text-align:center; padding: 50px;">
                    <i class="fa-solid fa-face-frown" style="font-size:3rem; color:#ddd; margin-bottom:20px;"></i>
                    <h2>¡Ooops! No hay resultados</h2>
                    <p>No encontramos nada para "<strong><?= htmlspecialchars($q) ?></strong>".</p>
                    <div style="margin-top: 20px;">
                        <a href="https://wa.me/<?= ADMIN_PHONE ?>?text=<?= urlencode("Vecino, me gustaría sugerir un negocio para el sitio.") ?>" class="btn-ws" target="_blank" style="display:inline-block; text-decoration:none;">Sugerir un Negocio</a>
                        <a href="index.php" style="display:block; margin-top:15px; color:#888;">Ver todos los locales</a>
                    </div>
                </div>
            <?php endif; ?>
        <?php endif; ?>
    </main>

    <footer style="width: 100%; padding: 40px 0; margin-top: 30px; border-top: 1px solid #eee; text-align: center; color: #666; font-size: 0.85rem; line-height: 1.8;">
        <div style="max-width: 800px; margin: 0 auto; padding: 0 20px;">
            <p style="margin: 0;">(2026) • Directorio Vecinal • Todos los derechos reservados.</p>
            <p style="margin: 0;">Pensado con foco en la economía circular.</p>
            <p style="margin: 0;">Desarrollado por <strong>Manu Cabello</strong>.</p>
        </div>
    </footer>

    <script src="js/main.js"></script>
    <script>
        document.addEventListener("DOMContentLoaded", function() {
            <?php if ($negocio_encontrado): ?>
                setTimeout(() => {
                    if (typeof abrirModal === 'function') {
                        abrirModal('modal-<?= $negocio_encontrado['id'] ?>');
                        const form = document.getElementById('form-calificar-<?= $negocio_encontrado['id'] ?>');
                        if (form) form.classList.remove('hidden');
                    }
                }, 500);
            <?php endif; ?>
        });
    </script>
</body>

</html>