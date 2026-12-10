<!--coment-->
<header>
    <script src="//cdn.jsdelivr.net/npm/sweetalert2@11"></script>
</header>

<?php
include 'bd.php';

function alerta($alertTitle, $alertText, $alertType, $redireccion)
{
    echo '
    <script>
        Swal.fire({
            title: "' . addslashes($alertTitle) . '",
            html: "' . addslashes($alertText) . '",
            icon: "' . $alertType . '",
            showCancelButton: false,
            confirmButtonText: "OK",
            allowOutsideClick: false
        }).then(function() {
            ' . $redireccion . ';
        });
    </script>';
}

$hora_actual = date('H:i:s');

// 1. Captura y saneamiento de datos básicos
$idRegistros     = (int)$_REQUEST['id'];
$dato1           = mysqli_real_escape_string($conexion, $_REQUEST['fila1'] ?? '');
$dato3           = (float)($_REQUEST['fila3'] ?? 0);
$dato4           = (float)($_REQUEST['fila4'] ?? 0);
$dato8           = mysqli_real_escape_string($conexion, $_REQUEST['fila8'] ?? '');
$dato6           = mysqli_real_escape_string($conexion, $_REQUEST['fila6'] ?? '');
$link            = $_REQUEST['link'] ?? 'index.php'; // Redirección de retorno (regreso-modal.php)
$fecha_nueva     = mysqli_real_escape_string($conexion, $_REQUEST['fila10'] ?? '');
$fecha_ultima    = mysqli_real_escape_string($conexion, $_REQUEST['fila11'] ?? '');
$cantidad        = (int)($_REQUEST['cantidad'] ?? 0);
$nombre_anime    = mysqli_real_escape_string($conexion, $_REQUEST['animeInput'] ?? '');
$id_tabla_anime  = mysqli_real_escape_string($conexion, $_REQUEST['animeid'] ?? '');
$decimales_input = $_REQUEST['decimales_extra'] ?? '';

if (!is_finite($dato4) || $dato4 < 0) {
    alerta('Total de capítulos inválido', 'Ingresa un total de capítulos válido.', 'error', "window.location='$link'");
    die();
}

$fecha_nueva_normalizada  = normalizarFechaFormulario($fecha_nueva);
$fecha_ultima_normalizada = normalizarFechaFormulario($fecha_ultima);

if (
    $fecha_nueva_normalizada === null ||
    $fecha_ultima_normalizada === null ||
    strpos($fecha_nueva_normalizada, '0000') === 0 ||
    strpos($fecha_ultima_normalizada, '0000') === 0
) {
    alerta('Fechas inválidas o vacías', 'Debes completar ambas fechas con un formato válido (no se permite 0000-00-00).', 'error', "window.location='$link'");
    die();
}

if ($fecha_nueva_normalizada <= $fecha_ultima_normalizada) {
    alerta('Rango de fechas incorrecto', 'La fecha de última actualización debe ser mayor a la fecha del penúltimo capítulo.', 'error', "window.location='$link'");
    die();
}

$fecha_nueva  = $fecha_nueva_normalizada;
$fecha_ultima = $fecha_ultima_normalizada;

if (!is_string($decimales_input)) {
    alerta('Capítulos decimales inválidos', 'Ingresa los capítulos separados por comas.', 'error', "window.location='$link'");
    die();
}

$sql = "SELECT `$fila4` FROM $tabla WHERE `$fila7` = '$idRegistros';";
$consulta = mysqli_query($conexion, $sql);
if (!$consulta) {
    alerta('Error al validar capítulos', 'No se pudo consultar el registro para validar los capítulos.', 'error', "window.location='$link'");
    die();
}
$fila_manga = mysqli_fetch_assoc($consulta);
if (!$fila_manga) {
    alerta('Registro no encontrado', 'No se pudo encontrar el manga que intentas editar.', 'error', "window.location='$link'");
    die();
}
$vistos_anteriores_bd = (float)$fila_manga[$fila4];

$secuencia_capitulos = generarSecuenciaCapitulos($vistos_anteriores_bd, $dato4, $decimales_input);
if ($secuencia_capitulos === null) {
    alerta('Capítulos decimales inválidos', 'Usa números separados por comas y asegúrate de que cada capítulo intermedio sea mayor al actual y menor al total nuevo.', 'error', "window.location='$link'");
    die();
}

$checkbox = (isset($_REQUEST["Anime"]) && $_REQUEST["Anime"] === "SI") ? "SI" : "NO";
echo ($checkbox === "SI") ? "Anime_Verdadero<br>$checkbox<br>" : "Anime_Falso<br>$checkbox<br>";

// 2. Procesamiento de Múltiples Links (tabla manga_links) + Retrocompatibilidad ($dato2 y $estado)
$links_post       = $_POST['links'] ?? [];
$estados_post     = $_POST['estados_link'] ?? [];
$campo_principal  = 'link_principal_' . (int)$idRegistros;
$indice_principal = isset($_POST[$campo_principal]) ? (int)$_POST[$campo_principal] : 0;

$dato2  = ''; // Guardará el Link Principal para las tablas manga y tachiyomi
$estado = 'Faltante'; // Guardará el Estado del Link Principal

$stmt_del = $db->prepare("DELETE FROM manga_links WHERE ID_Registro = ? AND Modulo = 'manga'");
$stmt_del->execute([$idRegistros]);

$stmt_ins = $db->prepare("INSERT INTO manga_links (ID_Registro, Modulo, Link, Dominio, Estado_Link, Es_Principal) VALUES (?, 'manga', ?, ?, ?, ?)");
$hay_principal_valido = false;

foreach ($links_post as $idx => $url_raw) {
    $url_limpia = trim($url_raw);
    if ($url_limpia === '') {
        continue;
    }

    $host = parse_url($url_limpia, PHP_URL_HOST) ?? '';
    $dominio_limpio = preg_replace('/^www\./', '', strtolower($host));

    $estado_actual = !empty($estados_post[$idx]) ? $estados_post[$idx] : 'Activo';
    $es_principal  = ($idx === $indice_principal) ? 1 : 0;

    if ($es_principal === 1) {
        $dato2  = mysqli_real_escape_string($conexion, $url_limpia);
        $estado = mysqli_real_escape_string($conexion, $estado_actual);
        $hay_principal_valido = true;
    }

    $stmt_ins->execute([$idRegistros, $url_limpia, $dominio_limpio, $estado_actual, $es_principal]);
}

// Si el radio principal apuntaba a un input vacío, asignamos el primer link válido como principal
if (!$hay_principal_valido) {
    $stmt_first = $db->prepare("SELECT ID, Link, Estado_Link FROM manga_links WHERE ID_Registro = ? AND Modulo = 'manga' ORDER BY ID ASC LIMIT 1");
    $stmt_first->execute([$idRegistros]);
    if ($primero = $stmt_first->fetch(PDO::FETCH_ASSOC)) {
        $db->prepare("UPDATE manga_links SET Es_Principal = 1 WHERE ID = ?")->execute([$primero['ID']]);
        $dato2  = mysqli_real_escape_string($conexion, $primero['Link']);
        $estado = mysqli_real_escape_string($conexion, $primero['Estado_Link']);
    }
}

// Verificación final de Estado del Link
$estado = empty($dato2) ? "Faltante" : $estado;

$Tabla  = ucfirst($tabla);
$Tabla4 = ucfirst($tabla4);

// Busca el registro en manga
$sql = "SELECT * FROM $tabla WHERE $fila7='$idRegistros';";
$consulta = mysqli_query($conexion, $sql);

// Busca el registro en tachiyomi
$sql1 = "SELECT * FROM $tabla4 WHERE $fila9='$idRegistros';";
$consulta1 = mysqli_query($conexion, $sql1);

// Busca la fecha de la última actualización en mangas
$sql2 = "SELECT `$fila10` FROM $tabla WHERE $fila7='$idRegistros';";
$consulta2 = mysqli_query($conexion, $sql2);

$fecha_antigua = '';
while ($fila1 = mysqli_fetch_assoc($consulta2)) {
    $fecha_antigua = $fila1[$fila10];
}

$sql3 = "SELECT COUNT(Lista) as listen FROM `manga` WHERE Lista='$dato6'";
$resultado2 = mysqli_query($conexion, $sql3);
$listen = 0;
while ($fila1 = mysqli_fetch_assoc($resultado2)) {
    $listen = (int)$fila1['listen'];
}

$fecha_now = date('Y-m-d H:i:s', strtotime($fecha_nueva . ' ' . $hora_actual));
$nueva_cantidad = $cantidad + 1;
$dias = calcularDiferenciaDias($fecha_nueva, $fecha_ultima);

// Resolución de ID Anime
if (!empty($nombre_anime)) {
    $sql4 = "SELECT id FROM `anime` WHERE Nombre='$nombre_anime'";
    $resultado3 = mysqli_query($conexion, $sql4);
    $id_anime = ($fila = mysqli_fetch_assoc($resultado3)) ? $fila['id'] : 0;
} elseif (!empty($id_tabla_anime)) {
    $id_anime = $id_tabla_anime;
} else {
    $id_anime = '';
}

$nombreDiaEspañol = obtenerDiaSemana($fecha_nueva);

// Registro en historial (diferencias) por cambio de fecha
if ($fecha_antigua != $fecha_nueva) {
    $sql_dif = "INSERT INTO $tabla7 (`$fila9`, `$fila12`, `$titulo4`, `Dia`) 
                VALUES ('$idRegistros', '$dias', '$fecha_now', '$nombreDiaEspañol')";
    mysqli_query($conexion, $sql_dif);

    if ($nueva_cantidad % 5 == 0) {
        $sql_ver = "UPDATE $tabla SET $ver='NO' WHERE $fila7='$idRegistros'";
        mysqli_query($conexion, $sql_ver);
    }
}

if ($cantidad <= 0) {
    $sql_dif0 = "INSERT INTO $tabla7 (`$fila9`, `$fila12`, `$titulo4`, `Dia`) 
                 VALUES ('$idRegistros', '$dias', '$fecha_now', '$nombreDiaEspañol')";
    mysqli_query($conexion, $sql_dif0);
}

// Registro detallado por incremento de capítulos
if ($dato4 > $vistos_anteriores_bd) {
    if (!guardarSecuenciaCapitulos($conexion, $tabla7, $fila9, $idRegistros, $fila12, $dias, $fecha_now, $nombreDiaEspañol, $secuencia_capitulos)) {
        alerta('Error al guardar capítulos', 'No se pudo registrar el historial completo de capítulos.', 'error', "window.location='$link'");
        die();
    }

    // Sincronización de la columna Cantidad
    $sql_sync_cantidad = "UPDATE manga SET Cantidad = (SELECT COUNT(*) FROM $tabla7 WHERE $fila9 = '$idRegistros') WHERE $fila7 = '$idRegistros'";
    if (!mysqli_query($conexion, $sql_sync_cantidad)) {
        alerta('Error al sincronizar historial', 'No se pudo actualizar la cantidad de capítulos registrados.', 'error', "window.location='$link'");
        die();
    }
}

// Guardar nombre alternativo si no existe
$sql_check = "SELECT COUNT(*) AS count FROM nombres_mangas WHERE `$fila9` = '$idRegistros' AND `Nombre` = '$dato1'";
$result_check = mysqli_query($conexion, $sql_check);
$row = mysqli_fetch_assoc($result_check);
if ($row && $row['count'] == 0) {
    mysqli_query($conexion, "INSERT INTO nombres_mangas (`$fila9`, `Nombre`) VALUES ('$idRegistros', '$dato1')");
}

// Estadísticas historial
if ($dato8 == "Viendo") {
    $sql_stat = "SELECT 
        (SELECT COALESCE(SUM(CEIL(Faltantes / 50)), 0) FROM manga WHERE Faltantes > 0) +
        (SELECT COALESCE(SUM(CEIL(Faltantes / 50)), 0) FROM webtoon WHERE Faltantes > 0) 
    AS total_calculado";
    $result_stat = mysqli_query($conexion, $sql_stat);
    $fila_stat = mysqli_fetch_row($result_stat);
    $total_actual = (int)$fila_stat[0];

    $stmt_check = $db->prepare("SELECT total_anterior FROM estadisticas_historial WHERE categoria = 'mangas' ORDER BY fecha_actualizacion DESC LIMIT 1");
    $stmt_check->execute();
    $ultimo_registro = $stmt_check->fetchColumn();

    if ($ultimo_registro === false || $total_actual != $ultimo_registro) {
        $stmt = $db->prepare("INSERT INTO estadisticas_historial (categoria, total_anterior, fecha_actualizacion) VALUES ('mangas', ?, NOW())");
        $stmt->execute([$total_actual]);
    }
}

// Actualización principal
if ($listen < 101) {
    $sql_upd_manga = "UPDATE $tabla SET 
        `Nombre`   = '$dato1',
        `$fila2`   = '$dato2',
        `$fila3`   = '$dato3',
        `$fila4`   = '$dato4',
        `$fila8`   = '$dato8',
        `$fila6`   = '$dato6',
        `$fila13`  = '$estado',
        `$fila10`  = '$fecha_nueva',
        `$fila11`  = '$fecha_ultima',
        `Anime`    = '$checkbox',
        `$fila17`  = NOW(),
        `ID_Anime` = '$id_anime'
        WHERE `$fila7` = '$idRegistros'";

    if (!mysqli_query($conexion, $sql_upd_manga)) {
        alerta('¡Error al Actualizar!', 'No se pudo actualizar ' . $dato1 . ' en ' . $Tabla, 'error', "window.location='$link'");
        die();
    }

    // Actualizar faltantes solo para este registro
    mysqli_query($conexion, "UPDATE $tabla SET `$fila5` = (`$fila4` - `$fila3`) WHERE `$fila7` = '$idRegistros'");

    // Si también existe en Tachiyomi, sincronizar
    if (mysqli_num_rows($consulta1) > 0) {
        $sql_upd_tachi = "UPDATE $tabla4 SET 
            `$fila2`  = '$dato2',
            `$fila3`  = '$dato3',
            `$fila4`  = '$dato4',
            `$fila8`  = '$dato8',
            `$fila6`  = '$dato6',
            `$fila13` = '$estado',
            `$fila10` = '$fecha_nueva'
            WHERE `$fila9` = '$idRegistros'";

        if (!mysqli_query($conexion, $sql_upd_tachi)) {
            alerta('¡Error en Tachiyomi!', 'No se pudo actualizar ' . $dato1 . ' en ' . $Tabla4, 'error', "window.location='$link'");
            die();
        }

        mysqli_query($conexion, "UPDATE $tabla4 SET `$fila5` = (`$fila4` - `$fila3`) WHERE `$fila9` = '$idRegistros'");

        alerta('¡Registro Actualizado!', 'Actualizando ' . $dato1 . ' en ' . $Tabla . ' y en ' . $Tabla4, 'success', "window.location='$link'");
        die();
    }

    alerta('¡Registro Actualizado!', 'Actualizando ' . $dato1 . ' en ' . $Tabla, 'success', "window.location='$link'");
    die();
} else {
    alerta('¡Límite Superado!', 'El registro de ' . $dato1 . ' supera el límite de la Lista ' . $dato6, 'error', "window.location='$link'");
    die();
}