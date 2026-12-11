<?
if (!isset($_COOKIE['user_key']))
{
    echo "You need to login";
    exit;
}

include 'crm_001_conn.php';

/* ===== FILTERS ===== */
$filter_source     = isset($_GET['source'])     ? trim($_GET['source'])     : '';
$filter_conversion = isset($_GET['conversion']) ? trim($_GET['conversion']) : '';
$filter_client     = isset($_GET['client'])     ? trim($_GET['client'])     : '';
$filter_date_from  = isset($_GET['date_from'])  ? trim($_GET['date_from'])  : '';
$filter_date_to    = isset($_GET['date_to'])    ? trim($_GET['date_to'])    : '';
$filter_date_field = isset($_GET['date_field']) ? trim($_GET['date_field']) : 'date';

/* Whitelist for date-range column */
$date_field_map = [
    'date'            => 'w.date',
    'conversion_date' => 'w.conversion_date',
    'paid_date'       => 'w.paid_date',
];
if (!isset($date_field_map[$filter_date_field])) $filter_date_field = 'date';
$date_col = $date_field_map[$filter_date_field];

/* ===== BUILD QUERY WITH FILTERS ===== */
$where = [];
$params = [];
$types  = '';

if($filter_source != ''){
    $where[] = "s.name = ?";
    $params[] = $filter_source;
    $types .= 's';
}
if($filter_conversion != ''){
    $where[] = "w.conversion = ?";
    $params[] = $filter_conversion;
    $types .= 's';
}
if($filter_client != ''){
    $where[] = "w.client = ?";
    $params[] = $filter_client;
    $types .= 's';
}
if($filter_date_from != ''){
    $where[] = "{$date_col} >= ?";
    $params[] = str_replace('-', '', $filter_date_from);
    $types .= 's';
}
if($filter_date_to != ''){
    $where[] = "{$date_col} <= ?";
    $params[] = str_replace('-', '', $filter_date_to);
    $types .= 's';
}

$where_clause = count($where) ? 'WHERE ' . implode(' AND ', $where) : '';

$sql = "
SELECT
    w.intid,
    w.date,
    IFNULL(s.name, 'Unknown') AS source_name,
    w.status,
    w.phone,
    w.fname,
    w.lname,
    w.client,
    w.revenue,
    w.conversion_date,
    w.paid_date,
    w.settled,
    w.settled_date,
    w.settlement_amount
FROM webhook_ssdi w
LEFT JOIN sources s ON s.token = w.source_token
{$where_clause}
ORDER BY w.intid DESC
";

if(count($params)){
    $stmt = mysqli_prepare($dbh, $sql);
    mysqli_stmt_bind_param($stmt, $types, ...$params);
    mysqli_stmt_execute($stmt);
    $res = mysqli_stmt_get_result($stmt);
} else {
    $res = mysqli_query($dbh, $sql);
}

/* ===== OUTPUT CSV ===== */
header('Content-Type: text/csv; charset=utf-8');
header('Content-Disposition: attachment; filename="webhook_ssdi_export_' . date('Ymd_His') . '.csv"');

$out = fopen('php://output', 'w');

/* Filter summary rows (so the exported file documents what was exported) */
fputcsv($out, ['Export generated', date('Y-m-d H:i:s')]);
fputcsv($out, ['Filter: Source',     $filter_source     !== '' ? $filter_source     : '(all)']);
fputcsv($out, ['Filter: Conversion', $filter_conversion !== '' ? $filter_conversion : '(all)']);
fputcsv($out, ['Filter: Client',     $filter_client     !== '' ? $filter_client     : '(all)']);
fputcsv($out, ['Filter: Date Field', $filter_date_field]);
fputcsv($out, ['Filter: Date From',  $filter_date_from  !== '' ? $filter_date_from  : '(none)']);
fputcsv($out, ['Filter: Date To',    $filter_date_to    !== '' ? $filter_date_to    : '(none)']);
fputcsv($out, []); // blank separator row

/* Column header row — matches the on-screen view */
fputcsv($out, [
    'ID','Date','Source','Status','Phone','First Name','Last Name',
    'Client','Revenue','Conversion Date','Paid Date','Settled','Settled Date','Settlement Amount'
]);

/* Data rows */
while($r = mysqli_fetch_assoc($res)){
    fputcsv($out, [
        $r['intid'],
        $r['date'],
        $r['source_name'],
        $r['status'],
        $r['phone'],
        $r['fname'],
        $r['lname'],
        $r['client'],
        $r['revenue'],
        $r['conversion_date'],
        $r['paid_date'],
        $r['settled'],
        $r['settled_date'],
        $r['settlement_amount'],
    ]);
}

fclose($out);

if(isset($stmt)) mysqli_stmt_close($stmt);
exit;
