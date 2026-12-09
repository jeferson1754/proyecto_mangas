<?php

function calcularDiferenciaDias($fecha_nueva, $fecha_ultima)
{
    $normalizarFecha = function ($fecha) {
        $fecha = trim((string)$fecha);
        if (!preg_match('/^(\d{4})-(\d{2})-(\d{2})(?:[ T].*)?$/', $fecha, $partes)) {
            return null;
        }

        $anio = (int)$partes[1];
        $mes = (int)$partes[2];
        $dia = (int)$partes[3];
        if ($anio < 1 || !checkdate($mes, $dia, $anio)) {
            return null;
        }

        return new DateTimeImmutable(sprintf('%04d-%02d-%02d', $anio, $mes, $dia));
    };

    $fechaInicio = $normalizarFecha($fecha_nueva);
    $fechaFin = $normalizarFecha($fecha_ultima);
    if ($fechaInicio === null || $fechaFin === null) {
        return 0;
    }

    return $fechaInicio->diff($fechaFin)->days;
}

function normalizarFechaFormulario($fecha)
{
    $fecha = trim((string)$fecha);
    if (preg_match('/^(\d{4})[-\/](\d{2})[-\/](\d{2})(?:[ T]\d{2}:\d{2}(?::\d{2})?)?$/', $fecha, $partes)) {
        $anio = (int)$partes[1];
        $mes = (int)$partes[2];
        $dia = (int)$partes[3];
    } elseif (preg_match('/^(\d{2})[-\/](\d{2})[-\/](\d{4})(?:[ T]\d{2}:\d{2}(?::\d{2})?)?$/', $fecha, $partes)) {
        $dia = (int)$partes[1];
        $mes = (int)$partes[2];
        $anio = (int)$partes[3];
    } else {
        return null;
    }

    if ($anio < 1 || !checkdate($mes, $dia, $anio)) {
        return null;
    }

    return sprintf('%04d-%02d-%02d', $anio, $mes, $dia);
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

function normalizarDominioBadge($valor)
{
    $valor = trim((string)$valor);
    if ($valor === '') {
        return '';
    }

    $host = parse_url($valor, PHP_URL_HOST);
    if (!$host) {
        $host = parse_url('//' . ltrim($valor, '/'), PHP_URL_HOST);
    }
    if (!$host) {
        return '';
    }

    return rtrim(preg_replace('/^www\./i', '', strtolower($host)), '.');
}

function coloresPredeterminadosBadgeDominios()
{
    return [
        'zonatmo.com' => ['fondo' => '#3357FF', 'texto' => '#ffffff'],
        'dragontranslation.net' => ['fondo' => '#b81414', 'texto' => '#ffffff'],
        'es.novelcool.com' => ['fondo' => '#ff7b0a', 'texto' => '#212529'],
        'mangaplus.shueisha.co.jp' => ['fondo' => '#5d0914', 'texto' => '#ffffff'],
        'manhwa-latino.com' => ['fondo' => '#ffc107', 'texto' => '#212529'],
        'webtoons.com' => ['fondo' => '#00dc64', 'texto' => '#212529']
    ];
}

function textoPredeterminadoBadgeDominio($dominio)
{
    $partes = explode('.', $dominio);
    return $partes[0] !== '' ? $partes[0] : $dominio;
}

function colorPredeterminadoBadgeDominio($dominio)
{
    $hash = hash('sha256', $dominio);
    $hue = (hexdec(substr($hash, 0, 6)) % 360) / 60;
    $saturacion = 0.65;
    $luminosidad = 0.38;
    $croma = (1 - abs(2 * $luminosidad - 1)) * $saturacion;
    $x = $croma * (1 - abs(fmod($hue, 2) - 1));

    if ($hue < 1) {
        $rgb = [$croma, $x, 0];
    } elseif ($hue < 2) {
        $rgb = [$x, $croma, 0];
    } elseif ($hue < 3) {
        $rgb = [0, $croma, $x];
    } elseif ($hue < 4) {
        $rgb = [0, $x, $croma];
    } elseif ($hue < 5) {
        $rgb = [$x, 0, $croma];
    } else {
        $rgb = [$croma, 0, $x];
    }

    $ajuste = $luminosidad - ($croma / 2);
    return sprintf(
        '#%02X%02X%02X',
        (int)round(($rgb[0] + $ajuste) * 255),
        (int)round(($rgb[1] + $ajuste) * 255),
        (int)round(($rgb[2] + $ajuste) * 255)
    );
}

function obtenerConfiguracionBadgeDominios($db)
{
    $configuracion = coloresPredeterminadosBadgeDominios();
    $existencia = $db->query(
        "SELECT COUNT(*) FROM information_schema.tables
         WHERE table_schema = DATABASE() AND table_name = 'manga_domain_badges'"
    );
    if ((int)$existencia->fetchColumn() === 0) {
        return $configuracion;
    }

    $existeTextoBadge = $db->query(
        "SELECT COUNT(*) FROM information_schema.columns
         WHERE table_schema = DATABASE()
           AND table_name = 'manga_domain_badges'
           AND column_name = 'Texto_Badge'"
    );
    $tieneTextoBadge = (int)$existeTextoBadge->fetchColumn() > 0;
    $columnas = 'Dominio, Color_Fondo, Color_Texto';
    if ($tieneTextoBadge) {
        $columnas .= ', Texto_Badge';
    }

    $consulta = $db->query("SELECT $columnas FROM manga_domain_badges");
    foreach ($consulta->fetchAll(PDO::FETCH_ASSOC) as $fila) {
        $dominio = normalizarDominioBadge($fila['Dominio']);
        if ($dominio !== ''
            && preg_match('/^#[0-9a-f]{6}$/i', $fila['Color_Fondo'])
            && preg_match('/^#[0-9a-f]{6}$/i', $fila['Color_Texto'])) {
            $etiqueta = $tieneTextoBadge ? trim($fila['Texto_Badge']) : '';
            $configuracion[$dominio] = [
                'fondo' => $fila['Color_Fondo'],
                'texto' => $fila['Color_Texto'],
                'etiqueta' => $etiqueta !== '' ? $etiqueta : textoPredeterminadoBadgeDominio($dominio)
            ];
        }
    }

    return $configuracion;
}

function estiloBadgeDominio($dominio, $configuracion)
{
    $dominio = normalizarDominioBadge($dominio);
    if ($dominio === '') {
        return ['fondo' => '#6c757d', 'texto' => '#ffffff', 'etiqueta' => ''];
    }
    if (isset($configuracion[$dominio])) {
        $estilo = $configuracion[$dominio];
        if (!isset($estilo['etiqueta']) || trim($estilo['etiqueta']) === '') {
            $estilo['etiqueta'] = textoPredeterminadoBadgeDominio($dominio);
        }
        return $estilo;
    }

    return [
        'fondo' => colorPredeterminadoBadgeDominio($dominio),
        'texto' => '#ffffff',
        'etiqueta' => textoPredeterminadoBadgeDominio($dominio)
    ];
}
