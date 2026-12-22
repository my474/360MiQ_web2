<?php
require_once __DIR__ . '/account/bootstrap.php';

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

        $data = $_GET['data'] ?? '';
        if (!is_string($data)) return;
        $data = strtoupper(str_replace("\0", '', $data));
        $codes = preg_split('/[,\s]+/', $data, -1, PREG_SPLIT_NO_EMPTY);
        if (!$codes) return;

        // Empty strings can match blank, NUL-padded symbols in the price tables.
        $codes = array_pad(array_slice($codes, 0, 10), 10, null);

        //if ($data == "510500.SH") // EODhistorical.com has this wrong in 2015, use .SS instead as also for market breadth
            //$data = "510500.SS";

        //$sqlQuery = "SELECT * FROM `price_history` where code =  '$data' and tradedate > DATE_SUB(NOW(), INTERVAL '3.1' YEAR_MONTH) ORDER BY `tradedate` ASC;";
        //$sqlQuery = "SELECT tradedate,open,high,low,close,volume from price_current where price_current.code = '$data' and tradedate >= IFNULL((SELECT DATE(max(tradedate)) from price_current where code = '$data'), 0) union SELECT tradedate,open,high,low,close,volume from price_history where close > 0 and price_history.code = '$data' and price_history.tradedate <> IFNULL((SELECT DATE(max(tradedate)) from price_current where code = '$data'), 0) and price_history.tradedate > DATE_SUB(NOW(), INTERVAL '10.1' YEAR_MONTH) ORDER BY `tradedate` ASC;";
        //if ($isIEX == "1")
        //    $sqlQuery = "SELECT tradedate,open,high,low,close,volume from price_current where price_current.code = ? and price_current.tradedate is not null and price_current.volume > 0 union SELECT tradedate,open,high,low,close,volume from $price_history h where close > 0 and h.code = ? and h.tradedate < IFNULL((SELECT DATE(tradedate) from price_current where code = ? and volume > 0), '9999-12-31') and h.tradedate > DATE_SUB(NOW(), INTERVAL '10.1' YEAR_MONTH) ORDER BY `tradedate` ASC;";
        //else
        //    $sqlQuery = "SELECT tradedate,open,high,low,close,volume from price_current where price_current.code = ? and price_current.tradedate is not null and price_current.volume > 0 union SELECT tradedate,open,high,low,close,volume from $price_history h where close > 0 and h.code = ? and h.tradedate <> IFNULL((SELECT DATE(tradedate) from price_current where code = ? and volume > 0), 0) and h.tradedate > DATE_SUB(NOW(), INTERVAL '10.1' YEAR_MONTH) ORDER BY `tradedate` ASC;";

        $sqlQuery = "SELECT * from stock_code_name_exchange where code in (?,?,?,?,?,?,?,?,?,?);";

        $stmt = $connection->prepare($sqlQuery);

        $stmt->bind_param("ssssssssss", $codes[0], $codes[1], $codes[2], $codes[3], $codes[4], $codes[5], $codes[6], $codes[7], $codes[8], $codes[9]);
        $stmt->execute();
        $result = $stmt->get_result();
        $stmt->close();

        //mysqli_select_db($db, $connection);
        //$result = mysqli_query($connection, $sqlQuery);

        while($itemRow = $result->fetch_assoc())
        {
            $code = trim((string) $itemRow['code']);
            if ($code === '') continue;
            $name_tc = $itemRow['name_tc'];
            $name_en = $itemRow['name_en'];
            $exchange = $itemRow['exchange'];

            echo $code, ';', $name_tc, ';', $name_en, ';', $exchange, "\n";


        }
        mysqli_close($connection);
    }
    else
    {
        header("Location: /");
    }
?>
