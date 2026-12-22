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
        //if ($data == "" || preg_match('/[^A-Za-z0-9]/', $data))
        if ($data != "US" && $data != "China" && $data != "US_Fear")
            return;

        $index = array("US" => "^GSPC",
                       "US_Fear" => "^GSPC",
                       "China" => "000001.SS");

        $delay = "DATE_SUB(NOW(), INTERVAL '1' DAY)";
        $numberOfYear = "22";
        if ($data == "China")
            $numberOfYear = "20";
        else if ($data == "US_Fear")
        {
            $numberOfYear = "3";
            $delay = "DATE(DATE_ADD(NOW(), INTERVAL '8' HOUR))";
        }

        $sqlQuery = "SELECT code, tradedate, close as value FROM price_history_index where code = '$index[$data]' and tradedate > DATE_SUB(NOW(), INTERVAL '$numberOfYear.3' YEAR_MONTH) union SELECT code, tradedate, value FROM econ_SurpriseIndex where code = '$data' and tradedate > DATE_SUB(NOW(), INTERVAL '$numberOfYear' YEAR) and tradedate < $delay order by code, tradedate asc;";

        //mysql_select_db($db, $connection);
        //$result = mysql_query($sqlQuery);
        $result = mysqli_query($connection, $sqlQuery);

        $i = 0;
        $tradedatePrev = "";
        $codePrev = "";
        $code = "";
        $value = "";
        $index = array();
        $surpise = array();

        while($itemRow = mysqli_fetch_array($result))
        {
            //echo $itemRow[$i].','.$itemRow[$i+1].','.$itemRow[$i+2].','.$itemRow[$i+3]."\n";
            $code = "";
            if ($itemRow[$i] == "^GSPC")
            {
                $code = "S";
            }
            else if ($itemRow[$i] == "US")
            {
                $code = "U";
            }
            else if ($itemRow[$i] == "000001.SS")
            {
                $code = "1";
            }
            else if ($itemRow[$i] == "China")
            {
                $code = "C";
            }
            else if ($itemRow[$i] == "US_Fear")
            {
                $code = "F";
            }

            $tradedate = $itemRow[$i+1];
            $value = $itemRow[$i+2];

            if ($tradedatePrev != "" && date('w', strtotime($tradedate)) < date('w', strtotime($tradedatePrev)) )
            {
                if ($codePrev == "S" || $codePrev == "1")
                {
                    array_push($index, array($codePrev, $tradedatePrev, $valuePrev));
                }
                else if ($codePrev == "U" || $codePrev == "C" || $codePrev == "F")
                {
                    array_push($surpise, array($codePrev, $tradedatePrev, $valuePrev));
                }
                //echo $codePrev.','.$tradedatePrev.','.$valuePrev."\n";
            }

            if (($codePrev == "S" || $codePrev == "1") && $code != $codePrev && sizeof($index) > 0 && $tradedatePrev != $index[sizeof($index) - 1][1])
            {
                array_push($index, array($codePrev, $tradedatePrev, $valuePrev));
                $tradedatePrev = "";
            }
            else
                $tradedatePrev = $tradedate;

            $codePrev = $code;
            $valuePrev = $value;
        }

        mysqli_close($connection);

        if ($code != "" && $tradedate != "" && $value != "")
        {
            if (($code == "S" || $code == "1") && sizeof($index) > 0 && $tradedate != $index[sizeof($index) - 1][1])
            {
                array_push($index, array($code, $tradedate, $value));
            }
            else if (($code == "U" || $code == "C" || $code == "F") && sizeof($surpise) > 0 && $tradedate != $surpise[sizeof($surpise) - 1][1])
            {
                array_push($surpise, array($code, $tradedate, $value));
            }
            //echo $code.','.$tradedate.','.$value."\n";
        }

        for ($i = 1; $i < sizeof($surpise); $i++)
        {
            $coeff = ($surpise[$i][2] + $surpise[$i-1][2] - floor($surpise[$i][2] + $surpise[$i-1][2])) * (0.6 - 0.7) + 0.6;
            echo $surpise[$i][0].','.datestrFormat($surpise[$i][1]).','.(round($coeff * $surpise[$i][2] + (1 - $coeff) * $surpise[$i-1][2], 1) * 10)."\n";
        }

        for ($i = 0; $i < sizeof($index); $i++)
        {
            echo $index[$i][0].','.datestrFormat($index[$i][1]).','.round($index[$i][2])."\n";
        }
    }
    else
        header("Location: /");


function datestrFormat($date)
{
    $dayarray = array("0", "1", "2", "3", "4", "5", "6", "7", "8", "9", "A", "B", "C", "D", "E", "F", "G", "H", "I", "J", "K", "L", "M", "N", "O", "P", "Q", "R", "S", "T", "U", "V");
    $montharray = array("a", "b", "c", "d", "e", "f", "g", "h", "i", "j", "k", "l", "m");

    $dateArray = explode('-', $date);

    if (sizeof($dateArray) == 3)
    {
        return (intval($dateArray[0]) - 2000).$montharray[intval($dateArray[1])].$dayarray[intval($dateArray[2])];
    }
}

?>
