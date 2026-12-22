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

        //$sqlQuery0 = "and a.code <> SUBSTRING(?, 1, LENGTH(?) - 1) and a.code not like CONCAT(SUBSTRING(?, 1, LENGTH(?) - 1), '_') and a.code not like CONCAT(?, '_')";
        //$sqlQuery1 = "SELECT a.code, b.close, b.change_pct, c.name_en, c.name_tc, c.exchange FROM `fundamental_stock_general` a left join price_current b on a.code = b.code left JOIN stock_code_name_exchange c on a.code = c.code where a.code not in ('Z', 'GOOG', 'BRK-A', 'LKOD.L', 'RDSA.L', 'BP-A.L', 'BP-B.L', 'FWONK', 'BATRK', 'DISCB', 'DISCK', 'FOXA', 'LSXMB', 'LSXMK', 'LBRDK', 'VIACP', 'VIAC', 'FITBI', 'FITBP', 'FITBO', 'NTRSO', 'PBR-A', 'LCIDW') $sqlQuery0 and b.close > 0 and c.name_en <> '' and c.name_en is not null and a.code <> ? and a.industry = (select Industry from fundamental_stock_general where code = ?) and a.CountryISO = (select CountryISO from fundamental_stock_general where code = ?) and a.industry <> '' and a.industry <> 'Other' and DATE(b.tradedate) >= (select DATE(tradedate) from price_current where code = ?) GROUP by SUBSTRING(c.name_en, 1, 10 ) ORDER by b.market_cap DESC LIMIT 5";
        $sqlQuery1 = "SELECT date, totalRevenue, costOfRevenue, grossProfit, totalOperatingExpenses, totalOtherIncomeExpenseNet, operatingIncome, sellingGeneralAdministrative, sellingAndMarketingExpenses, researchDevelopment, interestIncome, netIncome, incomeTaxExpense, taxProvision, minorityInterest FROM aamiqcom_stockdata.fundamental_stock_financials_incomestatement where code = ? and interval_ = 'quarterly' and totalRevenue is not null and netIncome is not null and grossProfit is not null and operatingIncome is not null and date > DATE_SUB((SELECT MAX(date) FROM aamiqcom_stockdata.fundamental_stock_financials_incomestatement where code = ? and interval_ = 'quarterly' and totalRevenue is not null and netIncome is not null and grossProfit is not null and operatingIncome is not null), INTERVAL '13' MONTH) order by date DESC LIMIT 6";

        $stmt = $connection->prepare($sqlQuery1);

        //$stmt->bind_param("sssssssss", $data, $data, $data, $data, $data, $data, $data, $data, $data);
        $stmt->bind_param("ss", $data, $data);
        $stmt->execute();
        $result = $stmt->get_result();
        //$num_rows = $result->num_rows;
        $stmt->close();

        $rowcount = 0;
        $echocount = 0;
        while($itemRow = $result->fetch_assoc())
        {
            $rowcount++;
            $date = $itemRow['date'];

            if ($rowcount == 1)
                $latest_date = $date;
            else
            {
                $daydiff = date_diff(date_create($date), date_create($latest_date))->format("%a");
                if ($daydiff < 320 || $daydiff > 410)
                    continue;
            }

            /*if ($num_rows == 5 && ($rowcount == 2 || $rowcount == 3 || $rowcount == 4))
                continue;
            else if ($num_rows == 4 && ($rowcount == 2 || $rowcount == 3))
                continue;
            else if ($num_rows == 3 && $rowcount == 2)
                continue;*/

            $div = 1000000000;

            $totalRevenue = $itemRow['totalRevenue'] / $div;
            $costOfRevenue = $itemRow['costOfRevenue'] / $div;
            $grossProfit = $itemRow['grossProfit'] / $div;
            $totalOperatingExpenses = $itemRow['totalOperatingExpenses'] / $div;
            $totalOtherIncomeExpenseNet = $itemRow['totalOtherIncomeExpenseNet'] / $div;
            $operatingIncome = $itemRow['operatingIncome'] / $div;
            $sellingGeneralAdministrative = $itemRow['sellingGeneralAdministrative'] / $div;
            $sellingAndMarketingExpenses = $itemRow['sellingAndMarketingExpenses'] / $div;
            $researchDevelopment = $itemRow['researchDevelopment'] / $div;
            //$incomeBeforeTax = $itemRow['incomeBeforeTax'] / $div;
            //$otherOperatingExpenses = $itemRow['otherOperatingExpenses'] / $div;
            $interestIncome = $itemRow['interestIncome'] / $div;
            $netIncome = $itemRow['netIncome'] / $div;
            $incomeTaxExpense = $itemRow['incomeTaxExpense'] / $div;
            $taxProvision = $itemRow['taxProvision'] / $div;
            $minorityInterest = $itemRow['minorityInterest'] / $div;

            if (is_null($itemRow['taxProvision']))
                $taxProvision = $incomeTaxExpense;

            $line = $date.'_'.$totalRevenue.'_'. $costOfRevenue.'_'. $grossProfit.'_'. $totalOperatingExpenses.'_'. $totalOtherIncomeExpenseNet.'_'. $operatingIncome.'_'. $sellingGeneralAdministrative.'_'. $sellingAndMarketingExpenses.'_'. $researchDevelopment.'_'. $interestIncome.'_'. $netIncome.'_'. $taxProvision.'_'. $minorityInterest;
            echo $line. "\n";

            $echocount++;

            if ($echocount == 2)
                break;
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
