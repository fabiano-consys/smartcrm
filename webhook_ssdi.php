<?
error_reporting(E_ALL);
ini_set("display_errors",1);
?>

<table width="1400" border="0" align="center" cellpadding="15">
<tr>
<td class="arial16grey"><strong>Webhook SSDI Logs</strong></td>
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

/* ===== FILTERS ===== */
$filter_source     = isset($_GET['source'])     ? trim($_GET['source'])     : '';
$filter_conversion = isset($_GET['conversion']) ? trim($_GET['conversion']) : '';
$filter_client     = isset($_GET['client'])     ? trim($_GET['client'])     : '';
$filter_date_from  = isset($_GET['date_from'])  ? trim($_GET['date_from']) : '';
$filter_date_to    = isset($_GET['date_to'])    ? trim($_GET['date_to'])   : '';
$filter_date_field = isset($_GET['date_field']) ? trim($_GET['date_field']): 'date';

/* Whitelist for date-range column */
$date_field_map = [
    'date'            => 'w.date',
    'conversion_date' => 'w.conversion_date',
    'paid_date'       => 'w.paid_date',
    'settled_date'    => 'w.settled_date',
];
if (!isset($date_field_map[$filter_date_field])) $filter_date_field = 'date';
$date_col = $date_field_map[$filter_date_field];
$page              = isset($_GET['page'])        ? max(1,(int)$_GET['page']) : 1;
$per_page          = 50;
$offset            = ($page - 1) * $per_page;

/* Sortable columns whitelist */
$sortable = [
    'intid'           => 'w.intid',
    'date'            => 'w.date',
    'source'          => 's.name',
    'status'          => 'w.status',
    'phone'           => 'w.phone',
    'fname'           => 'w.fname',
    'lname'           => 'w.lname',
    'client'          => 'w.client',
    'revenue'         => 'w.revenue',
    'conversion_date' => 'w.conversion_date',
    'paid_date'       => 'w.paid_date',
    'settled'         => 'w.settled',
    'settled_date'    => 'w.settled_date',
    'settlement_amount' => 'w.settlement_amount',
];
$filter_order = isset($_GET['order']) ? $_GET['order'] : 'intid';
if (!isset($sortable[$filter_order])) $filter_order = 'intid';
$filter_dir = (isset($_GET['dir']) && strtolower($_GET['dir']) === 'asc') ? 'ASC' : 'DESC';
$order_sql  = $sortable[$filter_order] . ' ' . $filter_dir;

/* Populate source dropdown */
$src_sql = "SELECT DISTINCT s.name FROM webhook_ssdi w LEFT JOIN sources s ON s.token = w.source_token WHERE s.name IS NOT NULL ORDER BY s.name";
$src_res = mysqli_query($dbh, $src_sql);

/* Populate conversion dropdown */
$conv_sql = "SELECT DISTINCT conversion FROM webhook_ssdi WHERE conversion IS NOT NULL AND conversion != '' ORDER BY conversion";
$conv_res = mysqli_query($dbh, $conv_sql);

/* Populate client dropdown */
$cli_sql = "SELECT DISTINCT client FROM webhook_ssdi WHERE client IS NOT NULL AND client != '' ORDER BY client";
$cli_res = mysqli_query($dbh, $cli_sql);
?>

<b>Incoming Leads & Delivery Results (View Only)</b><br><br>

<!-- FILTER FORM -->
<form method="GET" action="index.php" style="margin-bottom:15px; padding:10px; background:#f5f5f5; border:1px solid #ccc;">
<input type="hidden" name="sc" value="webhook_ssdi" />

<label><b>Source:</b></label>
<select name="source">
<option value="">-- All Sources --</option>
<?
while($s = mysqli_fetch_assoc($src_res)){
    $sel = ($filter_source == $s['name']) ? 'selected' : '';
    echo "<option value=\"".htmlspecialchars($s['name'])."\" {$sel}>".htmlspecialchars($s['name'])."</option>";
}
?>
</select>

&nbsp;&nbsp;
<label><b>Conversion:</b></label>
<select name="conversion">
<option value="">-- All --</option>
<?
while($c = mysqli_fetch_assoc($conv_res)){
    $sel = ($filter_conversion == $c['conversion']) ? 'selected' : '';
    echo "<option value=\"".htmlspecialchars($c['conversion'])."\" {$sel}>".htmlspecialchars($c['conversion'])."</option>";
}
?>
</select>

&nbsp;&nbsp;
<label><b>Client:</b></label>
<select name="client">
<option value="">-- All Clients --</option>
<?
while($cl = mysqli_fetch_assoc($cli_res)){
    $sel = ($filter_client == $cl['client']) ? 'selected' : '';
    echo "<option value=\"".htmlspecialchars($cl['client'])."\" {$sel}>".htmlspecialchars($cl['client'])."</option>";
}
?>
</select>

&nbsp;&nbsp;
<label><b>Date Field:</b></label>
<select name="date_field">
<option value="date"            <?= $filter_date_field == 'date'            ? 'selected' : '' ?>>Date</option>
<option value="conversion_date" <?= $filter_date_field == 'conversion_date' ? 'selected' : '' ?>>Conversion Date</option>
<option value="paid_date"       <?= $filter_date_field == 'paid_date'       ? 'selected' : '' ?>>Paid Date</option>
<option value="settled_date"    <?= $filter_date_field == 'settled_date'    ? 'selected' : '' ?>>Settled Date</option>
</select>

&nbsp;&nbsp;
<label><b>From:</b></label>
<input type="date" name="date_from" value="<?= htmlspecialchars($filter_date_from) ?>" />

&nbsp;&nbsp;
<label><b>To:</b></label>
<input type="date" name="date_to" value="<?= htmlspecialchars($filter_date_to) ?>" />

&nbsp;&nbsp;
<button type="submit">Filter</button>
&nbsp;
<a href="index.php?sc=webhook_ssdi">Reset</a>

<div style="margin-top:12px;">
<a href="webhook_ssdi_export.php?source=<?= urlencode($filter_source) ?>&conversion=<?= urlencode($filter_conversion) ?>&client=<?= urlencode($filter_client) ?>&date_field=<?= urlencode($filter_date_field) ?>&date_from=<?= urlencode($filter_date_from) ?>&date_to=<?= urlencode($filter_date_to) ?>"><button type="button" class="act-btn act-btn-neutral">Export CSV</button></a>
&nbsp;
<a href="index.php?sc=webhook_ssdi_import"><button type="button" class="act-btn act-btn-blue">Import Conversion</button></a>
&nbsp;
<a href="index.php?sc=webhook_ssdi_nomatch"><button type="button" class="act-btn act-btn-red">No Matches</button></a>
</div>
</form>

<style>
#myTable th,
#myTable td {
    border: 1px solid #000;
}

#myTable {
    border-collapse: collapse;
    border-spacing: 0;
}

.act-btn {
    padding: 7px 16px;
    font-size: 13px;
    border-radius: 18px;
    cursor: pointer;
    transition: background .15s ease, border-color .15s ease;
}
.act-btn-neutral {
    background: #eef1f4;
    color: #333;
    border: 1px solid #c8cfd6;
}
.act-btn-neutral:hover { background: #e1e6ea; }

.act-btn-blue {
    background: #e3ecfa;
    color: #1e4fa8;
    border: 1px solid #b9cdee;
}
.act-btn-blue:hover { background: #d3e0f5; }

.act-btn-red {
    background: #fbe3e0;
    color: #8e2f24;
    border: 1px solid #f1bfb9;
}
.act-btn-red:hover { background: #f7d3cf; }
</style>

<script>
function toggleSettled(el){
    var intid   = el.getAttribute('data-intid');
    var settled = el.checked ? 1 : 0;
    el.disabled = true;

    var xhr = new XMLHttpRequest();
    xhr.open('POST', 'webhook_ssdi_settle.php', true);
    xhr.setRequestHeader('Content-Type', 'application/x-www-form-urlencoded');
    xhr.onreadystatechange = function(){
        if (xhr.readyState === 4){
            el.disabled = false;
            var body = xhr.responseText.trim();
            console.log('settle response:', body);
            if (xhr.status !== 200 || body.indexOf('ok') !== 0){
                el.checked = !el.checked;
                alert('Failed to update: ' + body);
                return;
            }
            /* Response format:
               ok:<settled_date>                              (unsettle)
               ok:<settled_date>:<amount>:<source>:<hit 0|1>  (settle) */
            var parts   = body.split(':');
            var newDate = parts.length > 1 ? parts[1] : '';
            var dcell   = document.getElementById('settled_date_' + intid);
            if (dcell) dcell.textContent = newDate;

            if (parts.length >= 5){
                var amt    = parseFloat(parts[2]) || 0;
                var src    = parts[3];
                var hit    = parts[4];
                var acell  = document.getElementById('settlement_amt_' + intid);
                if (acell){
                    acell.textContent = amt > 0
                        ? '$' + amt.toFixed(2).replace(/\B(?=(\d{3})+(?!\d))/g, ',')
                        : '';
                }
                if (settled === 1 && hit === '0' && amt == 0){
                    console.warn('settlement_amount not filled — source "' + src + '" has no match in sources table (or amount is 0).');
                }
            }
        }
    };
    xhr.send('intid=' + encodeURIComponent(intid) + '&settled=' + settled);
}
</script>

<?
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
    $params[] = str_replace('-', '', $filter_date_from); // YYYYMMDD
    $types .= 's';
}
if($filter_date_to != ''){
    $where[] = "{$date_col} <= ?";
    $params[] = str_replace('-', '', $filter_date_to); // YYYYMMDD
    $types .= 's';
}

$where_clause = count($where) ? 'WHERE ' . implode(' AND ', $where) : '';

/* ===== SUMMARY BY SOURCE ===== */
$summary_sql = "
SELECT
    IFNULL(s.name, 'Unknown') AS source_name,
    COUNT(*) AS total_leads,
    SUM(CASE WHEN w.conversion = '1' THEN 1 ELSE 0 END) AS total_conversions,
    SUM(w.revenue) AS total_revenue,
    SUM(CASE WHEN w.paid_date IS NOT NULL AND w.paid_date != '' THEN w.revenue ELSE 0 END) AS total_paid,
    SUM(CASE WHEN w.settled = 1 THEN w.settlement_amount ELSE 0 END) AS total_settled
FROM webhook_ssdi w
LEFT JOIN sources s ON s.token = w.source_token
{$where_clause}
GROUP BY s.name
ORDER BY total_leads DESC
";

$summary_data = [];
if(count($params)){
    $stmt_sum = mysqli_prepare($dbh, $summary_sql);
    mysqli_stmt_bind_param($stmt_sum, $types, ...$params);
    mysqli_stmt_execute($stmt_sum);
    $sum_res = mysqli_stmt_get_result($stmt_sum);
    while($row = mysqli_fetch_assoc($sum_res)) $summary_data[] = $row;
    mysqli_stmt_close($stmt_sum);
} else {
    $sum_res = mysqli_query($dbh, $summary_sql);
    while($row = mysqli_fetch_assoc($sum_res)) $summary_data[] = $row;
}

/* Count total rows for pagination */
$count_sql = "SELECT COUNT(*) AS total FROM webhook_ssdi w LEFT JOIN sources s ON s.token = w.source_token {$where_clause}";
if(count($params)){
    $stmt = mysqli_prepare($dbh, $count_sql);
    mysqli_stmt_bind_param($stmt, $types, ...$params);
    mysqli_stmt_execute($stmt);
    $count_result = mysqli_stmt_get_result($stmt);
    $total_rows = mysqli_fetch_assoc($count_result)['total'];
    mysqli_stmt_close($stmt);
} else {
    $count_result = mysqli_query($dbh, $count_sql);
    $total_rows = mysqli_fetch_assoc($count_result)['total'];
}

$total_pages = max(1, ceil($total_rows / $per_page));
if($page > $total_pages) $page = $total_pages;

/* Main query */
$sql = "
SELECT
    w.*,
    s.name AS source_name
FROM webhook_ssdi w
LEFT JOIN sources s ON s.token = w.source_token
{$where_clause}
ORDER BY {$order_sql}
LIMIT {$per_page} OFFSET {$offset}
";

if(count($params)){
    $stmt = mysqli_prepare($dbh, $sql);
    mysqli_stmt_bind_param($stmt, $types, ...$params);
    mysqli_stmt_execute($stmt);
    $res = mysqli_stmt_get_result($stmt);
} else {
    $res = mysqli_query($dbh, $sql);
}

/* Build query string for pagination/sort links */
$qs_parts = [];
$qs_parts[] = 'sc=webhook_ssdi';
if($filter_source != '')     $qs_parts[] = 'source=' . urlencode($filter_source);
if($filter_conversion != '') $qs_parts[] = 'conversion=' . urlencode($filter_conversion);
if($filter_client != '')     $qs_parts[] = 'client=' . urlencode($filter_client);
if($filter_date_from != '')  $qs_parts[] = 'date_from=' . urlencode($filter_date_from);
if($filter_date_to != '')    $qs_parts[] = 'date_to=' . urlencode($filter_date_to);
if($filter_date_field != 'date') $qs_parts[] = 'date_field=' . urlencode($filter_date_field);
$qs_base = implode('&', $qs_parts);

/* qs with current sort, for pagination links */
$qs_page = $qs_base . '&order=' . urlencode($filter_order) . '&dir=' . urlencode(strtolower($filter_dir));

/* Sortable column header builder */
function sort_header($label, $key, $filter_order, $filter_dir, $qs_base){
    $next_dir  = ($filter_order === $key && strtoupper($filter_dir) === 'ASC') ? 'desc' : 'asc';
    $indicator = '';
    if ($filter_order === $key){
        $indicator = (strtoupper($filter_dir) === 'ASC') ? ' &#9650;' : ' &#9660;';
    }
    return "<a href='index.php?{$qs_base}&order={$key}&dir={$next_dir}' style='color:#000; text-decoration:none;'>{$label}{$indicator}</a>";
}
?>

<!-- SUMMARY TABLE -->
<table border="1" cellpadding="5" style="border-collapse:collapse; margin-bottom:15px;">
<tr style="background:#333; color:#fff;">
<th>Source</th>
<th>Total Leads</th>
<th>Total Conversions</th>
<th>Conversion Rate</th>
<th>Total Revenue</th>
<th>Total Paid</th>
<th>Total Settled</th>
</tr>
<?
$grand_leads   = 0;
$grand_conv    = 0;
$grand_revenue = 0.0;
$grand_paid    = 0.0;
$grand_settled = 0.0;
foreach($summary_data as $sd){
    $grand_leads   += $sd['total_leads'];
    $grand_conv    += $sd['total_conversions'];
    $grand_revenue += (float)$sd['total_revenue'];
    $grand_paid    += (float)$sd['total_paid'];
    $grand_settled += (float)$sd['total_settled'];
    $rate = $sd['total_leads'] > 0 ? round(($sd['total_conversions'] / $sd['total_leads']) * 100, 2) : 0;
    echo "<tr>";
    echo "<td>".htmlspecialchars($sd['source_name'])."</td>";
    echo "<td>{$sd['total_leads']}</td>";
    echo "<td>{$sd['total_conversions']}</td>";
    echo "<td>{$rate}%</td>";
    echo "<td style='text-align:right;'>$".number_format((float)$sd['total_revenue'], 2)."</td>";
    echo "<td style='text-align:right;'>$".number_format((float)$sd['total_paid'], 2)."</td>";
    echo "<td style='text-align:right;'>$".number_format((float)$sd['total_settled'], 2)."</td>";
    echo "</tr>";
}
$grand_rate = $grand_leads > 0 ? round(($grand_conv / $grand_leads) * 100, 2) : 0;
?>
<tr style="background:#eee; font-weight:bold;">
<td>TOTAL</td>
<td><?= $grand_leads ?></td>
<td><?= $grand_conv ?></td>
<td><?= $grand_rate ?>%</td>
<td style="text-align:right;">$<?= number_format($grand_revenue, 2) ?></td>
<td style="text-align:right;">$<?= number_format($grand_paid, 2) ?></td>
<td style="text-align:right;">$<?= number_format($grand_settled, 2) ?></td>
</tr>
</table>

<p>Showing page <?= $page ?> of <?= $total_pages ?> (<?= $total_rows ?> total records)</p>

<!-- PAGINATION TOP -->
<div style="margin-bottom:10px;">
<?
if($page > 1){
    echo "<a href='index.php?{$qs_page}&page=1'>&laquo; First</a> &nbsp; ";
    echo "<a href='index.php?{$qs_page}&page=".($page-1)."'>&lsaquo; Prev</a> &nbsp; ";
}

$start_p = max(1, $page - 3);
$end_p   = min($total_pages, $page + 3);
for($p = $start_p; $p <= $end_p; $p++){
    if($p == $page){
        echo "<strong>[{$p}]</strong> ";
    } else {
        echo "<a href='index.php?{$qs_page}&page={$p}'>{$p}</a> ";
    }
}

if($page < $total_pages){
    echo "&nbsp; <a href='index.php?{$qs_page}&page=".($page+1)."'>Next &rsaquo;</a>";
    echo "&nbsp; <a href='index.php?{$qs_page}&page={$total_pages}'>Last &raquo;</a>";
}
?>
</div>

<table id="myTable" width="1400" cellpadding="5">
<tr>
<th><?= sort_header('ID',              'intid',           $filter_order, $filter_dir, $qs_base) ?></th>
<th><?= sort_header('Date',            'date',            $filter_order, $filter_dir, $qs_base) ?></th>
<th><?= sort_header('Source',          'source',          $filter_order, $filter_dir, $qs_base) ?></th>
<th><?= sort_header('Status',          'status',          $filter_order, $filter_dir, $qs_base) ?></th>
<th><?= sort_header('Phone',           'phone',           $filter_order, $filter_dir, $qs_base) ?></th>
<th><?= sort_header('First Name',      'fname',           $filter_order, $filter_dir, $qs_base) ?></th>
<th><?= sort_header('Last Name',       'lname',           $filter_order, $filter_dir, $qs_base) ?></th>
<th><?= sort_header('Client',          'client',          $filter_order, $filter_dir, $qs_base) ?></th>
<th><?= sort_header('Revenue',         'revenue',         $filter_order, $filter_dir, $qs_base) ?></th>
<th><?= sort_header('Conversion Date', 'conversion_date', $filter_order, $filter_dir, $qs_base) ?></th>
<th><?= sort_header('Paid Date',       'paid_date',       $filter_order, $filter_dir, $qs_base) ?></th>
<th><?= sort_header('Settled',         'settled',         $filter_order, $filter_dir, $qs_base) ?></th>
<th><?= sort_header('Settled Date',    'settled_date',    $filter_order, $filter_dir, $qs_base) ?></th>
<th><?= sort_header('Settlement Amt',  'settlement_amount', $filter_order, $filter_dir, $qs_base) ?></th>
<th>Details</th>
</tr>

<?
while($r = mysqli_fetch_assoc($res))
{
$row_style = ($r['conversion'] == '1') ? "background-color:#d4edda;" : "";
echo "<tr style='{$row_style}'>";

echo "<td>{$r['intid']}</td>";
echo "<td>{$r['date']}</td>";

$src = $r['source_name'] ? $r['source_name'] : 'Unknown';
echo "<td>{$src}</td>";

echo "<td>{$r['status']}</td>";

echo "<td>{$r['phone']}</td>";
echo "<td>{$r['fname']}</td>";
echo "<td>{$r['lname']}</td>";

echo "<td>".htmlspecialchars((string)$r['client'])."</td>";

$rev = (float)$r['revenue'];
echo "<td style='text-align:right;'>" . ($rev > 0 ? '$' . number_format($rev, 2) : '') . "</td>";

echo "<td>{$r['conversion_date']}</td>";
echo "<td>{$r['paid_date']}</td>";

$chk = ((int)$r['settled'] === 1) ? 'checked' : '';
$src_attr = htmlspecialchars((string)$r['source'], ENT_QUOTES);
echo "<td style='text-align:center;'><input type='checkbox' data-intid='{$r['intid']}' data-source=\"{$src_attr}\" {$chk} onclick='toggleSettled(this)' /></td>";
echo "<td id='settled_date_{$r['intid']}'>".htmlspecialchars((string)$r['settled_date'])."</td>";

$sa = (float)$r['settlement_amount'];
echo "<td id='settlement_amt_{$r['intid']}' style='text-align:right;'>" . ($sa > 0 ? '$' . number_format($sa, 2) : '') . "</td>";

echo "<td><a href='index.php?sc=webhook_ssdi_view&id={$r['intid']}'>View</a></td>";

echo "</tr>";
}

if(isset($stmt)) mysqli_stmt_close($stmt);
?>

</table>

<!-- PAGINATION BOTTOM -->
<div style="margin-top:10px;">
<?
if($page > 1){
    echo "<a href='index.php?{$qs_page}&page=1'>&laquo; First</a> &nbsp; ";
    echo "<a href='index.php?{$qs_page}&page=".($page-1)."'>&lsaquo; Prev</a> &nbsp; ";
}

$start_p = max(1, $page - 3);
$end_p   = min($total_pages, $page + 3);
for($p = $start_p; $p <= $end_p; $p++){
    if($p == $page){
        echo "<strong>[{$p}]</strong> ";
    } else {
        echo "<a href='index.php?{$qs_page}&page={$p}'>{$p}</a> ";
    }
}

if($page < $total_pages){
    echo "&nbsp; <a href='index.php?{$qs_page}&page=".($page+1)."'>Next &rsaquo;</a>";
    echo "&nbsp; <a href='index.php?{$qs_page}&page={$total_pages}'>Last &raquo;</a>";
}
?>
</div>

</td>
</tr>
</table>
