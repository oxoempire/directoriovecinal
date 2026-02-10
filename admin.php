<?php
session_start();
if (!isset($_SESSION['user_id'])) { header("Location: login.php"); exit; }
require_once 'includes/db.php';
require_once 'includes/functions.php';

// --- SEGURIDAD: GENERAR TOKEN CSRF ---
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

$rutaJson = __DIR__ . '/includes/prohibidas.json';

// --- ACCIÓN: ACTUALIZAR PALABRAS PROHIBIDAS ---
if (isset($_POST['actualizar_prohibidas'])) {
    if (!isset($_POST['csrf_token']) || $_POST['csrf_token'] !== $_SESSION['csrf_token']) {
        die("Error de validación.");
    }
    $raw_palabras = explode(',', $_POST['lista_negra']);
    $palabras_limpias = array_filter(array_map('trim', $raw_palabras));
    $nuevo_json = json_encode(['palabras' => array_values($palabras_limpias)], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
    if (file_put_contents($rutaJson, $nuevo_json)) {
        header("Location: admin.php?msj=diccionario_ok"); exit;
    }
}

// --- ACCIÓN: ELIMINAR NEGOCIO ---
if (isset($_GET['delete'])) {
    if (!isset($_GET['token']) || $_GET['token'] !== $_SESSION['csrf_token']) {
        die("Error de validación de seguridad (CSRF).");
    }
    $stmt = $pdo->prepare("DELETE FROM negocios WHERE id = ?");
    $stmt->execute([$_GET['delete']]);
    header("Location: admin.php?msj=eliminado"); exit;
}

// --- ACCIÓN: AGREGAR NUEVA CATEGORÍA ---
if (isset($_POST['nuevo_rubro'])) {
    if (!isset($_POST['csrf_token']) || $_POST['csrf_token'] !== $_SESSION['csrf_token']) {
        die("Error de validación.");
    }
    $nom_rubro = trim($_POST['nombre_rubro']);
    if (!empty($nom_rubro)) {
        $st = $pdo->prepare("INSERT IGNORE INTO profesiones (nombre) VALUES (?)");
        $st->execute([$nom_rubro]);
    }
}

// --- ACCIÓN: GUARDAR NEGOCIO ---
if (isset($_POST['guardar_negocio'])) {
    if (!isset($_POST['csrf_token']) || $_POST['csrf_token'] !== $_SESSION['csrf_token']) {
        die("Error de validación.");
    }

    $id = $_POST['id_negocio'];
    $nombre = $_POST['nombre'];
    $desc = $_POST['descripcion']; 
    $tel = $_POST['telefono_puro'];
    $dir = $_POST['direccion'];
    $horario = $_POST['horario_atencion'];
    $activo = isset($_POST['activo']) ? 1 : 0; 
    $rubros_ids = $_POST['rubros'] ?? [];
    $tags_input = $_POST['tags'] ?? '';

    if (!empty($id)) {
        $stmt = $pdo->prepare("UPDATE negocios SET nombre=?, descripcion=?, telefono_puro=?, direccion=?, horario_atencion=?, activo=? WHERE id=?");
        $stmt->execute([$nombre, $desc, $tel, $dir, $horario, $activo, $id]);
    } else {
        $stmt = $pdo->prepare("INSERT INTO negocios (nombre, descripcion, telefono_puro, direccion, horario_atencion, activo) VALUES (?,?,?,?,?,?)");
        $stmt->execute([$nombre, $desc, $tel, $dir, $horario, $activo]);
        $id = $pdo->lastInsertId();
    }

    // Sincronizar Rubros
    $pdo->prepare("DELETE FROM negocio_rubros WHERE negocio_id = ?")->execute([$id]);
    foreach ($rubros_ids as $r_id) {
        $pdo->prepare("INSERT INTO negocio_rubros (negocio_id, rubro_id) VALUES (?,?)")->execute([$id, $r_id]);
    }

    // Sincronizar Redes
    $pdo->prepare("DELETE FROM redes_sociales WHERE negocio_id = ?")->execute([$id]);
    if (isset($_POST['redes_nom'])) {
        foreach ($_POST['redes_nom'] as $k => $nom) {
            $url = $_POST['redes_url'][$k] ?? '';
            if (!empty($nom) && !empty($url)) {
                $pdo->prepare("INSERT INTO redes_sociales (negocio_id, plataforma, url) VALUES (?,?,?)")->execute([$id, $nom, $url]);
            }
        }
    }

    // --- CORRECCIÓN: SINCRONIZAR TAGS SIN DUPLICADOS ---
    // 1. Limpiamos tags antiguos para este negocio
    $pdo->prepare("DELETE FROM negocios_tags WHERE negocio_id = ?")->execute([$id]);
    
    // 2. Procesamos el string de entrada
    $tags_array = array_filter(array_map('trim', explode(',', $tags_input)));
    
    foreach ($tags_array as $t) {
        if (empty($t)) continue;
        
        // Verificar si el tag existe globalmente
        $st_t = $pdo->prepare("SELECT id FROM tags WHERE nombre = ?");
        $st_t->execute([$t]);
        $t_db = $st_t->fetch();
        $t_id = $t_db['id'] ?? null;
        
        // Si no existe el tag en la tabla maestra, se crea
        if (!$t_id) {
            $st_i = $pdo->prepare("INSERT INTO tags (nombre) VALUES (?)");
            $st_i->execute([$t]); 
            $t_id = $pdo->lastInsertId();
        }
        
        // Insertar la relación (ahora es seguro porque borramos antes)
        // Usamos INSERT IGNORE por si el usuario escribió el mismo tag dos veces en el input
        $pdo->prepare("INSERT IGNORE INTO negocios_tags (negocio_id, tag_id) VALUES (?,?)")->execute([$id, $t_id]);
    }

    header("Location: admin.php?msj=ok"); exit;
}

// Carga de Diccionario y Datos de Edición
$palabras_actuales = "";
if (file_exists($rutaJson)) {
    $data = json_decode(file_get_contents($rutaJson), true);
    if (isset($data['palabras'])) $palabras_actuales = implode(', ', $data['palabras']);
}

$neg_ed = null; $tags_ed = ""; $rubros_sel = [];
if (isset($_GET['edit'])) {
    $st = $pdo->prepare("SELECT * FROM negocios WHERE id = ?");
    $st->execute([$_GET['edit']]);
    $neg_ed = $st->fetch();
    if ($neg_ed) {
        $st_r = $pdo->prepare("SELECT rubro_id FROM negocio_rubros WHERE negocio_id = ?");
        $st_r->execute([$_GET['edit']]);
        $rubros_sel = $st_r->fetchAll(PDO::FETCH_COLUMN);
        
        $st_t = $pdo->prepare("SELECT t.nombre FROM tags t JOIN negocios_tags nt ON t.id = nt.tag_id WHERE nt.negocio_id = ?");
        $st_t->execute([$_GET['edit']]);
        $tags_ed = implode(', ', $st_t->fetchAll(PDO::FETCH_COLUMN));
    }
}

$negocios = $pdo->query("SELECT * FROM negocios ORDER BY id DESC")->fetchAll();
$rubros_db = $pdo->query("SELECT * FROM profesiones ORDER BY nombre ASC")->fetchAll();
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Admin Panel - Directorio Vecinal</title>
    <link rel="stylesheet" href="css/admin.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.2/css/all.min.css">
    <style>
        .search-container { margin-bottom: 15px; position: relative; }
        .search-container input { width: 100%; padding: 10px 15px 10px 35px; border: 1px solid #ddd; border-radius: 8px; font-size: 0.9rem; }
        .search-container i { position: absolute; left: 12px; top: 50%; transform: translateY(-50%); color: #888; }
        .text-green { color: #27ae60; }
        .text-red { color: #e74c3c; }
        .text-blue { color: #3498db; }
        .btn-cancel { color: #666; text-decoration: none; font-size: 0.9rem; margin-left: 10px; }
        .alert-success { background: #dcfce7; color: #166534; padding: 10px; border-radius: 8px; margin-bottom: 20px; border: 1px solid #bbf7d0; }
    </style>
</head>
<body>

<div class="sidebar">
    <h2>Directorio Admin</h2>
    <a href="admin.php"><i class="fa fa-home"></i> Inicio</a>
    <a href="index.php" target="_blank"><i class="fa fa-eye"></i> Ver Sitio Público</a>
    <a href="logout.php" class="logout-link"><i class="fa fa-power-off"></i> Salir</a>
</div>

<div class="main-content">
    <?php if(isset($_GET['msj']) && $_GET['msj'] == 'ok'): ?>
        <div class="alert-success">✓ Operación realizada con éxito.</div>
    <?php endif; ?>
    <?php if(isset($_GET['msj']) && $_GET['msj'] == 'diccionario_ok'): ?>
        <div class="alert-success">✓ Diccionario actualizado correctamente.</div>
    <?php endif; ?>

    <div class="admin-grid">
        <div class="card">
            <h3><i class="fa fa-edit"></i> <?= $neg_ed ? 'Editar Registro' : 'Nuevo Negocio' ?></h3>
            <form method="POST">
                <input type="hidden" name="csrf_token" value="<?= $_SESSION['csrf_token'] ?>">
                <input type="hidden" name="id_negocio" value="<?= $neg_ed['id'] ?? '' ?>">
                
                <div class="status-box">
                    <label class="switch-label">
                        <input type="checkbox" name="activo" value="1" <?= (!isset($neg_ed) || $neg_ed['activo']==1) ? 'checked' : '' ?>>
                        <span>Visible en el directorio</span>
                    </label>
                </div>

                <label>Nombre del Negocio</label>
                <input type="text" name="nombre" value="<?= htmlspecialchars($neg_ed['nombre'] ?? '') ?>" required>
                
                <label>Descripción Corta</label>
                <textarea name="descripcion" rows="3"><?= htmlspecialchars($neg_ed['descripcion'] ?? '') ?></textarea>
                
                <div class="form-row">
                    <div>
                        <label>WhatsApp (9 dígitos)</label>
                        <input type="text" name="telefono_puro" pattern="[0-9]{9,15}" title="Ej: 98198965" placeholder="98198965" value="<?= htmlspecialchars($neg_ed['telefono_puro'] ?? '') ?>" required>
                    </div>
                    <div>
                        <label>Horario</label>
                        <input type="text" name="horario_atencion" value="<?= htmlspecialchars($neg_ed['horario_atencion'] ?? '') ?>" placeholder="Ej: 09:00 a 18:00">
                    </div>
                </div>

                <label>Dirección</label>
                <input type="text" name="direccion" value="<?= htmlspecialchars($neg_ed['direccion'] ?? '') ?>">

                <label>Etiquetas (Búsqueda invisible, sep. por coma)</label>
                <input type="text" name="tags" value="<?= htmlspecialchars($tags_ed) ?>" placeholder="ej: pan, artesanal, masa madre">

                <label>Categorías:</label>
                <div class="checkbox-container">
                    <?php foreach($rubros_db as $rb): ?>
                        <label class="check-item">
                            <input type="checkbox" name="rubros[]" value="<?= $rb['id'] ?>" <?= in_array($rb['id'], $rubros_sel) ? 'checked' : '' ?>>
                            <?= htmlspecialchars($rb['nombre']) ?>
                        </label>
                    <?php endforeach; ?>
                </div>

                <h4>Redes Sociales</h4>
                <div id="redes-list">
                    <?php if ($neg_ed): $redes = obtenerRedes($pdo, $neg_ed['id']); foreach($redes as $r): ?>
                        <div class="red-input">
                            <input type="text" name="redes_nom[]" value="<?= htmlspecialchars($r['plataforma']) ?>">
                            <input type="text" name="redes_url[]" value="<?= htmlspecialchars($r['url']) ?>">
                        </div>
                    <?php endforeach; endif; ?>
                    <div class="red-input">
                        <input type="text" name="redes_nom[]" placeholder="Instagram">
                        <input type="text" name="redes_url[]" placeholder="URL">
                    </div>
                </div>
                <button type="button" onclick="addR()" class="btn-add">+ Añadir otra red</button>

                <div class="form-actions" style="margin-top:20px;">
                    <button type="submit" name="guardar_negocio" class="btn btn-blue">Guardar Todo</button>
                    <?php if($neg_ed): ?><a href="admin.php" class="btn-cancel">Cancelar</a><?php endif; ?>
                </div>
            </form>
        </div>

        <div class="side-panel">
            <div class="card">
                <h3><i class="fa fa-shield-halved"></i> Filtro de Palabras</h3>
                <form method="POST">
                    <input type="hidden" name="csrf_token" value="<?= $_SESSION['csrf_token'] ?>">
                    <textarea name="lista_negra" rows="3" style="width: 100%;" placeholder="insulto1, insulto2..."><?= htmlspecialchars($palabras_actuales) ?></textarea>
                    <button type="submit" name="actualizar_prohibidas" class="btn-blue" style="width:100%; margin-top:10px;">Actualizar Filtro</button>
                </form>
            </div>

            <div class="card" style="margin-top: 20px;">
                <h3><i class="fa fa-folder-plus"></i> Nueva Categoría</h3>
                <form method="POST" class="inline-form">
                    <input type="hidden" name="csrf_token" value="<?= $_SESSION['csrf_token'] ?>">
                    <input type="text" name="nombre_rubro" placeholder="Ej: Mascotas" required>
                    <button type="submit" name="nuevo_rubro" class="btn-green">Ok</button>
                </form>
            </div>

            <div class="card" style="margin-top: 20px;">
                <h3><i class="fa fa-list"></i> Registros</h3>
                <div class="search-container">
                    <i class="fa fa-search"></i>
                    <input type="text" id="adminSearch" onkeyup="filterNegocios()" placeholder="Filtrar por nombre...">
                </div>
                <table class="admin-table" id="tablaNegocios">
                    <thead><tr><th>Nombre</th><th>Estado</th><th>Acciones</th></tr></thead>
                    <tbody>
                        <?php foreach($negocios as $n): ?>
                        <tr>
                            <td class="negocio-nombre"><strong><?= htmlspecialchars($n['nombre']) ?></strong></td>
                            <td class="<?= $n['activo'] ? 'text-green' : 'text-red' ?>"><i class="fa <?= $n['activo'] ? 'fa-eye' : 'fa-eye-slash' ?>"></i></td>
                            <td>
                                <a href="admin.php?edit=<?= $n['id'] ?>" class="text-blue"><i class="fa fa-edit"></i></a>
                                <a href="admin.php?delete=<?= $n['id'] ?>&token=<?= $_SESSION['csrf_token'] ?>" class="text-red" onclick="return confirm('¿Borrar?')"><i class="fa fa-trash"></i></a>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <?php
    $stmt_pendientes = $pdo->prepare("SELECT c.*, n.nombre as negocio_nombre FROM comentarios c JOIN negocios n ON c.negocio_id = n.id WHERE c.aprobado = 0 ORDER BY c.fecha DESC");
    $stmt_pendientes->execute();
    $pendientes = $stmt_pendientes->fetchAll();
    ?>

    <div class="card" style="margin-top: 30px;">
        <h3><i class="fa-solid fa-comments"></i> Comentarios Pendientes</h3>
        <?php if (empty($pendientes)): ?>
            <p style="color: #888; font-style: italic;">No hay comentarios para revisar.</p>
        <?php else: ?>
            <table class="admin-table">
                <thead><tr><th>Negocio</th><th>Vecino</th><th>★</th><th>Mensaje</th><th>Acciones</th></tr></thead>
                <tbody>
                    <?php foreach ($pendientes as $com): ?>
                    <tr>
                        <td><strong><?= htmlspecialchars($com['negocio_nombre']) ?></strong></td>
                        <td><?= htmlspecialchars($com['nombre_usuario']) ?></td>
                        <td><span style="color:#f1c40f;"><?= str_repeat('★', $com['estrellas']) ?></span></td>
                        <td><small>"<?= htmlspecialchars($com['mensaje']) ?>"</small></td>
                        <td>
                            <a href="admin_acciones.php?accion=aprobar&id=<?= $com['id'] ?>&token=<?= $_SESSION['csrf_token'] ?>" class="btn-green" style="padding: 4px 8px; border-radius: 4px;"><i class="fa fa-check"></i></a>
                            <a href="admin_acciones.php?accion=eliminar&id=<?= $com['id'] ?>&token=<?= $_SESSION['csrf_token'] ?>" class="text-red" style="margin-left:10px;" onclick="return confirm('¿Eliminar?')"><i class="fa fa-trash"></i></a>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        <?php endif; ?>
    </div>
</div>

<script>
function addR() {
    const d = document.createElement('div'); d.className='red-input';
    d.innerHTML = '<input type="text" name="redes_nom[]" placeholder="Instagram"> <input type="text" name="redes_url[]" placeholder="URL">';
    document.getElementById('redes-list').appendChild(d);
}
function filterNegocios() {
    let input = document.getElementById("adminSearch"), filter = input.value.toLowerCase(),
        tr = document.getElementById("tablaNegocios").getElementsByTagName("tr");
    for (let i = 1; i < tr.length; i++) {
        let td = tr[i].getElementsByClassName("negocio-nombre")[0];
        if (td) tr[i].style.display = (td.textContent || td.innerText).toLowerCase().indexOf(filter) > -1 ? "" : "none";
    }
}
</script>
</body>
</html>