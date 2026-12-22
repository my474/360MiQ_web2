<?php
require_once __DIR__ . '/account/market-access.php';
miq_market_access();

    if (!isset($_SERVER["HTTP_X_REQUESTED_WITH"]) ||
        (empty($_SERVER["HTTP_X_REQUESTED_WITH"]) && $_SERVER["HTTP_X_REQUESTED_WITH"] != "XMLHttpRequest")) {
        if (realpath($_SERVER["SCRIPT_FILENAME"]) == __FILE__) { // direct access denied
            header("Location: /");
            exit;
        }
    }

    $browser = isset($_SERVER['HTTP_USER_AGENT']) ? $_SERVER['HTTP_USER_AGENT'] : '';
    $referer = isset($_SERVER['HTTP_REFERER']) ? $_SERVER['HTTP_REFERER'] : '';
    if (strpos($referer, 'https://360miq.com') === 0 ||
        strpos($referer, 'https://www.360miq.com') === 0 ||
        strpos($referer, 'https://aamiq.com') === 0 ||
        strpos($referer, 'https://www.aamiq.com') === 0 ||
        ((strpos($browser, 'PaleMoon') !== false || strpos($browser, 'Firefox') !== false) && $referer == '')) // Palemoon, WaterFox, SeaMonkey has no referer
    {
        $connection = miq_stock_db();

        $sqlQuery = "SELECT a.tradedate, round(SZSHHK / 1000000, 2), close FROM `CCASS_HK_market` a left join price_history b on a.tradedate = b.tradedate where b.code = '2800.HK' and a.tradedate > DATE_SUB(NOW(), INTERVAL '20.1' YEAR_MONTH) ORDER BY tradedate ASC;";

        //mysql_select_db($db, $connection);
        //$result = mysql_query($sqlQuery);
        $result = mysqli_query($connection, $sqlQuery);

        $i = 0;
        while($itemRow = mysqli_fetch_array($result))
        {
            //echo $itemRow[$i].','.$itemRow[$i+1].','.$itemRow[$i+2].','.$itemRow[$i+3]."\n";
            echo $itemRow[$i].','.$itemRow[$i+1].','.($itemRow[$i+2] + 0)."\n";
        }

        mysqli_close($connection);
    }
    else
        header("Location: /");
?>
