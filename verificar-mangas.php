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
         SELECT m.ID
         FROM manga AS m
         INNER JOIN diferencias AS d ON d.ID_Manga = m.ID
         WHERE d.Numero_Capitulo IS NOT NULL
         GROUP BY m.ID
         HAVING COUNT(DISTINCT d.Numero_Capitulo) >= 2
     ) AS mangas_con_historial"
);
if (!$resultado_total) {
    http_response_code(500);
    error_log('No se pudo contar el historial de capítulos: ' . mysqli_error($conexion));
    header('Content-Type: application/json; charset=utf-8');
    exit('{"error":"No se pudo contar el historial de capítulos."}');
}

$total = (int)mysqli_fetch_assoc($resultado_total)['total'];
$paginas = (int)ceil($total / $limite);
$pagina = $paginas > 0 ? min($pagina, $paginas) : 1;
$offset = ($pagina - 1) * $limite;

$sql = "
    SELECT
        m.ID,
        m.Nombre,
        m.Link,
        m.Estado,
        m.Estado_Link,
        m.`Capitulos Vistos`,
        m.`Capitulos Totales`,
        m.Faltantes,
        m.Cantidad,
        COUNT(DISTINCT d.Numero_Capitulo) AS Capitulos_Registrados,
        MIN(d.Fecha) AS Primera_Fecha,
        MAX(d.Fecha) AS Ultima_Fecha,
        TIMESTAMPDIFF(SECOND, MIN(d.Fecha), MAX(d.Fecha)) / 86400 AS Dias_Observados,
        ROUND(
            COUNT(DISTINCT d.Numero_Capitulo) * 86400 /
            NULLIF(TIMESTAMPDIFF(SECOND, MIN(d.Fecha), MAX(d.Fecha)), 0),
            4
        ) AS Capitulos_Por_Dia
    FROM manga AS m
    INNER JOIN diferencias AS d ON d.ID_Manga = m.ID
    WHERE d.Numero_Capitulo IS NOT NULL
    GROUP BY
        m.ID,
        m.Nombre,
        m.Link,
        m.Estado,
        m.Estado_Link,
        m.`Capitulos Vistos`,
        m.`Capitulos Totales`,
        m.Faltantes,
        m.Cantidad
    HAVING COUNT(DISTINCT d.Numero_Capitulo) >= 2
    ORDER BY m.Cantidad DESC, Capitulos_Por_Dia DESC, Capitulos_Registrados DESC, Ultima_Fecha DESC, m.ID ASC
    LIMIT $offset, $limite
";

header('Content-Type: application/json; charset=utf-8');
$resultado = mysqli_query($conexion, $sql);
if (!$resultado) {
    http_response_code(500);
    error_log('No se pudo consultar el historial de capítulos: ' . mysqli_error($conexion));
    exit('{"error":"No se pudo consultar el historial de capítulos."}');
}

$mangas = [];
$ids_mangas = [];
while ($manga = mysqli_fetch_assoc($resultado)) {
    $id_manga = (int)$manga['ID'];
    $ids_mangas[] = $id_manga;
    $mangas[$id_manga] = [
        'id' => $id_manga,
        'nombre' => $manga['Nombre'],
        'link' => $manga['Link'],
        'links' => [],
        'estado' => $manga['Estado'],
        'estado_link' => $manga['Estado_Link'],
        'capitulos_vistos' => $manga['Capitulos Vistos'] === null ? null : (float)$manga['Capitulos Vistos'],
        'capitulos_totales' => $manga['Capitulos Totales'] === null ? null : (float)$manga['Capitulos Totales'],
        'faltantes' => $manga['Faltantes'] === null ? null : (float)$manga['Faltantes'],
        'cantidad' => $manga['Cantidad'] === null ? null : (int)$manga['Cantidad'],
        'capitulos_registrados' => (int)$manga['Capitulos_Registrados'],
        'primera_fecha' => $manga['Primera_Fecha'],
        'ultima_fecha' => $manga['Ultima_Fecha'],
        'dias_observados' => $manga['Dias_Observados'] === null ? null : round((float)$manga['Dias_Observados'], 4),
        'capitulos_por_dia' => $manga['Capitulos_Por_Dia'] === null ? null : (float)$manga['Capitulos_Por_Dia'],
    ];
}

$ids_mangas = array_values(array_unique(array_map('intval', $ids_mangas)));
if ($ids_mangas) {
    $lista_ids = implode(',', $ids_mangas);
    $resultado_links = mysqli_query(
        $conexion,
        "SELECT ID_Registro, Link, Dominio, Estado_Link, Es_Principal
         FROM manga_links
         WHERE ID_Registro IN ($lista_ids)
           AND Modulo = 'manga'
         ORDER BY ID_Registro ASC, Es_Principal DESC, ID ASC"
    );
    if (!$resultado_links) {
        http_response_code(500);
        error_log('No se pudieron consultar los enlaces de los mangas: ' . mysqli_error($conexion));
        exit('{"error":"No se pudieron consultar los enlaces de los mangas."}');
    }

    while ($link = mysqli_fetch_assoc($resultado_links)) {
        $id_manga = (int)$link['ID_Registro'];
        if (isset($mangas[$id_manga])) {
            $mangas[$id_manga]['links'][] = [
                'url' => $link['Link'],
                'dominio' => $link['Dominio'],
                'estado' => $link['Estado_Link'],
                'principal' => (bool)$link['Es_Principal'],
            ];
        }
    }
}

foreach ($mangas as &$manga) {
    if (!$manga['links'] && $manga['link'] !== null && $manga['link'] !== '') {
        $manga['links'][] = [
            'url' => $manga['link'],
            'dominio' => null,
            'estado' => $manga['estado_link'],
            'principal' => true,
        ];
    }
}
unset($manga);

$respuesta = [
    'pagina' => $pagina,
    'limite' => $limite,
    'total' => $total,
    'paginas' => $paginas,
    'siguiente' => $pagina < $paginas ? $pagina + 1 : null,
    'anterior' => $pagina > 1 ? $pagina - 1 : null,
    'mangas' => array_values($mangas),
];

$json = json_encode($respuesta, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_INVALID_UTF8_SUBSTITUTE);
if ($json === false) {
    http_response_code(500);
    error_log('No se pudo serializar el listado de mangas: ' . json_last_error_msg());
    exit('{"error":"No se pudo serializar el listado de mangas."}');
}

echo $json;
