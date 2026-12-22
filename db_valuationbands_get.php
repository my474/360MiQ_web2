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

        //$sqlQuery1 = "SELECT date, netIncome FROM `fundamental_stock_financials_cashflow` where interval_ <> 'yearly' and code = '$data' and date > DATE_SUB(NOW(), INTERVAL '78' MONTH) ORDER by date desc limit 28";
        //$sqlQuery1 = "select DISTINCT (a.date), netIncome from (SELECT date, netIncome FROM fundamental_stock_financials_cashflow WHERE code = '$data' and interval_ <> 'yearly' and netIncome is not null UNION ALL SELECT date, netIncome FROM fundamental_stock_financials_incomestatement WHERE code = '$data' and interval_ <> 'yearly' and netIncome is not null) as a where a.date > DATE_SUB(NOW(), INTERVAL '78' MONTH) GROUP by a.date ORDER BY `a`.`date` DESC limit 56";// use 56 instead of 28, bz NVDA, 2019-10-31, 2019-10-27, 2 rows have very close date, but not in EOD current DB, so keep using 28 in c#";
        $sqlQuery1 = "SELECT date, netIncome FROM fundamental_stock_financials_incomestatement WHERE code = ? and interval_ <> 'yearly' and netIncome is not null and date > DATE_SUB((select IFNULL(max(date), NOW()) from `fundamental_stock_financials_incomestatement` where code = ? and interval_ <> 'yearly'), INTERVAL '78' MONTH) ORDER BY `date` DESC limit 28";// use 56 instead of 28, bz NVDA, 2019-10-31, 2019-10-27, 2 rows have very close date, but not in EOD current DB, so keep using 28 in c#";
        //$sqlQuery1 = "select DISTINCT (a.date), netIncome from (SELECT date, netIncome FROM fundamental_stock_financials_incomestatement WHERE code = '$data' and interval_ <> 'yearly' and netIncome is not null UNION ALL SELECT date, netIncome FROM fundamental_stock_financials_cashflow WHERE code = '$data' and interval_ <> 'yearly' and netIncome is not null) as a where a.date > DATE_SUB(NOW(), INTERVAL '78' MONTH) GROUP by a.date ORDER BY `a`.`date` DESC limit 56";// use 56 instead of 28, bz NVDA, 2019-10-31, 2019-10-27, 2 rows have very close date, but not in EOD current DB, so keep using 28 in c#";

        $stmt = $connection->prepare($sqlQuery1);

        $stmt->bind_param("ss", $data, $data);
        $stmt->execute();
        $result = $stmt->get_result();
        $stmt->close();

        // historic netincome
        //$result = mysqli_query($connection, $sqlQuery1);
        $array1a = array();
        $array1 = array();
        $count = 0;
        //while($itemRow = mysqli_fetch_array($result, MYSQLI_ASSOC))
        while($itemRow = $result->fetch_assoc())
        {
            array_push($array1a, array($itemRow['date'],$itemRow['netIncome']));
        }


        //$sqlQuery = "SELECT * FROM `price_history` where code =  '$data' and tradedate > DATE_SUB(NOW(), INTERVAL '3.1' YEAR_MONTH) ORDER BY `tradedate` ASC;";
        $sqlQuery3 = "SELECT date, reportDate, epsActual, epsEstimate, surprisePercent FROM `fundamental_stock_earnings_history` where code = ? and ((epsActual is not null and date <= NOW()) or (epsActual is null and epsEstimate is not null)) and date > DATE_SUB((select IFNULL(max(date), NOW()) from `fundamental_stock_earnings_history` where code = ?), INTERVAL '61' MONTH) ORDER by date desc"; // epsActual's date cannot > Now
        //$sqlQuery3 = "SELECT date, reportDate, epsActual, epsEstimate, surprisePercent FROM `fundamental_stock_earnings_history` where code = '$data' and (epsActual is not null or epsEstimate is not null) and date > DATE_SUB(NOW(), INTERVAL '5.1' YEAR_MONTH) ORDER by date desc";

        $stmt = $connection->prepare($sqlQuery3);

        $stmt->bind_param("ss", $data, $data);
        $stmt->execute();
        $result = $stmt->get_result();
        $stmt->close();

        $doublemax = 9999999;

        // estimate
         //$result = mysqli_query($connection, $sqlQuery3);
        $array3 = array();
        $date0 = 0;
        $previousReportDate = 0;
        $lastdate = 0;
        //while($itemRow = mysqli_fetch_array($result, MYSQLI_ASSOC))
        while($itemRow = $result->fetch_assoc())
        {
            if ($previousReportDate == $itemRow['reportDate']) // same reportDate row is likely to be an error, no need to check same date as date is the primary key
                array_pop($array3); // remove previous one

            if (!is_null($itemRow['epsActual']))
            {
                if (sizeof($array1a) > 0 && strtotime($itemRow['date']) > strtotime($array1a[0][0])) // if actual earning data > mostRecentQuarter, skip it
                    continue;

                if ($date0 == 0)
                {
                    $date0 = strtotime($itemRow['date']); // don't count estimate
                }

                array_push($array3, array($itemRow['date'],$itemRow['epsActual'],!is_null($itemRow['surprisePercent'])? round($itemRow['surprisePercent'],1): $doublemax));
            }
            else
            {
                array_push($array3, array($itemRow['date'],$itemRow['epsEstimate'],null));
            }

            $previousReportDate = $itemRow['reportDate'];
            $lastdate = strtotime("-1 months", strtotime($itemRow['date']));
        }

        // make sure every TTM has the same number of records
        $foundActual = false;
        for($i = sizeof($array3) - 1; $i >= 0; $i--)
        {
            if (!$foundActual)
            {
                if ($array3[$i][2] == $doublemax)
                    $array3[$i][2] = null;
                else
                    $foundActual = true;
            }
            else
            {
                if ($array3[$i][2] == $doublemax)
                    $array3[$i][2] = 0;
            }
        }

        $countArray = array(); // number of records per year
        for($i = sizeof($array3) - 1; $i >= 1; $i--)
        {
            if (daycount($array3[$i][0], $array3[$i - 1][0]) < 60) // if records between less than 60 days
            {
                array_splice($array3, $i - 1, 1); // remove extra record
            }

           /* $countPerYear = 0;
            for($j = 1; $j < sizeof($array3); $j++)
            {
                if (daycount($array3[$i][0], $array3[$i - $j][0]) > 355) // if records between more than a year
                {
                    if (count($countArray) >= 2) // check for extra record when we have 2 sliding year numbers
                    {
                        $average = array_sum($countArray)/count($countArray);
                        if ($countPerYear <= $average)
                            array_push($countArray, $countPerYear); // store number of records if within avg
                        else // this year has more records than avg, remove extra record
                        {
                            array_splice($array3, $i - $j + 1, 1); // remove extra record
                            array_push($countArray, --$countPerYear);
                        }
                    }
                    else
                        array_push($countArray, $countPerYear);
                    break;
                }
                else
                    $countPerYear++;
            } */
        }


        if (sizeof($array1a) > 0 && $date0 < strtotime($array1a[0][0] .' - 40 days')) // if eps table is older than other fundamental table, use other
        {
            $date0 = strtotime($array1a[0][0]);
            $lastdate = $date0;
        }

        /*for ($i = 0; $i < sizeof($array1a); $i++)
        {
            echo $array1a[$i][0].' '.$array1a[$i][1]."\n";
        }*/


        // make sure every TTM has the same number of records
        $countArray = array(); // number of records per year
        for($i = sizeof($array1a) - 1; $i >= 1; $i--)
        {
            if (daycount($array1a[$i][0], $array1a[$i - 1][0]) < 60) // if records between less than 60 days
            {
                array_splice($array1a, $i - 1, 1); // remove extra record
            }

            /*$countPerYear = 0;
            for($j = 1; $j < sizeof($array1a); $j++)
            {
                if (daycount($array1a[$i][0], $array1a[$i - $j][0]) > 355) // if records between more than a year
                {
                    if (count($countArray) >= 2) // check for extra record when we have 2 sliding year numbers
                    {
                        $average = array_sum($countArray)/count($countArray);
                        if ($countPerYear <= $average)
                            array_push($countArray, $countPerYear); // store number of records if within avg
                        else // this year has more records than avg, remove extra record
                        {
                            array_splice($array1a, $i - $j + 1, 1); // remove extra record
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

        foreach($array1a as $item)
        {
            if ($lastdate < strtotime($item[0]))
                $count++;
            else
                array_push($array1, array($item[0],$item[1])); // array1 is netIncome starts from the end of actual eps table
        }

/*        $sqlQuery2 = "SELECT sharesMln FROM `fundamental_stock_outstandingshares` where quarter <> 'F' and code = ? order by year desc, quarter desc limit ".sizeof($array1a);

        $stmt = $connection->prepare($sqlQuery2);

        $stmt->bind_param("s", $data);
        $stmt->execute();
        $result = $stmt->get_result();
        $stmt->close();*/

        // historic sharesMln
        $array2 = array();
        if ((sizeof($array1a) > 0 && $date0 != strtotime($array1a[0][0])) || $lastdate != $date0)
            foreach($array3 as $item)
            {
                array_push($array2,array($item[0],$item[1],$item[2]));
            }
/*      $i = 0;
        while($itemRow = $result->fetch_assoc())
        {
            if ($i>$count && $i-$count < sizeof($array1))
            {
                $sharesMln = $itemRow['sharesMln'];
                if ($sharesMln > 0)
                    array_push($array2,array($array1[$i-$count][0],round($array1[$i-$count][1]/1000000/$sharesMln,2)));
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

            if ($SharesOutstanding > 0 || sizeof($array3) == 0)
            {
                if (sizeof($array3) == 0 && $SharesOutstanding == 0)
                    $SharesOutstanding = 10000000; // if no earnings history and no $SharesOutstanding, use 10 mil as share number

                for ($i = 0; $i < sizeof($array1); $i++)
                {
                    /*if ($i>=$count && !is_null($array1[$i - $count][1]) && ($i-$count < sizeof($array1) || ($date0 == strtotime($array1a[0][0]) && $date0 == $lastdate)))
                    {
                        array_push($array2,array($array1[$i-$count][0],round($array1[$i-$count][1]/$SharesOutstanding,2)));
                    }*/
                    if (!is_null($array1[$i][1]))
                        array_push($array2,array($array1[$i][0],round($array1[$i][1]/$SharesOutstanding,2)));
                }
            }
        }

        if (sizeof($array3) > 0)
        {
            $array4 = estimate_from_fundamental_stock_earnings_trend($data,$connection, $array3[0][0]); // load estimate from another table, it may have more
            if(!empty($array4) && !empty($array2) && strtotime($array4[0][0]) > strtotime($array2[0][0]))
            {
                array_unshift($array2,$array4[0]);
            }
        }

        if (sizeof($array2) >= 2)
        {
            $period = daycount($array2[sizeof($array2) - 1][0], $array2[sizeof($array2) - 2][0]);

            if ((time() - strtotime($array2[0][0]))/86400 > -30) // not enough records within 30 days, make more as estimate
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

                    if (!is_null($newvalue1))
                        array_unshift($array2,array($newdate1,$newvalue1));
                   // echo date('Y-m-d', strtotime($array2[0][0])).' '.((time() - strtotime($array2[0][0]))/86400)."\n";
                    if ((time() - strtotime($array2[0][0]))/86400 > -30) // still not enough records within 30 days, make more
                    {
                        $newdate2 = date('Y-m-d', strtotime($array2[0][0]. ' + '.($period).' days'));
                        //echo $newdate2."\n";
                        $tmparray = $array2;
                        $aheadPeriod = 2;
                        $arrayTSF = tsf(array_reverse($tmparray),$aheadPeriod);
                        if (is_null($arrayTSF) || sizeof($arrayTSF) == 0) // ema
                        {
                            $newvalue2 = $newvalue1; // = round(ema0(array_reverse($tmparray), $cnt), 2);
                            if (!is_null($newvalue2))
                            {
                                array_unshift($array2,array($newdate2,$newvalue2));

                                if ((time() - strtotime($array2[0][0]))/86400 > -30) // still not enough records, make more
                                {
                                    $newdate3 = date('Y-m-d', strtotime($array2[0][0]. ' + '.($period*2).' days'));
                                    array_unshift($array2,array($newdate3,$newvalue2));
                                }
                            }
                        }
                        else // tsf
                        {
                            if (sizeof($arrayTSF) >= $aheadPeriod)
                            {
                                array_unshift($array2,array($newdate2,$arrayTSF[sizeof($arrayTSF) - $aheadPeriod]));

                                if ((time() - strtotime($array2[0][0]))/86400 > -30) // still not enough records, make more
                                {
                                    $newdate3 = date('Y-m-d', strtotime($array2[0][0]. ' + '.($period*2).' days'));
                                    array_unshift($array2,array($newdate3,$arrayTSF[sizeof($arrayTSF) - 1]));
                                }
                            }
                        }
                    }
                }
            }
        }

        /*for ($i = 0; $i < sizeof($array2); $i++)
        {
            echo $array2[$i][0].' '.$array2[$i][1].' '.$array2[$i][2]."\n";
        }*/
        for($i = sizeof($array2) - 1; $i >= 1; $i--)
        {
            if (daycount($array2[$i][0], $array2[$i - 1][0]) < 60) // if records between less than 60 days
            {
                array_splice($array2, $i, 1); // remove extra record
            }
        }

        // TTM
        //$date0 = strtotime($array2[sizeof($array3)][0]); // don't count estimate
        $eps_avg = 0;
        $eps_sum = 0;
        for($i=0; $i < sizeof($array2) - 1; $i++)
        {
            $date1 = strtotime($array2[$i][0]);
            $k = $i;
            $eps = 0;
            $quarterCount = 0;
            for($j=$i; $j < sizeof($array2); $j++)
            {
                $date2 = strtotime($array2[$j][0]);
                if (abs(round(($date1-$date2) / 86400)) < 330) // 330 days
                {
                    $eps+=$array2[$j][1];
                    $quarterCount++;
                }
                else
                {
                    break;
                }
            }

            /* skipping bad TTM may look bad, such as missing quarters, so that commented the below
            if (strtotime($array2[$i][0]) <= $date0 &&  // don't skip estimate
                ($quarterCount % 2 != 0 || // odd number of quarters, eg. 1, 3
                $quarterCount > 4 ||
                $quarterCount == 0 ||
                ($quarterCount == 2 && abs(round(($date1-$date2) / 86400)) < 105))) // < 3.5 month
                continue;*/

            $daycountFromActual = abs(round(($date0-strtotime($array2[$i][0])) / 86400));
            if ($daycountFromActual < 1827) // 6 years
            {
                if (//($i < sizeof($array2) - 8) ||  // always show up to earliest 4 quarters
                    //(sizeof($array2) < 12) || // always show if less than 12 quarters total
                    ($i < 12) ||
                    ($eps < $eps_avg * 4 && $eps > $eps_avg * 0.25)) // if more than 12 quarters, show eps < 4 times avg eps & eps > avg eps * 0.25, prevent old eps error
                {
                    $eps_sum += $eps;
                    $eps_avg = $eps_sum/($i + 1);

                    if (round($eps,2) <= 0) // if eps <= 0, quit
                        break;

                    //$array2[$i][2] = null; // disable earnings surprise feature in stockinfo.php
                    if (strtotime($array2[$i][0]) <= $date0 && (!isset($array2[$i][2]) || is_null($array2[$i][2])))
                        echo str_replace("-","",$array2[$i][0]).";".(string)round($eps,2)."\n";
                    else if (!isset($array2[$i][2]) || is_null($array2[$i][2]))
                        echo str_replace("-","",$array2[$i][0]).";".(string)round($eps,2).";\n";
                    else
                        echo str_replace("-","",$array2[$i][0]).";".(string)round($eps,2).";".$array2[$i][2]."\n";
                }
            }
        }

        mysqli_close($connection);
    }
    else
    {
        header("Location: /");
    }
function estimate_from_fundamental_stock_earnings_trend($data,$connection, $lastdate)
{
    $sqlQuery = "SELECT date, earningsEstimateAvg FROM `fundamental_stock_earnings_trend` where code = ? and date > '$lastdate' and period not like '%y' and earningsEstimateAvg is not null ORDER BY `fundamental_stock_earnings_trend`.`date` ASC limit 1";

    $stmt = $connection->prepare($sqlQuery);

    $stmt->bind_param("s", $data);
    $stmt->execute();
    $result = $stmt->get_result();
    $stmt->close();

    // estimate
     //$result = mysqli_query($connection, $sqlQuery);
    $array = array();
    //while($itemRow = mysqli_fetch_array($result, MYSQLI_ASSOC))
    while($itemRow = $result->fetch_assoc())
    {
        array_push($array, array($itemRow['date'],$itemRow['earningsEstimateAvg']));
    }

    return $array;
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
