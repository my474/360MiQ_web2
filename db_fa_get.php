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

        //$sqlQuery1 = "SELECT round(b.totalCurrentAssets/b.totalCurrentLiabilities,4) as currentratio, EnterpriseValueEbitda, EBITDA, dividendShare, ReturnOnAssetsTTM, ReturnOnEquityTTM, round((totalCurrentLiabilities - accountsPayable - otherCurrentLiab + longTermDebt)/totalStockholderEquity, 4) as debt2equity FROM `fundamental_stock_highlights` a left join fundamental_stock_financials_balancesheet b on a.code = b.code left join fundamental_stock_valuation c on a.code = c.code where b.interval_ = 'quarterly' and b.code = ? order by a.MostRecentQuarter desc, b.date desc limit 1";
        //$sqlQuery1 = "SELECT a.MostRecentQuarter, EnterpriseValueEbitda, EBITDA, dividendShare, ReturnOnAssetsTTM, ReturnOnEquityTTM, Sector, Industry FROM `fundamental_stock_highlights` a left join fundamental_stock_valuation c on a.code = c.code left join `fundamental_stock_general` d on a.code = d.code where a.code = ? order by a.MostRecentQuarter desc limit 1";
        $sqlQuery1 = "SELECT d.MostRecentQuarter, EnterpriseValueEbitda, EBITDA, dividendShare, round(dividendYield*100, 2) as dividendYield, ReturnOnAssetsTTM, ReturnOnEquityTTM, exchange_from_TXT, Sector, Industry FROM `fundamental_stock_general` a left join fundamental_stock_valuation c on a.code = c.code left join `fundamental_stock_highlights` d on a.code = d.code where a.code = ? order by d.MostRecentQuarter desc limit 1";

        $stmt = $connection->prepare($sqlQuery1);

        $stmt->bind_param("s", $data);
        $stmt->execute();
        $result = $stmt->get_result();
        $stmt->close();

        //$result = mysqli_query($connection, $sqlQuery1);

        $exchange_from_TXT = "";
        $industry = "";
        $sector = "";
        //if (mysqli_num_rows($result) > 0)
        {
            //while($itemRow = mysqli_fetch_array($result, MYSQLI_ASSOC))
            while($itemRow = $result->fetch_assoc())
            {
                $exchange_from_TXT = $itemRow['exchange_from_TXT'];
                $industry = $itemRow['Industry'];
                $sector = $itemRow['Sector']; // don't remove 'Services' from this
                $sectortmp = $itemRow['Sector'] == "Services" ? $itemRow['Sector'] : str_replace("Services","", $itemRow['Sector']); // NYSE has 2 stocks in Services, LSE has 5

                //$line = str_replace("-", "", $itemRow['MostRecentQuarter']).'_'. $itemRow['EnterpriseValueEbitda'].'_'. $itemRow['EBITDA'].'_'. $itemRow['dividendShare'].'_'. $itemRow['ReturnOnAssetsTTM'].'_'. $itemRow['ReturnOnEquityTTM'].'_'. $sectortmp .'_'. $industry;
                $line = str_replace("-", "", $itemRow['MostRecentQuarter']).'_'. $itemRow['dividendShare'].'_'. $itemRow['dividendYield'].'_'. $sectortmp .'_'. $industry;
                echo $line. "\n";
            }
        }
        echo "#";

        $sqlQuery1 = "SELECT year,quarter,sharesMln FROM `fundamental_stock_outstandingshares` where code = ? and quarter <> 'F' order by year desc, quarter desc limit 2";

        $stmt = $connection->prepare($sqlQuery1);

        $stmt->bind_param("s", $data);
        $stmt->execute();
        $result = $stmt->get_result();
        $stmt->close();

        //$result = mysqli_query($connection, $sqlQuery1);

        //if (mysqli_num_rows($result) > 0)
        if ($result->num_rows > 0)
        {
            //while($itemRow = mysqli_fetch_array($result, MYSQLI_ASSOC))
            while($itemRow = $result->fetch_assoc())
            {
                $line = $itemRow['year']. $itemRow['quarter'].'_'. $itemRow['sharesMln'];
                echo $line. "\n";
            }
        }
        echo "#";

        $extraQuarterToRemove1 = array();
        $extraQuarterToRemove2 = array();
        $extraQuarterToRemove3 = array();
        $array1 = array();
        $array2 = array();
        $array3 = array();

        //$sqlQuery1 = "SELECT date, totalCurrentAssets, totalCurrentLiabilities, round((IFNULL(totalCurrentLiabilities,0) - IFNULL(accountsPayable,0) - IFNULL(otherCurrentLiab,0) + IFNULL(longTermDebt,0))/totalStockholderEquity, 4) as debt2equity, totalAssets, longTermDebt, retainedEarnings, totalLiab, propertyPlantEquipment, netReceivables FROM `fundamental_stock_financials_balancesheet` where code = ? and date > DATE_SUB(NOW(), INTERVAL '2.1' YEAR_MONTH) and interval_ <> 'yearly' ORDER BY `date` DESC limit 16"; // need 6 only, not 16, 16 is prepare for unwanted extra in db
        $sqlQuery1 = "SELECT date, totalCurrentAssets, totalCurrentLiabilities, totalAssets, longTermDebt, retainedEarnings, totalLiab, propertyPlantEquipment, netReceivables FROM `fundamental_stock_financials_balancesheet` where code = ? and date > DATE_SUB((select IFNULL(max(date), NOW()) from `fundamental_stock_financials_balancesheet` where code = ? and interval_ <> 'yearly'), INTERVAL '1.11' YEAR_MONTH) and interval_ <> 'yearly' ORDER BY `date` DESC limit 16"; // need 6 only, not 16, 16 is prepare for unwanted extra in db

        $stmt = $connection->prepare($sqlQuery1);

        $stmt->bind_param("ss", $data, $data);
        $stmt->execute();
        $result = $stmt->get_result();
        $stmt->close();

        //$result = mysqli_query($connection, $sqlQuery1);

        //if (mysqli_num_rows($result) > 0)
        if ($result->num_rows > 0)
        {
            //while($itemRow = mysqli_fetch_array($result, MYSQLI_ASSOC))
            while($itemRow = $result->fetch_assoc())
            {
                array_push($array1, array($itemRow['date'],  ($itemRow['totalCurrentAssets']/1000000).'_'.($itemRow['totalCurrentLiabilities']/1000000).'_'.($itemRow['totalAssets']/1000000).'_'.($itemRow['longTermDebt']/1000000).'_'.($itemRow['retainedEarnings']/1000000).'_'.($itemRow['totalLiab']/1000000).'_'.($itemRow['propertyPlantEquipment']/1000000).'_'.($itemRow['netReceivables']/1000000).'_'));
                //array_push($array, array($itemRow['date'],  ($itemRow['totalCurrentAssets']/1000000).'_'.($itemRow['totalCurrentLiabilities']/1000000).'_'. $itemRow['debt2equity'].'_'. ($itemRow['totalAssets']/1000000).'_'.($itemRow['longTermDebt']/1000000).'_'.($itemRow['retainedEarnings']/1000000).'_'.($itemRow['totalLiab']/1000000).'_'.($itemRow['propertyPlantEquipment']/1000000).'_'.($itemRow['netReceivables']/1000000).'_'));
                //$line = str_replace("-", "", $itemRow['date']).'_'.($itemRow['totalCurrentAssets']/1000000).'_'.($itemRow['totalCurrentLiabilities']/1000000).'_'. $itemRow['debt2equity'].'_'. ($itemRow['totalAssets']/1000000).'_'.($itemRow['longTermDebt']/1000000).'_'.($itemRow['retainedEarnings']/1000000).'_'.($itemRow['totalLiab']/1000000).'_'.($itemRow['propertyPlantEquipment']/1000000).'_'.($itemRow['netReceivables']/1000000);
                //echo $line. "\n";
            }

            for($i = sizeof($array1) - 1; $i >= 1; $i--)
            {
                if (daycount($array1[$i][0], $array1[$i - 1][0]) < 60) // if records between less than 60 days
                {
                    // remove the line with more null. should be equal number or 0 if 0 is a correct value
                    $nullCount = substr_count($array1[$i][1], "_0_"); // "_0_" is null or zero
                    $nullCount1 = substr_count($array1[$i - 1][1], "_0_");
                    if ($nullCount < $nullCount1 || ($nullCount == 0 && $nullCount1 == 0))
                        array_splice($array1, $i - 1, 1); // remove extra record
                    else
                        array_splice($array1, $i, 1); // remove extra record
                }
            }
            for($i = sizeof($array1) - 1; $i >= 1; $i--)
            {
                // remove copied record for stock with 2 halfs a year, not 4 quarters a year, like HK stock
                $record = explode("_", $array1[$i][1]);
                $record1 = explode("_", $array1[$i - 1][1]);
                if (sizeof($record) == sizeof($record1))
                {
                    $equalCount = 0;
                    $zeroCount = 0;
                    for($x = 0; $x < sizeof($record) - 1; $x++) // no need to count ending _
                    {
                        if ($record[$x] == $record1[$x] && $record[$x] != 0 && $record1[$x] != 0) // null/1000000 is also 0, so checking non 0 checks both 0 & null
                            $equalCount++;

                        if ($record[$x] == 0)
                            $zeroCount++;
                    }
                    if ($equalCount / (sizeof($record) - 1) > 0.7 || $zeroCount / (sizeof($record) - 1) == 1) // 70% fields equal is considered equal, all 0's row is to be removed
                    {
                        array_push($extraQuarterToRemove1, $array1[$i][0]);
                        array_splice($array1, $i, 1); // remove extra record
                    }
                }
            }
        }


        $sqlQuery1 = "SELECT a.date, b.netIncome, totalCashFromOperatingActivities, depreciation FROM `fundamental_stock_financials_cashflow` a left join fundamental_stock_financials_incomestatement b on a.code = b.code and a.date = b.date and a.interval_ = b.interval_ where a.code = ? and a.date > DATE_SUB((select IFNULL(max(date), NOW()) from `fundamental_stock_financials_cashflow` where code = ? and interval_ <> 'yearly'), INTERVAL '1.5' YEAR_MONTH) and a.interval_ <> 'yearly' ORDER BY a.date DESC limit 14"; // need 5 only, not 14, 14 is prepare for unwanted extra in db

        $stmt = $connection->prepare($sqlQuery1);

        $stmt->bind_param("ss", $data, $data);
        $stmt->execute();
        $result = $stmt->get_result();
        $stmt->close();

        //$result = mysqli_query($connection, $sqlQuery1);

        //if (mysqli_num_rows($result) > 0)
        if ($result->num_rows > 0)
        {
            //while($itemRow = mysqli_fetch_array($result, MYSQLI_ASSOC))
            while($itemRow = $result->fetch_assoc())
            {
                array_push($array2, array($itemRow['date'],  ($itemRow['netIncome']/1000000).'_'. ($itemRow['totalCashFromOperatingActivities']/1000000).'_'. ($itemRow['depreciation']/1000000).'_'));
                //$line = str_replace("-", "", $itemRow['date']).'_'. ($itemRow['netIncome']/1000000).'_'. ($itemRow['totalCashFromOperatingActivities']/1000000).'_'. ($itemRow['depreciation']/1000000);
                //echo $line. "\n";
            }

            for($i = sizeof($array2) - 1; $i >= 1; $i--)
            {
                if (daycount($array2[$i][0], $array2[$i - 1][0]) < 60) // if records between less than 60 days
                {
                    // remove the line with more null. should be equal number or 0 if 0 is a correct value
                    $nullCount = substr_count($array2[$i][1], "_0_"); // "_0_" is null or zero
                    $nullCount1 = substr_count($array2[$i - 1][1], "_0_");
                    if ($nullCount < $nullCount1 || ($nullCount == 0 && $nullCount1 == 0))
                        array_splice($array2, $i - 1, 1); // remove extra record
                    else
                        array_splice($array2, $i, 1); // remove extra record
                }
            }
            for($i = sizeof($array2) - 1; $i >= 1; $i--)
            {
                // remove copied record for stock with 2 halfs a year, not 4 quarters a year, like HK stock
                $record = explode("_", $array2[$i][1]);
                $record1 = explode("_", $array2[$i - 1][1]);
                if (sizeof($record) == sizeof($record1))
                {
                    $equalCount = 0;
                    $zeroCount = 0;
                    for($x = 0; $x < sizeof($record) - 1; $x++) // no need to count ending _
                    {
                        if ($record[$x] == $record1[$x] && $record[$x] != 0 && $record1[$x] != 0) // null/1000000 is also 0, so checking non 0 checks both 0 & null
                            $equalCount++;

                        if ($record[$x] == 0)
                            $zeroCount++;
                    }
                    if ($equalCount / (sizeof($record) - 1) > 0.7 || $zeroCount / (sizeof($record) - 1) == 1) // 70% fields equal is considered equal, all 0's row is to be removed
                    {
                        array_push($extraQuarterToRemove2, $array2[$i][0]);
                        array_splice($array2, $i, 1); // remove extra record
                    }
                }
            }
        }


        $sqlQuery1 = "SELECT date, grossProfit, totalRevenue, (IFNULL(incomeBeforeTax,0) + abs(IFNULL(interestExpense,0))) as ebit, sellingGeneralAdministrative, netIncomeFromContinuingOps FROM `fundamental_stock_financials_incomestatement` where code = ? and date > DATE_SUB((select IFNULL(max(date), NOW()) from `fundamental_stock_financials_incomestatement` where code = ? and interval_ <> 'yearly'), INTERVAL '1.5' YEAR_MONTH) and interval_ <> 'yearly' ORDER BY `date` DESC limit 14"; // need 5 only, not 14, 14 is prepare for unwanted extra in db

        $stmt = $connection->prepare($sqlQuery1);

        $stmt->bind_param("ss", $data, $data);
        $stmt->execute();
        $result = $stmt->get_result();
        $stmt->close();

        //$result = mysqli_query($connection, $sqlQuery1);

        //if (mysqli_num_rows($result) > 0)
        if ($result->num_rows > 0)
        {
            //while($itemRow = mysqli_fetch_array($result, MYSQLI_ASSOC))
            while($itemRow = $result->fetch_assoc())
            {
                array_push($array3, array($itemRow['date'],  ($itemRow['grossProfit']/1000000).'_'.($itemRow['totalRevenue']/1000000).'_'.($itemRow['ebit']/1000000).'_'.($itemRow['sellingGeneralAdministrative']/1000000).'_'.($itemRow['netIncomeFromContinuingOps']/1000000).'_'));
                //$line = str_replace("-", "", $itemRow['date']).'_'.($itemRow['grossProfit']/1000000).'_'.($itemRow['totalRevenue']/1000000).'_'.($itemRow['ebit']/1000000).'_'.($itemRow['sellingGeneralAdministrative']/1000000).'_'.($itemRow['netIncomeFromContinuingOps']/1000000);
                //echo $line. "\n";
            }

            for($i = sizeof($array3) - 1; $i >= 1; $i--)
            {
                if (daycount($array3[$i][0], $array3[$i - 1][0]) < 60) // if records between less than 60 days
                {
                    // remove the line with more null. should be equal number or 0 if 0 is a correct value
                    $nullCount = substr_count($array3[$i][1], "_0_"); // "_0_" is null or zero
                    $nullCount1 = substr_count($array3[$i - 1][1], "_0_");
                    if ($nullCount < $nullCount1 || ($nullCount == 0 && $nullCount1 == 0))
                        array_splice($array3, $i - 1, 1); // remove extra record
                    else
                        array_splice($array3, $i, 1); // remove extra record
                }
            }
            for($i = sizeof($array3) - 1; $i >= 1; $i--)
            {
                // remove copied record for stock with 2 halfs a year, not 4 quarters a year, like HK stock
                $record = explode("_", $array3[$i][1]);
                $record1 = explode("_", $array3[$i - 1][1]);
                if (sizeof($record) == sizeof($record1))
                {
                    $equalCount = 0;
                    $zeroCount = 0;
                    for($x = 0; $x < sizeof($record) - 1; $x++) // no need to count ending _
                    {
                        if ($record[$x] == $record1[$x] && $record[$x] != 0 && $record1[$x] != 0) // null/1000000 is also 0, so checking non 0 checks both 0 & null
                            $equalCount++;

                        if ($record[$x] == 0)
                            $zeroCount++;
                    }//echo $zeroCount/ sizeof($record)."\n";
                    if ($equalCount / (sizeof($record) - 1) > 0.7 || $zeroCount / (sizeof($record) - 1) == 1) // 70% fields equal is considered equal, all 0's row is to be removed
                    {
                        array_push($extraQuarterToRemove3, $array3[$i][0]);
                        array_splice($array3, $i, 1); // remove extra record
                    }
                }
            }
        }

        // make sure all 3 have the same dates
        $need = 0;
        for($i = 0; $i < sizeof($array1); $i++) // need 6 only, not 16, 16 is prepare for unwanted extra in db
        {
            if (!in_array($array1[$i][0], $extraQuarterToRemove2) && !in_array($array1[$i][0], $extraQuarterToRemove3))
            {
                if ($need < 6)
                    echo str_replace("-", "", $array1[$i][0]).'_'.substr($array1[$i][1], 0, -1). "\n"; // remove ending _
                else
                    break;

                $need++;
            }
        }
        echo "#";
        $need = 0;
        for($i = 0; $i < sizeof($array2); $i++) // need 5 only, not 14, 14 is prepare for unwanted extra in db
        {
            if (!in_array($array2[$i][0], $extraQuarterToRemove1) && !in_array($array2[$i][0], $extraQuarterToRemove3))
            {
                if ($need < 5)
                    echo str_replace("-", "", $array2[$i][0]).'_'.substr($array2[$i][1], 0, -1). "\n"; // remove ending _
                else
                    break;

                $need++;
            }
        }
        echo "#";
        $need = 0;
        for($i = 0; $i < sizeof($array3); $i++) // need 5 only, not 14, 14 is prepare for unwanted extra in db
        {
            if (!in_array($array3[$i][0], $extraQuarterToRemove1) && !in_array($array3[$i][0], $extraQuarterToRemove2))
            {
                if ($need < 5)
                    echo str_replace("-", "", $array3[$i][0]).'_'.substr($array3[$i][1], 0, -1). "\n"; // remove ending _
                else
                    break;

                $need++;
            }
        }
        echo "#";

        //$sqlQuery1 = "SELECT MostRecentQuarter, SharesOutstanding FROM `fundamental_stock_sharesstats` where code = ? and MostRecentQuarter <> '0001-01-01' order by MostRecentQuarter desc limit 4";
        $sqlQuery1 = "SELECT MostRecentQuarter, SharesOutstanding, shares from fundamental_stock_sharesstats a left join price_current b on a.code = b.code where a.code = ? order by MostRecentQuarter desc limit 2";

        $stmt = $connection->prepare($sqlQuery1);

        $stmt->bind_param("s", $data);
        $stmt->execute();
        $result = $stmt->get_result();
        $stmt->close();

        //$result = mysqli_query($connection, $sqlQuery1);

        //if (mysqli_num_rows($result) > 0)
        if ($result->num_rows > 0)
        {
            $sharecount = 0;
            $line = "";
            //while($itemRow = mysqli_fetch_array($result, MYSQLI_ASSOC))
            while($itemRow = $result->fetch_assoc())
            {
                $share = round($itemRow['SharesOutstanding']/1000000, 1);
                $line = $share;
                if ($share <= 0 && $itemRow['shares'] > 0)
                {
                    $line = $itemRow['shares']/1000000;
                }
                $line = round($line, 1);
                echo $line. "\n";
                $sharecount++;
            }

            // if only 1, duplicates it. Windows version doesn't have this as eodhistorical doesn't have. can add 1 to fscore in mysql select on-the-fly
            if ($sharecount == 1)
            {
                echo $line;
            }
        }
        echo "#";

        $sqlQuery1 = "SELECT totalCashFromOperatingActivities FROM `fundamental_stock_financials_cashflow` where code = ? and interval_ = 'yearly' ORDER BY `date` DESC limit 1";

        $stmt = $connection->prepare($sqlQuery1);

        $stmt->bind_param("s", $data);
        $stmt->execute();
        $result = $stmt->get_result();
        $stmt->close();

        //$result = mysqli_query($connection, $sqlQuery1);

        //if (mysqli_num_rows($result) > 0)
        if ($result->num_rows > 0)
        {
            //while($itemRow = mysqli_fetch_array($result, MYSQLI_ASSOC))
            while($itemRow = $result->fetch_assoc())
            {
                //$line = str_replace("-", "", $itemRow['MostRecentQuarter']).'_'.(round($itemRow['SharesOutstanding']/1000000));
                $line = (round($itemRow['totalCashFromOperatingActivities']/1000000, 1)); // use this as TTM
                echo $line;
            }
        }
        echo "#";

/*        $sqlQuery1 = "SELECT exchange_from_TXT, Industry from fundamental_stock_general where code = ?";
        $result = mysqli_query($connection, $sqlQuery1);

        $exchange="";
        $industry="";
        if (mysqli_num_rows($result) > 0)
        {
            while($itemRow = mysqli_fetch_array($result, MYSQLI_ASSOC))
            {
                $exchange = $itemRow['exchange_from_TXT'];
                $industry = $itemRow['Industry'];
            }
        }
*/
        if ($exchange_from_TXT != "" && $industry != "")
        {
            $sqlQuery1 = "select median from stock_median where exchange = '$exchange_from_TXT' and industry = '$industry' order by data_name";

            $stmt = $connection->prepare($sqlQuery1);

            $stmt->execute();
            $result = $stmt->get_result();
            $stmt->close();

            //$result = mysqli_query($connection, $sqlQuery1);

            //if (mysqli_num_rows($result) > 0)
            if ($result->num_rows > 0)
            {
                $array1 = array();
                $array2 = array();
                //while($itemRow = mysqli_fetch_array($result, MYSQLI_ASSOC))
                while($itemRow = $result->fetch_assoc())
                {
                    array_push($array1, $itemRow['median']);
                }
                if (sizeof($array1) == 4)
                {
                    echo $array1[0]."_".$array1[1]."#".$array1[2]."#".$array1[3];
                }
                else
                {
                    echo "##";
                }
            }
            else
            {
                echo "##";
            }
        }
        else
        {
            echo "##";
        }
         echo "#";

        $exchangecode = "";
        if ($exchange_from_TXT == "") // stock not in fundamental_stock_general
        {
            if (endsWith($data, ".L"))
                $exchangecode = "LSE";
            else if (endsWith($data, ".SZ"))
                $exchangecode = "SZSE";
            else if (endsWith($data, ".HK"))
                $exchangecode = "HKEX";
            else if (endsWith($data, ".AX"))
                $exchangecode = "ASX";
            else if (endsWith($data, ".TO"))
                $exchangecode = "TSX";
            else if (endsWith($data, ".SH"))
                $exchangecode = "SHG";
            else
            {
                $sqlQuery1 = "select exchange from stock_code_name_exchange where code = ?";

                $stmt = $connection->prepare($sqlQuery1);

                $stmt->bind_param("s", $data);
                $stmt->execute();
                $result = $stmt->get_result();
                $stmt->close();

                //$result = mysqli_query($connection, $sqlQuery1);
                //while($itemRow = mysqli_fetch_array($result, MYSQLI_ASSOC))
                while($itemRow = $result->fetch_assoc())
                {
                    $exchangecode = $itemRow['exchange'];
                }
            }
        }

        if ($exchange_from_TXT != "")
        {
            if ($exchange_from_TXT == "SHE")
                $exchangecode = "SZSE";
            else if ($exchange_from_TXT == "HK")
                $exchangecode = "HKEX";
            else if ($exchange_from_TXT == "AU")
                $exchangecode = "ASX";
            else if ($exchange_from_TXT == "TO")
                $exchangecode = "TSX";
            else
                $exchangecode = $exchange_from_TXT;
        }

        if ($exchangecode != "") // not NYSEARCA
        {
            $sqlQuery1 = "select round(d1*100,1) as d1, round(d5*100,1) as d5, round(d20*100,1) as d20 from price_performance_current where exchange = '$exchangecode' and (((sector = '$sector' or sector = '') and (industry = '$industry' or industry = '')) or (sector = '' and industry = '')) order by sector, industry";

            $stmt = $connection->prepare($sqlQuery1);

            $stmt->execute();
            $result = $stmt->get_result();
            $stmt->close();

            //$result = mysqli_query($connection, $sqlQuery1);

            //if (mysqli_num_rows($result) > 0)
            if ($result->num_rows > 0)
            {
                $array1 = array();
                //while($itemRow = mysqli_fetch_array($result, MYSQLI_ASSOC))
                while($itemRow = $result->fetch_assoc())
                {
                    $d1 = $itemRow['d1'];
                    $d5 =  $itemRow['d5'];
                    $d20 =  $itemRow['d20'];

                    $d1 = is_null($d1) ? $d1 : $d1+0;
                    $d5 = is_null($d5) ? $d5 : $d5+0;
                    $d20 = is_null($d20) ? $d20 : $d20+0;
                    array_push($array1, array($d1, $d5, $d20));
                }
                if (sizeof($array1) == 3)
                {
                    echo $array1[0][0]."_".$array1[0][1]."_".$array1[0][2]."#".$array1[1][0]."_".$array1[1][1]."_".$array1[1][2]."#".$array1[2][0]."_".$array1[2][1]."_".$array1[2][2];
                }
                else if (sizeof($array1) == 1)
                {
                    echo $array1[0][0]."_".$array1[0][1]."_".$array1[0][2]."##";
                }
                else
                {
                    echo "##";
                }
            }
            else
            {
                echo "##";
            }
        }
        else
        {
            echo "##";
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
