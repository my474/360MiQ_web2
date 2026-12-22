<?php
require_once __DIR__ . '/account/market-access.php';
// Home requests the public summary without an exchange or historical series.
miq_market_access(!isset($_GET['data']));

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

         $data=formatInput(isset($_GET["data"]) ? $_GET["data"] : '', $connection);

         if ($data == "HKEX" || $data == "NYSE" || $data == "NASDAQ" || $data == "LSE" || $data == "ASX" || $data == "TSX" || $data == "NSE" || $data == "SZSE" || $data == "TYO")
        {
            $exchanges = $data;
        }
        else if ($data == "SHSE")
            $exchanges = "SHG";
        else
             $exchanges = "ASX','HKEX','LSE','NASDAQ','NSE','NYSE','TYO','TSX','SHG','SZSE";

        $sqlQuery1 = "select tradedate, exchange, sector, round(d1*100,1) as d1, round(d5*100,1) as d5, round(d20*100,1) as d20 from price_performance_current where exchange in ('$exchanges') and industry = '' and sector in ('', 'Basic Materials', 'Communication Services', 'Consumer Cyclical', 'Consumer Defensive', 'Energy', 'Financial Services', 'Healthcare', 'Industrials', 'Real Estate', 'Technology', 'Utilities')"; // Consumer Goods, Services in NYSE each has 2 stocks only

        $result = mysqli_query($connection, $sqlQuery1);

        if (mysqli_num_rows($result) > 0)
        {
            $array1 = array();
            while($itemRow = mysqli_fetch_array($result, MYSQLI_ASSOC))
            {
                $exchange =  $itemRow['exchange'];
                if ($exchange == "SHG")
                    $exchange = "SHSE";

                $sector =  str_replace(" Services","", $itemRow['sector']);
                if ($sector == "")
                    $sector = $itemRow['tradedate'];
                $d1 = $itemRow['d1'];
                $d5 =  $itemRow['d5'];
                $d20 =  $itemRow['d20'];

                $d1 = is_null($d1) ? $d1 : $d1+0;
                $d5 = is_null($d5) ? $d5 : $d5+0;
                $d20 = is_null($d20) ? $d20 : $d20+0;

                echo $exchange."_".$sector."_".$d1."_".$d5."_".$d20."\n";
            }
        }

        mysqli_close($connection);
    }
    else
    {
        header("Location: /");
    }
?>
