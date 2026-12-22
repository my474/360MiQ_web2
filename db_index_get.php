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
        ((strpos($browser, 'PaleMoon') !== false || strpos($browser, 'Firefox') !== false) && $referer == '')) // Palemoon, WaterFox, SeaMonkey has no referer*/
    {
        $connection = miq_stock_db();

         $data= isset($_GET["data"]) ? urldecode($_GET["data"]) : '';

         if ($data == "")
         {
            $length = "and tradedate > DATE_SUB(NOW(), INTERVAL 8.1 YEAR_MONTH)";
            $code = "in ('^AXJO', '^FTSE', '^DJI', '^DJT', '^GSPC', '^GSPTSE', '^HSI', '^IXIC', '^N225', '^NSEI', '000001.SS', 'BTC-USD')";
         }
        else
        {
            $length = "";

            if ($data == "NYSE")
                $code = "= '^GSPC'";
            else if ($data == "NASDAQ")
                $code = "= '^IXIC'";
            else if ($data == "TSX")
                $code = "= '^GSPTSE'";
            else if ($data == "LSE")
                $code = "= '^FTSE'";
            else if ($data == "ASX")
                $code = "= '^AXJO'";
            else if ($data == "TYO")
                $code = "= '^N225'";
            //else if ($data == "NSE")
            //    $code = "= '^NSEI'";
            else if ($data == "HKEX")
                $code = "= '^HSI'";
            else if ($data == "SHSE")
                $code = "= '000001.SS'";
            else if ($data == "SZSE")
                $code = "= '399001.SZ'";
            else if ($data == "NSE")
                $code = "= '^BSESN'";
            else if ($data == "1700")
                $code = "= '^DJI'";
            else if ($data == "1841")
                $code = "= 'HKIndex1868M'";
            else if ($data == "1920")
                $code = "= 'GC%3DF'";
            else
                return;
        }

        if ($data == "1700")
            $sqlQuery = "SELECT p.tradedate, CASE WHEN RIGHT(TRIM(TRAILING '0' FROM CAST(ROUND(close, 2) AS CHAR)), 1) = '.' THEN LEFT(TRIM(TRAILING '0' FROM CAST(ROUND(close, 2) AS CHAR)), LENGTH(TRIM(TRAILING '0' FROM CAST(ROUND(close, 2) AS CHAR))) - 1) ELSE TRIM(TRAILING '0' FROM CAST(ROUND(close, 2) AS CHAR)) END AS close FROM price_history_index p INNER JOIN (SELECT MAX(tradedate) AS last_tradedate FROM price_history_index where code $code and tradedate <> '0000-00-00' GROUP BY YEAR(tradedate), MONTH(tradedate)) AS last_dates ON p.tradedate = last_dates.last_tradedate where code $code;";
        else if ($data == "1841")
            $sqlQuery = "SELECT p.tradedate, CASE WHEN RIGHT(TRIM(TRAILING '0' FROM CAST(ROUND(close / 1.79248640754, 2) AS CHAR)), 1) = '.' THEN LEFT(TRIM(TRAILING '0' FROM CAST(ROUND(close / 1.79248640754, 2) AS CHAR)), LENGTH(TRIM(TRAILING '0' FROM CAST(ROUND(close / 1.79248640754, 2) AS CHAR))) - 1) ELSE TRIM(TRAILING '0' FROM CAST(ROUND(close / 1.79248640754, 2) AS CHAR)) END AS close FROM price_history_index p INNER JOIN (SELECT MAX(tradedate) AS last_tradedate FROM price_history_index WHERE code = '^DJI'  GROUP BY YEAR(tradedate), MONTH(tradedate)) AS last_dates ON p.tradedate = last_dates.last_tradedate WHERE code = '^DJI' AND tradedate > '1841-01-01' AND tradedate < '1868-08-31' union SELECT tradedate, close from price_history_index where code $code and tradedate < '1964-07-31' and tradedate <> '0000-00-00' union SELECT p.tradedate, CASE WHEN RIGHT(TRIM(TRAILING '0' FROM CAST(ROUND(close, 2) AS CHAR)), 1) = '.' THEN LEFT(TRIM(TRAILING '0' FROM CAST(ROUND(close, 2) AS CHAR)), LENGTH(TRIM(TRAILING '0' FROM CAST(ROUND(close, 2) AS CHAR))) - 1) ELSE TRIM(TRAILING '0' FROM CAST(ROUND(close, 2) AS CHAR)) END AS close FROM price_history_index p INNER JOIN (SELECT MAX(tradedate) AS last_tradedate FROM price_history_index where code = '^HSI' and tradedate <> '0000-00-00' GROUP BY YEAR(tradedate), MONTH(tradedate)) AS last_dates ON p.tradedate = last_dates.last_tradedate where code = '^HSI';";
        else if ($data == "1920")
            $sqlQuery = "SELECT code, tradedate, close FROM `price_history_index` where code $code and tradedate <> '0000-00-00' ORDER BY `code`,`tradedate` ASC;";
        else
            $sqlQuery = "SELECT code, tradedate, close FROM `price_history_index` where code $code $length and tradedate <> '0000-00-00' ORDER BY `code`,`tradedate` ASC;";

        //mysqli_select_db($db, $connection);
        $result = mysqli_query($connection, $sqlQuery);

        $tradedate = "";

        //$itemRow = mysqli_fetch_array($result, MYSQLI_ASSOC);

        $dayarray = array("0", "1", "2", "3", "4", "5", "6", "7", "8", "9", "A", "B", "C", "D", "E", "F", "G", "H", "I", "J", "K", "L", "M", "N", "O", "P", "Q", "R", "S", "T", "U", "V");
        $previousName = "";
        while($itemRow = mysqli_fetch_array($result, MYSQLI_ASSOC))
        {
            $date = $itemRow['tradedate'];
            $value = round((float)$itemRow['close'], 2);

            if ($data == "1700" || $data == "1841" || $data == "1920")
            {
                echo str_replace("-", "", $date), ",", $value, "\n";
            }
            else
            {
                $td = datestrFormat($tradedate, $date, $dayarray);

                $name = $itemRow['code'];

                if ($name == "^NDX")
                    $name = "0";
                else if ($name == "^GSPC")
                    $name = "1";
                else if ($name == "^IXIC")
                    $name = "2";
                else if ($name == "^FTSE")
                    $name = "3";
                else if ($name == "^GSPTSE")
                    $name = "4";
                else if ($name == "^AXJO")
                    $name = "5";
                else if ($name == "^NSEI")
                    $name = "6";
                else if ($name == "^N225")
                    $name = "7";
                else if ($name == "^HSI")
                    $name = "8";
                else if ($name == "000001.SS")
                    $name = "9";
                else if ($name == "399001.SZ")
                    $name = "A";
                else if ($name == "^BSESN")
                    $name = "B";
                else if ($name == "BTC-USD")
                    $name = "C";
                else if ($name == "^DJI")
                    $name = "D";
                else if ($name == "^DJT")
                    $name = "E";
                else if ($name == "GC%3DF")
                    $name = "F";

                if ($name == $previousName)
                {
                    $name = "";
                    echo str_replace("-", "", $td), ",", $value, "\n";
                }
                else
                    echo $name, ",", str_replace("-", "", $td), ",", $value, "\n";

                if ($name != "")
                    $previousName = $name;

                $tradedate = $date;  // store current row datetime
            }

        }
        mysqli_close($connection);
    }
    else
        header("Location: /");


function datestrFormat($tradedate, $date, $dayarray)
{
    if ($tradedate == "")
    {
        $td = substr($date, 2);  // strip yy
    }
    else
    {
        if (substr($date , 0, 7) == substr($tradedate, 0, 7))
        {
            $td = substr($date, 7);  // strip yyyyMM
        }
        else if (substr($date, 0, 4) == substr($tradedate, 0, 4))
        {
            $td = substr($date, 4);  // strip yyyy
        }
        else
        {
            $td = substr($date, 2);  // strip yy
        }
    }

    $day = intval(substr($td, -2));
    $td = substr($td, 0, strlen($td) - 2) . $dayarray[$day];

    return $td;
}
?>
