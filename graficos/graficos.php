<?php
// Ajusta a '../bd.php' si este archivo está dentro de la carpeta /graficos/
require '../bd.php';

// 1. Obtener configuración global de colores y etiquetas desde manga_domain_badges
$configuracionBadges = obtenerConfiguracionBadgeDominios($db);

// 2. Consultar mangas únicos por dominio desde manga_links (solo enlaces válidos/activos)
$sqlLinks = "
    SELECT Dominio, COUNT(DISTINCT CONCAT(Modulo, '-', ID_Registro)) AS total
    FROM manga_links
    WHERE Modulo IN ('manga', 'pendiente')
      AND Dominio IS NOT NULL
      AND TRIM(Dominio) <> ''
      AND Link IS NOT NULL
      AND TRIM(Link) <> ''
      AND Estado_Link NOT IN ('Erroneo/Inexistente', 'Faltante')
    GROUP BY Dominio
";
$stmtLinks = $db->query($sqlLinks);
$conteoPorDominio = [];

foreach ($stmtLinks->fetchAll(PDO::FETCH_ASSOC) as $fila) {
    $dom = normalizarDominioBadge($fila['Dominio']);
    if ($dom !== '') {
        $conteoPorDominio[$dom] = ($conteoPorDominio[$dom] ?? 0) + (int)$fila['total'];
    }
}

// Respaldo: sumar registros legacy de manga y pendientes_manga que aún no tengan fila en manga_links
$sqlLegacy = "
    SELECT Link FROM manga 
    WHERE Link IS NOT NULL AND TRIM(Link) <> '' 
      AND (Estado_Link IS NULL OR Estado_Link NOT IN ('Erroneo/Inexistente', 'Faltante'))
      AND ID NOT IN (SELECT ID_Registro FROM manga_links WHERE Modulo = 'manga')
    UNION ALL
    SELECT Link FROM pendientes_manga 
    WHERE Link IS NOT NULL AND TRIM(Link) <> '' 
      AND (Estado_Link IS NULL OR Estado_Link NOT IN ('Erroneo/Inexistente', 'Faltante'))
      AND ID NOT IN (SELECT ID_Registro FROM manga_links WHERE Modulo = 'pendiente')
";
foreach ($db->query($sqlLegacy)->fetchAll(PDO::FETCH_COLUMN) as $urlLegacy) {
    $dom = normalizarDominioBadge($urlLegacy);
    if ($dom !== '') {
        $conteoPorDominio[$dom] = ($conteoPorDominio[$dom] ?? 0) + 1;
    }
}

// Ordenar de mayor a menor cantidad
arsort($conteoPorDominio);

$totales = [];
foreach ($conteoPorDominio as $dominio => $cantidad) {
    $estilo = estiloBadgeDominio($dominio, $configuracionBadges);
    $totales[] = [
        'name'  => $estilo['etiqueta'] . ' (' . $dominio . ')',
        'value' => $cantidad,
        'color' => $estilo['fondo']
    ];
}

// 3. Distribución de mangas según capítulos faltantes (validación real con decimales y tabla diferencias)
$sqlFaltantes = "
    SELECT 
        CEIL(
            GREATEST(
                CAST(m.Faltantes AS DECIMAL(10,2)),
                COALESCE(d.caps_reales, 0)
            )
        ) AS faltantes_agrupados,
        COUNT(*) AS cantidad_mangas
    FROM manga m
    LEFT JOIN (
        SELECT dif.ID_Manga, COUNT(*) AS caps_reales
        FROM diferencias dif
        INNER JOIN manga m2 ON m2.ID = dif.ID_Manga
        WHERE dif.Numero_Capitulo > m2.`Capitulos Vistos`
        GROUP BY dif.ID_Manga
    ) d ON d.ID_Manga = m.ID
    WHERE m.Faltantes > 0 OR COALESCE(d.caps_reales, 0) > 0
    GROUP BY faltantes_agrupados
    ORDER BY faltantes_agrupados ASC
    LIMIT 10
";
$faltantes = $db->query($sqlFaltantes)->fetchAll(PDO::FETCH_KEY_PAIR);

$paleta = [
    '#4A90E2', // azul
    '#5BC0DE', // celeste
    '#5CB85C', // verde
    '#8BC34A', // verde lima
    '#CDDC39', // verde amarillento
    '#FFC107', // amarillo
    '#FF9800', // naranjo claro
    '#FF7043', // naranjo intenso
    '#F44336', // rojo suave
    '#D32F2F'  // rojo oscuro
];

$totales_faltantes = [];
$index = 0;
foreach ($faltantes as $cantidadFaltantes => $cantidadMangas) {
    $num_limpio = (int)$cantidadFaltantes;
    $etiqueta = ($num_limpio === 1) ? "1 faltante" : "$num_limpio faltantes";
    $totales_faltantes[] = [
        'name'  => $etiqueta,
        'value' => (int)$cantidadMangas,
        'color' => $paleta[$index] ?? '#D3D3D3'
    ];
    $index++;
}
?>
<!DOCTYPE html>
<html lang="es">

<head>
    <meta charset="UTF-8">
    <title>Total de mangas por dominio</title>
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <script src="https://cdn.jsdelivr.net/npm/echarts@5/dist/echarts.min.js"></script>
    <script src="https://cdn.tailwindcss.com"></script>
</head>
<style>
    #main {
        margin-top: -30px;
    }
</style>

<body class="font-sans">

    <main class="flex flex-col gap-6 justify-center items-center px-4">
        <div class="bg-white shadow-xl w-full p-6 rounded-lg">
            <h2 class="text-xl font-semibold text-center text-gray-800 mb-1">Distribución de mangas según capítulos faltantes</h2>
            <p class="text-xs text-center text-gray-500 mb-4">Incluye capítulos fraccionados agrupados por unidad de lectura</p>
            <div id="bar" class="w-full h-[400px]"></div>
        </div>

        <div class="bg-white shadow-xl w-full p-6 rounded-lg">
            <h2 class="text-xl font-semibold text-center text-gray-800 mb-1">Total de mangas disponibles por dominio</h2>
            <p class="text-xs text-center text-gray-500 mb-2">Contabiliza enlaces activos en Mangas y Pendientes</p>
            <div id="main" class="w-full h-[420px]"></div>
        </div>
    </main>

    <script>
        // --- GRÁFICO 1: DOMINIOS ---
        const data = <?= json_encode($totales) ?>;
        const chart = echarts.init(document.getElementById('main'));

        const option = {
            tooltip: {
                trigger: 'item',
                formatter: '{b}: {c} mangas ({d}%)'
            },
            legend: {
                type: 'scroll',
                bottom: 0
            },
            series: [{
                name: 'Dominios',
                type: 'pie',
                radius: ['40%', '70%'],
                avoidLabelOverlap: false,
                itemStyle: {
                    borderRadius: 8,
                    borderColor: '#fff',
                    borderWidth: 2
                },
                label: {
                    show: false,
                    position: 'center'
                },
                emphasis: {
                    label: {
                        show: true,
                        fontSize: '16',
                        fontWeight: 'bold'
                    }
                },
                labelLine: {
                    show: false
                },
                data: data.map(item => ({
                    name: item.name,
                    value: item.value,
                    itemStyle: {
                        color: item.color
                    }
                }))
            }]
        };

        chart.setOption(option);

        // --- GRÁFICO 2: DISTRIBUCIÓN DE FALTANTES ---
        const data_2 = <?= json_encode($totales_faltantes) ?>;

        const categorias_2 = data_2.map(item => item.name);
        const valores_2 = data_2.map(item => item.value);
        const colores_2 = data_2.map(item => item.color || '#D3D3D3');

        const dom_2 = document.getElementById('bar');
        const myChart_2 = echarts.init(dom_2, null, {
            renderer: 'canvas',
            useDirtyRect: false
        });

        const option_2 = {
            tooltip: {
                trigger: 'axis',
                axisPointer: {
                    type: 'shadow'
                },
                formatter: function(params) {
                    const p = params[0];
                    return `<strong>${p.name}</strong><br/>Cantidad: ${p.value} mangas`;
                }
            },
            grid: {
                left: '3%',
                right: '4%',
                bottom: '8%',
                containLabel: true
            },
            xAxis: [{
                type: 'category',
                data: categorias_2,
                axisTick: {
                    alignWithLabel: true
                },
                axisLabel: {
                    interval: 0,
                    rotate: categorias_2.length > 7 ? 20 : 0
                }
            }],
            yAxis: [{
                type: 'value',
                minInterval: 1
            }],
            series: [{
                name: 'Mangas',
                type: 'bar',
                barWidth: '55%',
                label: {
                    show: true,
                    position: 'top',
                    fontWeight: 'bold'
                },
                data: valores_2,
                itemStyle: {
                    borderRadius: [4, 4, 0, 0],
                    color: function(params) {
                        return colores_2[params.dataIndex];
                    }
                }
            }]
        };

        myChart_2.setOption(option_2);

        window.addEventListener('resize', () => {
            chart.resize();
            myChart_2.resize();
        });
    </script>

</body>

</html>