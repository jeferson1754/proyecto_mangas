<!--coment-->
<header>
    <script src="//cdn.jsdelivr.net/npm/sweetalert2@11"></script>
</header>

<?php
include 'bd.php';

$hora_actual = date('H:i:s');
$idRegistros  = $_REQUEST['id'];
$nombre       = $_REQUEST['nombre'];
$total        = $_REQUEST['total'];
$caps         = $_REQUEST['capitulos'];
$link         = $_REQUEST['link'];
$fecha_ultima = $_REQUEST['fecha'];
$fecha_actual = $_REQUEST['fecha_cap'];
$cantidad     = (int)$_REQUEST['cantidad'];
$decimales_input = $_REQUEST['decimales_extra'] ?? '';

//Agranda la primera letra de la varible
$Tabla = ucfirst($tabla);
$Tabla4 = ucfirst($tabla4);

$sql = ("SELECT * FROM $tabla WHERE $fila7='$idRegistros';");
$sql2 = ("SELECT * FROM $tabla4 where $fila9='$idRegistros';");

$consulta1    = mysqli_query($conexion, $sql2);
$consulta      = mysqli_query($conexion, $sql);
if (!$consulta) {
    echo '<script>Swal.fire({icon:"error", title:"Error al consultar el manga"}).then(function(){window.location=' . json_encode($link) . ';});</script>';
    die();
}
$manga_actual = mysqli_fetch_assoc($consulta);
if (!$manga_actual) {
    echo '<script>Swal.fire({icon:"error", title:"Registro no encontrado"}).then(function(){window.location=' . json_encode($link) . ';});</script>';
    die();
}
$total_anterior = (float)$manga_actual[$fila4];
$secuencia_capitulos = generarSecuenciaCapitulos($total_anterior, $total, $decimales_input);
if ($secuencia_capitulos === null) {
    echo '<script>Swal.fire({icon:"error", title:"Capítulos decimales inválidos", text:"Usa números separados por comas, mayores al total actual y menores al total nuevo."}).then(function(){window.location=' . json_encode($link) . ';});</script>';
    die();
}

//Busca el fecha de la ultima actualizacion en mangas
$sql3 = ("SELECT `$fila10` FROM $tabla where $fila7='$idRegistros';");
$consulta2 = mysqli_query($conexion, $sql3);

//Saca la ultima fecha registrada
while ($fila1 = mysqli_fetch_assoc($consulta2)) {
    $fecha_antigua = $fila1[$fila10];
}
$stmt_fecha_historial = $conexion->prepare(
    "SELECT Fecha FROM $tabla7 WHERE `$fila9` = ? ORDER BY Fecha DESC, ID DESC LIMIT 1"
);
if ($stmt_fecha_historial) {
    $stmt_fecha_historial->bind_param("i", $idRegistros);
    if ($stmt_fecha_historial->execute()) {
        $resultado_fecha_historial = $stmt_fecha_historial->get_result()->fetch_assoc();
        if ($resultado_fecha_historial && !empty($resultado_fecha_historial['Fecha'])) {
            $fecha_antigua = $resultado_fecha_historial['Fecha'];
        }
    }
    $stmt_fecha_historial->close();
}

$nombreDiaEspañol = obtenerDiaSemana($fecha_actual);


echo $nombreDiaEspañol;
echo "<br>";

echo $fecha_ultima;
echo "<br>";
echo $fecha_actual;
$nueva_fecha = date('Y-m-d H:i:s', strtotime($fecha_actual . ' ' . $hora_actual));
echo "<br>";
echo $nueva_fecha;
echo "<br>";
echo $fecha_antigua;
echo "<br>";
echo $idRegistros;
echo "<br>";
echo $nombre;
echo "<br>";
echo $total;
echo "<br>";
echo $caps;
echo "<br>";
echo $sql;
echo "<br>";
echo $sql2;
echo "<br>";
echo $link;
echo "<br>";
echo $cantidad;
echo "<br>";
$nueva_cantidad = $cantidad + 1;
echo $nueva_cantidad;
echo "<br>";
echo "Fecha Ultimo Capitulo : " . $fecha_ultima;
echo "<br>";
echo "Fecha Nuevo Capitulo : " . $fecha_actual;
echo "<br>";



$dias = calcularDiferenciaDias($fecha_actual, $fecha_antigua);

echo "Dias :" . $dias;
echo "<br>";
echo "$nombre existe en $tabla";
echo "<br>";

// Buscamos si este número de capítulo ya existe para este manga en el historial de diferencias
$capitulo_repetido = false;
try {
    // $idRegistros es el ID del manga, $total es el número de capítulo actual
    $sql_check_cap = "SELECT COUNT(*) as existe FROM $tabla7 
                      WHERE `$fila9` = '$idRegistros' 
                      AND `Numero_Capitulo` = '$total'";

    $query_check_cap = mysqli_query($conexion, $sql_check_cap);
    $res_check_cap = mysqli_fetch_assoc($query_check_cap);

    if ($res_check_cap['existe'] > 0) {
        $capitulo_repetido = true;
    }
} catch (Exception $e) {
    echo "Error al verificar duplicado de capítulo: " . $e->getMessage() . "<br>";
}

// NUEVA LÓGICA: Si es la misma fecha PERO el capítulo es diferente (no está repetido), SÍ lo deja pasar.
if ($fecha_antigua == $fecha_actual && $capitulo_repetido) {
    echo "Las últimas dos fechas son iguales Y este capítulo ya fue registrado hoy.";
    echo "<br>";
} else {
    echo "Insertando en diferencias (Nueva fecha o nuevo capítulo decimal en el mismo día).";
    echo "<br>";

    if (!guardarSecuenciaCapitulos($conexion, $tabla7, $fila9, $idRegistros, $fila12, $dias, $nueva_fecha, $nombreDiaEspañol, $secuencia_capitulos)) {
        echo '<script>Swal.fire({icon:"error", title:"Error al guardar capítulos", text:"No se pudo registrar el historial completo."}).then(function(){window.location=' . json_encode($link) . ';});</script>';
        die();
    }

    // Sistema de validación de múltiplos de 5 (Tu código original intacto)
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

//Hace la actualizacion en mangas
try {
    $sql = "UPDATE $tabla SET 
    `$fila4` ='" . $total . "',
    `$fila10`='" . $fecha_actual . "',
    `$fila11`='" . $fecha_antigua . "',
    `$fila17`=NOW()
    WHERE `$fila7`='" . $idRegistros . "'";
    $resultado = mysqli_query($conexion, $sql);
    echo $sql;
} catch (PDOException $e) {
    echo $e;
    echo "<br>";
    echo $sql;
    echo '<script>
    Swal.fire({
        icon: "error",
        title: "Registro de ' . $nombre . ' Existe en  ' . $Tabla . '",
        confirmButtonText: "OK"
    }).then(function() {
         window.location = "' . $link . '"; 
    });
    </script>';
}

if (mysqli_num_rows($consulta1) > 0) {
    echo "Existe en $tabla4 y en $tabla";
    echo "<br>";

    //Actualiza los datos requeridos en tachiyomi
    try {
        $sql = "UPDATE $tabla4 SET 
        `$fila4` ='" . $total . "',
        `$fila10`='" . $fecha_actual . "'
        WHERE `$fila9`='" . $idRegistros . "';";
        $resultado = mysqli_query($conexion, $sql);
        echo $sql;
    } catch (PDOException $e) {
        echo $e;
        echo "<br>";
        echo $sql;
        echo '<script>
        Swal.fire({
            icon: "error",
            title: "Registro de ' . $nombre . ' Existe en  ' . $Tabla . ' y en ' . $Tabla4 . '",
            confirmButtonText: "OK"
        }).then(function() {
            window.location = "' . $link . '"; 
        });
        </script>';
    }

    echo '<script>
        Swal.fire({
            icon: "success",
            title: "Actualizando Capitulos Totales de ' . $nombre . ' en ' . $Tabla . ' y en ' . $Tabla4 . '",
            confirmButtonText: "OK"
        }).then(function() {
            window.location = "' . $link . '"; 
        });
    </script>';
} else {

    echo '<script>
        Swal.fire({
            icon: "success",
            title: "Actualizando Capitulos Totales de ' . $nombre . ' en ' . $Tabla . '",
            confirmButtonText: "OK"
        }).then(function() {
            window.location = "' . $link . '"; 
        });
    </script>';
}
echo "<br>";

//Hace la actualizacion general de faltantes de mangas
try {
    $sql = "UPDATE $tabla SET `$fila5`= (`$fila4`-`$fila3`);";
    $resultado = mysqli_query($conexion, $sql);
    echo $sql;
} catch (PDOException $e) {
    echo $e;
    echo "<br>";
    echo $sql;
}

echo "<br>";

//Hace la actualizacion general de faltantes de tachiyomi
try {
    $sql = "UPDATE $tabla4 SET `$fila5`= (`$fila4`-`$fila3`);";
    $resultado = mysqli_query($conexion, $sql);
    echo $sql;
} catch (PDOException $e) {
    echo $e;
    echo "<br>";
    echo $sql;
}

echo "<br>";

//Hace una actualizacion general de las cantidad de diferencias con el ID Manga
$sql3 = ("UPDATE manga SET Cantidad = ( SELECT COUNT(*) AS cantidad_productos FROM diferencias WHERE manga.ID = diferencias.ID_Manga) ;");
echo $sql3;
$consulta3 = mysqli_query($conexion, $sql3);
echo "<br>";
echo $link;
echo "<br>";
