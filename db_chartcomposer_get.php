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
        // Enable error reporting for debugging (remove in production)
        ini_set('display_errors', 0);
        ini_set('log_errors', 1);
        error_reporting(E_ALL);

        // CORS headers
        header('Access-Control-Allow-Origin: *');
        header('Access-Control-Allow-Methods: POST');
        header('Access-Control-Allow-Headers: Content-Type');
        header('Content-Type: application/json');

        // Clear output buffer
        ob_start();

        try {
            $connection = miq_stock_db();
        } catch (Exception $e) {
            error_log('Failed to include mysql_vars_stock.php: ' . $e->getMessage());
            http_response_code(500);
            echo json_encode(['error' => 'Server configuration error']);
            ob_end_flush();
            exit;
        }

        if (!isset($connection) || !$connection) {
            error_log('Database connection not established');
            http_response_code(500);
            echo json_encode(['error' => 'Database connection failed']);
            ob_end_flush();
            exit;
        }

        // Validate POST parameters
        if (!isset($_POST['code']) /* || !isset($_POST['region']) || !isset($_POST['category'])*/) {
            http_response_code(400);
            echo json_encode(['error' => 'Missing required parameters: code, region, category']);
            ob_end_flush();
            exit;
        }

        //$code = $_POST['code'];
        //$region = $_POST['region'];
        //$category = $_POST['category'];
        $type = $_POST['type'];

        if ($type != "")
            $code=$_POST["code"];
        else
            $code=formatInput(substr($_POST["code"], 0, 15), $connection);

        // Sanitize inputs (basic validation, assuming code is alphanumeric)
        if ($type == "") // stock
        {
            if ($code == "" || $code == "000001.SH" || endsWith($code, ".SS") || $code == "000300.SH" || $code == "CSHK100.HK" || $code == "HSMBI.HK" ||
                preg_match('/[^A-Za-z0-9&.-]/', $code) || substr_count($code, '.') > 1)
            {
            //if (!preg_match('/^[a-zA-Z0-9]+$/', $code)) {
                http_response_code(400);
                echo json_encode(['error' => 'Invalid code format']);
                ob_end_flush();
                exit;
            }

            // Query price_history for data and join with stock_code_name_exchange for name
            $sqlQuery = "
                SELECT ph.code, ph.tradedate, ph.close, scne.name_en, scne.name_tc, scne.exchange
                FROM price_history ph
                LEFT JOIN stock_code_name_exchange scne ON ph.code = scne.code
                WHERE ph.code = ? and ph.tradedate > DATE_SUB(NOW(), INTERVAL '10.1' YEAR_MONTH)
                ORDER BY ph.tradedate ASC";

            try {
                $stmt = $connection->prepare($sqlQuery);
                if (!$stmt) {
                    throw new Exception('Prepare failed: ' . $connection->error);
                }

                $stmt->bind_param('s', $code);
                $stmt->execute();
                $result = $stmt->get_result();

                $data = [];
                $name = $code; // Fallback name
                $exchange = "";
                while ($row = $result->fetch_assoc()) {
                    // Convert date to UTC timestamp (milliseconds)
                    $timestamp = strtotime($row['tradedate'] . ' UTC') * 1000;
                    if ($timestamp === false) {
                        error_log("Invalid date format for code {$code}: " . $row['tradedate']);
                        continue;
                    }
                    $data[] = [$timestamp, floatval($row['close'])];
                    if ($row['name_en'] && !$name !== $code) {
                        $name = $row['name_en']; // Use name_en if available
                    }
                    if ($row['name_tc'] && !$name !== $code) {
                        $name = $row['name_tc'].' ● '. $name; // Use name_tc if available
                    }

                    $exchange = $row['exchange'];
                    if ($exchange == "NASDAQ")
                        $exchange = "Nasdaq";
                    if ($exchange == "NYSEARCA")
                        $exchange = "NYSE Arca";
                }

                $stmt->close();

                if (empty($data)) {
                    http_response_code(404);
                    echo json_encode(['error' => "No price data found for code: {$code}"]);
                    ob_end_flush();
                    exit;
                }

                // Return JSON response
                $response = [
                    'id' => $code,
                    'name' => $name,
                    'exchange' => $exchange == 'SHG' ? 'SHSE' : $exchange,
                    'data' => $data
                ];

                ob_end_clean();
                echo json_encode($response);
            } catch (Exception $e) {
                error_log('SQL error: ' . $e->getMessage());
                http_response_code(500);
                echo json_encode(['error' => 'Database query failed']);
                ob_end_flush();
            } finally {
                mysqli_close($connection);
            }
        }
        else if ($type == "mb" || ($type == "idx" && $code == "HKCCLINDEX"))
        {
            $range = " and tradedate > DATE_SUB(NOW(), INTERVAL '15.1' YEAR_MONTH)";
            if ($code == "HKCCLINDEX")
                $range = "";

            $sqlQuery = "
                SELECT data_name, tradedate, round(count/total_count * 100, 1) as value
                FROM market_breadth
                WHERE data_name = ? $range
                ORDER BY tradedate ASC";

            try {
                $stmt = $connection->prepare($sqlQuery);
                if (!$stmt) {
                    throw new Exception('Prepare failed: ' . $connection->error);
                }

                $stmt->bind_param('s', $code);
                $stmt->execute();
                $result = $stmt->get_result();

                $data = [];
                while ($row = $result->fetch_assoc()) {
                    // Convert date to UTC timestamp (milliseconds)
                    $timestamp = strtotime($row['tradedate'] . ' UTC') * 1000;
                    if ($timestamp === false) {
                        error_log("Invalid date format for code {$code}: " . $row['tradedate']);
                        continue;
                    }
                    $data[] = [$timestamp, floatval($row['value'])];
                }

                $stmt->close();

                if (empty($data)) {
                    http_response_code(404);
                    echo json_encode(['error' => "No price data found for code: {$code}"]);
                    ob_end_flush();
                    exit;
                }

                // Return JSON response
                $response = [
                    'id' => $code,
                    'data' => $data
                ];

                ob_end_clean();
                echo json_encode($response);
            } catch (Exception $e) {
                error_log('SQL error: ' . $e->getMessage());
                http_response_code(500);
                echo json_encode(['error' => 'Database query failed']);
                ob_end_flush();
            } finally {
                mysqli_close($connection);
            }
        }
        else if ($type == "econ" && $code != "GOLDSPOT") // Gold is in price_history_index
        {
            $sqlQuery = "
                SELECT code, tradedate, value
                FROM econ_data
                WHERE code = ?
                ORDER BY tradedate ASC";

            try {
                $stmt = $connection->prepare($sqlQuery);
                if (!$stmt) {
                    throw new Exception('Prepare failed: ' . $connection->error);
                }

                $stmt->bind_param('s', $code);
                $stmt->execute();
                $result = $stmt->get_result();

                $data = [];
                while ($row = $result->fetch_assoc()) {
                    // Convert date to UTC timestamp (milliseconds)
                    $timestamp = strtotime($row['tradedate'] . ' UTC') * 1000;
                    if ($timestamp === false) {
                        error_log("Invalid date format for code {$code}: " . $row['tradedate']);
                        continue;
                    }
                    $data[] = [$timestamp, floatval($row['value'])];
                }

                $stmt->close();

                if (empty($data)) {
                    http_response_code(404);
                    echo json_encode(['error' => "No price data found for code: {$code}"]);
                    ob_end_flush();
                    exit;
                }

                // Return JSON response
                $response = [
                    'id' => $code,
                    'data' => $data
                ];

                ob_end_clean();
                echo json_encode($response);
            } catch (Exception $e) {
                error_log('SQL error: ' . $e->getMessage());
                http_response_code(500);
                echo json_encode(['error' => 'Database query failed']);
                ob_end_flush();
            } finally {
                mysqli_close($connection);
            }
        }
        else if ($type == "hklabor")
        {
            $code = $connection->real_escape_string($code);
            $sqlQuery = "
                SELECT tradedate, $code
                FROM HK_labor_force_statistics
                ORDER BY tradedate ASC";

            try {
                $stmt = $connection->prepare($sqlQuery);
                if (!$stmt) {
                    throw new Exception('Prepare failed: ' . $connection->error);
                }

                //$stmt->bind_param('s', $code);
                $stmt->execute();
                $result = $stmt->get_result();

                $data = [];
                while ($row = $result->fetch_assoc()) {
                    // Convert date to UTC timestamp (milliseconds)
                    $timestamp = strtotime($row['tradedate'] . ' UTC') * 1000;
                    if ($timestamp === false) {
                        error_log("Invalid date format for code {$code}: " . $row['tradedate']);
                        continue;
                    }
                    $data[] = [$timestamp, floatval($row[$code])];
                }

                $stmt->close();

                if (empty($data)) {
                    http_response_code(404);
                    echo json_encode(['error' => "No price data found for code: {$code}"]);
                    ob_end_flush();
                    exit;
                }

                // Return JSON response
                $response = [
                    'id' => $code,
                    'data' => $data
                ];

                ob_end_clean();
                echo json_encode($response);
            } catch (Exception $e) {
                error_log('SQL error: ' . $e->getMessage());
                http_response_code(500);
                echo json_encode(['error' => 'Database query failed']);
                ob_end_flush();
            } finally {
                mysqli_close($connection);
            }
        }
        else if ($type == "hkhousing")
        {
            $code = $connection->real_escape_string($code);
            $sqlQuery = "SELECT a.tradedate, $code FROM `HKHousingRent` a left join HKHousingPrice b on a.tradedate = b.tradedate left join HKHousingSale c on a.tradedate = c.tradedate where a.tradedate > DATE_SUB(NOW(), INTERVAL '50.1' YEAR_MONTH) ORDER BY tradedate ASC;";

            try {
                $stmt = $connection->prepare($sqlQuery);
                if (!$stmt) {
                    throw new Exception('Prepare failed: ' . $connection->error);
                }

                //$stmt->bind_param('s', $code);
                $stmt->execute();
                $result = $stmt->get_result();

                $data = [];
                while ($row = $result->fetch_assoc()) {
                    // Convert date to UTC timestamp (milliseconds)
                    $timestamp = strtotime($row['tradedate'] . ' UTC') * 1000;
                    if ($timestamp === false) {
                        error_log("Invalid date format for code {$code}: " . $row['tradedate']);
                        continue;
                    }
                    if (!is_null($row[$code]))
                        $data[] = [$timestamp, floatval($row[$code])];
                }

                $stmt->close();

                if (empty($data)) {
                    http_response_code(404);
                    echo json_encode(['error' => "No price data found for code: {$code}"]);
                    ob_end_flush();
                    exit;
                }

                // Return JSON response
                $response = [
                    'id' => $code,
                    'data' => $data
                ];

                ob_end_clean();
                echo json_encode($response);
            } catch (Exception $e) {
                error_log('SQL error: ' . $e->getMessage());
                http_response_code(500);
                echo json_encode(['error' => 'Database query failed']);
                ob_end_flush();
            } finally {
                mysqli_close($connection);
            }
        }

        else if ($type == "hkhousing1")
        {
            $code = $connection->real_escape_string($code);
            $sqlQuery = "SELECT STR_TO_DATE(CONCAT(year, '-12-31'), '%Y-%m-%d') AS year_end, $code FROM HKHousing_completions_stock_vacancy_takeup where year > YEAR(NOW()) - 100 ORDER BY year_end ASC;";

            try {
                $stmt = $connection->prepare($sqlQuery);
                if (!$stmt) {
                    throw new Exception('Prepare failed: ' . $connection->error);
                }

                //$stmt->bind_param('s', $code);
                $stmt->execute();
                $result = $stmt->get_result();

                $data = [];
                while ($row = $result->fetch_assoc()) {
                    // Convert date to UTC timestamp (milliseconds)
                    $timestamp = strtotime($row['year_end'] . ' UTC') * 1000;
                    if ($timestamp === false) {
                        error_log("Invalid date format for code {$code}: " . $row['tradedate']);
                        continue;
                    }
                    if (!is_null($row[$code]))
                        $data[] = [$timestamp, floatval($row[$code])];
                }

                $stmt->close();

                if (empty($data)) {
                    http_response_code(404);
                    echo json_encode(['error' => "No price data found for code: {$code}"]);
                    ob_end_flush();
                    exit;
                }

                // Return JSON response
                $response = [
                    'id' => $code,
                    'data' => $data
                ];

                ob_end_clean();
                echo json_encode($response);
            } catch (Exception $e) {
                error_log('SQL error: ' . $e->getMessage());
                http_response_code(500);
                echo json_encode(['error' => 'Database query failed']);
                ob_end_flush();
            } finally {
                mysqli_close($connection);
            }
        }


        else if ($type == "sp500")
        {
            $sqlQuery = "
                SELECT code, tradedate, value
                FROM sp500_ratio
                WHERE code = ?
                ORDER BY tradedate ASC";

            try {
                $stmt = $connection->prepare($sqlQuery);
                if (!$stmt) {
                    throw new Exception('Prepare failed: ' . $connection->error);
                }

                $stmt->bind_param('s', $code);
                $stmt->execute();
                $result = $stmt->get_result();

                $data = [];
                while ($row = $result->fetch_assoc()) {
                    // Convert date to UTC timestamp (milliseconds)
                    $timestamp = strtotime($row['tradedate'] . ' UTC') * 1000;
                    if ($timestamp === false) {
                        error_log("Invalid date format for code {$code}: " . $row['tradedate']);
                        continue;
                    }
                    $data[] = [$timestamp, floatval($row['value'])];
                }

                $stmt->close();

                if (empty($data)) {
                    http_response_code(404);
                    echo json_encode(['error' => "No price data found for code: {$code}"]);
                    ob_end_flush();
                    exit;
                }

                // Return JSON response
                $response = [
                    'id' => $code,
                    'data' => $data
                ];

                ob_end_clean();
                echo json_encode($response);
            } catch (Exception $e) {
                error_log('SQL error: ' . $e->getMessage());
                http_response_code(500);
                echo json_encode(['error' => 'Database query failed']);
                ob_end_flush();
            } finally {
                mysqli_close($connection);
            }
        }
        else if ($type == "idx" || ($type == "econ" && $code == "GOLDSPOT"))
        {
            if ($code == "AORD")
                $codeConverted = "^AORD";
            else if ($code == "XJO")
                $codeConverted = "^AXJO";
            else if ($code == "HSI")
                $codeConverted = "^HSI";
            else if ($code == "HSCE")
                $codeConverted = "^HSCE";
            else if ($code == "FTSE")
                $codeConverted = "^FTSE";
            else if ($code == "NCOMP")
                $codeConverted = "^IXIC";
            else if ($code == "NDX")
                $codeConverted = "^NDX";
            else if ($code == "NSEI")
                $codeConverted = "^NSEI";
            else if ($code == "BSESI")
                $codeConverted = "^BSESN";
            else if ($code == "DJI")
                $codeConverted = "^DJI";
            else if ($code == "DJT")
                $codeConverted = "^DJT";
            else if ($code == "SPX")
                $codeConverted = "^GSPC";
            else if ($code == "VIX")
                $codeConverted = "^VIX";
            else if ($code == "SHCOMP")
                $codeConverted = "000001.SS";
            else if ($code == "SZCOMP")
                $codeConverted = "399001.SZ";
            else if ($code == "SPTSX")
                $codeConverted = "^GSPTSE";
            else if ($code == "N225")
                $codeConverted = "^N225";
            else if ($code == "GOLDSPOT")
                $codeConverted = "GC%3DF";


            $sqlQuery = "
                SELECT code, tradedate, round(close, 2) as close
                FROM price_history_index
                WHERE code = ? and tradedate > DATE_SUB(NOW(), INTERVAL '100' YEAR)
                ORDER BY tradedate ASC";

            try {
                $stmt = $connection->prepare($sqlQuery);
                if (!$stmt) {
                    throw new Exception('Prepare failed: ' . $connection->error);
                }

                $stmt->bind_param('s', $codeConverted);
                $stmt->execute();
                $result = $stmt->get_result();

                $data = [];
                while ($row = $result->fetch_assoc()) {
                    // Convert date to UTC timestamp (milliseconds)
                    $timestamp = strtotime($row['tradedate'] . ' UTC') * 1000;
                    if ($timestamp === false) {
                        error_log("Invalid date format for code {$codeConverted}: " . $row['tradedate']);
                        continue;
                    }
                    $data[] = [$timestamp, floatval($row['close'])];
                }

                $stmt->close();

                if (empty($data)) {
                    http_response_code(404);
                    echo json_encode(['error' => "No price data found for code: {$codeConverted}"]);
                    ob_end_flush();
                    exit;
                }

                // Return JSON response
                $response = [
                    'id' => $code,
                    'data' => $data
                ];

                ob_end_clean();
                echo json_encode($response);
            } catch (Exception $e) {
                error_log('SQL error: ' . $e->getMessage());
                http_response_code(500);
                echo json_encode(['error' => 'Database query failed']);
                ob_end_flush();
            } finally {
                mysqli_close($connection);
            }
        }
    }
    else
        header("Location: /");

function endsWith($haystack, $needle) {
    return substr_compare($haystack, $needle, -strlen($needle)) === 0;
}
?>
