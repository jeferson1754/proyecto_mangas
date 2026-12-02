<?php
require 'bd.php';

$pagina = $_GET['pagina'] ?? '1';
if (!is_string($pagina) || !ctype_digit($pagina) || (int)$pagina < 1) {
    $pagina = 1;
} else {
    $pagina = (int)$pagina;
}

$limite = $_GET['limite'] ?? '100';
if (!is_string($limite) || !ctype_digit($limite) || (int)$limite < 1) {
    $limite = 100;
} else {
    $limite = min((int)$limite, 100);
}

$resultado_total = mysqli_query(
    $conexion,
    "SELECT COUNT(*) AS total
     FROM (
         SELECT p.ID
         FROM pendientes_manga AS p
         INNER JOIN diferencias_pendientes AS d ON d.ID_Pendientes = p.ID
         WHERE d.Numero_Capitulo IS NOT NULL
         GROUP BY p.ID
         HAVING COUNT(DISTINCT d.Numero_Capitulo) >= 2
     ) AS pendientes_con_historial"
);
if (!$resultado_total) {
    http_response_code(500);
    error_log('No se pudo contar el historial de capítulos pendientes: ' . mysqli_error($conexion));
    header('Content-Type: application/json; charset=utf-8');
    exit('{"error":"No se pudo contar el historial de capítulos pendientes."}');
}

$total = (int)mysqli_fetch_assoc($resultado_total)['total'];
$paginas = (int)ceil($total / $limite);
$pagina = $paginas > 0 ? min($pagina, $paginas) : 1;
$offset = ($pagina - 1) * $limite;

$sql = "
    SELECT
        p.ID,
        p.Nombre,
        p.Link,
        p.Estado,
        p.Estado_Link,
        p.`Capitulos Vistos`,
        p.`Capitulos Totales`,
        p.Faltantes,
        p.Cantidad,
        COUNT(DISTINCT d.Numero_Capitulo) AS Capitulos_Registrados,
        MIN(d.Fecha) AS Primera_Fecha,
        MAX(d.Fecha) AS Ultima_Fecha,
        TIMESTAMPDIFF(SECOND, MIN(d.Fecha), MAX(d.Fecha)) / 86400 AS Dias_Observados,
        ROUND(
            COUNT(DISTINCT d.Numero_Capitulo) * 86400 /
            NULLIF(TIMESTAMPDIFF(SECOND, MIN(d.Fecha), MAX(d.Fecha)), 0),
            4
        ) AS Capitulos_Por_Dia
    FROM pendientes_manga AS p
    INNER JOIN diferencias_pendientes AS d ON d.ID_Pendientes = p.ID
    WHERE d.Numero_Capitulo IS NOT NULL
    GROUP BY
        p.ID,
        p.Nombre,
        p.Link,
        p.Estado,
        p.Estado_Link,
        p.`Capitulos Vistos`,
        p.`Capitulos Totales`,
        p.Faltantes,
        p.Cantidad
    HAVING COUNT(DISTINCT d.Numero_Capitulo) >= 2
    ORDER BY p.Cantidad DESC, Capitulos_Por_Dia DESC, Capitulos_Registrados DESC, Ultima_Fecha DESC, p.ID ASC
    LIMIT $offset, $limite
";

header('Content-Type: application/json; charset=utf-8');
$resultado = mysqli_query($conexion, $sql);
if (!$resultado) {
    http_response_code(500);
    error_log('No se pudo consultar el historial de capítulos pendientes: ' . mysqli_error($conexion));
    exit('{"error":"No se pudo consultar el historial de capítulos pendientes."}');
}

$pendientes = [];
$ids_pendientes = [];
while ($pendiente = mysqli_fetch_assoc($resultado)) {
    $id_pendiente = (int)$pendiente['ID'];
    $ids_pendientes[] = $id_pendiente;
    $link = $pendiente['Link'];
    $pendientes[$id_pendiente] = [
        'id' => $id_pendiente,
        'nombre' => $pendiente['Nombre'],
        'link' => $link,
        'links' => [],
        'estado' => $pendiente['Estado'],
        'estado_link' => $pendiente['Estado_Link'],
        'capitulos_vistos' => $pendiente['Capitulos Vistos'] === null ? null : (float)$pendiente['Capitulos Vistos'],
        'capitulos_totales' => $pendiente['Capitulos Totales'] === null ? null : (float)$pendiente['Capitulos Totales'],
        'faltantes' => $pendiente['Faltantes'] === null ? null : (float)$pendiente['Faltantes'],
        'cantidad' => $pendiente['Cantidad'] === null ? null : (int)$pendiente['Cantidad'],
        'capitulos_registrados' => (int)$pendiente['Capitulos_Registrados'],
        'primera_fecha' => $pendiente['Primera_Fecha'],
        'ultima_fecha' => $pendiente['Ultima_Fecha'],
        'dias_observados' => $pendiente['Dias_Observados'] === null ? null : round((float)$pendiente['Dias_Observados'], 4),
        'capitulos_por_dia' => $pendiente['Capitulos_Por_Dia'] === null ? null : (float)$pendiente['Capitulos_Por_Dia'],
    ];
}

$ids_pendientes = array_values(array_unique(array_map('intval', $ids_pendientes)));
if ($ids_pendientes) {
    $lista_ids = implode(',', $ids_pendientes);
    $resultado_links = mysqli_query(
        $conexion,
        "SELECT ID_Registro, Link, Dominio, Estado_Link, Es_Principal
         FROM manga_links
         WHERE ID_Registro IN ($lista_ids)
           AND Modulo = 'pendiente'
         ORDER BY ID_Registro ASC, Es_Principal DESC, ID ASC"
    );
    if (!$resultado_links) {
        http_response_code(500);
        error_log('No se pudieron consultar los enlaces de los mangas pendientes: ' . mysqli_error($conexion));
        exit('{"error":"No se pudieron consultar los enlaces de los mangas pendientes."}');
    }

    while ($link = mysqli_fetch_assoc($resultado_links)) {
        $id_pendiente = (int)$link['ID_Registro'];
        if (isset($pendientes[$id_pendiente])) {
            $pendientes[$id_pendiente]['links'][] = [
                'url' => $link['Link'],
                'dominio' => $link['Dominio'],
                'estado' => $link['Estado_Link'],
                'principal' => (bool)$link['Es_Principal'],
            ];
        }
    }
}

foreach ($pendientes as &$pendiente) {
    if (!$pendiente['links'] && $pendiente['link'] !== null && $pendiente['link'] !== '') {
        $pendiente['links'][] = [
            'url' => $pendiente['link'],
            'dominio' => null,
            'estado' => $pendiente['estado_link'],
            'principal' => true,
        ];
    }
}
unset($pendiente);

$respuesta = [
    'pagina' => $pagina,
    'limite' => $limite,
    'total' => $total,
    'paginas' => $paginas,
    'siguiente' => $pagina < $paginas ? $pagina + 1 : null,
    'anterior' => $pagina > 1 ? $pagina - 1 : null,
    'mangas' => array_values($pendientes),
];

$json = json_encode($respuesta, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_INVALID_UTF8_SUBSTITUTE);
if ($json === false) {
    http_response_code(500);
    error_log('No se pudo serializar el listado de mangas pendientes: ' . json_last_error_msg());
    exit('{"error":"No se pudo serializar el listado de mangas pendientes."}');
}

echo $json;
