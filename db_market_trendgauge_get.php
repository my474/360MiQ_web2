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

        $data=isset($_GET["data"]) ? $_GET["data"] : '';
        if ($data == "")
        {

            //$sqlQuery = "SELECT market as code, value FROM `trendgauge_market_current` UNION SELECT code, round(value, 1) FROM `trendgauge_stock_current`where code in ('SPY', 'QQQ', 'ISF.L', 'STW.AX', 'XIC.TO', '159903.SZ', '510500.SH') UNION SELECT code, round(value, 1) FROM `trendgauge_stock_current_alt`where code = '2800.HK'";
            //$sqlQuery = "SELECT market as code, value FROM `trendgauge_market_current` where market in ('ASX','HKEX','LSE','NASDAQ','NYSE','TYO','NSE','TSX') UNION SELECT code, round(value, 1) FROM `trendgauge_stock_current`where code in ('SPY', 'QQQ', 'ISF.L', 'STW.AX', 'XIC.TO', 'NIFTYIETF.N', '1306.T') UNION SELECT code, round(value, 1) FROM `trendgauge_stock_current_MS`where code = '2800.HK'";
            $sqlQuery = "SELECT market as code, value FROM `trendgauge_market_current` where market in ('ASX','HKEX','LSE','NASDAQ','NYSE','TYO','NSE','TSX') UNION SELECT code, round(value, 1) FROM `trendgauge_stock_current`where code in ('SPY', 'QQQ', 'ISF.L', 'STW.AX', 'XIC.TO', 'NIFTYIETF.N', '1306.T', '2800.HK')";

            //mysqli_select_db($db, $connection);
            $result = mysqli_query($connection, $sqlQuery);

            while($itemRow = mysqli_fetch_array($result, MYSQLI_ASSOC))
            {
                $name = $itemRow["code"];
                if ($name == 'QQQ')
                    $name = "Q";
                else if ($name == 'SPY')
                    $name = "Y";
                else if ($name == 'ISF.L')
                    $name = "L";
                else if ($name == 'STW.AX')
                    $name = "A";
                else if ($name == 'XIC.TO')
                    $name = "T";
                //else if ($name == '159903.SZ')
                else if ($name == 'NIFTYIETF.N')
                    $name = "Z";
                else if ($name == '1306.T')
                    $name = "S";
                else if ($name == '2800.HK')
                    $name = "H";

                else if ($name == 'ASX')
                    $name = "X";
                else if ($name == 'HKEX')
                    $name = "K";
                else if ($name == 'LSE')
                    $name = "E";
                else if ($name == 'NASDAQ')
                    $name = "D";
                else if ($name == 'NYSE')
                    $name = "N";
                else if ($name == 'TYO')
                    $name = "F";
                //else if ($name == 'SZex')
                else if ($name == 'NSE')
                    $name = "G";
                else if ($name == 'TSX')
                    $name = "I";

                $value = (float)$itemRow['value'];

                echo $name, ",", $value, "\n";
            }

        }
        else
        {
             $data=formatInput($_GET["data"], $connection);

             $table = "trendgauge_stock_current";
             $exchange = $data;
            if ($data == "HKEX")
            {
                $benchmark = "2800.HK";
                //$table = "trendgauge_stock_current_MS";
            }
            else if ($data == "SZSE")
            {
                $benchmark = "159903.SZ";
            }
            else if ($data == "SHSE")
            {
                $benchmark = "510500.SH";
            }
            else if ($data == "NYSE")
            {
                $benchmark = "SPY";
            }
            else if ($data == "NASDAQ")
            {
                $benchmark = "QQQ";
            }
            else if ($data == "LSE")
            {
                $benchmark = "ISF.L";
            }
            else if ($data == "ASX")
            {
                $benchmark = "STW.AX";
            }
            else if ($data == "TSX")
            {
                $benchmark = "XIC.TO";
            }
            else if ($data == "NSE")
            {
                $benchmark = "NIFTYIETF.N";
            }
            else if ($data == "TYO")
            {
                $benchmark = "1306.T";
            }
            else
                return;

            //$sqlQuery = "SELECT market as code, value FROM `trendgauge_market_current` UNION SELECT code, round(value, 1) FROM `trendgauge_stock_current`where code in ('SPY', 'QQQ', 'ISF.L', 'STW.AX', 'XIC.TO', '159903.SZ', '510500.SH') UNION SELECT code, round(value, 1) FROM `trendgauge_stock_current_alt`where code = '2800.HK'";
            $sqlQuery = "SELECT value FROM `trendgauge_market_current` where market = '$exchange' UNION ALL SELECT round(value, 1) FROM `$table` where code = '$benchmark'";

            //mysqli_select_db($db, $connection);
            $result = mysqli_query($connection, $sqlQuery);

            while($itemRow = mysqli_fetch_array($result, MYSQLI_ASSOC))
            {
                echo (float)$itemRow['value'], "\n";
            }
        }

        mysqli_close($connection);
    }
    else
    {
        header("Location: /");
    }
?>
