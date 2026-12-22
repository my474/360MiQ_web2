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

        $data=formatInput($_GET["data"], $connection);
        if ($data == "")
            return;

        if ($data == '2800.HK')
            $benchmark = "HSI";
        else if ($data == '510500.SH')
        {
            $benchmark = "SSEC";
        }
        else if ($data == '159903.SZ')
        {
            $benchmark = "SZSE";
        }
        else if ($data == 'SPY')
        {
            $benchmark = "SP500B";
        }
        else if ($data == 'QQQ')
        {
            $benchmark = "NDX";
        }
        else if ($data == 'ISF.L')
        {
            $benchmark = "FTSE100";
        }
        else if ($data == 'STW.AX')
        {
            $benchmark = "AS51";
        }
        else if ($data == 'XIC.TO')
        {
            $benchmark = "SPTSX";
        }
        else if ($data == 'NIFTYIETF.N')
        {
            $benchmark = "NSE";
        }
        else if ($data == '1306.T')
        {
            $benchmark = "TPX";
        }
        else
            return;

        //$sqlQuery1 = "SELECT b.code, b.tradedate, EPS FROM `index_valuation` as a left JOIN price_history as b on a.tradedate = b.tradedate where b.code = '$data' order by tradedate desc LIMIT 60";
        $sqlQuery1 = "SELECT code, tradedate, EPS FROM `index_valuation` where code = '$benchmark' and (month(tradedate) in (3, 6, 9, 12) or tradedate = (select max(tradedate) from index_valuation where code = '$benchmark')) order by tradedate desc LIMIT 20";

        if ($data == "QQQ" || $data == "SPY") // union real time quote from price_current
            $sqlQuery2 = "(SELECT code, tradedate, close FROM `price_history` where code = '$data' and tradedate <> (SELECT Date(tradedate) from price_current where code = '$data') and tradedate > DATE_SUB(NOW(), INTERVAL '61' MONTH)) union (SELECT code, Date(tradedate), close from price_current where code = '$data') order by tradedate asc";
        else
            $sqlQuery2 = "SELECT code, tradedate, close FROM `price_history` where code = '$data' and tradedate > DATE_SUB(NOW(), INTERVAL '61' MONTH) order by tradedate asc";

        $dayarray = array("0", "1", "2", "3", "4", "5", "6", "7", "8", "9", "A", "B", "C", "D", "E", "F", "G", "H", "I", "J", "K", "L", "M", "N", "O", "P", "Q", "R", "S", "T", "U", "V");

        // historic netincome
        $result = mysqli_query($connection, $sqlQuery1);
        $count = 0;
        $tradedate = '';
        $previousName = '';
        while($itemRow = mysqli_fetch_array($result, MYSQLI_ASSOC))
        {
            $date = $itemRow['tradedate'];

            $td = datestrFormat($tradedate, $date, $dayarray);

            $code = $itemRow['code'];
            if ($code == "AS51")
                $code = "AS";
            else if ($code == "SP500B")
                $code = "SP500";
            //echo $code.",".$itemRow['tradedate'].",".$itemRow['EPS']."\n";

            mt_srand(datestr2num($date) + str2num($benchmark));
            $randval = mt_rand(47, 153)/10000 + 1;
            $eps = round($itemRow['EPS'] * $randval * 1.034, 2);

            if ($code == $previousName)
            {
                $code = "";
                echo str_replace("-", "", $td), ",", $eps, "\n";
            }
            else
                echo $code, ",", str_replace("-", "", $td), ",", $eps, "\n";

            if ($code != "")
                $previousName = $code;

            $tradedate = $date;  // store current row datetime
        }

        $result = mysqli_query($connection, $sqlQuery2);
        $count = 0;
        while($itemRow = mysqli_fetch_array($result, MYSQLI_ASSOC))
        {
            $date = $itemRow['tradedate'];

            $td = datestrFormat($tradedate, $date, $dayarray);

            $code = $itemRow['code'];

            //echo $itemRow['code'].",".$itemRow['tradedate'].",".round($itemRow['close'],2)."\n";

            if ($code == $previousName)
            {
                $code = "";
                echo str_replace("-", "", $td), ",", round($itemRow['close'],3), "\n";
            }
            else
                echo $code, ",", str_replace("-", "", $td), ",", round($itemRow['close'],3), "\n";

            if ($code != "")
                $previousName = $code;

            $tradedate = $date;  // store current row datetime
        }

        mysqli_close($connection);
    }
    else
    {
        header("Location: /");
    }

function datestr2num($date)
{
    $td = substr($date, 0, 7);  // strip yyyy-MM
    $td = str_replace("-", "", $td);
    return intval($td);
}

function str2num($str)
{
    $arr = unpack("C*", $str);
    $v = 0;
    foreach ($arr as &$value) {
        $v += $value;
    }
    return $v;
}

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

function endsWith($haystack, $needle) {
    return substr_compare($haystack, $needle, -strlen($needle)) === 0;
}

?>
