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

        $from_date=isset($_GET["from_date"]) ? $_GET["from_date"] : '';
        if (!isValidDate($from_date))
            $from_date = "";
        else
            $from_date = "and tradedate >= '$from_date'";

        $data=isset($_GET["data"]) ? $_GET["data"] : '';
        $data=formatInput(substr($data, 0, 15), $connection);
        if ($data == "" || preg_match('/[^0-9]/', $data))
            return;

        $sqlQuery = "SELECT tradedate, shareInCCASS/1000 as shareInCCASS, percentOfTotal FROM `CCASS_HK` where code = '$data' $from_date and tradedate > DATE_SUB(NOW(), INTERVAL '6' YEAR) ORDER BY tradedate ASC;";

        //mysql_select_db($db, $connection);
        //$result = mysql_query($sqlQuery);
        $result = mysqli_query($connection, $sqlQuery);

        //echo 'Stock Code;Date;Stock Name;Shareholding in CCASS;% of the total number of Issued Shares<br>';
        while($itemRow = mysqli_fetch_array($result))
        {
            echo $itemRow['tradedate'].';'.$itemRow['shareInCCASS'].';'.$itemRow['percentOfTotal']."\n";
        }

        mysqli_close($connection);
    }
    else
        header("Location: /");

function isValidDate($date) {
    // Try to create a DateTime object from the given date string
    $d = DateTime::createFromFormat('Y-m-d', $date);

    // Check if the date was successfully created and if the formatted date matches the input
    return $d && $d->format('Y-m-d') === $date;
}
?>
