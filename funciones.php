<?php

function calcularDiferenciaDias($fecha_nueva, $fecha_ultima)
{
    $fechaInicio = new DateTime($fecha_nueva);
    $fechaFin = new DateTime($fecha_ultima);
    $diferencia = $fechaInicio->diff($fechaFin);

    return $diferencia->days;
}

function obtenerDiaSemana($fecha) {
    // Convierte la fecha a timestamp
    $timestamp = strtotime(str_replace('-', '/', $fecha));

    // Array asociativo para traducir nombres de días
    $diasSemana = [
        'Monday'    => 'Lunes',
        'Tuesday'   => 'Martes',
        'Wednesday' => 'Miércoles',
        'Thursday'  => 'Jueves',
        'Friday'    => 'Viernes',
        'Saturday'  => 'Sábado',
        'Sunday'    => 'Domingo'
    ];

    // Obtiene el nombre del día en inglés y lo traduce
    $nombreDia = date('l', $timestamp);
    return $diasSemana[$nombreDia] ?? 'Día inválido';
}

function generarSecuenciaCapitulos($actual, $nuevo, $entrada)
{
    if (!is_numeric($actual) || !is_numeric($nuevo) || !is_finite((float)$actual) || !is_finite((float)$nuevo) || !is_string($entrada)) {
        return null;
    }

    $actual = (float)$actual;
    $nuevo = (float)$nuevo;
    $extras = [];
    $entrada = trim($entrada);

    if ($entrada !== '') {
        foreach (explode(',', $entrada) as $decimal) {
            $decimal = trim($decimal);
            if (!preg_match('/^(?:\d+(?:\.\d*)?|\.\d+)$/D', $decimal)) {
                return null;
            }

            $capitulo = (float)$decimal;
            if (!is_finite($capitulo) || $capitulo <= $actual || $capitulo >= $nuevo) {
                return null;
            }
            $extras[] = $capitulo;
        }
    }

    if ($nuevo <= $actual) {
        return $extras ? null : [];
    }

    $secuencia = [];
    for ($capitulo = floor($actual) + 1; $capitulo < $nuevo; $capitulo++) {
        $secuencia[] = (float)$capitulo;
    }
    $secuencia = array_merge($secuencia, $extras, [$nuevo]);
    sort($secuencia, SORT_NUMERIC);

    $unicos = [];
    foreach ($secuencia as $capitulo) {
        $ultimo = end($unicos);
        if ($ultimo === false || abs($capitulo - $ultimo) > 0.000000001) {
            $unicos[] = $capitulo;
        }
    }

    return $unicos;
}

function guardarSecuenciaCapitulos($conexion, $tabla, $columnaId, $id, $columnaDiferencia, $dias, $fecha, $dia, $secuencia)
{
    if (!$secuencia) {
        return true;
    }

    $id = (int)$id;
    $dias = (int)$dias;
    $sql = "SELECT `ID`, `Numero_Capitulo` FROM `$tabla` WHERE `$columnaId` = $id ORDER BY `Fecha` DESC, `ID` DESC LIMIT 1";
    $resultado = mysqli_query($conexion, $sql);
    if (!$resultado) {
        return false;
    }

    $ultimo = mysqli_fetch_assoc($resultado);
    if ($ultimo && $ultimo['Numero_Capitulo'] === null) {
        $primerCapitulo = (float)array_shift($secuencia);
        $idHistorial = (int)$ultimo['ID'];
        $stmt = $conexion->prepare("UPDATE `$tabla` SET `Numero_Capitulo` = ?, `Fecha` = ?, `Dia` = ? WHERE `ID` = ?");
        if (!$stmt) {
            return false;
        }
        $stmt->bind_param("dssi", $primerCapitulo, $fecha, $dia, $idHistorial);
        $actualizado = $stmt->execute();
        $stmt->close();
        if (!$actualizado) {
            return false;
        }
    }

    $stmt = $conexion->prepare("INSERT INTO `$tabla` (`$columnaId`, `$columnaDiferencia`, `Numero_Capitulo`, `Fecha`, `Dia`) VALUES (?, ?, ?, ?, ?)");
    if (!$stmt) {
        return false;
    }

    foreach ($secuencia as $capitulo) {
        $capitulo = (float)$capitulo;
        $stmt->bind_param("iidss", $id, $dias, $capitulo, $fecha, $dia);
        if (!$stmt->execute()) {
            $stmt->close();
            return false;
        }
    }

    $stmt->close();
    return true;
}

function sincronizarLinkPrincipalModulo($db, $idRegistro, $modulo, $link, $estado)
{
    if (!in_array($modulo, ['manga', 'pendiente', 'todo'], true)) {
        throw new InvalidArgumentException('Modulo de enlace no valido.');
    }

    $idRegistro = (int)$idRegistro;
    $link = trim((string)$link);
    $stmt = $db->prepare("DELETE FROM manga_links WHERE ID_Registro = ? AND Modulo = ?");
    $stmt->execute([$idRegistro, $modulo]);

    if ($link === '') {
        return;
    }

    $host = parse_url($link, PHP_URL_HOST);
    $dominio = $host ? preg_replace('/^www\./', '', strtolower($host)) : '';
    $estado = trim((string)$estado);
    if ($estado === '') {
        $estado = 'Activo';
    }

    $stmt = $db->prepare(
        "INSERT INTO manga_links (ID_Registro, Modulo, Link, Dominio, Estado_Link, Es_Principal)
         VALUES (?, ?, ?, ?, ?, 1)"
    );
    $stmt->execute([$idRegistro, $modulo, $link, $dominio, $estado]);
}
