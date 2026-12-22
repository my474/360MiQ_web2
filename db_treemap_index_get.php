<?php
require_once __DIR__ . '/account/market-access.php';
miq_market_access();

    /*if (!isset($_SERVER["HTTP_X_REQUESTED_WITH"]) ||
        (empty($_SERVER["HTTP_X_REQUESTED_WITH"]) && $_SERVER["HTTP_X_REQUESTED_WITH"] != "XMLHttpRequest")) {
        if (realpath($_SERVER["SCRIPT_FILENAME"]) == __FILE__) { // direct access denied
            header("Location: /");
            exit;
        }
    }*/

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

        if ($data == "HKEX" || $data == "SZSE" || $data == "SHSE")
            date_default_timezone_set('Asia/Hong_Kong');
        else if ($data == "TSX")
            date_default_timezone_set('America/Toronto');
        else if ($data == "ASX")
            date_default_timezone_set('Australia/Sydney');
        else if ($data == "LSE")
            date_default_timezone_set('Europe/London');
        else if ($data == "NSE")
            date_default_timezone_set('Asia/Kolkata');
        else if ($data == "TYO")
            date_default_timezone_set('Asia/Tokyo');
        else
            date_default_timezone_set('America/New_York');

        $price_history_sparkline = "price_history_sparkline";

        $ta_alt = "";
        $chinalimit = "";
        $long = "200";
        $constituents = "";
        if ($data == "HKEX")
        {
            $title = "Hong Kong";
            $benchmark = "2800.HK";
            //$price_history_sparkline = "price_history_sparkline_alt";
            $long = "250";
            $constituents = "(JSON_CONTAINS((SELECT constituents FROM index_constituents WHERE code = 'HSI'), JSON_QUOTE(TRIM(a.code))) OR JSON_CONTAINS((SELECT constituents FROM index_constituents WHERE code = 'HSCEI'), JSON_QUOTE(TRIM(a.code))) OR JSON_CONTAINS((SELECT constituents FROM index_constituents WHERE code = 'HSTECH'), JSON_QUOTE(TRIM(a.code))))";
        }
        else if ($data == "SZSE")
        {
            $title = "Shenzhen";
            $benchmark = "159903.SZ";
            $chinalimit = " and ABS(change_pct) <= 20.1 "; // STAR Market up to 20%
            $long = "250";
        }
        else if ($data == "SHSE")
        {
            $title = "Shanghai";
            $benchmark = "510500.SH";
            $chinalimit = " and ABS(change_pct) <= 20.1 "; // ChiNext Market up to 20%
            $long = "250";
        }
        else if ($data == "NYSE")
        {
            $title = "NYSE";
            $benchmark = "SPY";
            //$ta_alt = "_MS";
            $index = "S&P 100";
            $constituents = "JSON_CONTAINS((SELECT constituents FROM index_constituents WHERE code = '$index'), JSON_QUOTE(a.code))";
        }
        else if ($data == "NASDAQ")
        {
            $title = "Nasdaq";
            $benchmark = "QQQ";
            //$ta_alt = "_MS";
            $index = "Nasdaq 100";
            $constituents = "JSON_CONTAINS((SELECT constituents FROM index_constituents WHERE code = '$index'), JSON_QUOTE(a.code))";
        }
        else if ($data == "LSE")
        {
            $title = "London";
            //$benchmark = "ISF.L";
            $benchmark = "AZN.L"; // ISF.L trades on UK holidays
        }
        else if ($data == "ASX")
        {
            $title = "Australia";
            $benchmark = "STW.AX";
        }
        else if ($data == "TSX")
        {
            $title = "Toronto TSX";
            $benchmark = "XIC.TO";
        }
        else if ($data == "NSE")
        {
            $title = "India NSE";
            $benchmark = "NIFTYIETF.N";
        }
        else if ($data == "TYO")
        {
            $title = "Tokyo";
            $benchmark = "1306.T";
        }
        else
            return;

        $exchange = $data;
        if ($exchange == 'SHSE')
            $exchange = 'SHG';
        //$sqlQuery1 = "SELECT a.code, change_pct, round((shares * close)/1000000000, 2) as cap, sector, name_tc, name_en, tradedate, a.close, a.day_change, a.isIEX FROM price_current a LEFT JOIN fundamental_stock_general b on a.code = b.code LEFT JOIN stock_code_name_exchange c on a.code = c.code where a.code not in ('GOOG', 'BRK-A', 'RDSA.L', 'BP-A.L', 'BP-B.L') and a.tradedate >= (select max(DATE_FORMAT(tradedate,'%y-%m-%d')) from price_current where stock_exchange_short = '$exchange') and sector <> '' and industry <> '' and sector <> 'Other' and sector <> 'Financial' and sector <> 'Services' and sector <> 'Consumer Goods' and industry <> 'Other' and sector is not null and industry is not null and stock_exchange_short = '$exchange' order by (shares * CLOSE) desc limit 150"; // Consumer Goods, Services in NYSE each has 2 stocks only
        //$sqlQuery1 = "SELECT a.code, change_pct, round((shares * close)/1000000000, 2) as cap, sector, name_tc, name_en, tradedate, a.close, a.day_change, a.isIEX FROM price_current a LEFT JOIN fundamental_stock_general b on a.code = b.code LEFT JOIN stock_code_name_exchange c on a.code = c.code where a.code not in ('GOOG', 'BRK-A', 'RDSA.L', 'BP-A.L', 'BP-B.L', 'FWONK') and a.volume > 0 and a.tradedate >= (select DATE_FORMAT(tradedate,'%y-%m-%d') from price_current where code = '". $benchmark ."') and sector <> '' and industry <> '' and sector <> 'Other' and sector <> 'Financial' and sector <> 'Services' and sector <> 'Consumer Goods' and industry <> 'Other' and sector is not null and industry is not null and stock_exchange_short = '$exchange' order by DATE(`a`.`tradedate`)  DESC, (shares * CLOSE) desc limit 150"; // Consumer Goods, Services in NYSE each has 2 stocks only
        //$sqlQuery1 = "SELECT a.code, change_pct, round((shares * close)/1000000000, 2) as cap, sector, IF(name_en like concat('%', name_tc, '%'), null, name_tc) as name_tc, name_en, tradedate, a.close, a.day_change, a.isIEX FROM price_current a LEFT JOIN fundamental_stock_general b on a.code = b.code LEFT JOIN stock_code_name_exchange c on a.code = c.code where a.code not in ('GOOG', 'BRK-A', 'RDSA.L', 'BP-A.L', 'BP-B.L', 'FWONK') and a.volume > 0 and a.tradedate >= (select DATE_FORMAT(tradedate,'%y-%m-%d') from price_current where code = '". $benchmark ."') and sector in ('Basic Materials', 'Communication Services', 'Consumer Cyclical', 'Consumer Defensive', 'Energy', 'Financial Services', 'Healthcare', 'Industrials', 'Real Estate', 'Technology', 'Utilities') and industry not in ('', 'Other') and industry is not null and stock_exchange_short = '$exchange' order by DATE(`a`.`tradedate`)  DESC, (shares * CLOSE) desc limit 150"; // Consumer Goods, Services in NYSE each has 2 stocks only
        $lse_currency = "";
        $tsx_exclude = "";
        if ($exchange == 'LSE')
            $lse_currency = " and (currency = 'GBX' or currency = 'GBP') ";
        else if ($exchange == 'TSX')
            $tsx_exclude = " and name_en not like '% CDR %' ";
        $sqlQuery1 = "SELECT a.code, change_pct, change_pct_5d, change_pct_20d, IF(stock_exchange_short = 'LSE' and currency = 'GBX', round((shares * a.close)/100000000000, 2), round((shares * a.close)/1000000000, 2)) as cap, sector, industry, IF(name_en like concat('%', name_tc, '%'), null, name_tc) as name_tc, name_en, a.tradedate, a.close, a.day_change, a.day_change_5d, a.day_change_20d, a.isIEX, d.closeSeries, round(a.volume/NULLIF(vma5, 0), 2) as vma5r, round(vma5/NULLIF(vma20, 0), 2) as vma20r, round(vma20/NULLIF(vma60, 0), 2) as vma60r, round((a.close / high250 - 1) * 100, 2) as high250, round((a.close / low250 - 1) *100, 2) as low250, round((a.close / ma50 - 1) * 100, 2) as ma50, round((a.close / ma$long - 1) * 100, 2) as ma$long, rsi14d, rsi14w FROM price_current a LEFT JOIN fundamental_stock_general b on a.code = b.code LEFT JOIN stock_code_name_exchange c on a.code = c.code LEFT JOIN $price_history_sparkline d on a.code = d.code LEFT JOIN stock_TA$ta_alt e on a.code = e.code and DATE(a.tradedate) = DATE(e.tradedate) where change_pct is not null $chinalimit and name_en is not null and name_en not like '%Warrant' and name_en not like '%Warrants' and name_en not like '% Series C%' and a.code not like '%-P_' and $constituents and a.volume > 0 and a.tradedate >= (select DATE_FORMAT(MAX(tradedate), '%Y-%m-%d') from (select tradedate from price_current where code = '".$benchmark."' union select max(tradedate) from price_history where code = '".$benchmark."') as date) and sector in ('Basic Materials', 'Communication Services', 'Consumer Cyclical', 'Consumer Defensive', 'Energy', 'Financial Services', 'Healthcare', 'Industrials', 'Real Estate', 'Technology', 'Utilities') and industry not in ('', 'Other') and industry is not null $lse_currency $tsx_exclude GROUP BY name_en order by DATE(`a`.`tradedate`) DESC, IF(stock_exchange_short = 'LSE' and currency = 'GBX', (shares * a.close)/100, (shares * a.close)) desc limit 150"; // Consumer Goods, Services in NYSE each has 2 stocks only

        // Treat LSE's USD is the same as GBP. I know this is incorrect, but for treemap should be not so noticeable

        $result = mysqli_query($connection, $sqlQuery1);

        if (mysqli_num_rows($result) > 0) // Max of price_current, price_history of benchmark date
        {
            $array_sector_cap = array();
            $array_sector_id = array();
            $array_stock = array();
            $array_stock_full = array();
            $array_code = array();

            $isIEX = -1;
            $sectorCnt = 1;
            $maxdate = "";
            while($itemRow = mysqli_fetch_array($result, MYSQLI_ASSOC))
            {
                //$line = $itemRow['code'].'_'. $itemRow['change_pct'].'_'. $itemRow['cap'].'_'. $sector; //.'_'. $itemRow['industry'];
                //echo $line. "\n";

                if ($isIEX == -1)
                    $isIEX = $itemRow['isIEX'];
                //$maxdate = date('M j, Y', strtotime($itemRow['tradedate']));
                $maxdate = date('Y-m-d', strtotime($itemRow['tradedate']));
                $tradedate = strtotime($itemRow['tradedate']);

                $sector =  str_replace(" Services","", $itemRow['sector']);
                $industry =  $itemRow['industry'];
                if (!array_key_exists($sector, $array_sector_id))
                    $array_sector_id[ $sector] = $sectorCnt++;

                if (!array_key_exists($sector, $array_sector_cap))
                    //$array_sector_cap[ $sector] = 0; // not sure 0 or $itemRow['cap'], test and see
                    $array_sector_cap[ $sector] = $itemRow['cap'];
                else
                    $array_sector_cap[ $sector] += $itemRow['cap'];

                //array_push($array_stock, array('parent' => $array_sector_id[ $sector], 'id' => 0, 'product' => $itemRow['code'], 'value' => floatval($itemRow['change_pct']), 'size' => floatval($itemRow['cap'])));
                if (sizeof($array_stock) > 0)
                {
                    $code = explode ( "-", $itemRow['code']);
                    if (sizeof($code) == 2)
                    {
                        if (!array_key_exists($code[0], $array_code))
                        {
                            array_push($array_stock, array('parent' => $array_sector_id[ $sector], 'industry' => $industry, 'product' => $itemRow['code'], 'change_pct' => $itemRow['change_pct'], 'change_pct_5d' => $itemRow['change_pct_5d'], 'change_pct_20d' => $itemRow['change_pct_20d'], 'size' => $itemRow['cap'], 'tc'=> $itemRow['name_tc'], 'en'=> $itemRow['name_en'], 'series'=> $itemRow['closeSeries'], 'v5r'=> $itemRow['vma5r'], 'v20r'=> $itemRow['vma20r'], 'v60r'=> $itemRow['vma60r'], 'high250'=> $itemRow['high250'], 'low250'=> $itemRow['low250'], 'ma50'=> $itemRow['ma50'], 'ma_long' => $itemRow['ma'.$long], 'rsi14d' => $itemRow['rsi14d'], 'rsi14w' => $itemRow['rsi14w']));
                            array_push($array_stock_full, array('parent' => $array_sector_id[ $sector], 'industry' => $industry, 'product' => $itemRow['code'], 'size' => $itemRow['cap'], 'tc'=> $itemRow['name_tc'], 'en'=> $itemRow['name_en'], 'series'=> $itemRow['closeSeries'], 'close'=> floatval($itemRow['close']), 'day_change'=> $itemRow['day_change'], 'day_change_5d'=> $itemRow['day_change_5d'], 'day_change_20d'=> $itemRow['day_change_20d'], 'v5r'=> $itemRow['vma5r'], 'v20r'=> $itemRow['vma20r'], 'v60r'=> $itemRow['vma60r'], 'high250'=> $itemRow['high250'], 'low250'=> $itemRow['low250'], 'ma50'=> $itemRow['ma50'], 'ma_long' => $itemRow['ma'.$long], 'rsi14d' => $itemRow['rsi14d'], 'rsi14w' => $itemRow['rsi14w']));
                        }
                    }
                    else
                    {
                        array_push($array_stock, array('parent' => $array_sector_id[ $sector], 'industry' => $industry, 'product' => $itemRow['code'], 'change_pct' => $itemRow['change_pct'], 'change_pct_5d' => $itemRow['change_pct_5d'], 'change_pct_20d' => $itemRow['change_pct_20d'], 'size' => $itemRow['cap'], 'tc'=> $itemRow['name_tc'], 'en'=> $itemRow['name_en'], 'series'=> $itemRow['closeSeries'], 'v5r'=> $itemRow['vma5r'], 'v20r'=> $itemRow['vma20r'], 'v60r'=> $itemRow['vma60r'], 'high250'=> $itemRow['high250'], 'low250'=> $itemRow['low250'], 'ma50'=> $itemRow['ma50'], 'ma_long' => $itemRow['ma'.$long], 'rsi14d' => $itemRow['rsi14d'], 'rsi14w' => $itemRow['rsi14w']));
                        array_push($array_stock_full, array('parent' => $array_sector_id[ $sector], 'industry' => $industry, 'product' => $itemRow['code'], 'size' => $itemRow['cap'], 'tc'=> $itemRow['name_tc'], 'en'=> $itemRow['name_en'], 'series'=> $itemRow['closeSeries'], 'close'=> floatval($itemRow['close']), 'day_change'=> $itemRow['day_change'], 'day_change_5d'=> $itemRow['day_change_5d'], 'day_change_20d'=> $itemRow['day_change_20d'], 'v5r'=> $itemRow['vma5r'], 'v20r'=> $itemRow['vma20r'], 'v60r'=> $itemRow['vma60r'], 'high250'=> $itemRow['high250'], 'low250'=> $itemRow['low250'], 'ma50'=> $itemRow['ma50'], 'ma_long' => $itemRow['ma'.$long], 'rsi14d' => $itemRow['rsi14d'], 'rsi14w' => $itemRow['rsi14w']));
                    }
                }
                else
                {
                    array_push($array_stock, array('parent' => $array_sector_id[ $sector], 'industry' => $industry, 'product' => $itemRow['code'], 'change_pct' => $itemRow['change_pct'], 'change_pct_5d' => $itemRow['change_pct_5d'], 'change_pct_20d' => $itemRow['change_pct_20d'], 'size' => $itemRow['cap'], 'tc'=> $itemRow['name_tc'], 'en'=> $itemRow['name_en'], 'series'=> $itemRow['closeSeries'], 'v5r'=> $itemRow['vma5r'], 'v20r'=> $itemRow['vma20r'], 'v60r'=> $itemRow['vma60r'], 'high250'=> $itemRow['high250'], 'low250'=> $itemRow['low250'], 'ma50'=> $itemRow['ma50'], 'ma_long' => $itemRow['ma'.$long], 'rsi14d' => $itemRow['rsi14d'], 'rsi14w' => $itemRow['rsi14w']));
                    array_push($array_stock_full, array('parent' => $array_sector_id[ $sector], 'industry' => $industry, 'product' => $itemRow['code'], 'size' => $itemRow['cap'], 'tc'=> $itemRow['name_tc'], 'en'=> $itemRow['name_en'], 'series'=> $itemRow['closeSeries'], 'close'=> floatval($itemRow['close']), 'day_change'=> $itemRow['day_change'], 'day_change_5d'=> $itemRow['day_change_5d'], 'day_change_20d'=> $itemRow['day_change_20d'], 'v5r'=> $itemRow['vma5r'], 'v20r'=> $itemRow['vma20r'], 'v60r'=> $itemRow['vma60r'], 'high250'=> $itemRow['high250'], 'low250'=> $itemRow['low250'], 'ma50'=> $itemRow['ma50'], 'ma_long' => $itemRow['ma'.$long], 'rsi14d' => $itemRow['rsi14d'], 'rsi14w' => $itemRow['rsi14w']));
                }

                $code = explode ( "-", $itemRow['code']);
                if (sizeof($code) > 0)
                {
                    $array_code[$code[0]] = "";
                }
            }

            $array_sector = array();
            $sectorCnt1 = 0;
            array_push($array_sector, array('parent' => null, 'id' => $sectorCnt1++, 'product' => $title.", ".$maxdate, /*'tradedate' => $maxdate,*/ 'isIEX' => $isIEX));
            foreach ( $array_sector_cap as $key => $value )
            {
                array_push($array_sector, array('parent' => 0, 'id' => $sectorCnt1++, 'product' => $key, 'size' => round($value,2)));
            }

            $y = date("Y", $tradedate);
            $m = date("m", $tradedate);
            $d = date("d", $tradedate);
            //echo date("Y-m-d H:i:s", strtotime($y."-".$m."-".$d));

            $closingHour = "+16 hours";
            if ($data == "LSE")
                $closingHour = "+16 hours 30 minutes";
            else if ($data == "TYO")
                $closingHour = "+15 hours 15 minutes";
            else if ($data == "SHSE" || $data == "SZSE")
                $closingHour = "+15 hours 30 minutes";
            if ($isIEX == 1 || date("Y-m-d H:i:s", strtotime($closingHour, strtotime($y."-".$m."-".$d))) < date("Y-m-d H:i:s", strtotime("-45 minutes"))) // delay 45 mins
            {
                $parent = array_column($array_stock_full, 'parent');
                array_multisort($parent, SORT_ASC, $array_stock_full);

                $result = array_merge($array_sector, $array_stock_full);
                echo json_encode($result);
            }
            else
            {
                $parent = array_column($array_stock, 'parent');
                array_multisort($parent, SORT_ASC, $array_stock);

                $result = array_merge($array_sector, $array_stock);
                echo json_encode($result);
            }

            /*for ($i = 0; $i < sizeof($array_stock); $i++ )
            {
                $array_stock[$i]['id'] = $sectorCnt++;
            }*/



        }
        else // Min of price_current, price_history of benchmark date
        {
            $sqlQuery1 = "SELECT a.code, change_pct, change_pct_5d, change_pct_20d, IF(stock_exchange_short = 'LSE' and currency = 'GBX', round((shares * a.close)/100000000000, 2), round((shares * a.close)/1000000000, 2)) as cap, sector, industry, IF(name_en like concat('%', name_tc, '%'), null, name_tc) as name_tc, name_en, a.tradedate, a.close, a.day_change, a.day_change_5d, a.day_change_20d, a.isIEX, d.closeSeries, round(a.volume/NULLIF(vma5, 0), 2) as vma5r, round(vma5/NULLIF(vma20, 0), 2) as vma20r, round(vma20/NULLIF(vma60, 0), 2) as vma60r, round((a.close / high250 - 1) * 100, 2) as high250, round((a.close / low250 - 1) *100, 2) as low250, round((a.close / ma50 - 1) * 100, 2) as ma50, round((a.close / ma$long - 1) * 100, 2) as ma$long, rsi14d, rsi14w FROM price_current a LEFT JOIN fundamental_stock_general b on a.code = b.code LEFT JOIN stock_code_name_exchange c on a.code = c.code LEFT JOIN $price_history_sparkline d on a.code = d.code LEFT JOIN stock_TA$ta_alt e on a.code = e.code and DATE(a.tradedate) = DATE(e.tradedate) where change_pct is not null $chinalimit and name_en is not null and name_en not like '%Warrant' and name_en not like '%Warrants' and name_en not like '% Series C%' and a.code not like '%-P_' and $constituents and a.volume > 0 and a.tradedate >= (select DATE_FORMAT(MIN(tradedate), '%Y-%m-%d') from (select tradedate from price_current where code = '".$benchmark."' union select max(tradedate) from price_history where code = '".$benchmark."') as date) and sector in ('Basic Materials', 'Communication Services', 'Consumer Cyclical', 'Consumer Defensive', 'Energy', 'Financial Services', 'Healthcare', 'Industrials', 'Real Estate', 'Technology', 'Utilities') and industry not in ('', 'Other') and industry is not null $lse_currency GROUP BY name_en order by DATE(`a`.`tradedate`) DESC, IF(stock_exchange_short = 'LSE' and currency = 'GBX', (shares * a.close)/100, (shares * a.close)) desc limit 150"; // Consumer Goods, Services in NYSE each has 2 stocks only
            $result = mysqli_query($connection, $sqlQuery1);

            if (mysqli_num_rows($result) > 0)
            {
                $array_sector_cap = array();
                $array_sector_id = array();
                $array_stock = array();
                $array_stock_full = array();
                $array_code = array();

                $isIEX = -1;
                $sectorCnt = 1;
                $maxdate = "";
                while($itemRow = mysqli_fetch_array($result, MYSQLI_ASSOC))
                {
                    //$line = $itemRow['code'].'_'. $itemRow['change_pct'].'_'. $itemRow['cap'].'_'. $sector; //.'_'. $itemRow['industry'];
                    //echo $line. "\n";

                    if ($isIEX == -1)
                        $isIEX = $itemRow['isIEX'];
                    //$maxdate = date('M j, Y', strtotime($itemRow['tradedate']));
                    $maxdate = date('Y-m-d', strtotime($itemRow['tradedate']));
                    $tradedate = strtotime($itemRow['tradedate']);

                    $sector =  str_replace(" Services","", $itemRow['sector']);
                    $industry =  $itemRow['industry'];
                    if (!array_key_exists($sector, $array_sector_id))
                        $array_sector_id[ $sector] = $sectorCnt++;

                    if (!array_key_exists($sector, $array_sector_cap))
                        //$array_sector_cap[ $sector] = 0; // not sure 0 or $itemRow['cap'], test and see
                        $array_sector_cap[ $sector] = $itemRow['cap'];
                    else
                        $array_sector_cap[ $sector] += $itemRow['cap'];

                    //array_push($array_stock, array('parent' => $array_sector_id[ $sector], 'id' => 0, 'product' => $itemRow['code'], 'value' => floatval($itemRow['change_pct']), 'size' => floatval($itemRow['cap'])));
                    if (sizeof($array_stock) > 0)
                    {
                        $code = explode ( "-", $itemRow['code']);
                        if (sizeof($code) == 2)
                        {
                            if (!array_key_exists($code[0], $array_code))
                            {
                                array_push($array_stock, array('parent' => $array_sector_id[ $sector], 'industry' => $industry, 'product' => $itemRow['code'], 'change_pct' => $itemRow['change_pct'], 'change_pct_5d' => $itemRow['change_pct_5d'], 'change_pct_20d' => $itemRow['change_pct_20d'], 'size' => $itemRow['cap'], 'tc'=> $itemRow['name_tc'], 'en'=> $itemRow['name_en'], 'series'=> $itemRow['closeSeries'], 'v5r'=> $itemRow['vma5r'], 'v20r'=> $itemRow['vma20r'], 'v60r'=> $itemRow['vma60r'], 'high250'=> $itemRow['high250'], 'low250'=> $itemRow['low250'], 'ma50'=> $itemRow['ma50'], 'ma_long' => $itemRow['ma'.$long], 'rsi14d' => $itemRow['rsi14d'], 'rsi14w' => $itemRow['rsi14w']));
                                array_push($array_stock_full, array('parent' => $array_sector_id[ $sector], 'industry' => $industry, 'product' => $itemRow['code'], 'size' => $itemRow['cap'], 'tc'=> $itemRow['name_tc'], 'en'=> $itemRow['name_en'], 'series'=> $itemRow['closeSeries'], 'close'=> floatval($itemRow['close']), 'day_change'=> $itemRow['day_change'], 'day_change_5d'=> $itemRow['day_change_5d'], 'day_change_20d'=> $itemRow['day_change_20d'], 'v5r'=> $itemRow['vma5r'], 'v20r'=> $itemRow['vma20r'], 'v60r'=> $itemRow['vma60r'], 'high250'=> $itemRow['high250'], 'low250'=> $itemRow['low250'], 'ma50'=> $itemRow['ma50'], 'ma_long' => $itemRow['ma'.$long], 'rsi14d' => $itemRow['rsi14d'], 'rsi14w' => $itemRow['rsi14w']));
                            }
                        }
                        else
                        {
                            array_push($array_stock, array('parent' => $array_sector_id[ $sector], 'industry' => $industry, 'product' => $itemRow['code'], 'change_pct' => $itemRow['change_pct'], 'change_pct_5d' => $itemRow['change_pct_5d'], 'change_pct_20d' => $itemRow['change_pct_20d'], 'size' => $itemRow['cap'], 'tc'=> $itemRow['name_tc'], 'en'=> $itemRow['name_en'], 'series'=> $itemRow['closeSeries'], 'v5r'=> $itemRow['vma5r'], 'v20r'=> $itemRow['vma20r'], 'v60r'=> $itemRow['vma60r'], 'high250'=> $itemRow['high250'], 'low250'=> $itemRow['low250'], 'ma50'=> $itemRow['ma50'], 'ma_long' => $itemRow['ma'.$long], 'rsi14d' => $itemRow['rsi14d'], 'rsi14w' => $itemRow['rsi14w']));
                            array_push($array_stock_full, array('parent' => $array_sector_id[ $sector], 'industry' => $industry, 'product' => $itemRow['code'], 'size' => $itemRow['cap'], 'tc'=> $itemRow['name_tc'], 'en'=> $itemRow['name_en'], 'series'=> $itemRow['closeSeries'], 'close'=> floatval($itemRow['close']), 'day_change'=> $itemRow['day_change'], 'day_change_5d'=> $itemRow['day_change_5d'], 'day_change_20d'=> $itemRow['day_change_20d'], 'v5r'=> $itemRow['vma5r'], 'v20r'=> $itemRow['vma20r'], 'v60r'=> $itemRow['vma60r'], 'high250'=> $itemRow['high250'], 'low250'=> $itemRow['low250'], 'ma50'=> $itemRow['ma50'], 'ma_long' => $itemRow['ma'.$long], 'rsi14d' => $itemRow['rsi14d'], 'rsi14w' => $itemRow['rsi14w']));
                        }
                    }
                    else
                    {
                        array_push($array_stock, array('parent' => $array_sector_id[ $sector], 'industry' => $industry, 'product' => $itemRow['code'], 'change_pct' => $itemRow['change_pct'], 'change_pct_5d' => $itemRow['change_pct_5d'], 'change_pct_20d' => $itemRow['change_pct_20d'], 'size' => $itemRow['cap'], 'tc'=> $itemRow['name_tc'], 'en'=> $itemRow['name_en'], 'series'=> $itemRow['closeSeries'], 'v5r'=> $itemRow['vma5r'], 'v20r'=> $itemRow['vma20r'], 'v60r'=> $itemRow['vma60r'], 'high250'=> $itemRow['high250'], 'low250'=> $itemRow['low250'], 'ma50'=> $itemRow['ma50'], 'ma_long' => $itemRow['ma'.$long], 'rsi14d' => $itemRow['rsi14d'], 'rsi14w' => $itemRow['rsi14w']));
                        array_push($array_stock_full, array('parent' => $array_sector_id[ $sector], 'industry' => $industry, 'product' => $itemRow['code'], 'size' => $itemRow['cap'], 'tc'=> $itemRow['name_tc'], 'en'=> $itemRow['name_en'], 'series'=> $itemRow['closeSeries'], 'close'=> floatval($itemRow['close']), 'day_change'=> $itemRow['day_change'], 'day_change_5d'=> $itemRow['day_change_5d'], 'day_change_20d'=> $itemRow['day_change_20d'], 'v5r'=> $itemRow['vma5r'], 'v20r'=> $itemRow['vma20r'], 'v60r'=> $itemRow['vma60r'], 'high250'=> $itemRow['high250'], 'low250'=> $itemRow['low250'], 'ma50'=> $itemRow['ma50'], 'ma_long' => $itemRow['ma'.$long], 'rsi14d' => $itemRow['rsi14d'], 'rsi14w' => $itemRow['rsi14w']));
                    }

                    $code = explode ( "-", $itemRow['code']);
                    if (sizeof($code) > 0)
                    {
                        $array_code[$code[0]] = "";
                    }
                }

                $array_sector = array();
                $sectorCnt1 = 0;
                array_push($array_sector, array('parent' => null, 'id' => $sectorCnt1++, 'product' => $title.", ".$maxdate, /*'tradedate' => $maxdate,*/ 'isIEX' => $isIEX));
                foreach ( $array_sector_cap as $key => $value )
                {
                    array_push($array_sector, array('parent' => 0, 'id' => $sectorCnt1++, 'product' => $key, 'size' => round($value,2)));
                }

                $y = date("Y", $tradedate);
                $m = date("m", $tradedate);
                $d = date("d", $tradedate);
                //echo date("Y-m-d H:i:s", strtotime($y."-".$m."-".$d));

                $closingHour = "+16 hours";
                if ($data == "LSE")
                    $closingHour = "+16 hours 30 minutes";
                else if ($data == "TYO")
                    $closingHour = "+15 hours 15 minutes";
                else if ($data == "SHSE" || $data == "SZSE")
                    $closingHour = "+15 hours 30 minutes";
                if ($isIEX == 1 || date("Y-m-d H:i:s", strtotime($closingHour, strtotime($y."-".$m."-".$d))) < date("Y-m-d H:i:s", strtotime("-45 minutes"))) // delay 45 mins
                {
                    $parent = array_column($array_stock_full, 'parent');
                    array_multisort($parent, SORT_ASC, $array_stock_full);

                    $result = array_merge($array_sector, $array_stock_full);
                    echo json_encode($result);
                }
                else
                {
                    $parent = array_column($array_stock, 'parent');
                    array_multisort($parent, SORT_ASC, $array_stock);

                    $result = array_merge($array_sector, $array_stock);
                    echo json_encode($result);
                }

                /*for ($i = 0; $i < sizeof($array_stock); $i++ )
                {
                    $array_stock[$i]['id'] = $sectorCnt++;
                }*/



            }
        }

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
