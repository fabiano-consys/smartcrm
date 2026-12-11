<?
/* AJAX endpoint: toggle webhook_ssdi.settled */

if (!isset($_COOKIE['user_key'])){
    http_response_code(403);
    echo 'auth';
    exit;
}

include 'crm_001_conn.php';

$intid   = isset($_POST['intid'])   ? (int)$_POST['intid']   : 0;
$settled = isset($_POST['settled']) ? (int)$_POST['settled'] : 0;
if ($settled !== 0 && $settled !== 1) $settled = 0;

if ($intid <= 0){
    http_response_code(400);
    echo 'bad_intid';
    exit;
}

$settled_date = $settled === 1 ? date('Ymd') : '';

if ($settled === 1){
    /* Load current row to know its source_token and existing settlement_amount */
    $row_stmt = mysqli_prepare($dbh, "SELECT source_token, settlement_amount FROM webhook_ssdi WHERE intid = ? LIMIT 1");
    mysqli_stmt_bind_param($row_stmt, 'i', $intid);
    mysqli_stmt_execute($row_stmt);
    $row_res = mysqli_stmt_get_result($row_stmt);
    $current = mysqli_fetch_assoc($row_res);
    mysqli_stmt_close($row_stmt);

    if (!$current){
        http_response_code(404);
        echo 'err:row_not_found';
        exit;
    }

    $current_amount = (float)$current['settlement_amount'];
    $source_token   = (string)$current['source_token'];
    $new_amount     = $current_amount;
    $lookup_amount  = null;

    /* Look up sources.settlement_amount by token (the canonical join). */
    if ($current_amount == 0 && $source_token !== ''){
        $src_stmt = mysqli_prepare($dbh,
            "SELECT settlement_amount FROM sources WHERE token = ? LIMIT 1");
        mysqli_stmt_bind_param($src_stmt, 's', $source_token);
        mysqli_stmt_execute($src_stmt);
        $src_res = mysqli_stmt_get_result($src_stmt);
        $src_row = mysqli_fetch_assoc($src_res);
        mysqli_stmt_close($src_stmt);

        if ($src_row){
            $lookup_amount = (float)$src_row['settlement_amount'];
            $new_amount    = $lookup_amount;
        }
    }

    $upd = mysqli_prepare($dbh,
        "UPDATE webhook_ssdi SET settled = ?, settled_date = ?, settlement_amount = ? WHERE intid = ?");
    mysqli_stmt_bind_param($upd, 'issi', $settled, $settled_date, $new_amount, $intid);
    $exec_ok = mysqli_stmt_execute($upd);
    $upd_err = $exec_ok ? '' : mysqli_error($dbh);
    mysqli_stmt_close($upd);

    if (!$exec_ok){
        http_response_code(500);
        echo 'err:' . $upd_err;
        exit;
    }

    /* Response: ok:<settled_date>:<amount>:<source_token>:<lookup_hit 0|1> */
    $hit = ($lookup_amount !== null) ? 1 : 0;
    echo 'ok:' . $settled_date . ':' . number_format($new_amount, 2, '.', '') . ':' . $source_token . ':' . $hit;
    exit;
}

/* Unsettle: clear settled flag, settled_date AND settlement_amount */
$upd = mysqli_prepare($dbh, "UPDATE webhook_ssdi SET settled = ?, settled_date = ?, settlement_amount = 0 WHERE intid = ?");
mysqli_stmt_bind_param($upd, 'isi', $settled, $settled_date, $intid);
$exec_ok = mysqli_stmt_execute($upd);
$err     = $exec_ok ? '' : mysqli_error($dbh);
mysqli_stmt_close($upd);

if (!$exec_ok){
    http_response_code(500);
    echo 'err:' . $err;
    exit;
}
/* Use the 5-part format so the UI also clears the Settlement Amt cell */
echo 'ok:' . $settled_date . ':0.00::0';
