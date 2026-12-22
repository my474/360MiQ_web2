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

        $data=formatInput(substr($_GET["data"], 0, 15), $connection);
        if ($data == "" || preg_match('/[^A-Za-z0-9&.-]/', $data) || substr_count($data, '.') > 1)
            return;

        $limit = isset($_GET["limit"]) ? $_GET["limit"] : 5;

        //$sqlQuery0 = "and a.code <> SUBSTRING(?, 1, LENGTH(?) - 1) and a.code not like CONCAT(SUBSTRING(?, 1, LENGTH(?) - 1), '_') and a.code not like CONCAT(?, '_')";
        //$sqlQuery1 = "SELECT a.code, b.close, b.change_pct, c.name_en, c.name_tc, c.exchange FROM `fundamental_stock_general` a left join price_current b on a.code = b.code left JOIN stock_code_name_exchange c on a.code = c.code where a.code not in ('Z', 'GOOG', 'BRK-A', 'LKOD.L', 'RDSA.L', 'BP-A.L', 'BP-B.L', 'FWONK', 'BATRK', 'DISCB', 'DISCK', 'FOXA', 'LSXMB', 'LSXMK', 'LBRDK', 'VIACP', 'VIAC', 'FITBI', 'FITBP', 'FITBO', 'NTRSO', 'PBR-A', 'LCIDW') $sqlQuery0 and b.close > 0 and c.name_en <> '' and c.name_en is not null and a.code <> ? and a.industry = (select Industry from fundamental_stock_general where code = ?) and a.CountryISO = (select CountryISO from fundamental_stock_general where code = ?) and a.industry <> '' and a.industry <> 'Other' and DATE(b.tradedate) >= (select DATE(tradedate) from price_current where code = ?) GROUP by SUBSTRING(c.name_en, 1, 10 ) ORDER by b.market_cap DESC LIMIT 5";
        $sqlQuery1 = "SELECT a.code, b.close, b.change_pct, c.name_en, c.name_tc, c.exchange, d.closeSeries FROM `fundamental_stock_general` a left join price_current b on a.code = b.code left JOIN stock_code_name_exchange c on a.code = c.code left join price_history_sparkline d on a.code = d.code where a.code not in ('Z', 'GOOG', 'BRK-A', 'LKOD.L', 'RDSA.L', 'BP-A.L', 'BP-B.L', 'FWONK', 'BATRK', 'DISCB', 'DISCK', 'FOXA', 'LSXMB', 'LSXMK', 'LBRDK', 'VIACP', 'VIAC', 'FITBI', 'FITBP', 'FITBO', 'NTRSO', 'PBR-A', 'LCIDW') and c.name_en not like CONCAT(SUBSTRING((select name_en from stock_code_name_exchange where code = ?), 1, 10), '%') and b.close > 0 and c.name_en <> '' and c.name_en is not null and a.code <> ? and a.industry = (select Industry from fundamental_stock_general where code = ?) and a.CountryISO = (select CountryISO from fundamental_stock_general where code = ?) and a.industry <> '' and a.industry <> 'Other' and DATE(b.tradedate) >= (select DATE(tradedate) from price_current where code = ?) GROUP by SUBSTRING(c.name_en, 1, 10 ) ORDER by b.market_cap DESC LIMIT $limit";

        $stmt = $connection->prepare($sqlQuery1);

        //$stmt->bind_param("sssssssss", $data, $data, $data, $data, $data, $data, $data, $data, $data);
        $stmt->bind_param("sssss", $data, $data, $data, $data, $data);
        $stmt->execute();
        $result = $stmt->get_result();
        $stmt->close();

        while($itemRow = $result->fetch_assoc())
        {
            $exchange = $itemRow['exchange'];
            $name_en = $itemRow['name_en'];
            $name_tc = $itemRow['name_tc'];
            if ($name_tc == $name_en)
                $name_tc = "";

            $name_en = str_replace(" (The)", "", $name_en);
            $name_en = str_replace(" (publ)", "", $name_en);

            if (endsWith($name_en, " Ordinary Shares"))
                $name_en = substr($name_en, 0, -16);
            else if (endsWith($name_en, " Public Limited Company"))
                $name_en = substr($name_en, 0, -23);

            if ($exchange == "HKEX")
            {
                if (endsWith($name_tc, "-SW") || endsWith($name_tc, "-SS") || endsWith($name_tc, "-SB"))
                    $name_tc = substr($name_tc, 0, -3);
                else if (endsWith($name_tc, "-W") || endsWith($name_tc, "-B") || endsWith($name_tc, "-U") || endsWith($name_tc, "-S") || endsWith($name_tc, "-R"))
                    $name_tc = substr($name_tc, 0, -2);

                if (endsWith($name_en, "-SW") || endsWith($name_en, "-SS") || endsWith($name_en, "-SB"))
                    $name_en = substr($name_en, 0, -3);
                else if (endsWith($name_en, "-W") || endsWith($name_en, "-B") || endsWith($name_en, "-U") || endsWith($name_en, "-S") || endsWith($name_en, "-R"))
                    $name_en = substr($name_en, 0, -2);

                if (endsWith($name_tc, "有限公司"))
                    $name_tc = str_replace("有限公司","",$name_tc);
            }

            $line = $itemRow['code'].'_'. ($itemRow['close'] + 0).'_'. ($itemRow['change_pct'] + 0).'_'. $name_en.'_'. $name_tc.'_'. $itemRow['closeSeries'];
            echo $line. "\n";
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
