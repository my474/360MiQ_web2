<?php
require_once __DIR__ . '/account/market-access.php';
$member = miq_market_access(($_GET['preview'] ?? '') === '1');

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

        if (!is_string($_GET['data'] ?? null)) {
            http_response_code(400);
            exit;
        }
        $data=formatInput(substr($_GET["data"], 0, 15), $connection);
        if ($data == "" || $data == "000001.SH" || endsWith($data, ".SS") || $data == "000300.SH" || $data == "CSHK100.HK" || $data == "HSMBI.HK" ||
            preg_match('/[^A-Za-z0-9&.-]/', $data) || substr_count($data, '.') > 1)
            return;

        //if ($data == "510500.SH") // EODhistorical.com has this wrong in 2015, use .SS instead as also for market breadth
            //$data = "510500.SS";

        $isIEX = $member ? ($_GET['isIEX'] ?? '0') : '0';

        $price_history = "price_history";
        //if (endsWith($data, ".HK"))
        //    $price_history = "price_history_alt";

        if (endsWith($data, ".HK") || endsWith($data, ".SZ") || endsWith($data, ".SS") || endsWith($data, ".SH"))
            date_default_timezone_set('Asia/Hong_Kong');
        else if (endsWith($data, ".TO"))
            date_default_timezone_set('America/Toronto');
        else if (endsWith($data, ".AX"))
            date_default_timezone_set('Australia/Sydney');
        else if (endsWith($data, ".L"))
            date_default_timezone_set('Europe/London');
        else if (endsWith($data, ".N"))
            date_default_timezone_set('Asia/Kolkata');
        else if (endsWith($data, ".T"))
            date_default_timezone_set('Asia/Tokyo');
        else
            date_default_timezone_set('America/New_York');

        if (!$member) {
            // Six months (at most 132 weekdays) plus the moving average warm-up.
            $longMA = preg_match('/\.(HK|SH|SZ)$/i', $data) ? 250 : 200;
            $limit = 132 + $longMA - 1;
            $sqlQuery = "SELECT * FROM (
                SELECT tradedate, open, high, low, close, volume, isIEX
                  FROM price_current WHERE code = ? AND tradedate IS NOT NULL
                UNION ALL
                SELECT tradedate, open, high, low, close, volume, 0 AS isIEX
                  FROM price_history WHERE code = ? AND volume > 0 AND close > 0
                   AND tradedate < IFNULL((SELECT DATE(tradedate) FROM price_current WHERE code = ?), '9999-12-31')
                ORDER BY tradedate DESC LIMIT $limit
            ) AS preview ORDER BY tradedate ASC";
        } else if ($isIEX == "1")
            $sqlQuery = "SELECT tradedate,open,high,low,close,volume from price_current where price_current.code = ? and price_current.tradedate is not null union SELECT tradedate,open,high,low,close,volume from $price_history h where volume > 0 and close > 0 and h.code = ? and h.tradedate < IFNULL((SELECT DATE(tradedate) from price_current where code = ?), '9999-12-31') and h.tradedate > DATE_SUB(NOW(), INTERVAL '10.1' YEAR_MONTH) ORDER BY `tradedate` ASC;";
        else
            $sqlQuery = "SELECT tradedate,open,high,low,close,volume from price_current where price_current.code = ? and price_current.tradedate is not null union SELECT tradedate,open,high,low,close,volume from $price_history h where volume > 0 and close > 0 and h.code = ? and h.tradedate <> IFNULL((SELECT DATE(tradedate) from price_current where code = ?), 0) and h.tradedate > DATE_SUB(NOW(), INTERVAL '10.1' YEAR_MONTH) ORDER BY `tradedate` ASC;";

        $stmt = $connection->prepare($sqlQuery);

        $stmt->bind_param("sss",  $data, $data, $data);
        $stmt->execute();
        $result = $stmt->get_result();
        $stmt->close();

        //mysqli_select_db($db, $connection);
        //$result = mysqli_query($connection, $sqlQuery);

        $tradedate = "";

        $cumValue = 0;
        //$itemRow = mysqli_fetch_array($result, MYSQLI_ASSOC);

        $dayarray = array("0", "1", "2", "3", "4", "5", "6", "7", "8", "9", "A", "B", "C", "D", "E", "F", "G", "H", "I", "J", "K", "L", "M", "N", "O", "P", "Q", "R", "S", "T", "U", "V");

        $decimalplace = 2; // HK should have 3 decimals for < $0.5, but worldtradingdata only has 2
        if (endsWith($data, ".SZ") || endsWith($data, ".SS") || endsWith($data, ".SH"))
            $decimalplace = 3;

        $count = 0;
        //$numResults = mysqli_num_rows($result);
        $numResults = $result->num_rows;
        //while($itemRow = mysqli_fetch_array($result, MYSQLI_ASSOC))
        $openLast = -1;
        $highLast = -1;
        $lowLast = -1;
        $closeLast = -1;
        $previousVolume = -1;
        while($itemRow = $result->fetch_assoc())
        {
            $count++;
            if (!$member) {
                $isIEX = $itemRow['isIEX'] ?? '0';
            }

            $open = $itemRow['open']+0;
            $high = $itemRow['high']+0;
            $low = $itemRow['low']+0;
            $close = $itemRow['close']+0;
            $volume = $itemRow['volume']+0;
            if ($volume >= 10000)
                $volume = round($volume / 1000) * 1000;
            else if ($volume >= 1000)
                $volume = round($volume / 100) * 100;
            else if ($volume >= 100)
                $volume = round($volume / 10) * 10;
            else if ($volume >= 10)
                $volume = round($volume / 5) * 5;
            else if ($volume >= 2)
                $volume = round($volume / 2) * 2;

            if (endsWith($data, ".HK"))
            {
                $open = round($open, $open >= 0.5? 2 : 3);
                $high = round($high, $high >= 0.5? 2 : 3);
                $low = round($low, $low >= 0.5? 2 : 3);
                if ($count < $numResults) // don't round the latest close, as IEX may have 3 decimals. The Latest close has no adj anyway
                    $close = round($close, $close >= 0.5? 2 : 3);
            }
            else if (endsWith($data, ".AX")) // https://www.asx.com.au/services/trading-services/price.htm
            {
                $open = round($open, $open > 2? 2 : ($open < 0.01 ? 4 : 3));
                $high = round($high, $high > 2? 2 : ($high < 0.01 ? 4 : 3));
                $low = round($low, $low > 2? 2 : ($low < 0.01 ? 4 : 3));
                if ($count < $numResults) // don't round the latest close, as IEX may have 3 decimals. The Latest close has no adj anyway
                    $close = round($close, $close > 2? 2 : ($close < 0.01 ? 4 : 3));
            }
            else
            {
                $open = round($open, $decimalplace);
                $high = round($high, $decimalplace);
                $low = round($low, $decimalplace);
                if ($count < $numResults) // don't round the latest close, as IEX may have 3 decimals. The Latest close has no adj anyway
                    $close = round($close, $decimalplace);
            }

            //if ($open == $high && $high == $low && $low == $close && $volume == 0) // sql (open <> high or high <> low or low <> close or volume <> 0) may not filter out, BUG??!! eg. GDI 2020-02-28
            $a = array($itemRow['open'] => "o", $itemRow['high'] => "h", $itemRow['low'] => "l", $itemRow['close'] => "c"); // sql (open <> high or high <> low or low <> close or volume <> 0) may not filter out, BUG??!! eg. GDI 2020-02-28
            if (sizeof($a) < 4 && $volume == 0 &&
                $numResults > 1 && // along with $sqlQuery above, show volume=0 bar if there is only 1 bar. No need to do this in C# as 1 bar only doesn't do anything such as MA, RSI
                $data != "2800.HK" && $data != "159903.SZ" && $data != "510500.SH" && $data != "SPY" &&
                $data != "QQQ" && $data != "ISF.L" && $data != "STW.AX" && $data != "XIC.TO" && $data != "NIFTYIETF.N") // if 2 of ohlc are equal and vol = 0
                continue;

            if ((($openLast == $open && $highLast == $high && $lowLast == $low) || $closeLast == $close) && $volume == 0) // 8193.hk 2010-01-10, 2010-01-10, ohl = previous, c != previous, v = 0
                continue;

            // fix 100x error in LSE
            if (endsWith($data, ".L") && $count > 1)
            {
                if ($close > 0 && $close * 70 < $closeLast)
                    $close = round($close * 100, $decimalplace);
                if ($open > 0 && $open * 70 < $openLast)
                    $open = round($open * 100, $decimalplace);
                if ($high > 0 && $high * 70 < $highLast)
                    $high = round($high * 100, $decimalplace);
                if ($low > 0 && $low * 70 < $lowLast)
                    $low = round($low * 100, $decimalplace);

                if ($closeLast > 0 && $close > $closeLast * 70)
                    $close = round($close / 100, $decimalplace);
                if ($openLast > 0 && $open > $openLast * 70)
                    $open = round($open / 100, $decimalplace);
                if ($highLast > 0 && $high > $highLast * 70)
                    $high = round($high / 100, $decimalplace);
                if ($lowLast > 0 && $low > $lowLast * 70)
                    $low = round($low / 100, $decimalplace);
            }

            if ($low < 0.1 * $close && $low < 0.1 * $open) // not in c#
                $low = min($close, $open);
            if ($high * 0.1 > $close && $high * 0.1 > $open)
                $high = max($close, $open);
            if ($low < 0.5 * $close && $low < 0.5 * $open && $volume * 0.75 < $previousVolume)
                $low = min($close, $open);
            if ($high * 0.5 > $close && $high * 0.5 > $open && $volume * 0.75 < $previousVolume)
                $high = max($close, $open);

            $date = str_replace(" 00:00:00", "", $itemRow['tradedate']);

            $td = datestrFormat($tradedate, $date, $dayarray);

            $line = ','. $open.','. $high.','. $low.','. $close.','. $volume;
            $previousVolume = $volume;
            $y = date("Y", strtotime($itemRow['tradedate']));
            $m = date("m", strtotime($itemRow['tradedate']));
            $d = date("d", strtotime($itemRow['tradedate']));

            $closingHour = "+16 hours";
            if (endsWith($data, ".L"))
                $closingHour = "+16 hours 30 minutes";
            else if (endsWith($data, ".T"))
                $closingHour = "+15 hours 15 minutes";
            else if (endsWith($data, ".SH") || endsWith($data, ".SZ") || endsWith($data, ".N"))
                $closingHour = "+15 hours 30 minutes";
            if ($line != "" && ($isIEX == "1" || date("Y-m-d H:i:s", strtotime($closingHour, strtotime($y."-".$m."-".$d))) < date("Y-m-d H:i:s", strtotime("-45 minutes")))) // delay 45 mins
            {
                if (strpos($date, ':') !== false) {
                    if ($isIEX == "1")
                    {
                        $second = date("s",strtotime($date));
                        if ($second >= 30) // round seconds to minute
                            $date = date("Y-m-d H:i", strtotime($date." +1 minute"));
                        else
                            $date = date("Y-m-d H:i", strtotime($date));
                        echo $date, $line, "\n";
                    }
                    else // don't show time for non IEX, in case of license issue, as the close starts at 15:45, in price_current change_pct may be wrong from 16:00 to 20:00, must get close at 15:45 or before
                    {
                        $td = datestrFormat($tradedate, substr($date, 0, 10), $dayarray);
                        echo str_replace("-", "", $td), $line, "\n";
                    }
                }
                else
                {
                    echo str_replace("-", "", $td), $line, "\n";
                }
            }

            $tradedate = $date;  // store current row datetime
            $openLast = $open;
            $highLast = $high;
            $lowLast = $low;
            $closeLast = $close;

        }
        mysqli_close($connection);
    }
    else
    {
        header("Location: /");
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
    if (isset($dayarray[$day])) // added 'if' to see if 'Undefined array key' warning remains. If fixed, check why it happened and if this fix causes another problem with date
        $td = substr($td, 0, strlen($td) - 2) . $dayarray[$day];

    return $td;
}

function endsWith($haystack, $needle) {
    return substr_compare($haystack, $needle, -strlen($needle)) === 0;
}

?>
