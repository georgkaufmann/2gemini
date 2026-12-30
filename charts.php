<?php
require_once __DIR__ . '/PortfolioEngine.php';
$config = require __DIR__ . '/holdings.php';

$forceRefresh = isset($_GET['refresh']) && $_GET['refresh'] === '1';
$engine       = new PortfolioEngine(__DIR__ . '/div/etf_data', $config['preferred_suffix'], $forceRefresh);
$report       = $engine->calculatePortfolio($config['holdings'], $config['end_date']);

$positions  = $report['positions'];
$timeSeries = $report['time_series'];
$cacheStats = $engine->getCacheStats();

// Prepare arrays for Chart.js
$dates         = array_keys($timeSeries);
$totalValues   = array_map(fn($r) => round($r['total_value'], 2), array_values($timeSeries));
$investedCaps  = array_map(fn($r) => round($r['total_invested'], 2), array_values($timeSeries));

// Build per-ETF datasets
$palette     = ['#2563eb', '#16a34a', '#d97706', '#dc2626', '#7c3aed', '#0891b2'];
$etfDatasets = [];
$colorIndex  = 0;

foreach ($positions as $isin => $pos) {
    $series = [];
    foreach ($timeSeries as $row) {
        $cell     = $row['holdings'][$isin] ?? null;
        $series[] = $cell !== null ? round($cell['value'], 2) : null;
    }

    $color         = $palette[$colorIndex % count($palette)];
    $etfDatasets[] = [
        'label'           => "{$pos['symbol']} ({$isin})",
        'data'            => $series,
        'borderColor'     => $color,
        'backgroundColor' => $color,
        'borderWidth'     => 2,
        'pointRadius'     => 0,
        'spanGaps'        => false,
    ];
    $colorIndex++;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>ETF Portfolio Charts</title>
    <style>
        body { font-family: system-ui, -apple-system, sans-serif; margin: 2rem; background: #f8fafc; color: #0f172a; }
        .container { max-width: 1150px; margin: auto; }
        .nav { display: flex; justify-content: space-between; align-items: center; margin-bottom: 1.5rem; }
        .nav a { text-decoration: none; color: #2563eb; font-weight: 600; margin-right: 1rem; }
        .card { background: #fff; padding: 1.5rem; border-radius: 8px; box-shadow: 0 1px 3px rgba(0,0,0,0.08); margin-bottom: 2rem; }
        h2 { margin-top: 0; font-size: 1.15rem; color: #1e293b; }
    </style>
</head>
<body>
<div class="container">
    <div class="nav">
        <div>
            <a href="index.php">&larr; Back to Data Tables</a>
            <span>Cache Hits: <strong><?= $cacheStats['hits'] ?></strong> | Downloads: <strong><?= $cacheStats['misses'] ?></strong></span>
        </div>
        <a href="?refresh=1">Force Refresh Data</a>
    </div>

    <div class="card">
        <h2>1. Total Portfolio Value vs. Invested Capital</h2>
        <canvas id="portfolioChart" height="100"></canvas>
    </div>

    <div class="card">
        <h2>2. Individual ETF Holdings Over Time</h2>
        <canvas id="holdingsChart" height="100"></canvas>
    </div>
</div>

<script>
    const labels       = <?= json_encode($dates) ?>;
    const totalValues  = <?= json_encode($totalValues) ?>;
    const investedCaps = <?= json_encode($investedCaps) ?>;
    const etfDatasets  = <?= json_encode($etfDatasets) ?>;

    const s = document.createElement('script');
    s.src = 'https://' + 'cdn.jsdelivr.' + 'net/npm/chart.js';
    //s.src = 'https://cdn.jsdelivr.net/npm/chart.js@4.6.3/dist/chart.umd.min.j';
    s.onload = initCharts;
    document.head.appendChild(s);

    function initCharts() {
        const commonOptions = {
            responsive: true,
            interaction: { mode: 'index', intersect: false },
            scales: { y: { ticks: { callback: v => v.toLocaleString() } } }
        };

        new Chart(document.getElementById('portfolioChart'), {
            type: 'line',
            data: {
                labels: labels,
                datasets: [
                    { label: 'Total Portfolio Value', data: totalValues, borderColor: '#16a34a', backgroundColor: 'rgba(22, 163, 74, 0.1)', fill: true, borderWidth: 2, pointRadius: 0 },
                    { label: 'Invested Capital', data: investedCaps, borderColor: '#64748b', borderDash: new Array(6, 4), borderWidth: 2, pointRadius: 0 }

                ]
            },
            options: commonOptions
        });

        new Chart(document.getElementById('holdingsChart'), {
            type: 'line',
            data: { labels: labels, datasets: etfDatasets },
            options: commonOptions
        });
    }
</script>
</body>
</html>

