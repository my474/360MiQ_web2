<?php
if (!isset($page) || !in_array($page, ['market', 'econ', 'stockinfo'], true)) {
    http_response_code(404);
    exit;
}

$previewReturn = miq_account_safe_return_to($request_uri, '/' . $page);
if ($page === 'market') {
    $previewHeading = 'See all market indicators';
    $previewCopy = 'Compare market breadth, sector performance, valuation bands and advance-decline trends.';
} elseif ($page === 'econ') {
    $previewHeading = 'See all economic indicators';
    $previewCopy = $country === 'HK'
        ? 'Follow changes in the labour force, participation and underemployment over time.'
        : 'Compare historical trends in employment, growth, inflation, interest rates and housing.';
} else {
    $previewHeading = 'See the full stock analysis';
    $previewCopy = 'Explore valuation bands, technical indicators, financial health and peer performance.';
}
?>
<section class="research-access" aria-labelledby="research-access-title">
    <h2 id="research-access-title"><?= $previewHeading ?></h2>
    <p><?= $previewCopy ?></p>
    <div class="research-actions">
        <a class="research-register" href="/account?view=register&amp;return_to=<?= rawurlencode($previewReturn) ?>">Sign up free</a>
        <a class="research-login" href="/account?view=login&amp;return_to=<?= rawurlencode($previewReturn) ?>">Sign in</a>
    </div>
</section>
