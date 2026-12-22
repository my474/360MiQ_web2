<?php
require_once __DIR__ . '/account/market-access.php';
$country = $_GET['country'] ?? '';
$data = $_GET['data'] ?? '';
$member = miq_market_access($data === 'labor' && in_array($country, ['US', 'HK'], true));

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

        if (!in_array($country, ['US', 'HK'], true) || !is_string($data) || !preg_match('/^[A-Za-z0-9]+$/D', $data)) {
            http_response_code(400);
            exit;
        }

        if ($data == "labor")
            $data = "Labor Market";
        else if ($data == "growth")
            $data = "Output & Growth";
        else if ($data == "inflation")
            $data = "Inflation";
        else if ($data == "interest")
            $data = "Interest Rates & Monetary Policy";
        else if ($data == "consumerbusiness")
            $data = "Consumer & Business Activity";
        else if ($data == "gov")
            $data = "Government Finance";
        else if ($data == "trade")
            $data = "Trade & International Finance";

        if (!$member && $country === 'US') {
            $sqlQuery = "SELECT tradedate, value, series, citation, note
                         FROM econ_data a JOIN econ_metadata b ON a.code = b.code
                         WHERE (category = 'Labor Market' AND series = 'Unemployment Rate (%)')
                            OR a.code = 'JHDUSRGDPBR'
                         ORDER BY series, tradedate";
        } elseif (!$member) {
            $sqlQuery = "SELECT tradedate, unemployment_rate_both, unemployment_rate_seasonally_adjusted
                         FROM HK_labor_force_statistics ORDER BY tradedate";
        } elseif ($country == "US")
            //$sqlQuery = "SELECT tradedate, value, series FROM `econ_data` a left join econ_metadata b on a.code = b.code where category = '$data' or a.code = 'JHDUSRGDPBR' ORDER by series, tradedate;";
            $sqlQuery = "(SELECT tradedate, value, series, citation, note FROM `econ_data` a left join econ_metadata b on a.code = b.code where category = '$data' ORDER by series, tradedate) union (SELECT tradedate, value, series, citation, note FROM `econ_data` c left join econ_metadata d on c.code = d.code where c.code = 'JHDUSRGDPBR' ORDER by tradedate);";
        else if ($country == "HK")
            $sqlQuery = "SELECT tradedate, unemployment_rate_both, unemployment_rate_seasonally_adjusted, underemployment_rate_both, labor_force_both, labor_force_yoy_both, labor_force_participation_both FROM HK_labor_force_statistics ORDER by tradedate;";

        $result = mysqli_query($connection, $sqlQuery);

        $tradedate = "";

        $cumValue = 0;
        //$itemRow = mysqli_fetch_array($result, MYSQLI_ASSOC);

        $dayarray = array("0", "1", "2", "3", "4", "5", "6", "7", "8", "9", "A", "B", "C", "D", "E", "F", "G", "H", "I", "J", "K", "L", "M", "N", "O", "P", "Q", "R", "S", "T", "U", "V");
        $previousName = "";
        while($itemRow = mysqli_fetch_array($result, MYSQLI_ASSOC))
        {

            $date = $itemRow['tradedate'];

            if ($country == "US")
            {
                if (!$member && !in_array($itemRow['series'], ['Unemployment Rate (%)', 'Recession'], true)) {
                    continue;
                }
                $td = datestrFormat($tradedate, $date, $dayarray);

                //$category = $itemRow["category"];
                $series = $itemRow["series"];

                $value = (float)$itemRow['value'];

                $citation = str_replace("\n", "\t", $itemRow['citation']);
                $note = str_replace("\n", "\t", $itemRow['note']);

                if ($series == $previousName)
                {
                    //$acronym = "";
                    echo str_replace("-", "", $td), "¤", $value, "\n";
                }
                else
                    echo $series, "¤", str_replace("-", "", $td), "¤", $value, "¤", $citation, "¤", $note, "\n";

                if ($series != "")
                    $previousName = $series;

                $tradedate = $date;  // store current row datetime
            }
            else if ($country == "HK")
            {
                if (!$member) {
                    echo $date, "¤", $itemRow['unemployment_rate_both'], "¤", $itemRow['unemployment_rate_seasonally_adjusted'], "\n";
                    continue;
                }
                echo $date, "¤", $itemRow['unemployment_rate_both'], "¤", $itemRow['unemployment_rate_seasonally_adjusted'], "¤", $itemRow['underemployment_rate_both'], "¤", $itemRow['labor_force_both'], "¤", $itemRow['labor_force_yoy_both'], "¤", $itemRow['labor_force_participation_both'], "\n";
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
        $td = $date;
    }
    else
    {
        if (substr($date, 0, 7) == substr($tradedate, 0, 7))
        {
            $td = substr($date, 7);  // strip yyyyMM
        }
        else if (substr($date, 0, 4) == substr($tradedate, 0, 4))
        {
            $td = substr($date, 4);  // strip yyyy
        }
        else
        {
            $td = $date;
        }
    }

    $day = intval(substr($td, -2));
    $td = substr($td, 0, strlen($td) - 2) . $dayarray[$day];

    return $td;
}
