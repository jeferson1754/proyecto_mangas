<?php

require 'bd.php';

$db->exec(
    "CREATE TABLE IF NOT EXISTS manga_domain_badges (
        Dominio VARCHAR(253) NOT NULL PRIMARY KEY,
        Texto_Badge VARCHAR(100) NOT NULL DEFAULT '',
        Color_Fondo CHAR(7) NOT NULL,
        Color_Texto CHAR(7) NOT NULL,
        Actualizado_En TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4"
);

$columnaTextoBadge = $db->query(
    "SELECT COUNT(*) FROM information_schema.columns
     WHERE table_schema = DATABASE()
       AND table_name = 'manga_domain_badges'
       AND column_name = 'Texto_Badge'"
);
if ((int)$columnaTextoBadge->fetchColumn() === 0) {
    $db->exec("ALTER TABLE manga_domain_badges ADD COLUMN Texto_Badge VARCHAR(100) NOT NULL DEFAULT '' AFTER Dominio");
}

$esDominioValido = function ($dominio) {
    return filter_var($dominio, FILTER_VALIDATE_IP) !== false
        || preg_match('/^(?=.{1,253}$)(?:[a-z0-9](?:[a-z0-9-]{0,61}[a-z0-9])?\.)+[a-z]{2,63}$/i', $dominio);
};

$obtenerDominiosDetectados = function () use ($db) {
    $dominios = [];
    $linksRegistrados = $db->query(
        "SELECT Dominio FROM manga_links WHERE Dominio IS NOT NULL AND TRIM(Dominio) <> ''"
    );
    foreach ($linksRegistrados->fetchAll(PDO::FETCH_COLUMN) as $valor) {
        $dominio = normalizarDominioBadge($valor);
        if ($dominio !== '') {
            $dominios[$dominio] = true;
        }
    }

    foreach (['manga', 'tachiyomi', 'webtoon', 'pendientes_manga', 'finalizados_manga'] as $tabla) {
        $linksLegacy = $db->query(
            "SELECT `Link` FROM `$tabla` WHERE `Link` IS NOT NULL AND TRIM(`Link`) <> ''"
        );
        foreach ($linksLegacy->fetchAll(PDO::FETCH_COLUMN) as $valor) {
            $dominio = normalizarDominioBadge($valor);
            if ($dominio !== '') {
                $dominios[$dominio] = true;
            }
        }
    }

    return array_keys($dominios);
};

$error = '';
$mensaje = '';
$accion = $_POST['accion'] ?? '';

if ($accion === 'agregar') {
    $valorDominio = $_POST['dominio'] ?? '';
    $dominio = is_string($valorDominio) ? normalizarDominioBadge($valorDominio) : '';
    if (!$esDominioValido($dominio)) {
        $error = 'Ingresa un dominio válido, por ejemplo: ejemplo.com.';
    } else {
        $configuracion = obtenerConfiguracionBadgeDominios($db);
        $estilo = estiloBadgeDominio($dominio, $configuracion);
        $insertar = $db->prepare(
            "INSERT IGNORE INTO manga_domain_badges (Dominio, Texto_Badge, Color_Fondo, Color_Texto) VALUES (?, ?, ?, ?)"
        );
        $insertar->execute([$dominio, $estilo['etiqueta'], $estilo['fondo'], $estilo['texto']]);
        header('Location: gestion-dominios.php?agregado=1');
        exit;
    }
} elseif ($accion === 'guardar') {
    $dominiosPost = $_POST['dominios'] ?? null;
    $etiquetasPost = $_POST['textos_badge'] ?? null;
    $fondosPost = $_POST['colores_fondo'] ?? null;
    $textosPost = $_POST['colores_texto'] ?? null;
    $registros = [];

    if (!is_array($dominiosPost) || !is_array($etiquetasPost) || !is_array($fondosPost) || !is_array($textosPost)
        || count($dominiosPost) !== count($etiquetasPost)
        || count($dominiosPost) !== count($fondosPost)
        || count($dominiosPost) !== count($textosPost)) {
        $error = 'No se recibieron correctamente las opciones de los dominios.';
    } else {
        foreach (array_values($dominiosPost) as $indice => $valor) {
            if (!is_string($valor)) {
                $error = 'Hay un dominio o texto inválido. Revisa los valores e intenta de nuevo.';
                break;
            }
            $dominio = normalizarDominioBadge($valor);
            $etiqueta = $etiquetasPost[$indice] ?? '';
            $fondo = $fondosPost[$indice] ?? '';
            $texto = $textosPost[$indice] ?? '';

            if (!$esDominioValido($dominio)
                || !is_string($etiqueta)
                || !is_string($fondo)
                || !is_string($texto)
                || strlen(trim($etiqueta)) > 100
                || !preg_match('/^#[0-9a-f]{6}$/i', $fondo)
                || !preg_match('/^#[0-9a-f]{6}$/i', $texto)) {
                $error = 'Hay un dominio, texto o color inválido. Revisa los valores e intenta de nuevo.';
                break;
            }

            $registros[$dominio] = [trim($etiqueta), $fondo, $texto];
        }

        if ($error === '') {
            try {
                $db->beginTransaction();
                $guardar = $db->prepare(
                    "INSERT INTO manga_domain_badges (Dominio, Texto_Badge, Color_Fondo, Color_Texto)
                     VALUES (?, ?, ?, ?)
                     ON DUPLICATE KEY UPDATE Texto_Badge = VALUES(Texto_Badge),
                                             Color_Fondo = VALUES(Color_Fondo),
                                             Color_Texto = VALUES(Color_Texto)"
                );
                foreach ($registros as $dominio => $colores) {
                    $guardar->execute([$dominio, $colores[0], $colores[1], $colores[2]]);
                }
                $db->commit();
                header('Location: gestion-dominios.php?guardado=1');
                exit;
            } catch (PDOException $exception) {
                if ($db->inTransaction()) {
                    $db->rollBack();
                }
                $error = 'No se pudieron guardar los colores: ' . $exception->getMessage();
            }
        }
    }
}

if (isset($_GET['guardado'])) {
    $mensaje = 'Los colores se guardaron correctamente.';
} elseif (isset($_GET['agregado'])) {
    $mensaje = 'El dominio se agregó correctamente.';
}

$configuracion = obtenerConfiguracionBadgeDominios($db);
$dominios = array_unique(array_merge($obtenerDominiosDetectados(), array_keys($configuracion)));
sort($dominios, SORT_NATURAL | SORT_FLAG_CASE);
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Gestionar dominios</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        body { background: #f5f7fb; }
        .domain-card { border: 0; border-radius: 12px; }
        .domain-preview { min-width: 130px; }
    </style>
</head>
<body>
    <?php include 'menu.php'; ?>
    <main class="container py-4">
        <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">
            <div>
                <h1 class="h3 mb-1">Gestionar dominios</h1>
                <p class="text-muted mb-0">Los colores se aplican a las insignias en todos los módulos.</p>
            </div>
            <form method="post" class="d-flex gap-2">
                <input type="hidden" name="accion" value="agregar">
                <input class="form-control" type="text" name="dominio" placeholder="ejemplo.com" aria-label="Dominio nuevo" required>
                <button class="btn btn-primary text-nowrap" type="submit">Agregar dominio</button>
            </form>
        </div>

        <?php if ($mensaje !== ''): ?>
            <div class="alert alert-success"><?= htmlspecialchars($mensaje, ENT_QUOTES, 'UTF-8') ?></div>
        <?php endif; ?>
        <?php if ($error !== ''): ?>
            <div class="alert alert-danger"><?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?></div>
        <?php endif; ?>

        <form method="post">
            <input type="hidden" name="accion" value="guardar">
            <div class="card domain-card shadow-sm">
                <div class="card-header bg-white d-flex justify-content-between align-items-center">
                    <span class="fw-semibold">Dominios detectados (<?= count($dominios) ?>)</span>
                    <button class="btn btn-success" type="submit">Guardar colores</button>
                </div>
                <div class="table-responsive">
                    <table class="table align-middle mb-0">
                        <thead>
                            <tr>
                                <th>Dominio</th>
                                <th>Texto de vista previa</th>
                                <th>Color de fondo</th>
                                <th>Color de texto</th>
                                <th>Vista previa</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (empty($dominios)): ?>
                                <tr><td class="text-center text-muted py-4" colspan="5">No se encontraron dominios. Puedes agregar uno manualmente.</td></tr>
                            <?php endif; ?>
                            <?php foreach ($dominios as $dominio):
                                $estilo = estiloBadgeDominio($dominio, $configuracion);
                                $dominioSeguro = htmlspecialchars($dominio, ENT_QUOTES, 'UTF-8');
                            ?>
                                <tr>
                                    <td>
                                        <input type="hidden" name="dominios[]" value="<?= $dominioSeguro ?>">
                                        <span class="fw-semibold"><?= $dominioSeguro ?></span>
                                    </td>
                                    <td><input class="form-control" type="text" name="textos_badge[]" value="<?= htmlspecialchars($estilo['etiqueta'], ENT_QUOTES, 'UTF-8') ?>" maxlength="100" aria-label="Texto de vista previa para <?= $dominioSeguro ?>"></td>
                                    <td><input class="form-control form-control-color" type="color" name="colores_fondo[]" value="<?= htmlspecialchars($estilo['fondo'], ENT_QUOTES, 'UTF-8') ?>" title="Color de fondo"></td>
                                    <td><input class="form-control form-control-color" type="color" name="colores_texto[]" value="<?= htmlspecialchars($estilo['texto'], ENT_QUOTES, 'UTF-8') ?>" title="Color de texto"></td>
                                    <td>
                                        <span class="badge domain-preview" style="background-color: <?= htmlspecialchars($estilo['fondo'], ENT_QUOTES, 'UTF-8') ?>; color: <?= htmlspecialchars($estilo['texto'], ENT_QUOTES, 'UTF-8') ?>;">
                                            <?= htmlspecialchars($estilo['etiqueta'], ENT_QUOTES, 'UTF-8') ?>
                                        </span>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
                <div class="card-footer bg-white text-end">
                    <button class="btn btn-success" type="submit">Guardar colores</button>
                </div>
            </div>
        </form>
    </main>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        document.querySelectorAll('tbody tr').forEach(function (fila) {
            var dominio = fila.querySelector('input[name="dominios[]"]');
            var etiqueta = fila.querySelector('input[name="textos_badge[]"]');
            var fondo = fila.querySelector('input[name="colores_fondo[]"]');
            var texto = fila.querySelector('input[name="colores_texto[]"]');
            var vistaPrevia = fila.querySelector('.domain-preview');

            if (!dominio || !etiqueta || !fondo || !texto || !vistaPrevia) {
                return;
            }

            var actualizarVistaPrevia = function () {
                vistaPrevia.textContent = etiqueta.value.trim() || dominio.value.split('.')[0];
                vistaPrevia.style.backgroundColor = fondo.value;
                vistaPrevia.style.color = texto.value;
            };

            etiqueta.addEventListener('input', actualizarVistaPrevia);
            fondo.addEventListener('input', actualizarVistaPrevia);
            texto.addEventListener('input', actualizarVistaPrevia);
        });
    </script>
</body>
</html>
