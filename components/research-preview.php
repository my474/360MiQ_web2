<?php
// Only the preview is rendered for guests. Do not start the full dashboard requests.
if (!isset($page) || !in_array($page, ['market', 'econ', 'stockinfo'], true)) {
    http_response_code(404);
    exit;
}

$previewReturn = miq_account_safe_return_to($request_uri, '/' . $page);
$previewEscape = static function ($text) {
    return htmlspecialchars($text, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
};

if ($page === 'market') {
    $previewTitle = $exchangeName . ' Market Indicators';
    $previewMetric = 'Stocks above their 50-day moving average';
    $previewHeading = 'See all market indicators';
    $previewCopy = 'Compare market breadth, sector performance, valuation bands and advance-decline trends.';
    $previewKey = $data . 'Close>50dSMA';
    $previewSql = 'SELECT tradedate, 100 * count / total_count FROM market_breadth
                   WHERE data_name = ? AND total_count > 0 ORDER BY tradedate DESC LIMIT 90';
} elseif ($page === 'econ') {
    $previewTitle = ($country === 'HK' ? 'Hong Kong' : 'US') . ' Economic Indicators';
    $previewMetric = 'Unemployment rate · Seasonally adjusted';
    $previewHeading = 'See all economic indicators';
    $previewCopy = $country === 'HK'
        ? 'Follow changes in the labour force, participation and underemployment over time.'
        : 'Compare historical trends in employment, growth, inflation, interest rates and housing.';
    $previewKey = $country === 'HK' ? null : 'UNRATE';
    $previewSql = $country === 'HK'
        ? 'SELECT tradedate, unemployment_rate_seasonally_adjusted FROM HK_labor_force_statistics
           WHERE unemployment_rate_seasonally_adjusted IS NOT NULL ORDER BY tradedate DESC LIMIT 36'
        : 'SELECT tradedate, value FROM econ_data WHERE code = ? AND value IS NOT NULL ORDER BY tradedate DESC LIMIT 36';
} else {
    $previewKey = $stockcode !== '' ? $stockcode : 'AAPL';
    $previewTitle = $code_name !== '' ? $code_name : $previewKey . ' Stock Analysis';
    $previewMetric = 'Share price change';
    $previewHeading = 'See the full stock analysis';
    $previewCopy = 'Explore valuation bands, technical indicators, financial health and peer performance.';
    $previewSql = 'SELECT tradedate, close FROM price_history
                   WHERE code = ? AND volume > 0 AND close > 0 ORDER BY tradedate DESC LIMIT 90';
    if ($stockcode === '') {
        $previewReturn = '/stockinfo?code=' . $previewKey;
    }
}

// Stock Info already has a connection. Scope the other pages' database include
// so it cannot overwrite the page or account variables used by the footer.
function miq_research_sample($db, $sql, $key)
{
    if (!$db) {
        if (!defined('A')) {
            define('A', true);
        }
        require '/home2/aamiqcom/php_script/mysql_vars_stock.php';
        $db = $connection;
    }
    $statement = $db->prepare($sql);
    if ($key !== null) {
        $statement->bind_param('s', $key);
    }
    $statement->execute();
    $statement->bind_result($date, $value);
    $rows = [];
    while ($statement->fetch()) {
        if (is_numeric($value)) {
            $rows[] = [substr($date, 0, 10), (float) $value];
        }
    }
    $statement->close();
    $db->close();
    return array_reverse($rows);
}

try {
    $previewRows = miq_research_sample($page === 'stockinfo' ? $connection : null, $previewSql, $previewKey);
} catch (Throwable $error) {
    error_log('Research preview unavailable for ' . $page);
    $previewRows = [];
}

if (count($previewRows) >= 2) {
    $previewValues = array_column($previewRows, 1);
    if ($page === 'stockinfo') {
        // Show relative performance only, even when the site allows raw prices.
        $base = $previewValues[0];
        $previewValues = array_map(static function ($value) use ($base) {
            return 100 * ($value / $base - 1);
        }, $previewValues);
    }
    $low = min($previewValues);
    $range = max($previewValues) - $low;
    $last = count($previewValues) - 1;
    $points = [];
    foreach ($previewValues as $i => $value) {
        $y = $range > 0 ? 86 - 74 * ($value - $low) / $range : 50;
        $points[] = sprintf('%.2F,%.2F', 1000 * $i / $last, $y);
    }
    $reading = ($page === 'stockinfo' && $previewValues[$last] > 0 ? '+' : '')
        . number_format($previewValues[$last], $page === 'stockinfo' ? 2 : 1) . '%';
}
?>
<link rel="stylesheet" href="assets/css/research-preview.css?v=1">
<main class="research-preview">
    <h1><?= $previewEscape($previewTitle) ?></h1>
    <section class="research-sample" aria-label="Research preview">
        <h2><?= $previewEscape($previewMetric) ?></h2>
        <?php if (isset($reading)): ?>
            <div class="research-reading">
                <strong><?= $reading ?></strong>
                <span><?= $previewEscape($previewRows[0][0]) ?> – <?= $previewEscape($previewRows[$last][0]) ?></span>
            </div>
            <svg viewBox="0 0 1000 100" preserveAspectRatio="none" aria-hidden="true">
                <defs>
                    <linearGradient id="research-fill" x2="0" y2="1">
                        <stop stop-color="currentColor" stop-opacity=".23"/>
                        <stop offset="1" stop-color="currentColor" stop-opacity="0"/>
                    </linearGradient>
                </defs>
                <path d="M0 12H1000 M0 37H1000 M0 62H1000 M0 87H1000" stroke="var(--border-color)" vector-effect="non-scaling-stroke"/>
                <polygon points="0,100 <?= implode(' ', $points) ?> 1000,100" fill="url(#research-fill)"/>
                <polyline points="<?= implode(' ', $points) ?>" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linejoin="round" vector-effect="non-scaling-stroke"/>
            </svg>
        <?php else: ?>
            <p>Preview data is currently unavailable.</p>
        <?php endif; ?>
    </section>
    <section class="research-access" aria-labelledby="research-access-title">
        <h2 id="research-access-title"><?= $previewEscape($previewHeading) ?></h2>
        <p><?= $previewEscape($previewCopy) ?></p>
        <div class="research-actions">
            <a class="research-register" href="/account?view=register&amp;return_to=<?= rawurlencode($previewReturn) ?>">Sign up free</a>
            <a class="research-login" href="/account?view=login&amp;return_to=<?= rawurlencode($previewReturn) ?>">Sign in</a>
        </div>
    </section>
</main>
<!-- The shared footer's chat charts still use Highstock. -->
<script src="https://code.highcharts.com/stock/8.2.0/highstock.js"></script>
