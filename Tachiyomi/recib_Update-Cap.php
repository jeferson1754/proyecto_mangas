<!--- -->
<header>
    <script src="//cdn.jsdelivr.net/npm/sweetalert2@11"></script>
</header>

<?php
include 'bd.php';
$idRegistros = $_REQUEST['id'];
$nombre      = $_REQUEST['nombre'];
$vistos      = $_REQUEST['vistos'];
$caps        = $_REQUEST['capitulos'];
$id_manga    = $_REQUEST['id_manga'];
$link        = $_REQUEST['link'];

if (
    !is_numeric($vistos) ||
    !preg_match('/^(?:\d+(?:\.\d{1,2})?|\.\d{1,2})$/D', (string)$vistos) ||
    (float)$vistos <= 0
) {
    echo '<script>
        Swal.fire({
            icon: "error",
            title: "Cantidad de episodios no válida",
            text: "Ingrese una cantidad mayor que 0 con hasta 2 decimales, como 0.10 o 0.50."
        }).then(function() {
            window.location = ' . json_encode($link) . ';
        });
    </script>';
    exit;
}

$vistos = (float)$vistos;
$caps = (float)$caps;

$sql  = ("SELECT * FROM $tabla WHERE `$fila3` < `$fila4` and `$fila7`='$idRegistros';");
$sql1 = ("SELECT (`$fila4`-`$fila3`) FROM `$tabla` where `$fila7`='$idRegistros';");
$sql2 = ("SELECT (`$fila4`-`$fila3`) FROM `$tabla2` where `$fila7`='$id_manga';");

$emision      = mysqli_query($conexion, $sql);
$validar      = mysqli_query($conexion, $sql1);
$validar_manga = mysqli_query($conexion, $sql2);
if (!$emision || mysqli_num_rows($emision) === 0) {
    echo '<script>
        Swal.fire({icon: "error", title: "No quedan capítulos disponibles para marcar."})
            .then(function() { window.location = ' . json_encode($link) . '; });
    </script>';
    exit;
}
if (!$validar || !$validar_manga) {
    echo '<script>
        Swal.fire({icon: "error", title: "No se pudieron validar los capítulos."})
            .then(function() { window.location = ' . json_encode($link) . '; });
    </script>';
    exit;
}

$manga_restantes = mysqli_fetch_array($validar_manga);
if (!$manga_restantes) {
    echo '<script>
        Swal.fire({icon: "error", title: "No se encontró el manga asociado."})
            .then(function() { window.location = ' . json_encode($link) . '; });
    </script>';
    exit;
}

while ($rows = mysqli_fetch_array($validar)) {
    $disponibles = min((float)$rows[0], (float)$manga_restantes[0]);

    echo $idRegistros;
    echo "<br>";
    echo $nombre;
    echo "<br>";
    echo $vistos;
    echo "<br>";
    echo $sql;
    echo "<br>";
    echo $sql1;
    echo "<br>";
    echo $caps;
    echo "<br>";
    echo $link;
    echo "<br>";


    if ($vistos <= $disponibles) {
        echo "capitulos permitidos: " . $disponibles . "<br>";
        echo "Esta bien  ";
        echo "<br>";
        echo "" . $rows[0] . "<=" . $vistos . "";
        echo "<br>";
        try {

            $sql = "UPDATE $tabla SET `$fila3` ='" . $caps . "'+'" . $vistos . "' WHERE `$fila7`='" . $idRegistros . "' AND `$fila3` < `$fila4`;";
            $resultado = mysqli_query($conexion, $sql);
            echo $sql;
            echo "<br>";
            echo '<script>
            Swal.fire({
                icon: "success",
                title: "Actualizando Capitulos Vistos de ' . $nombre . ' en Tachiyomi",
                confirmButtonText: "OK"
            }).then(function() {
      window.location = "' . $link . '";
            });
            </script>';
        } catch (PDOException $e) {
            $conn = null;
        }

        try {
            $sql = "UPDATE $tabla2 SET `$fila3` ='" . $caps . "'+'" . $vistos . "' WHERE `$fila7`='" . $id_manga . "' AND `$fila3` < `$fila4`;";
            $resultado = mysqli_query($conexion, $sql);
            echo $sql;
        } catch (PDOException $e) {
            $conn = null;
        }

         echo "<br>";

        try {
            $sql = "UPDATE $tabla2 SET `$fila5`= (`$fila4`-`$fila3`) WHERE `$fila7`='" . $id_manga . "';";
            $resultado = mysqli_query($conexion, $sql);
            echo $sql;
        } catch (PDOException $e) {
            $conn = null;
            echo $e;
            echo "<br>";
            echo $sql;
        }

         echo "<br>";

        try {
            $sql = "UPDATE $tabla SET `$fila5`= (`$fila4`-`$fila3`) WHERE `$fila7`='" . $idRegistros . "';";
            $resultado = mysqli_query($conexion, $sql);
            echo $sql;
        } catch (PDOException $e) {
            $conn = null;
            echo $e;
            echo "<br>";
            echo $sql;
        }
    } else {
        echo '<script>
        Swal.fire({
            icon: "error",
            title: "Los Capitulos Ingresados  de ' . $nombre . ' Superan el Total Permitido",
            confirmButtonText: "OK"
        }).then(function() {
             window.location = "' . $link . '";
        });
        </script>';
        echo "capitulos permitidos: " . $disponibles . "<br>";
        echo "" . $disponibles . "<=" . $vistos . "";
        echo "<br>";
        echo "los capitulos vistos superan el total";
        echo "<br>";
        try {

            $sql = "UPDATE $tabla SET `$fila5`= (`$fila4`-`$fila3`) WHERE `$fila7`='" . $idRegistros . "';";
            $resultado = mysqli_query($conexion, $sql);
            echo $sql;
        } catch (PDOException $e) {
            $conn = null;
            echo $e;
            echo "<br>";
            echo $sql;
        }

        echo "<br>";

        try {
            $sql = "UPDATE $tabla2 SET `$fila5`= (`$fila4`-`$fila3`) WHERE `$fila7`='" . $id_manga . "';";
            $resultado = mysqli_query($conexion, $sql);
            echo $sql;
        } catch (PDOException $e) {
            $conn = null;
            echo $e;
            echo "<br>";
            echo $sql;
        }
    }
}
