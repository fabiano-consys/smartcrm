<?php
declare(strict_types=1);

/*
|--------------------------------------------------------------------------
| CONFIG
|--------------------------------------------------------------------------
*/
$dbHost = 'localhost';
$dbName = 'your_database';
$dbUser = 'your_user';
$dbPass = 'your_password';
include 'crm_001_conn.php';
$allowedOrigins = ['YTD', '88A YTD'];

/*
|--------------------------------------------------------------------------
| DB CONNECTION
|--------------------------------------------------------------------------
*/
$dsn = "mysql:host={$dbHost};dbname={$dbName};charset=utf8mb4";

$options = [
    PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
];

$pdo = new PDO($dsn, $dbUser, $dbPass, $options);

/*
|--------------------------------------------------------------------------
| HELPERS
|--------------------------------------------------------------------------
*/
function h(string $value): string
{
    return htmlspecialchars($value, ENT_QUOTES, 'UTF-8');
}

function cleanPhone10(?string $phone): ?string
{
    $phone = (string)$phone;
    $phone = preg_replace("/[^0-9]/", "", $phone);

    if ($phone === null || $phone === '') {
        return null;
    }

    if (substr($phone, 0, 1) === '1') {
        $phone = substr($phone, 1, 10);
    }

    return strlen($phone) === 10 ? $phone : null;
}

function parseDateOrNull(?string $value): ?string
{
    $value = trim((string)$value);

    if ($value === '') {
        return null;
    }

    $formats = [
        'n/j/Y', 'm/d/Y',
        'n/j/y', 'm/d/y',
        'Y-m-d',
        'm-d-Y', 'n-j-Y',
        'm-d-y', 'n-j-y',
    ];

    foreach ($formats as $format) {
        $dt = DateTime::createFromFormat($format, $value);
        if ($dt instanceof DateTime) {
            return $dt->format('Y-m-d');
        }
    }

    $ts = strtotime($value);
    if ($ts !== false) {
        return date('Y-m-d', $ts);
    }

    return null;
}

function parseAmountOrNull(?string $value): ?string
{
    $value = trim((string)$value);

    if ($value === '') {
        return null;
    }

    $clean = preg_replace('/[^0-9.\-]/', '', $value);

    if ($clean === null || $clean === '' || !is_numeric($clean)) {
        return null;
    }

    return number_format((float)$clean, 2, '.', '');
}

function parseAgeOrNull(?string $value): ?int
{
    $value = trim((string)$value);

    if ($value === '') {
        return null;
    }

    $clean = preg_replace('/[^0-9\-]/', '', $value);

    if ($clean === null || $clean === '' || !is_numeric($clean)) {
        return null;
    }

    return (int)$clean;
}

function getHeaderMap(array $headerRow): array
{
    $map = [];

    foreach ($headerRow as $i => $col) {
        $col = trim((string)$col);
        if ($col !== '' && !array_key_exists($col, $map)) {
            $map[$col] = $i;
        }
    }

    return $map;
}

function csvValue(array $row, array $headerMap, string $column): string
{
    if (!isset($headerMap[$column])) {
        return '';
    }

    $idx = $headerMap[$column];
    return isset($row[$idx]) ? trim((string)$row[$idx]) : '';
}

function detectImportType(string $filename): ?string
{
    $name = strtolower($filename);

    if (strpos($name, 'billables') !== false) {
        return 'billables';
    }

    if (strpos($name, 'ytd') !== false) {
        return 'ytd';
    }

    return null;
}

/*
|--------------------------------------------------------------------------
| YTD IMPORT
|--------------------------------------------------------------------------
*/
function processYtdCsv(PDO $pdo, string $origin, string $filepath): array
{
    $insertSql = "
        INSERT INTO ytd_imports (
            origin,
            phone10,
            ytd_date,
            ytd_status,
            ytd_notes
        ) VALUES (
            :origin,
            :phone10,
            :ytd_date,
            :ytd_status,
            :ytd_notes
        )
        ON DUPLICATE KEY UPDATE
            updated_at = updated_at
    ";

    $insertStmt = $pdo->prepare($insertSql);

    $stats = [
        'rows_read'          => 0,
        'inserted'           => 0,
        'duplicate_skipped'  => 0,
        'bad_phone_skipped'  => 0,
    ];

    if (($handle = fopen($filepath, 'r')) === false) {
        throw new RuntimeException("Could not open YTD file.");
    }

    $header = fgetcsv($handle);
    if ($header === false) {
        fclose($handle);
        throw new RuntimeException("YTD CSV appears empty.");
    }

    $headerMap = getHeaderMap($header);

    while (($row = fgetcsv($handle)) !== false) {
        $stats['rows_read']++;

        $dateRaw   = csvValue($row, $headerMap, 'Date');
        $phoneRaw  = csvValue($row, $headerMap, 'Phone');
        $statusRaw = csvValue($row, $headerMap, 'Status');
        $notesRaw  = csvValue($row, $headerMap, 'Notes');

        $phone10 = cleanPhone10($phoneRaw);

        if ($phone10 === null) {
            $stats['bad_phone_skipped']++;
            continue;
        }

        $ytdDate = parseDateOrNull($dateRaw);

        $insertStmt->execute([
            ':origin'     => $origin,
            ':phone10'    => $phone10,
            ':ytd_date'   => $ytdDate,
            ':ytd_status' => $statusRaw !== '' ? $statusRaw : null,
            ':ytd_notes'  => $notesRaw !== '' ? $notesRaw : null,
        ]);

        if ($insertStmt->rowCount() > 0) {
            $stats['inserted']++;
        } else {
            $stats['duplicate_skipped']++;
        }
    }

    fclose($handle);

    return $stats;
}

/*
|--------------------------------------------------------------------------
| BILLABLES IMPORT
|--------------------------------------------------------------------------
| If origin+phone10 exists => UPDATE
| If origin+phone10 does not exist => INSERT
| For inserted billables-only rows, ytd_date = converted_date
|--------------------------------------------------------------------------
*/
function processBillablesCsv(PDO $pdo, string $origin, string $filepath): array
{
    $checkSql = "
        SELECT id
        FROM ytd_imports
        WHERE origin = :origin
          AND phone10 = :phone10
        LIMIT 1
    ";

    $updateSql = "
        UPDATE ytd_imports
        SET
            converted_date = :converted_date,
            amnt = :amnt,
            date_paid = :date_paid,
            full_name = :full_name,
            state_province = :state_province,
            age = :age
        WHERE origin = :origin
          AND phone10 = :phone10
    ";

$insertSql = "
        INSERT INTO ytd_imports (
            origin,
            phone10,
            ytd_date,
            ytd_status,
            converted_date,
            amnt,
            date_paid,
            full_name,
            state_province,
            age
        ) VALUES (
            :origin,
            :phone10,
            :ytd_date,
            'Found only on Billable',
            :converted_date,
            :amnt,
            :date_paid,
            :full_name,
            :state_province,
            :age
        )
";

    $checkStmt  = $pdo->prepare($checkSql);
    $updateStmt = $pdo->prepare($updateSql);
    $insertStmt = $pdo->prepare($insertSql);

    $stats = [
        'rows_read'         => 0,
        'updated_existing'  => 0,
        'inserted_new'      => 0,
        'bad_phone_skipped' => 0,
    ];

    if (($handle = fopen($filepath, 'r')) === false) {
        throw new RuntimeException("Could not open BILLABLES file.");
    }

    $header = fgetcsv($handle);
    if ($header === false) {
        fclose($handle);
        throw new RuntimeException("BILLABLES CSV appears empty.");
    }

    $headerMap = getHeaderMap($header);

    while (($row = fgetcsv($handle)) !== false) {
        $stats['rows_read']++;

        $convertedPhoneRaw = csvValue($row, $headerMap, 'Converted Account: Phone');
        $convertedDateRaw  = csvValue($row, $headerMap, 'Converted Date');
        $amntRaw           = csvValue($row, $headerMap, 'AMNT');
        $datePaidRaw       = csvValue($row, $headerMap, 'DATE PAID');
        $fullNameRaw       = csvValue($row, $headerMap, 'Full Name');
        $stateRaw          = csvValue($row, $headerMap, 'State/Province');
        $ageRaw            = csvValue($row, $headerMap, 'Age');

        $phone10 = cleanPhone10($convertedPhoneRaw);

        if ($phone10 === null) {
            $stats['bad_phone_skipped']++;
            continue;
        }

        $convertedDate = parseDateOrNull($convertedDateRaw);
        $amnt          = parseAmountOrNull($amntRaw);
        $datePaid      = parseDateOrNull($datePaidRaw);
        $age           = parseAgeOrNull($ageRaw);


if ($convertedDate !== null && ($amnt === null || (float)$amnt == 0.0)) {
    $amnt = '250.00';
}



        $params = [
            ':origin'         => $origin,
            ':phone10'        => $phone10,
            ':ytd_date'       => $convertedDate,
            ':converted_date' => $convertedDate,
            ':amnt'           => $amnt,
            ':date_paid'      => $datePaid,
            ':full_name'      => $fullNameRaw !== '' ? $fullNameRaw : null,
            ':state_province' => $stateRaw !== '' ? $stateRaw : null,
            ':age'            => $age,
        ];

        $checkStmt->execute([
            ':origin'  => $origin,
            ':phone10' => $phone10,
        ]);

        $existingId = $checkStmt->fetchColumn();

        if ($existingId) {
            $updateStmt->execute([
                ':converted_date' => $params[':converted_date'],
                ':amnt'           => $params[':amnt'],
                ':date_paid'      => $params[':date_paid'],
                ':full_name'      => $params[':full_name'],
                ':state_province' => $params[':state_province'],
                ':age'            => $params[':age'],
                ':origin'         => $params[':origin'],
                ':phone10'        => $params[':phone10'],
            ]);

            $stats['updated_existing']++;
        } else {
            $insertStmt->execute($params);
            $stats['inserted_new']++;
        }
    }

    fclose($handle);

    return $stats;
}

/*
|--------------------------------------------------------------------------
| HANDLE POST
|--------------------------------------------------------------------------
*/
$messages = [];
$errors   = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $origin = isset($_POST['origin']) ? trim((string)$_POST['origin']) : '';

    if (!in_array($origin, $allowedOrigins, true)) {
        $errors[] = 'Invalid origin selected.';
    }

    if (!isset($_FILES['csv_files'])) {
        $errors[] = 'No files were uploaded.';
    }

    if (empty($errors)) {
        $names    = $_FILES['csv_files']['name'] ?? [];
        $tmpNames = $_FILES['csv_files']['tmp_name'] ?? [];
        $errs     = $_FILES['csv_files']['error'] ?? [];

        if (!is_array($names) || count($names) === 0) {
            $errors[] = 'No files were uploaded.';
        } else {
            for ($i = 0; $i < count($names); $i++) {
                $originalName = (string)$names[$i];
                $tmpPath      = (string)$tmpNames[$i];
                $uploadErr    = (int)$errs[$i];

                if ($uploadErr !== UPLOAD_ERR_OK) {
                    $errors[] = "Upload failed for file: " . h($originalName);
                    continue;
                }

                if (!is_uploaded_file($tmpPath)) {
                    $errors[] = "Invalid uploaded file: " . h($originalName);
                    continue;
                }

                $ext = strtolower(pathinfo($originalName, PATHINFO_EXTENSION));
                if ($ext !== 'csv') {
                    $errors[] = "File is not CSV: " . h($originalName);
                    continue;
                }

                $type = detectImportType($originalName);
                if ($type === null) {
                    $errors[] = "Could not identify file type from filename: " . h($originalName) . ". Filename must contain 'ytd' or 'billables'.";
                    continue;
                }

                try {
                    if ($type === 'ytd') {
                        $stats = processYtdCsv($pdo, $origin, $tmpPath);

                        $messages[] =
                            "YTD file <strong>" . h($originalName) . "</strong> / origin <strong>" . h($origin) . "</strong>: " .
                            "rows read {$stats['rows_read']}, inserted {$stats['inserted']}, duplicate skipped {$stats['duplicate_skipped']}, bad phone skipped {$stats['bad_phone_skipped']}.";
                    } else {
                        $stats = processBillablesCsv($pdo, $origin, $tmpPath);

                        $messages[] =
                            "BILLABLES file <strong>" . h($originalName) . "</strong> / origin <strong>" . h($origin) . "</strong>: " .
                            "rows read {$stats['rows_read']}, updated existing {$stats['updated_existing']}, inserted new {$stats['inserted_new']}, bad phone skipped {$stats['bad_phone_skipped']}.";
                    }
                } catch (Throwable $e) {
                    $errors[] = "Error processing " . h($originalName) . ": " . h($e->getMessage());
                }
            }
        }
    }
}
?>

    <style>

        .wrap {
            max-width: 900px;
            background: #fff;
            border: 1px solid #ddd;
            padding: 24px;
        }
        h1 {
            margin-top: 0;
        }
        .row {
            margin-bottom: 16px;
        }
        label {
            display: inline-block;
            font-weight: bold;
            margin-bottom: 6px;
        }
        select, input[type=file], button {
            font-size: 14px;
            padding: 8px;
        }
        .msg {
            background: #eef8ee;
            border: 1px solid #b8dcb8;
            padding: 10px;
            margin-bottom: 10px;
        }
        .err {
            background: #fdeeee;
            border: 1px solid #e2b5b5;
            padding: 10px;
            margin-bottom: 10px;
        }
        .note {
            font-size: 13px;
            color: #555;
            line-height: 1.5;
            margin-top: 12px;
        }
    </style>

<div class="wrap">
    <h1>Import YTD / Billables CSV</h1>

    <?php foreach ($messages as $msg): ?>
        <div class="msg"><?php echo $msg; ?></div>
    <?php endforeach; ?>

    <?php foreach ($errors as $err): ?>
        <div class="err"><?php echo $err; ?></div>
    <?php endforeach; ?>

    <form method="post" enctype="multipart/form-data">
        <div class="row">
            <label for="origin">Origin</label><br>
            <select name="origin" id="origin" required>
                <option value="">-- Select origin --</option>
                <option value="YTD" <?php echo (isset($_POST['origin']) && $_POST['origin'] === 'YTD') ? 'selected' : ''; ?>>YTD</option>
                <option value="88A YTD" <?php echo (isset($_POST['origin']) && $_POST['origin'] === '88A YTD') ? 'selected' : ''; ?>>88A YTD</option>
            </select>
        </div>

        <div class="row">
            <label for="csv_files">CSV Files</label><br>
            <input type="file" name="csv_files[]" id="csv_files" accept=".csv" multiple required>
        </div>

        <div class="row">
            <button type="submit">Upload and Process</button>
        </div>

        <div class="note">
            Rules:<br>
            - filename containing <strong>ytd</strong> = YTD insert<br>
            - filename containing <strong>billables</strong> = BILLABLES upsert<br>
            - phone match = clean YTD phone to 10 digits against clean BILLABLES phone to 10 digits<br>
            - duplicate key = <strong>origin + phone10</strong><br>
            - if billable pair not found, insert new row using <strong>converted_date</strong> as <strong>ytd_date</strong>
        </div>
    </form>
</div>
