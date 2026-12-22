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

    date_default_timezone_set('Asia/Hong_Kong'); // set to HK or bangkok will be correct number of daycount, maybe due to daylightsaving or not

    $browser = isset($_SERVER['HTTP_USER_AGENT']) ? $_SERVER['HTTP_USER_AGENT'] : '';
    $referer = isset($_SERVER['HTTP_REFERER']) ? $_SERVER['HTTP_REFERER'] : '';
    if (strpos($referer, 'https://360miq.com') === 0 ||
        strpos($referer, 'https://www.360miq.com') === 0 ||
        strpos($referer, 'https://aamiq.com') === 0 ||
        strpos($referer, 'https://www.aamiq.com') === 0 ||
        ((strpos($browser, 'PaleMoon') !== false || strpos($browser, 'Firefox') !== false) && $referer == '')) // Palemoon, WaterFox, SeaMonkey has no referer
    {
        $connection = miq_stock_db();
        require_once dirname(getenv('STOCK_DB_INCLUDE') ?: '/home2/aamiqcom/php_script/mysql_vars_stock.php') . '/TA.php';

        $data=formatInput(substr($_GET["data"], 0, 15), $connection);
        if ($data == "" || preg_match('/[^A-Za-z0-9&.-]/', $data) || substr_count($data, '.') > 1)
            return;

        $sqlQuery1 = "SELECT date, IFNULL(totalStockholderEquity, 0)-IFNULL(preferredStockTotalEquity, 0) as equity FROM `fundamental_stock_financials_balancesheet` WHERE code = ? and (totalStockholderEquity is not null or preferredStockTotalEquity is not null) and interval_ <> 'yearly' and date > DATE_SUB((select IFNULL(max(date), NOW()) from `fundamental_stock_financials_balancesheet` where code = ? and interval_ <> 'yearly'), INTERVAL '78' MONTH) order by date desc limit 28";

        $stmt = $connection->prepare($sqlQuery1);

        $stmt->bind_param("ss", $data, $data);
        $stmt->execute();
        $result = $stmt->get_result();
        $stmt->close();

        // historic netincome
        //$result = mysqli_query($connection, $sqlQuery1);
        $array1 = array();
        //while($itemRow = mysqli_fetch_array($result, MYSQLI_ASSOC))
        while($itemRow = $result->fetch_assoc())
        {
            array_push($array1, array($itemRow['date'],$itemRow['equity']));
        }
        // make sure every TTM has the same number of records
        $countArray = array(); // number of records per year
        for($i = sizeof($array1) - 1; $i >= 1; $i--)
        {
            if (daycount($array1[$i][0], $array1[$i - 1][0]) < 60) // if records between less than 60 days
            {
                if ($array1[$i][1] == 0) // equity = 0
                    array_splice($array1, $i, 1); // remove extra record
                else
                    array_splice($array1, $i - 1, 1); // remove extra record
            }

            /*$countPerYear = 0;
            for($j = 1; $j < sizeof($array1); $j++)
            {
                if (daycount($array1[$i][0], $array1[$i - $j][0]) > 355) // if records between more than a year
                {
                    if (count($countArray) >= 2) // check for extra record when we have 2 sliding year numbers
                    {
                        $average = array_sum($countArray)/count($countArray);
                        if ($countPerYear <= $average)
                            array_push($countArray, $countPerYear); // store number of records if within avg
                        else // this year has more records than avg, remove extra record
                        {
                            array_splice($array1, $i - $j + 1, 1); // remove extra record
                            array_push($countArray, --$countPerYear);
                        }
                    }
                    else
                        array_push($countArray, $countPerYear);
                    break;
                }
                else
                    $countPerYear++;
            }*/
        }
       // foreach($array1 as $item)
         //   echo $item[0].";".$item[1]."<br>";

/*        $sqlQuery2 = "SELECT sharesMln FROM `fundamental_stock_outstandingshares` where quarter <> 'F' and code = ? order by year desc , quarter desc limit ".sizeof($array1);

        $stmt = $connection->prepare($sqlQuery2);

        $stmt->bind_param("s", $data);
        $stmt->execute();
        $result = $stmt->get_result();
        $stmt->close();*/

        // historic sharesMln
        $array2 = array();

        //if (!is_null ($bookvalue))
        //    array_push($array2,array($MostRecentQuarter,$bookvalue));

/*        $i = 0;
        while($itemRow = $result->fetch_assoc())
        {
            if ($i < sizeof($array1))
            {
                $sharesMln = $itemRow['sharesMln'];
                if ($sharesMln > 0)
                    array_push($array2,array($array1[$i][0],round($array1[$i][1]/1000000/$sharesMln,2)));
            }
            $i++;
        }

        if ($i == 0)*/
        {
            $sqlQuery2 = "SELECT SharesOutstanding FROM `fundamental_stock_sharesstats` where code = ? order by MostRecentQuarter desc limit 1";

            $stmt = $connection->prepare($sqlQuery2);

            $stmt->bind_param("s", $data);
            $stmt->execute();
            $result = $stmt->get_result();
            $stmt->close();

            //$result = mysqli_query($connection, $sqlQuery2);
            //while($itemRow = mysqli_fetch_array($result, MYSQLI_ASSOC))
            $SharesOutstanding = 0;
            while($itemRow = $result->fetch_assoc())
            {
                $SharesOutstanding = $itemRow['SharesOutstanding'];
            }

            if ($SharesOutstanding == 0)
            {
                $SharesOutstanding = 10000000; // if no $SharesOutstanding, use 10 mil as share number
            }

            for ($i = 0; $i < sizeof($array1); $i++)
            {
                if (!is_null($array1[$i][1]) && $array1[$i][1] != 0)
                {
                    array_push($array2,array($array1[$i][0],round($array1[$i][1]/$SharesOutstanding,2)));
                }
            }
        }

        $period = 0;
        for($i=1; $i < sizeof($array2); $i++) // check duplicating record
        {
            $period = daycount($array2[$i][0], $array2[$i-1][0]);
            if ($period < 15) // 15 days
                array_splice($array2, $i, 1); // remove extra record, eg the one from fundamental_stock_financials_balancesheet calculation, and keep the one from fundamental_stock_highlights
        }

        if (sizeof($array2) >= 2)
        {
            $period = daycount($array2[1][0], $array2[0][0]); // use 1st 2 items is good enough

            if ((time() - strtotime($array2[0][0]))/86400 > -30) // not enough records, make more as estimate
            {
                $newdate1 = date('Y-m-d', strtotime($array2[0][0]. ' + '.$period.' days'));
                $cnt = 4;
                if (sizeof($array2) >= $cnt)
                {
                    //$newvalue1 = round((floatval($array2[0][1]) + floatval($array2[1][1]) + floatval($array2[2][1]) + floatval($array2[3][1]))/$cnt, 2);
                    $tmparray0 = $array2;
                    $arrayTSF0 = tsf(array_reverse($tmparray0),1);
                    if (is_null($arrayTSF0) || sizeof($arrayTSF0) == 0)
                        $newvalue1 = round(ema0(array_reverse($array2), $cnt), 2);
                    else
                        $newvalue1 = $arrayTSF0[sizeof($arrayTSF0) - 1];

                    if ((time() - strtotime($array2[0][0]. ' + '.$period.' days'))/86400 > -30) // still not enough records, make more
                    {
                        $newdate2 = date('Y-m-d', strtotime($array2[0][0]. ' + '.($period*2).' days'));
                        //$newvalue2 = round(($newvalue1 + floatval($array2[0][1]) + floatval($array2[1][1]) + floatval($array2[2][1]))/$cnt, 2);
                        $tmparray = $array2;
                        if (!is_null($newvalue1))
                            array_unshift($tmparray,array($newdate1, $newvalue1)); // add ema to array2
                        $aheadPeriod = 2;
                        $arrayTSF = tsf(array_reverse($tmparray),$aheadPeriod);
                        if (is_null($arrayTSF) || sizeof($arrayTSF) == 0) // ema
                        {
                            $newvalue2 = $newvalue1; // = round(ema0(array_reverse($tmparray), $cnt), 2);
                            if (!is_null($newvalue2))
                            {
                                if ((time() - strtotime($array2[0][0]. ' + '.(2*$period).' days'))/86400 > -30) // still not enough records, make more
                                {
                                    $newdate3 = date('Y-m-d', strtotime($array2[0][0]. ' + '.($period*4).' days'));
                                    echo str_replace("-","",$newdate3).';'. $newvalue2.";\n";
                                }

                                echo str_replace("-","",$newdate2).';'. $newvalue2.";\n";
                            }
                        }
                        else // tsf
                        {
                            if (sizeof($arrayTSF) >= $aheadPeriod)
                            {
                                if ((time() - strtotime($array2[0][0]. ' + '.(2*$period).' days'))/86400 > -30) // still not enough records, make more
                                {
                                    $newdate3 = date('Y-m-d', strtotime($array2[0][0]. ' + '.($period*4).' days'));
                                    echo str_replace("-","",$newdate3).';'. $arrayTSF[sizeof($arrayTSF) - 1].";\n";
                                }

                                echo str_replace("-","",$newdate2).';'. $arrayTSF[sizeof($arrayTSF) - $aheadPeriod].";\n";
                            }
                        }
                    }

                    if (!is_null($newvalue1) && !empty($newvalue1))
                        echo str_replace("-","",$newdate1).';'. $newvalue1.";\n";
                }
            }
        }


        // TTM
        $date0 = strtotime(isset($array2[0][0]) ? $array2[0][0] : ''); // don't count estimate
        for($i=0; $i < sizeof($array2) - 4; $i++)
        {
            $date1 = strtotime($array2[$i][0]);

            if (abs(round(($date0-strtotime($array2[$i][0])) / 86400)) < 1827) // 6 years
            {
                //echo str_replace("-","",$array2[$i][0]).";".(string)$eps."\n";
                echo str_replace("-","",$array2[$i][0]).";".$array2[$i][1]."\n";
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

function daycount($dateStart, $dateEnd)
{
    $startTimeStamp = strtotime($dateStart);
    $endTimeStamp = strtotime($dateEnd);

    $timeDiff = abs($endTimeStamp - $startTimeStamp);

    $numberDays = $timeDiff/86400;  // 86400 seconds in one day

    // and you might want to convert to integer
    return intval($numberDays);
}

?>
