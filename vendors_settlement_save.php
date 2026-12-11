<?
/* AJAX endpoint: update sources.settlement_amount only */

if (!isset($_COOKIE['user_key'])){
    http_response_code(403);
    echo 'auth';
    exit;
}

include 'crm_001_conn.php';

$sourceid = isset($_POST['sourceid']) ? (int)$_POST['sourceid'] : 0;
$amount   = isset($_POST['settlement_amount']) ? (float)$_POST['settlement_amount'] : -1;

if ($sourceid <= 0){
    http_response_code(400);
    echo 'bad_sourceid';
    exit;
}
if ($amount < 0){
    http_response_code(400);
    echo 'bad_amount';
    exit;
}

$amount_str = number_format($amount, 2, '.', '');

$stmt = mysqli_prepare($dbh, "UPDATE sources SET settlement_amount = ? WHERE sourceid = ?");
mysqli_stmt_bind_param($stmt, 'si', $amount_str, $sourceid);

if (mysqli_stmt_execute($stmt)){
    echo 'ok:' . $amount_str;
} else {
    http_response_code(500);
    echo 'err:' . mysqli_error($dbh);
}

mysqli_stmt_close($stmt);
