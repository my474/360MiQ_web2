<?php
require_once __DIR__ . '/bootstrap.php';

// Each feed must opt in to a specific public response. Never trust a caller's
// claimed page, AJAX header or cookie presence as proof of membership.
function miq_market_access($allowGuest = false)
{
    $member = miq_account_is_authenticated();
    if (session_status() === PHP_SESSION_ACTIVE) {
        session_write_close();
    }
    header('Cache-Control: private, no-store');
    header('Vary: Cookie', false);

    if (!$member && !$allowGuest) {
        http_response_code(401);
        exit;
    }
    return $member;
}
