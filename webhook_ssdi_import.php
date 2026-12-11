<?
error_reporting(E_ALL);
ini_set("display_errors",1);
?>

<table width="1000" border="0" align="center" cellpadding="15">
<tr>
<td class="arial16grey"><strong>Import Conversions</strong></td>
</tr>

<tr>
<td>

<?
if (!isset($_COOKIE['user_key']))
{
    echo "You need to login";
    exit;
}

include 'crm_001_conn.php';

$allowed_clients = ['LISA', 'INFINITY'];

/* ===== HELPERS ===== */
function conv_clean_phone($raw){
    $p = preg_replace('/[^0-9]/', '', (string)$raw);
    if ($p === '') return null;
    if (strlen($p) === 11 && $p[0] === '1') $p = substr($p, 1);
    return strlen($p) === 10 ? $p : null;
}

function conv_parse_date($raw){
    $v = trim((string)$raw);
    if ($v === '') return null;

    /* Try a wide range of formats, most specific (4-digit year) first.
       We validate with getLastErrors() so trailing/garbage input is rejected,
       and with a year sanity band so mis-parses (e.g. 2-digit year read as
       year 0020) don't slip through. */
    $formats = [
        'Y-m-d','Y/m/d','Ymd',
        'n/j/Y','m/d/Y','n-j-Y','m-d-Y','n.j.Y','m.d.Y',
        'n/j/y','m/d/y','n-j-y','m-d-y','n.j.y','m.d.y',
    ];

    foreach ($formats as $f){
        $dt = DateTime::createFromFormat('!' . $f, $v);
        if (!($dt instanceof DateTime)) continue;

        $errs = DateTime::getLastErrors();
        if ($errs !== false && (($errs['error_count'] ?? 0) > 0 || ($errs['warning_count'] ?? 0) > 0)) continue;

        $y = (int)$dt->format('Y');
        if ($y < 2000 || $y > 2100) continue;

        return $dt->format('Ymd');
    }

    /* Last resort: strtotime — only accept if resulting year is sensible */
    $ts = strtotime($v);
    if ($ts !== false){
        $y = (int)date('Y', $ts);
        if ($y >= 2000 && $y <= 2100){
            return date('Ymd', $ts);
        }
    }
    return null;
}

function conv_parse_amount($raw){
    $v = trim((string)$raw);
    if ($v === '') return null;
    $clean = preg_replace('/[^0-9.\-]/', '', $v);
    if ($clean === '' || !is_numeric($clean)) return null;
    return number_format((float)$clean, 2, '.', '');
}

/* ===== HANDLE POST ===== */
$messages = [];
$errors   = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST')
{
    $client = isset($_POST['client']) ? trim((string)$_POST['client']) : '';

    if (!in_array($client, $allowed_clients, true)){
        $errors[] = 'Please select a valid Client (LISA or INFINITY).';
    }

    if (!isset($_FILES['csv_file']) || (int)$_FILES['csv_file']['error'] !== UPLOAD_ERR_OK){
        $errors[] = 'Please choose a CSV file to upload.';
    }

    if (empty($errors))
    {
        $tmp_path = $_FILES['csv_file']['tmp_name'];
        $orig     = $_FILES['csv_file']['name'];
        $ext      = strtolower(pathinfo($orig, PATHINFO_EXTENSION));

        if ($ext !== 'csv'){
            $errors[] = 'File must have a .csv extension.';
        } else {

            $stats = [
                'rows_read'       => 0,
                'inserted'        => 0,
                'updated'         => 0,
                'paid_propagated' => 0,
                'bad_phone'       => 0,
                'bad_date'        => 0,
            ];

            $fh = fopen($tmp_path, 'r');
            if ($fh === false){
                $errors[] = 'Could not open uploaded file.';
            } else {

                /* skip header row (fixed structure, labels ignored) */
                $header = fgetcsv($fh);

                /* Prepared statements */
                $check_sql = "SELECT conv_id FROM conversions
                              WHERE phone = ? AND client = ? AND conversion_date = ?
                              LIMIT 1";
                $check_stmt = mysqli_prepare($dbh, $check_sql);

                $insert_sql = "INSERT INTO conversions
                               (phone, conversion_date, payout, paid_date, client)
                               VALUES (?, ?, ?, ?, ?)";
                $insert_stmt = mysqli_prepare($dbh, $insert_sql);

                $update_sql = "UPDATE conversions
                               SET payout = ?, paid_date = ?
                               WHERE phone = ? AND client = ? AND conversion_date = ?";
                $update_stmt = mysqli_prepare($dbh, $update_sql);

                /* Propagate paid_date to any other rows for the same phone+client
                   whose paid_date is still different (covers the case where the
                   paid-date CSV row has a slightly different conversion_date). */
                $paid_prop_sql = "UPDATE conversions
                                  SET paid_date = ?
                                  WHERE phone = ? AND client = ? AND paid_date != ?";
                $paid_prop_stmt = mysqli_prepare($dbh, $paid_prop_sql);

                while (($row = fgetcsv($fh)) !== false)
                {
                    if (count($row) === 1 && trim((string)$row[0]) === '') continue;

                    $stats['rows_read']++;

                    $phone_raw = isset($row[0]) ? $row[0] : '';
                    $cdate_raw = isset($row[1]) ? $row[1] : '';
                    $pay_raw   = isset($row[2]) ? $row[2] : '';
                    $pdate_raw = isset($row[3]) ? $row[3] : '';

                    $phone = conv_clean_phone($phone_raw);
                    if ($phone === null){
                        $stats['bad_phone']++;
                        continue;
                    }

                    $cdate = conv_parse_date($cdate_raw);
                    if ($cdate === null){
                        $stats['bad_date']++;
                        continue;
                    }

                    $payout   = conv_parse_amount($pay_raw);
                    if ($payout === null) $payout = '0.00';
                    $paid_dt  = conv_parse_date($pdate_raw);
                    if ($paid_dt === null) $paid_dt = '';

                    /* check exist */
                    mysqli_stmt_bind_param($check_stmt, 'sss', $phone, $client, $cdate);
                    mysqli_stmt_execute($check_stmt);
                    $check_res = mysqli_stmt_get_result($check_stmt);
                    $existing  = mysqli_fetch_assoc($check_res);

                    if ($existing){
                        mysqli_stmt_bind_param($update_stmt, 'sssss', $payout, $paid_dt, $phone, $client, $cdate);
                        mysqli_stmt_execute($update_stmt);
                        $stats['updated']++;
                    } else {
                        mysqli_stmt_bind_param($insert_stmt, 'sssss', $phone, $cdate, $payout, $paid_dt, $client);
                        mysqli_stmt_execute($insert_stmt);
                        $stats['inserted']++;
                    }

                    /* If CSV brings a paid_date, make sure every row for this
                       phone+client carries it — not just the exact trio match. */
                    if ($paid_dt !== ''){
                        mysqli_stmt_bind_param($paid_prop_stmt, 'ssss', $paid_dt, $phone, $client, $paid_dt);
                        mysqli_stmt_execute($paid_prop_stmt);
                        $stats['paid_propagated'] += mysqli_stmt_affected_rows($paid_prop_stmt);
                    }
                }

                fclose($fh);
                mysqli_stmt_close($check_stmt);
                mysqli_stmt_close($insert_stmt);
                mysqli_stmt_close($update_stmt);
                mysqli_stmt_close($paid_prop_stmt);

                /* ===== MATCH STEP =====
                   Link conversions to webhook_ssdi by phone. Push payout/client/
                   dates into webhook_ssdi and flag matched conversions. */
                $match_sql = "
                    UPDATE webhook_ssdi A
                    INNER JOIN conversions B ON A.phone = B.phone
                    SET
                        A.revenue         = B.payout,
                        A.client          = B.client,
                        A.conversion      = 1,
                        A.conversion_date = B.conversion_date,
                        A.paid_date       = B.paid_date,
                        B.match_found     = 1
                ";
                $match_ok = mysqli_query($dbh, $match_sql);
                if ($match_ok){
                    $affected = mysqli_affected_rows($dbh);
                    $messages[] = "Match step: affected rows = <b>{$affected}</b>.";
                } else {
                    $errors[] = "Match step failed: " . htmlspecialchars(mysqli_error($dbh));
                }

                $messages[] = "Client <b>".htmlspecialchars($client)."</b> / file <b>".htmlspecialchars($orig)."</b>: "
                    . "rows read {$stats['rows_read']}, inserted {$stats['inserted']}, updated {$stats['updated']}, "
                    . "paid-date propagated {$stats['paid_propagated']}, "
                    . "bad phone skipped {$stats['bad_phone']}, bad date skipped {$stats['bad_date']}.";
            }
        }
    }
}
?>

<style>
.imp_wrap { max-width:800px; background:#fff; border:1px solid #ccc; padding:20px; }
.imp_row  { margin-bottom:14px; }
.imp_row label { display:inline-block; font-weight:bold; min-width:90px; }
.imp_row select, .imp_row input[type=file], .imp_row button {
    font-size:14px; padding:6px;
}
.imp_msg { background:#eef8ee; border:1px solid #b8dcb8; padding:10px; margin-bottom:10px; }
.imp_err { background:#fdeeee; border:1px solid #e2b5b5; padding:10px; margin-bottom:10px; }
.imp_note{ font-size:13px; color:#555; margin-top:14px; line-height:1.5; }
</style>

<div class="imp_wrap">

<? foreach ($messages as $m): ?>
    <div class="imp_msg"><?= $m ?></div>
<? endforeach; ?>

<? foreach ($errors as $e): ?>
    <div class="imp_err"><?= htmlspecialchars($e) ?></div>
<? endforeach; ?>

<form method="post" enctype="multipart/form-data">

    <div class="imp_row">
        <label>Client:</label>
        <select name="client" required>
            <option value="">-- Select --</option>
            <? foreach ($allowed_clients as $c):
                $sel = (isset($_POST['client']) && $_POST['client'] === $c) ? 'selected' : '';
            ?>
                <option value="<?= $c ?>" <?= $sel ?>><?= $c ?></option>
            <? endforeach; ?>
        </select>
    </div>

    <div class="imp_row">
        <label>CSV File:</label>
        <input type="file" name="csv_file" accept=".csv" required />
    </div>

    <div class="imp_row">
        <button type="submit">Upload and Import</button>
        &nbsp;&nbsp;
        <a href="index.php?sc=webhook_ssdi">&laquo; Back to Logs</a>
    </div>

    <div class="imp_note">
        <b>Expected CSV columns (header row is ignored):</b><br>
        1 - Phone &nbsp;|&nbsp; 2 - Converted Date &nbsp;|&nbsp; 3 - Payout &nbsp;|&nbsp; 4 - Paid Date<br>
        <br>
        Upsert key: <b>phone + client + conversion_date</b>.
        If the trio exists, <b>payout</b> and <b>paid_date</b> are updated; otherwise a new row is inserted.
    </div>

</form>

</div>

</td>
</tr>
</table>
