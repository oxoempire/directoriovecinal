<?php
// 1. Obtener resultados (Prioridad: Mejor valorado > Mas Popular > Alfabético)
function obtenerResultados($pdo, $q, $r_id, $orden = 'mejor_valorado') {
    switch ($orden) {
        case 'mejor_valorado':
            // Calidad primero. Si empatan en estrellas, el que tiene más votos. Si no, alfabético.
            $orden_sql = "promedio DESC, total_votos DESC, n.nombre ASC";
            break;
        case 'mas_calificaciones':
            // Popularidad primero. Si empatan en votos, el que tiene mejor nota. Si no, alfabético.
            $orden_sql = "total_votos DESC, promedio DESC, n.nombre ASC";
            break;
        case 'nombre':
        default:
            $orden_sql = "n.nombre ASC";
            break;
    }

    $sql = "SELECT n.*, 
            COALESCE(AVG(c.estrellas), 0) as promedio, 
            COUNT(c.id) as total_votos
            FROM negocios n
            LEFT JOIN comentarios c ON n.id = c.negocio_id AND c.aprobado = 1
            WHERE n.activo = 1";

    $params = [];
    if ($q !== '') {
        $sql .= " AND (
            REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(n.nombre,'á','a'),'é','e'),'í','i'),'ó','o'),'ú','u') LIKE ? OR 
            REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(n.descripcion,'á','a'),'é','e'),'í','i'),'ó','o'),'ú','u') LIKE ? OR
            n.id IN (
                SELECT nr.negocio_id FROM negocio_rubros nr 
                JOIN profesiones p ON nr.rubro_id = p.id 
                WHERE REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(p.nombre,'á','a'),'é','e'),'í','i'),'ó','o'),'ú','u') LIKE ?
            ) OR
            n.id IN (
                SELECT nt.negocio_id FROM negocios_tags nt 
                JOIN tags t ON nt.tag_id = t.id 
                WHERE REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(t.nombre,'á','a'),'é','e'),'í','i'),'ó','o'),'ú','u') LIKE ?
            )
        )";
        
        $q_limpia = str_ireplace(['á','é','í','ó','ú'], ['a','e','i','o','u'], $q);
        $term_limpio = "%$q_limpia%";
        
        $params[] = $term_limpio; 
        $params[] = $term_limpio;
        $params[] = $term_limpio;
        $params[] = $term_limpio;
    }
    
    if ($r_id !== '') {
        $sql .= " AND n.id IN (SELECT negocio_id FROM negocio_rubros WHERE rubro_id = ?)";
        $params[] = $r_id;
    }

    $sql .= " GROUP BY n.id ORDER BY $orden_sql";
    
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    return $stmt->fetchAll();
}

function obtenerRubrosDeNegocio($pdo, $negocio_id) {
    $stmt = $pdo->prepare("SELECT p.nombre FROM profesiones p JOIN negocio_rubros nr ON p.id = nr.rubro_id WHERE nr.negocio_id = ?");
    $stmt->execute([$negocio_id]);
    return $stmt->fetchAll(PDO::FETCH_COLUMN);
}

function obtenerRubrosConConteo($pdo) {
    $sql = "SELECT p.id, p.nombre, COUNT(nr.negocio_id) as total FROM profesiones p INNER JOIN negocio_rubros nr ON p.id = nr.rubro_id INNER JOIN negocios n ON nr.negocio_id = n.id WHERE n.activo = 1 GROUP BY p.id, p.nombre ORDER BY p.nombre ASC";
    return $pdo->query($sql)->fetchAll();
}

function obtenerRedes($pdo, $id) {
    $stmt = $pdo->prepare("SELECT plataforma, url FROM redes_sociales WHERE negocio_id = ?");
    $stmt->execute([$id]);
    $redes = $stmt->fetchAll();
    foreach ($redes as &$r) {
        $p = strtolower($r['plataforma']);
        if (strpos($p, 'insta') !== false) $r['icono'] = 'fa-brands fa-instagram';
        elseif (strpos($p, 'face') !== false) $r['icono'] = 'fa-brands fa-facebook';
        elseif (strpos($p, 'tik') !== false) $r['icono'] = 'fa-brands fa-tiktok';
        elseif (strpos($p, 'x') !== false || strpos($p, 'twit') !== false) $r['icono'] = 'fa-brands fa-x-twitter';
        else $r['icono'] = 'fa-solid fa-link';
    }
    return $redes;
}

function obtenerTags($pdo, $id) {
    $stmt = $pdo->prepare("SELECT t.nombre FROM tags t JOIN negocios_tags nt ON t.id = nt.tag_id WHERE nt.negocio_id = ?");
    $stmt->execute([$id]);
    return $stmt->fetchAll(PDO::FETCH_COLUMN);
}

function obtenerCalificacion($pdo, $negocio_id) {
    $stmt = $pdo->prepare("SELECT COALESCE(AVG(estrellas),0) as promedio, COUNT(*) as total FROM comentarios WHERE negocio_id = ? AND aprobado = 1");
    $stmt->execute([$negocio_id]);
    return $stmt->fetch();
}

function obtenerComentariosAprobados($pdo, $negocio_id) {
    $stmt = $pdo->prepare("SELECT * FROM comentarios WHERE negocio_id = ? AND aprobado = 1 ORDER BY fecha DESC");
    $stmt->execute([$negocio_id]);
    return $stmt->fetchAll();
}

function contienePalabrasProhibidas($texto) {
    $json = file_get_contents(__DIR__ . '/prohibidas.json');
    $datos = json_decode($json, true);
    $palabras = $datos['palabras'];
    $texto = mb_strtolower($texto);
    foreach ($palabras as $p) {
        if (strpos($texto, $p) !== false) {
            return true;
        }
    }
    return false;
}