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
        if ($data == "" || preg_match('/[^A-Za-z0-9&.-]/', $data) || substr_count($data, '.') > 1)
            return;

        /*if (endsWith($data, ".HK") || endsWith($data, ".SZ") || endsWith($data, ".SS") || endsWith($data, ".SH"))
            date_default_timezone_set('Asia/Hong_Kong');
        else if (endsWith($data, ".TO"))
            date_default_timezone_set('America/Toronto');
        else if (endsWith($data, ".AX"))
            date_default_timezone_set('Australia/Sydney');
        else if (endsWith($data, ".L"))
            date_default_timezone_set('Europe/London');
        else if (endsWith($data, ".N"))
            date_default_timezone_set('Asia/Kolkata');
        else
            date_default_timezone_set('America/New_York');
        */
        $MS = "";
        //if (endsWith($data, ".HK"))
        //    $MS = "_MS";

        //$sqlQuery = "SELECT market_cap, shares, close, stock_exchange_short, b.name_tc, b.name_en, boardlot, shortsell_eligible, stock_options, stock_futures FROM `price_current` as a left JOIN stock_code_name_exchange as b on a.code = b.code left JOIN stock_HKEX as c on a.code = c.code where a.code = '$data'";
        $sqlQuery0 = "set @stock = (Select code from (SELECT IF(code=?, 1, 0) AS exact, IF(code like ?, 1, 0) AS likecode, IF(code like ?, 1, 0) AS likecode2, IF(code like ?, 1, 0) AS likecode3, IF(name_en = ?, 1, 0) AS likecode4, IF(name_en like ?, 1, 0) AS likecode5, IF(name_en like ?, 1, 0) AS likecode6, IF(name_en like ?, 1, 0) AS likecode7, IF(name_en like ?, 1, 0) AS likecode8, IF(name_en like ?, 1, 0) AS likecode9, IF(name_en like ?, 1, 0) AS likecode10, IF(name_tc = ?, 1, 0) AS likecode4a, IF(name_tc like ?, 1, 0) AS likecode5a, IF(name_tc like ?, 1, 0) AS likecode6a, IF(name_tc like ?, 1, 0) AS likecode7a, IF(name_tc like ?, 1, 0) AS likecode8a, IF(name_tc like ?, 1, 0) AS likecode9a, IF(name_tc like ?, 1, 0) AS likecode10a, code, name_tc, name_en, exchange FROM stock_code_name_exchange WHERE code like CONCAT('%',?,'%') or name_tc like CONCAT('%',?,'%') or name_en like CONCAT('%',?,'%') ORDER BY exact DESC, likecode DESC, likecode2 DESC, likecode3 DESC, likecode4 DESC, likecode4a DESC, likecode5 DESC, likecode5a DESC, likecode6 DESC, likecode6a DESC, likecode7 DESC, likecode7a DESC, likecode8 DESC, likecode8a DESC, likecode9 DESC, likecode9a DESC, likecode10 DESC, likecode10a DESC, CHAR_LENGTH(name_tc), CHAR_LENGTH(name_en), code LIMIT 1) a);";
        //$sqlQuery1 = "set @exchange = (select stock_exchange_short from price_current where code = @stock and stock_exchange_short <> 'N/A');";
        $sqlQuery1 = "set @exchange = (select exchange from stock_code_name_exchange where code = @stock and exchange <> 'N/A');";
        //$sqlQuery2 = "set @date = (select DATE_FORMAT(max(tradedate),'%Y-%m-%d') from price_current where stock_exchange_short = @exchange);";
        //$sqlQuery3 = "SELECT f.market_cap, f.shares, f.close, f.stock_exchange_short, f.eps, f.pe, f.currency, d.name_tc, d.name_en, boardlot, shortsell_eligible, stock_options, stock_futures, ROUND(100.0 * (SELECT COUNT(*) FROM price_current AS f2 WHERE f2.shares * f2.close <= f.shares * f.close and f2.shares * f2.close > 0 and f.shares * f.close > 0 and stock_exchange_short = @exchange and tradedate >= @date) / totals.marketcap_count, 1) AS marketcap_percentile FROM price_current as f CROSS JOIN ( SELECT COUNT(*) AS marketcap_count FROM price_current where shares*close > 0 and stock_exchange_short = @exchange and tradedate >= @date ) AS totals INNER join (SELECT market_cap, shares, close, stock_exchange_short, b.name_tc, b.name_en, boardlot, shortsell_eligible, stock_options, stock_futures FROM `price_current` as a left JOIN stock_code_name_exchange as b on a.code = b.code left JOIN stock_HKEX as c on a.code = c.code where a.code = '$data' AND a.stock_exchange_short = @exchange) as d where code = '$data' AND f.stock_exchange_short = @exchange";
        //$sqlQuery3 = "SELECT f.code, f.market_cap, f.shares, f.close, f.stock_exchange_short, f.eps, f.pe, f.currency, d.name_tc, d.name_en, boardlot, shortsell_eligible, stock_options, stock_futures, isIEX FROM price_current as f CROSS JOIN ( SELECT COUNT(*) AS marketcap_count FROM price_current where shares*close > 0 and stock_exchange_short = @exchange and tradedate >= @date ) AS totals INNER join (SELECT market_cap, shares, close, stock_exchange_short, b.name_tc, b.name_en, boardlot, shortsell_eligible, stock_options, stock_futures FROM `price_current` as a left JOIN stock_code_name_exchange as b on a.code = b.code left JOIN stock_HKEX as c on a.code = c.code where a.code = @stock AND a.stock_exchange_short = @exchange) as d where code = @stock AND f.stock_exchange_short = @exchange";
        //$sqlQuery3 = "SELECT f.code, f.market_cap, f.shares, f.close, f.stock_exchange_short, f.eps, f.pe, f.currency, IF(d.name_en like concat('%', d.name_tc, '%'), null, d.name_tc) as name_tc, d.name_en, boardlot, shortsell_eligible, stock_options, stock_futures, isIEX FROM price_current as f INNER join (SELECT market_cap, shares, close, stock_exchange_short, b.name_tc, b.name_en, boardlot, shortsell_eligible, stock_options, stock_futures FROM `price_current` as a left JOIN stock_code_name_exchange as b on a.code = b.code left JOIN stock_HKEX as c on a.code = c.code where a.code = @stock AND a.stock_exchange_short = @exchange) as d where code = @stock AND f.stock_exchange_short = @exchange";
        //$sqlQuery3 = "SELECT d.code, f.market_cap, f.shares, f.close, d.exchange, f.eps, round(f.pe, 1), f.currency, IF( d.name_en LIKE CONCAT('%', d.name_tc, '%'), NULL, d.name_tc ) AS name_tc, d.name_en, boardlot, shortsell_eligible, stock_options, stock_futures, isIEX, value FROM (SELECT a.code, market_cap, shares, CLOSE, a.exchange, a.name_tc, a.name_en, boardlot, shortsell_eligible, stock_options, stock_futures FROM stock_code_name_exchange AS a LEFT JOIN price_current AS b ON a.code = b.code LEFT JOIN stock_HKEX AS c ON a.code = c.code WHERE a.code = @stock AND a.exchange = @exchange) AS d left JOIN price_current$MS AS f on d.code = f.code LEFT JOIN trendgauge_stock_current$MS g on f.code = g.code WHERE f.code = @stock AND d.exchange = @exchange";
        //$sqlQuery3 = "SELECT d.code, f.market_cap, f.shares, f.close, d.exchange, f.eps, round(f.pe, 1), f.currency, IF( d.name_en LIKE CONCAT('%', d.name_tc, '%'), NULL, d.name_tc ) AS name_tc, d.name_en, boardlot, shortsell_eligible, stock_options, stock_futures, isIEX, value FROM (SELECT a.code, a.exchange, a.name_tc, a.name_en, boardlot, shortsell_eligible, stock_options, stock_futures FROM stock_code_name_exchange AS a LEFT JOIN stock_HKEX AS c ON a.code = c.code WHERE a.code = @stock AND a.exchange = @exchange) AS d left JOIN price_current$MS AS f on d.code = f.code LEFT JOIN trendgauge_stock_current$MS g on f.code = g.code WHERE f.code = @stock AND d.exchange = @exchange";
        $sqlQuery3 = "SELECT a.code, f.market_cap, f.shares, f.close, a.exchange, f.eps, round(f.pe, 1), f.currency, IF( a.name_en LIKE CONCAT('%', a.name_tc, '%'), NULL, a.name_tc ) AS name_tc, a.name_en, boardlot, shortsell_eligible, stock_options, stock_futures, isIEX, value FROM stock_code_name_exchange AS a LEFT JOIN stock_HKEX AS c ON a.code = c.code left JOIN price_current$MS AS f on a.code = f.code LEFT JOIN trendgauge_stock_current$MS g on a.code = g.code WHERE (a.code = @stock or f.code = @stock) AND (a.exchange = @exchange or f.stock_exchange_short = @exchange)";

        $stmt = $connection->prepare($sqlQuery0);
        $likeVar1 = $data."%";
        $likeVar2 = "%".$data;
        $likeVar3 = "%".$data."%";
        $likeVar5 = $data." %";
        $likeVar6 = "% ".$data;
        $likeVar7 = "% ".$data." %";
        $stmt->bind_param("sssssssssssssssssssss",  $data, $likeVar1, $likeVar2, $likeVar3, $data, $likeVar5, $likeVar6, $likeVar7, $likeVar1, $likeVar2, $likeVar3, $data, $likeVar5, $likeVar6, $likeVar7, $likeVar1, $likeVar2, $likeVar3, $data, $data, $data);
        $stmt->execute();
        $stmt->close();

        $stmt = $connection->prepare($sqlQuery1);
        $stmt->execute();
        $stmt->close();

        /*$stmt = $connection->prepare($sqlQuery2);
        $stmt->execute();
        $stmt->close();*/

        $stmt = $connection->prepare($sqlQuery3);
        $stmt->execute();
        $result = $stmt->get_result();
        $stmt->close();


        //if ($result->num_rows > 0)
        {
            //$tradedate = "";

            //$cumValue = 0;
            //$itemRow = mysqli_fetch_array($result, MYSQLI_ASSOC);

            //while($itemRow = mysqli_fetch_array($result, MYSQLI_ASSOC))
            while($itemRow = $result->fetch_assoc())
            {
                $exchange = $itemRow['exchange'];
                $marketcap = $itemRow['shares'] * $itemRow['close'];
                if ($exchange == "LSE" && $itemRow['currency'] == "GBX") // price in penny
                    $marketcap /= 100;
                else if ($exchange == "SHG")
                    $exchange = "SHSE";
                $marketcap2 = $itemRow['market_cap'];

                if (is_null($marketcap) || $marketcap == 0)
                {
                    if (!is_null($marketcap2))
                        $marketcap = $marketcap2;
                }

                /*if ($marketcap >= 1000000000000)
                    $marketcap = round($marketcap / 1000000000000, 2) . 'T';
                else if ($marketcap >= 1000000000 && $marketcap < 1000000000000)
                    $marketcap =  round($marketcap / 1000000000, 1) . 'B';
                else if ($marketcap >= 1000000 && $marketcap < 1000000000)
                    $marketcap =  round($marketcap / 1000000, 1) . 'M';
                else if ($marketcap >= 1000 && $marketcap < 1000000)
                    $marketcap =  round($marketcap / 1000, 1) . 'K';
                */

                //if ($exchange == "HKEXETF" || $exchange == "SZSEETF" || $exchange == "SHEXETF")
                //if (strpos($exchange, 'ETF') !== false)
                if (substr_compare($exchange, 'ETF', -strlen('ETF')) === 0) // endwith
                    $exchange = substr($exchange, 0, strlen($exchange) - 3);

                $name_tc = isset($itemRow['name_tc']) ? $itemRow['name_tc'] : '';
                $name_en = isset($itemRow['name_en']) ? $itemRow['name_en'] : '';
                $boardlot = isset($itemRow['boardlot']) ? $itemRow['boardlot'] : '';
                $shortsell_eligible = isset($itemRow['shortsell_eligible']) ? $itemRow['shortsell_eligible'] : '';
                $stock_options = isset($itemRow['stock_options']) ? $itemRow['stock_options'] : '';
                $stock_futures = isset($itemRow['stock_futures']) ? $itemRow['stock_futures'] : '';
                $marketcap_percentile = isset($itemRow['marketcap_percentile']) ? $itemRow['marketcap_percentile'] : '';
                $eps = isset($itemRow['eps']) ? $itemRow['eps'] : '';
                $pe = isset($itemRow['pe']) ? $itemRow['pe'] : '';
                $currency = isset($itemRow['currency']) ? $itemRow['currency'] : '';
                $isIEX = isset($itemRow['isIEX']) ? $itemRow['isIEX'] : '';
                $code = isset($itemRow['code']) ? $itemRow['code'] : '';
                $value = $member && isset($itemRow['value']) ? $itemRow['value'] : '';
                $line = $marketcap.'_'. $exchange.'_'. $name_tc.'_'. $name_en.'_'. $boardlot.'_'. $shortsell_eligible.'_'. $stock_options.'_'. $stock_futures.'_'. $marketcap_percentile.'_'.$eps.'_'.$pe.'_'.$currency.'_'.$isIEX.'_'.$code.'_'.$value;

                echo $line;
            }
        }
        /*else
        {
            $sqlQuery4 = "SELECT exchange, name_tc, name_en from stock_code_name_exchange where code = ?";

            $stmt = $connection->prepare($sqlQuery4);
            $stmt->bind_param("s",  $data);
            $stmt->execute();
            $stmt->close();

            //mysqli_query($connection, $sqlQuery4);
            //$result = mysqli_query($connection, $sqlQuery4);
            //while($itemRow = mysqli_fetch_array($result, MYSQLI_ASSOC))
            while($itemRow = $result->fetch_assoc())
            {
                $exchange = $itemRow['exchange'];
                //if ($exchange == "HKEXETF" || $exchange == "SZSEETF" || $exchange == "SHEXETF")
                //if (strpos($exchange, 'ETF') !== false)
                if (substr_compare($exchange, 'ETF', -strlen('ETF')) === 0) // endwith
                    $exchange = substr($exchange, 0, strlen($exchange) - 3);
                $line = $exchange.'_'.$itemRow['name_tc'].'_'. $itemRow['name_en'];
                echo $line;
            }
        }*/

        mysqli_close($connection);
    }
    else
    {
        header("Location: /");
    }

function endsWith($haystack, $needle) {
    return substr_compare($haystack, $needle, -strlen($needle)) === 0;
}

?>
