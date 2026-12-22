<?php
require_once __DIR__ . '/account/market-access.php';
$benchmarks = [
    'NYSE' => 'SPY', 'NASDAQ' => 'QQQ', 'HKEX' => '2800.HK',
    'SHSE' => '510500.SH', 'SZSE' => '159903.SZ', 'LSE' => 'ISF.L',
    'ASX' => 'STW.AX', 'TSX' => 'XIC.TO', 'NSE' => 'NIFTYIETF.N', 'TYO' => '1306.T',
];
$data = $_GET['data'] ?? '';
$member = miq_market_access(is_string($data) && isset($benchmarks[$data]));
if (!is_string($data) || !preg_match('/^[A-Za-z0-9]+$/D', $data)) {
    http_response_code(400);
    exit;
}
$exchange = preg_replace('/(ShortSelling|ShortMargin|MarginDebt|Adv)$/', '', $data);
if (!isset($benchmarks[$exchange])) {
    http_response_code(400);
    exit;
}
$benchmark = $benchmarks[$exchange];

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
        $finraMarginDebt = [];

        $data_name_exclude1 = $data."Close>250dSMA";
        $data_name_exclude2 = $data."50dSMA>250dSMA";
        $data_name_exclude3 = $data."5dSMA>20dSMA";
        $data_name_exclude4 = $data."ShortSelling";
        $data_name_exclude5 = $data."MarginDebt";
        $data_name_exclude6 = $data."McClellanSumIdx";
        $data_name_exclude7 = $data."Adv-Dec";
        $data_name_exclude8 = "ProfitAlert";
        $data_name_exclude9 = $data."Close>10dSMA";
        $data_name_exclude10 = $data."ADV";
        $data_name_exclude11 = $data."ARCAADV";
        if ($data == 'HKEX' || $data == 'SHSE' || $data == 'SZSE')
        {
            $data_name_exclude1 = $data."Close>200dSMA";
            $data_name_exclude2 = $data."50dSMA>200dSMA";
        }

        $length = 15.1;
        $start = "";
        if ($benchmark == "159903.SZ")
            $start = " and tradedate >= '2010-02-02' ";
        else if ($benchmark == "510500.SH")
            $start = " and tradedate >= '2013-07-26' ";
        else if ($benchmark == "NIFTYIETF.N")
            $start = " and tradedate >= '2013-04-05' ";

        if (!$member) {
            // All names come from the exchange allowlist. Limit the query as well
            // as the serialized result to the five inputs of chartcontainerA1.
            $longMA = in_array($data, ['HKEX', 'SHSE', 'SZSE'], true) ? 250 : 200;
            $previewNames = [
                $data . '3dSMA>18dSMA',
                $data . '10dSMA>50dSMA',
                $data . '50dSMA>' . $longMA . 'dSMA',
                $data . 'Hindenburg',
            ];
            $names = implode("','", $previewNames);
            $previewNames[] = $benchmark;
            $sqlQuery = "(SELECT data_name, tradedate, round(count/total_count, 3) as value
                          FROM market_breadth WHERE data_name IN ('$names')
                          AND tradedate > DATE_SUB(NOW(), INTERVAL '$length' YEAR_MONTH) $start)
                         UNION (SELECT code as data_name, tradedate, close as value
                          FROM price_history WHERE code = '$benchmark'
                          AND tradedate > DATE_SUB(NOW(), INTERVAL '$length' YEAR_MONTH) $start)
                         ORDER BY data_name, tradedate ASC";
        }
        else if ($data == "HKEXShortSelling")
            $sqlQuery = "(SELECT data_name, tradedate, round(count/total_count, 3) as value FROM `market_breadth` where data_name = '$data' and tradedate > DATE_SUB(NOW(), INTERVAL '$length' YEAR_MONTH)) union (SELECT code as data_name, tradedate, close as value from price_history where code = '$benchmark' and tradedate > DATE_SUB(NOW(), INTERVAL '$length' YEAR_MONTH)) ORDER BY `data_name`,`tradedate` ASC;";
        else if ($data == "SZSEShortMargin")
            $sqlQuery = "(SELECT data_name, tradedate, round(count, 3) as value FROM `market_breadth` where (data_name = 'SZSEShortSelling' || data_name = 'SZSEMarginDebt') and tradedate > DATE_SUB(NOW(), INTERVAL '$length' YEAR_MONTH)) union (SELECT code as data_name, tradedate, close as value from price_history where code = '$benchmark' and tradedate > DATE_SUB(NOW(), INTERVAL '$length' YEAR_MONTH)) ORDER BY `data_name`,`tradedate` ASC;";
        else if ($data == "SHSEShortMargin")
            $sqlQuery = "(SELECT data_name, tradedate, round(count, 3) as value FROM `market_breadth` where (data_name = 'SHSEShortSelling' || data_name = 'SHSEMarginDebt') and tradedate > DATE_SUB(NOW(), INTERVAL '$length' YEAR_MONTH)) union (SELECT code as data_name, tradedate, close as value from price_history where code = '$benchmark' and tradedate > DATE_SUB(NOW(), INTERVAL '$length' YEAR_MONTH)) ORDER BY `data_name`,`tradedate` ASC;";
        else if ($data == "NASDAQMarginDebt" || $data == "NYSEMarginDebt")
            //$sqlQuery = "(SELECT data_name, tradedate, count/10 as value FROM `market_breadth` where data_name = 'FinraMarginDebt' and tradedate > DATE_SUB(NOW(), INTERVAL '22.1' YEAR_MONTH)) union ( SELECT CODE AS data_name, max(tradedate), CLOSE AS VALUE FROM price_history WHERE CODE = '$benchmark' AND tradedate > DATE_SUB(NOW(), INTERVAL '22.1' YEAR_MONTH) GROUP BY DATE_FORMAT(tradedate, '%Y-%m')) ORDER BY `data_name`,`tradedate` ASC;";
            $sqlQuery = "(SELECT data_name, tradedate, count/10 as value FROM `market_breadth` where data_name = 'FinraMarginDebt' and tradedate > '1998-04-01') union ( SELECT CODE AS data_name, tradedate, CLOSE AS VALUE FROM price_history WHERE CODE = '$benchmark' AND tradedate > '1999-03-01' and tradedate in (select max(tradedate) from price_history where CODE = '$benchmark' GROUP BY DATE_FORMAT(tradedate, '%Y-%m'))) ORDER BY data_name, `tradedate` ASC;";
            //$sqlQuery = "(SELECT data_name, tradedate, count/10 as value FROM `market_breadth` where data_name = 'FinraMarginDebt' and tradedate > DATE_SUB(NOW(), INTERVAL '22.1' YEAR_MONTH)) union ( SELECT CODE AS data_name, tradedate, CLOSE AS VALUE FROM price_history WHERE CODE = '$benchmark' AND tradedate > DATE_SUB(NOW(), INTERVAL '21.2' YEAR_MONTH) and tradedate in (select max(tradedate) from price_history where CODE = '$benchmark' GROUP BY DATE_FORMAT(tradedate, '%Y-%m'))) ORDER BY data_name, `tradedate` ASC;"; // 22.1 and 21.2 is not a typo
        else if ($data == "HKEXAdv" || $data == "SZSEAdv" || $data == "SHSEAdv" || $data == "LSEAdv" || $data == "NSEAdv" || $data == "ASXAdv" || $data == "TSXAdv" || $data == "TYOAdv")
            // won't merge current
            $sqlQuery = "(SELECT data_name, tradedate, round(count/total_count, 2) as value FROM `market_breadth` where data_name = '$data' and tradedate > DATE_SUB(NOW(), INTERVAL '2.0' YEAR_MONTH)) union (SELECT code as data_name, tradedate, close as value from price_history where code = '$benchmark' and tradedate > DATE_SUB(NOW(), INTERVAL '2.0' YEAR_MONTH) and tradedate in (SELECT tradedate FROM `market_breadth` where data_name = '$data')) ORDER BY `data_name`,`tradedate` ASC;";
            // merge current, but don't have license to show current intraday
            //$sqlQuery = "SELECT data_name, tradedate, round(count/total_count, 3) as value FROM `market_breadth` where data_name = '$data' and tradedate > DATE_SUB(NOW(), INTERVAL '10.1' YEAR_MONTH) union SELECT code as data_name, DATE_FORMAT(tradedate,'%Y-%m-%d'), close as value from price_current where price_current.code = '$benchmark' union (SELECT code as data_name, tradedate, close as value from price_history where price_history.code = '$benchmark' and price_history.tradedate <> IFNULL((SELECT DATE(tradedate) from price_current where code = '$benchmark'), 0) and price_history.tradedate > DATE_SUB(NOW(), INTERVAL '10.1' YEAR_MONTH) and tradedate >= (SELECT MIN(tradedate) FROM `market_breadth` where data_name = '$data')) ORDER BY `data_name`,`tradedate` ASC";
        else if ($data == "NYSEAdv" || $data == "NASDAQAdv")
            $sqlQuery = "(SELECT data_name, tradedate, round(count/total_count, 2) as value FROM `market_breadth` where data_name = '$data' and tradedate > DATE_SUB(NOW(), INTERVAL '2.0' YEAR_MONTH)) union (SELECT code as data_name, Date(tradedate), close from price_current where price_current.code = '$benchmark') union (SELECT code as data_name, tradedate, close as value from price_history where code = '$benchmark' and tradedate > DATE_SUB(NOW(), INTERVAL '2.0' YEAR_MONTH) and tradedate in (SELECT tradedate FROM `market_breadth` where data_name = '$data') and tradedate <> (SELECT Date(tradedate) from price_current where code = '$benchmark')) ORDER BY `data_name`,`tradedate` ASC;";
        else if ($data == "SHexAdv") // shanghai special handling
            $sqlQuery = "(SELECT 'SHexAdv' as data_name, tradedate, round(count/total_count, 2) as value FROM `market_breadth` where data_name = 'SHGAdv' and tradedate > DATE_SUB(NOW(), INTERVAL '2.0' YEAR_MONTH)) union (SELECT code as data_name, tradedate, close as value from price_history where code = '$benchmark' and tradedate > DATE_SUB(NOW(), INTERVAL '2.0' YEAR_MONTH) and tradedate in (SELECT tradedate FROM `market_breadth` where data_name = 'SHGAdv')) ORDER BY `data_name`,`tradedate` ASC;";
            //$sqlQuery = "(SELECT 'SHexAdv' as data_name, tradedate, round((count/total_count + 1)/2, 3) as value FROM `market_breadth` where data_name = 'SHexAdv-Dec' and tradedate > DATE_SUB(NOW(), INTERVAL '2.0' YEAR_MONTH)) union (SELECT code as data_name, tradedate, close as value from price_history where code = '$benchmark' and tradedate > DATE_SUB(NOW(), INTERVAL '2.0' YEAR_MONTH) and tradedate >= (SELECT MIN(tradedate) FROM `market_breadth` where data_name = 'SHexAdv-Dec')) ORDER BY `data_name`,`tradedate` ASC;";
        else
        {
            if (!isset($benchmarks[$data]))
                return;

            $sqlQuery = "(SELECT data_name, tradedate, round(count/total_count, 3) as value FROM `market_breadth` where data_name like '$data%' and data_name not like '%STDEV' and data_name not like '%Avg' and data_name <> '$data_name_exclude1' and data_name <> '$data_name_exclude2' and data_name <> '$data_name_exclude3' and data_name <> '$data_name_exclude4' and data_name <> '$data_name_exclude5' and data_name <> '$data_name_exclude6' and data_name <> '$data_name_exclude7' and data_name not like '%$data_name_exclude8' and data_name <> '$data_name_exclude9' and data_name <> '$data_name_exclude10' and data_name <> '$data_name_exclude11' and tradedate > DATE_SUB(NOW(), INTERVAL '$length' YEAR_MONTH) $start) union (SELECT code as data_name, tradedate, close as value from price_history where code = '$benchmark' and tradedate > DATE_SUB(NOW(), INTERVAL '$length' YEAR_MONTH) $start) ORDER BY `data_name`,`tradedate` ASC;";
        }

        //mysqli_select_db($db, $connection);
        $result = mysqli_query($connection, $sqlQuery);

        $tradedate = "";

        $cumValue = 0;
        //$itemRow = mysqli_fetch_array($result, MYSQLI_ASSOC);

        $dayarray = array("0", "1", "2", "3", "4", "5", "6", "7", "8", "9", "A", "B", "C", "D", "E", "F", "G", "H", "I", "J", "K", "L", "M", "N", "O", "P", "Q", "R", "S", "T", "U", "V");
        $previousName = "";
        while($itemRow = mysqli_fetch_array($result, MYSQLI_ASSOC))
        {
            if (!$member && !in_array($itemRow['data_name'], $previewNames, true)) {
                continue;
            }
            $date = $itemRow['tradedate'];

            $td = datestrFormat($tradedate, $date, $dayarray);

            $name = str_replace($data, "", $itemRow['data_name']);
            $name = str_replace("dSMA", "", $name);
            $name = str_replace("RSI", "", $name);
            $name = str_replace("Close", "", $name);
            $name = str_replace("MarginDebt", "MD", $name);
            $name = str_replace("McClellanOsc", "Osc", $name);
            $name = str_replace("McClellanSumIdx", "Sum", $name);
            $name = str_replace("ShortSelling", "SS", $name);
            $name = str_replace("Adv-Dec", "AD", $name);
            $name = str_replace("dHigh-Low", "HL", $name);
            $name = str_replace("SZSEMD", "ZM", $name);
            $name = str_replace("SZSESS", "ZS", $name);
            $name = str_replace("SHSEMD", "HM", $name);
            $name = str_replace("SHSESS", "HS", $name);

            $value = (float)$itemRow['value'];

            if (($name != "MD" && $name != "Osc" && $name != "Sum" && $name != "SS" && $name != "1306.T" && $name != "NIFTYIETF.N" && $name != "XIC.TO" && $name != "STW.AX" && $name != "ISF.L" && $name != "2800.HK" && $name != "159903.SZ" && $name != "510500.SH" && $name != "SPY" && $name != "QQQ") || ($data == "HKEX" && $name == "SS") || ($data == "HKEXShortSelling" && $name == ""))
                $value *= 1000; // percent * 10 to eliminate '.'
            else if ($name == "Osc")
                $value = round($value, 1) * 10; // percent * 10 to eliminate '.'

            if ($name == "3>18")
                $name = "1";
            else if ($name == "10>50")
                $name = "2";
            else if ($name == "50>200")
                $name = "3";
            else if ($name == "50>250")
                $name = "4";
            else if ($name == ">20")
                $name = "5";
            else if ($name == ">50")
                $name = "6";
            else if ($name == ">200")
                $name = "7";
            else if ($name == ">250")
                $name = "8";
            else if ($name == "14d<30")
                $name = "9";
            else if ($name == "14d>50")
                $name = "A";
            else if ($name == "14d>70")
                $name = "B";
            else if ($name == "14w<30")
                $name = "C";
            else if ($name == "14w>50")
                $name = "D";
            else if ($name == "14w>70")
                $name = "E";
            else if ($name == "250HL")
                $name = "F";
            else if ($name == "Osc")
                $name = "G";
            else if ($name == "XIC.TO")
                $name = "H";
            else if ($name == "STW.AX")
                $name = "I";
            else if ($name == "ISF.L")
                $name = "J";
            else if ($name == "2800.HK")
                $name = "K";
            else if ($name == "159903.SZ")
                $name = "L";
            else if ($name == "510500.SH")
                $name = "M";
            else if ($name == "SPY")
                $name = "N";
            else if ($name == "QQQ")
                $name = "O";
            else if ($name == "1306.T")
                $name = "0";
            else if ($name == "NIFTYIETF.N")
                $name = "#";

            if ($data == "HKEXAdv" && $name == "")
                $name = "P";
            else if ($data == "NYSEAdv" && $name == "")
                $name = "Q";
            else if ($data == "NASDAQAdv" && $name == "")
                $name = "R";
            else if ($data == "SZSEAdv" && $name == "")
                $name = "S";
            else if ($data == "SHSEAdv" && $name == "")
                $name = "T";
            else if ($data == "LSEAdv" && $name == "")
                $name = "U";
            else if ($data == "ASXAdv" && $name == "")
                $name = "V";
            else if ($data == "TSXAdv" && $name == "")
                $name = "W";
            else if ($data == "HKEXShortSelling" && $name == "")
                $name = "X";
            else if ($data == "NSEAdv" && $name == "")
                $name = "Y";
            else if ($data == "TYOAdv" && $name == "")
                $name = "Z";

            if (($data == "NASDAQMarginDebt" || $data == "NYSEMarginDebt") && $name == "FinraMD")
            {
                //echo "FMD,", str_replace("-", "", $td), ",", $value, "\n";
                array_push($finraMarginDebt, array($date, $value));
            }
            else
            {
                if ($name == $previousName)
                {
                    $name = "";
                    echo str_replace("-", "", $td), ",", $value, "\n";
                }
                else
                    echo $name, ",", str_replace("-", "", $td), ",", $value, "\n";

                if ($name != "")
                    $previousName = $name;
            }

            $tradedate = $date;  // store current row datetime

        }
        mysqli_close($connection);

        if (sizeof($finraMarginDebt) > 0)
        {
            $tradedate == "";
            for ($j = 11; $j < sizeof($finraMarginDebt); $j++) { //start at 12 to match MA12
                $date = $finraMarginDebt[$j][0];
                $td = datestrFormat($tradedate, $date, $dayarray);
                echo "m", ",", str_replace("-", "", $td), ",", round($finraMarginDebt[$j][1]/1000, 1), "\n";
                $tradedate = $date;  // store current row datetime
            }

            $MA3 = sma($finraMarginDebt, 3);
            $tradedate == "";
            for ($j = 9; $j < sizeof($MA3); $j++) { //start at 9 to match MA12
                $date = $MA3[$j][0];
                $td = datestrFormat($tradedate, $date, $dayarray);
                echo "Q", ",", str_replace("-", "", $td), ",", round($MA3[$j][1]/1000, 1), "\n";
                $tradedate = $date;  // store current row datetime
            }

            $MA12 = sma($finraMarginDebt, 12);
            $tradedate == "";
            for ($j = 0; $j < sizeof($MA12); $j++) {
                $date = $MA12[$j][0];
                $td = datestrFormat($tradedate, $date, $dayarray);
                echo "Y", ",", str_replace("-", "", $td), ",", round($MA12[$j][1]/1000, 1), "\n";
                $tradedate = $date;  // store current row datetime
            }

        }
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

function sma($mArray,$mRange) {
    if ($mArray === null || sizeof($mArray) < $mRange)
        return null;

  $pos = 4;
  if (sizeof($mArray[0]) == 2)
    $pos = 1;
  // first item is just the same as the first item in the input
  $smaArray = array();
  $sum = 0;
  for ($j = 0; $j < $mRange; $j++) {
    $sum += $mArray[$j][$pos];
  }
  array_push($smaArray, array($mArray[$mRange-1][0], $sum / $mRange));
  // for the rest of the items, they are computed with the previous one
  for ($i = $mRange; $i < sizeof($mArray); $i++) {
    $last = $smaArray[sizeof($smaArray) - 1];
    array_push($smaArray, array($mArray[$i][0], ($last[1] * $mRange - $mArray[$i - $mRange][$pos] + $mArray[$i][$pos]) / $mRange));
  }
  return $smaArray;
}
?>
