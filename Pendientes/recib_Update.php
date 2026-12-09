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
            title: "' . $alertTitle . '",
            text: "' . $alertText . '",
            html: "' . $alertText . '",
            icon: "' . $alertType . '",
            showCancelButton: false,
            confirmButtonText: "OK",
            closeOnConfirm: false
        }).then(function() {
          ' . $redireccion . '  ; // Redirigir a la página principal
        });
    </script>';
}

$hora_actual = date('H:i:s');


$idRegistros = $_REQUEST['id'];
$dato1       = $_REQUEST['fila1'];
$dato2       = $_REQUEST['fila2'] ?? '';
$dato3       = $_REQUEST['fila3'];
$dato4       = $_REQUEST['fila4'];
$dato8       = $_REQUEST['fila8'];
$dato6       = $_REQUEST['fila6'];
$estado      = $_REQUEST['fila13'] ?? 'Faltante';
$link        = $_REQUEST['link'];
$fecha_nueva = $_REQUEST['fila10'];
$fecha_ultima = $_REQUEST['fila11'];
$cantidad    = $_REQUEST['cantidad'];
$nombre_anime       = $_REQUEST['animeInput'] ?? null;
$id_tabla_anime       = $_REQUEST['animeid'] ?? null;
$decimales_input = $_REQUEST['decimales_extra'] ?? '';

$checkbox = $_REQUEST["Anime"] ?? "NO";
echo ($checkbox === "SI") ? "Anime_Verdadero<br>$checkbox<br>" : "Anime_Falso<br>$checkbox<br>";

$fecha_nueva_normalizada = normalizarFechaFormulario($fecha_nueva);
$fecha_ultima_normalizada = normalizarFechaFormulario($fecha_ultima);
if ($fecha_nueva_normalizada === null || $fecha_ultima_normalizada === null) {
    alerta('Fechas inválidas', 'Las fechas deben estar completas y tener un formato válido.', 'error', "window.location='$link'");
    die();
}
$fecha_nueva = $fecha_nueva_normalizada;
$fecha_ultima = $fecha_ultima_normalizada;

if (!is_numeric($dato3) || !is_numeric($dato4) || !is_finite((float)$dato3) || !is_finite((float)$dato4)) {
    alerta('Capítulos inválidos', 'Ingresa cantidades de capítulos válidas.', 'error', "window.location='$link'");
    die();
}
$dato3 = (float)$dato3;
$dato4 = (float)$dato4;

// Verificación de Estado del Link
$estado = empty($dato2) ? "Faltante" : $estado;

//Agranda la primera letra de la varible
$Tabla = ucfirst($tabla);

//Busca el registro en manga
$sql = ("SELECT * FROM $tabla where $fila7='$idRegistros';");
$consulta = mysqli_query($conexion, $sql);
if (!$consulta) {
    alerta('Error al validar capítulos', 'No se pudo consultar el manga pendiente.', 'error', "window.location='$link'");
    die();
}
$manga_actual = mysqli_fetch_assoc($consulta);
if (!$manga_actual) {
    alerta('Registro no encontrado', 'No se pudo encontrar el manga pendiente que intentas editar.', 'error', "window.location='$link'");
    die();
}
$vistos_anteriores_bd = (float)$manga_actual[$fila4];
$secuencia_capitulos = generarSecuenciaCapitulos($vistos_anteriores_bd, $dato4, $decimales_input);
if ($secuencia_capitulos === null) {
    alerta('Capítulos decimales inválidos', 'Usa números separados por comas y asegúrate de que cada capítulo intermedio sea mayor al actual y menor al total nuevo.', 'error', "window.location='$link'");
    die();
}

$links_post = isset($_POST['links']) && is_array($_POST['links']) ? $_POST['links'] : [$dato2];
$estados_post = isset($_POST['estados_link']) && is_array($_POST['estados_link']) ? $_POST['estados_link'] : [$estado];
$campo_principal = 'link_principal_' . (int)$idRegistros;
$indice_principal = isset($_POST['link_principal'])
    ? (int)$_POST['link_principal']
    : (isset($_POST[$campo_principal]) ? (int)$_POST[$campo_principal] : 0);
$dato2 = '';
$estado = 'Faltante';

$hay_principal_valido = false;
$primer_link_id = null;
$primer_link_url = '';
$primer_link_estado = '';

try {
    $db->beginTransaction();
    $stmt_del_links = $db->prepare("DELETE FROM manga_links WHERE ID_Registro = ? AND Modulo = 'pendiente'");
    $stmt_del_links->execute([$idRegistros]);
    $stmt_ins_link = $db->prepare(
        "INSERT INTO manga_links (ID_Registro, Modulo, Link, Dominio, Estado_Link, Es_Principal)
         VALUES (?, 'pendiente', ?, ?, ?, ?)"
    );

    foreach ($links_post as $indice => $url_raw) {
        if (!is_string($url_raw)) {
            continue;
        }

        $url_limpia = trim($url_raw);
        if ($url_limpia === '') {
            continue;
        }

        $host = parse_url($url_limpia, PHP_URL_HOST) ?: '';
        $dominio_limpio = preg_replace('/^www\./', '', strtolower($host));
        $estado_actual = isset($estados_post[$indice]) && is_string($estados_post[$indice])
            ? trim($estados_post[$indice])
            : 'Activo';
        if ($estado_actual === '') {
            $estado_actual = 'Activo';
        }
        $es_principal = ((int)$indice === $indice_principal) ? 1 : 0;

        $stmt_ins_link->execute([$idRegistros, $url_limpia, $dominio_limpio, $estado_actual, $es_principal]);
        if ($primer_link_id === null) {
            $primer_link_id = (int)$db->lastInsertId();
            $primer_link_url = $url_limpia;
            $primer_link_estado = $estado_actual;
        }

        if ($es_principal === 1) {
            $dato2 = mysqli_real_escape_string($conexion, $url_limpia);
            $estado = mysqli_real_escape_string($conexion, $estado_actual);
            $hay_principal_valido = true;
        }
    }
    
    if (!$hay_principal_valido && $primer_link_id !== null) {
        $db->prepare("UPDATE manga_links SET Es_Principal = 1 WHERE ID = ?")->execute([$primer_link_id]);
        $dato2 = mysqli_real_escape_string($conexion, $primer_link_url);
        $estado = mysqli_real_escape_string($conexion, $primer_link_estado);
    }
    $db->commit();
} catch (PDOException $e) {
    if ($db->inTransaction()) {
        $db->rollBack();
    }
    alerta('Error al guardar links', 'No se pudieron guardar los links alternos.', 'error', "window.location='$link'");
    die();
}

//Busca el fecha de la ultima actualizacion en mangas
$sql2 = ("SELECT `$fila10` FROM $tabla where $fila7='$idRegistros';");
$consulta2 = mysqli_query($conexion, $sql2);

//Saca la ultima fecha registrada
while ($fila1 = mysqli_fetch_assoc($consulta2)) {
    $fecha_antigua = $fila1[$fila10];
}

echo $fecha_antigua;
echo "<br>";

//Une la fecha nueva con la hora actual para hacer la fecha_now
$fecha_now = date('Y-m-d H:i:s', strtotime($fecha_nueva . ' ' . $hora_actual));

echo $sql;
echo "<br>";
echo $sql2;
echo "<br>";
echo "Fecha Ultimo Capitulo : " . $fecha_ultima;
echo "<br>";
echo "Fecha Nuevo Capitulo : " . $fecha_nueva;
echo "<br>";
echo $cantidad;
echo "<br>";
$nueva_cantidad = $cantidad + 1;
echo $nueva_cantidad;
$Tabla = ucfirst($tabla);
$Tabla4 = ucfirst($tabla4);

//Hacer la resta de dias
$dias = calcularDiferenciaDias($fecha_nueva, $fecha_ultima);
echo "Dias :" . $dias;
echo "<br>";
echo $estado;
echo "<br>";
echo "$dato1 existe en $tabla";
echo "<br>";

if ($nombre_anime != null && $nombre_anime != '') {
    $sql4 = "SELECT id FROM `anime` WHERE Nombre='$nombre_anime'";
    $resultado3 = mysqli_query($conexion, $sql4);
    echo $sql4 . "<br>";

    $id_anime = ($fila = mysqli_fetch_assoc($resultado3)) ? $fila['id'] : 0;
} else if ($id_tabla_anime != null && $id_tabla_anime != '') {

    $id_anime = $id_tabla_anime;
} else {
    $id_anime = '';
}


// Convierte la fecha a un timestamp
$timestamp = strtotime(str_replace('-', '/', $fecha_nueva));

$nombreDiaEspañol = obtenerDiaSemana($fecha_nueva); // Salida: 

echo "<br>";

if ($fecha_antigua == $fecha_nueva) {
    echo "Las ultimas dos fechas son iguales";
} else {
    echo "Las ultimas dos fechas  no son iguales";
    echo "<br>";

    //Hace el ingreso de datos en diferencias
    try {

        $sql = "INSERT INTO $tabla7 (`$fila9`, `$fila12`,`$titulo4`,`Dia`) VALUES
        ('" . $idRegistros . "', '" . $dias . "', '" . $fecha_now . "','" . $nombreDiaEspañol . "');";
        $resultado = mysqli_query($conexion, $sql);
        echo $sql;
    } catch (PDOException $e) {
        echo $e;
        echo "<br>";
        echo $sql;
    }
    if ($nueva_cantidad % 5 == 0) {
        echo "El número $nueva_cantidad es múltiplo de 5.<br>";

        try {
            $sql2 = "UPDATE $tabla SET $ver='NO' where $fila7='$idRegistros';";
            $resultado = mysqli_query($conexion, $sql2);
            echo $sql2 . "<br>";
        } catch (PDOException $e) {
            echo $e;
            echo "<br>";
            echo $sql2;
        }
    } else {
        echo "El número $nueva_cantidad no es múltiplo de 5.<br>";
    }
}
echo "<br>";

echo $cantidad;
echo "<br>";

if ($cantidad <= 0) {
    echo "igual a cero:" . $cantidad;
    echo "<br>";
    //Hace el ingreso de datos en diferencias
    try {

        $sql = "INSERT INTO $tabla7 (`$fila9`, `$fila12`,`$titulo4`,`Dia`) VALUES
        ('" . $idRegistros . "', '" . $dias . "', '" . $fecha_now . "','" . $nombreDiaEspañol . "');";
        $resultado = mysqli_query($conexion, $sql);
        echo $sql;
    } catch (PDOException $e) {
        echo $e;
        echo "<br>";
        echo $sql;
    }
} else {
    echo "mayor a cero:" . $cantidad;
}
echo "<br>";

if ($dato4 > $vistos_anteriores_bd) {
    if (!guardarSecuenciaCapitulos($conexion, $tabla7, $fila9, $idRegistros, $fila12, $dias, $fecha_now, $nombreDiaEspañol, $secuencia_capitulos)) {
        alerta('Error al guardar capítulos', 'No se pudo registrar el historial completo de capítulos.', 'error', "window.location='$link'");
        die();
    }
}

try {
    $sql = "UPDATE $tabla SET `$fila5`= (`$fila4`-`$fila3`);";
    $resultado = mysqli_query($conexion, $sql);
    echo $sql;
} catch (PDOException $e) {
    echo $e;
    echo "<br>";
    echo $sql;
}

//Hace una actualizacion general de las cantidad de diferencias con el ID Manga
$sql3 = ("UPDATE $tabla SET Cantidad = ( SELECT COUNT(*) AS cantidad_productos FROM $tabla7 WHERE $tabla.ID = $tabla7.$fila9) ;");
echo $sql3;
$consulta3 = mysqli_query($conexion, $sql3);
echo "<br>";
echo $link;
echo "<br>";

try {
    // Verificar si el nombre ya existe en la tabla
    $sql_check = "SELECT COUNT(*) AS count FROM nombres_pendientes WHERE `$fila9` = '$idRegistros' AND `Nombre` = '$dato1'";
    $result_check = mysqli_query($conexion, $sql_check);
    $row = mysqli_fetch_assoc($result_check);

    if ($row['count'] == 0) { // Si no existe, insertar
        $sql = "INSERT INTO nombres_pendientes (`$fila9`, `Nombre`) VALUES ('$idRegistros', '$dato1')";
        $resultado = mysqli_query($conexion, $sql);
        echo "Registro insertado: " . $sql;
    } else {
        echo "El nombre ya existe en la tabla.";
    }
} catch (PDOException $e) {
    $conn = null;
    echo "Error: " . $e->getMessage();
}

//Hace la actualizacion en mangas
try {
    $sql = "UPDATE $tabla SET 
    `Nombre` ='" . $dato1 . "',
    `$fila2` ='" . $dato2 . "',
    `$fila3` ='" . $dato3 . "',
    `$fila4` ='" . $dato4 . "',
    `$fila8` ='" . $dato8 . "',
    `$fila6` ='" . $dato6 . "',
    `$fila13`='" . $estado . "',
    `$fila10`='" . $fecha_nueva . "',
    `$fila11`='" . $fecha_ultima . "',
    `Anime`='" . $checkbox . "',
    `$fila17`=NOW(),
    `ID_Anime`='" . $id_anime . "'
    WHERE `$fila7`='" . $idRegistros . "'";
    $resultado = mysqli_query($conexion, $sql);
    echo $sql;
    if (!$resultado) {
        alerta('Error al actualizar', 'No se pudo actualizar el manga pendiente.', 'error', "window.location='$link'");
        die();
    }

} catch (PDOException $e) {
    echo $e;
    echo "<br>";
    echo $sql;


    $alertTitle = '¡Registro No Existe!';
    $alertText = 'Registro de ' . $dato1 . ' No Existe en  ' . $titulo7 . '';
    $alertType = 'error';
    $redireccion = "window.location='$link'";

    alerta($alertTitle, $alertText, $alertType, $redireccion);
    die();
}



$alertTitle = '¡Registro Actualizado!';
$alertText = 'Actualizando ' . $dato1 . ' en ' . $titulo7 . '';
$alertType = 'success';
$redireccion = "window.location='$link'";

alerta($alertTitle, $alertText, $alertType, $redireccion);
die();
