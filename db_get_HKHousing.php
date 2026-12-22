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

        $sqlQuery = "SELECT year, completions_total, vacancy_total, takeup_total from `HKHousing_completions_stock_vacancy_takeup` where year > YEAR(NOW()) - 100 ORDER BY year ASC;";
        $result = mysqli_query($connection, $sqlQuery);
        $i = 0;
        while($itemRow = mysqli_fetch_array($result))
        {
            //echo $itemRow[$i].','.$itemRow[$i+1].','.$itemRow[$i+2].','.$itemRow[$i+3]."\n";
            echo $itemRow[$i].','.$itemRow[$i+1].','.$itemRow[$i+2].','.$itemRow[$i+3]."\n";
        }

        $sqlQuery = "SELECT a.tradedate, A_price_idx, B_price_idx, C_price_idx, D_price_idx, E_price_idx, All_price_idx, All_office_price_idx, retail_price_idx, factory_price_idx, All_rent_idx, All_office_rent_idx, retail_rent_idx, factory_rent_idx, residential_new_no, residential_used_no, office_no, commercial_no, factory_no FROM `HKHousingRent` a left join HKHousingPrice b on a.tradedate = b.tradedate left join HKHousingSale c on a.tradedate = c.tradedate where a.tradedate > DATE_SUB(NOW(), INTERVAL '50.1' YEAR_MONTH) ORDER BY tradedate ASC;";

        //mysql_select_db($db, $connection);
        //$result = mysql_query($sqlQuery);
        $result = mysqli_query($connection, $sqlQuery);

        $i = 0;
        while($itemRow = mysqli_fetch_array($result))
        {
            //echo $itemRow[$i].','.$itemRow[$i+1].','.$itemRow[$i+2].','.$itemRow[$i+3]."\n";
            echo $itemRow[$i].','.$itemRow[$i+1].','.$itemRow[$i+2].','.$itemRow[$i+3].','.$itemRow[$i+4].','.$itemRow[$i+5].','.$itemRow[$i+6].','.$itemRow[$i+7].','.$itemRow[$i+8].','.$itemRow[$i+9].','.$itemRow[$i+10].','.$itemRow[$i+11].','.$itemRow[$i+12].','.$itemRow[$i+13].','.$itemRow[$i+14].','.$itemRow[$i+15].','.$itemRow[$i+16].','.$itemRow[$i+17].','.$itemRow[$i+18]."\n";
        }

        mysqli_close($connection);
    }
    else
        header("Location: /");
?>
