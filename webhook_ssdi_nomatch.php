<?
error_reporting(E_ALL);
ini_set("display_errors",1);
?>

<table width="1000" border="0" align="center" cellpadding="15">
<tr>
<td class="arial16grey"><strong>Conversions — No Matches</strong></td>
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

$sql = "SELECT conv_id, phone, conversion_date, payout, paid_date, client
        FROM conversions
        WHERE match_found = 0
        ORDER BY conversion_date DESC, conv_id DESC";
$res = mysqli_query($dbh, $sql);

$count_res = mysqli_query($dbh, "SELECT COUNT(*) AS c FROM conversions WHERE match_found = 0");
$count_row = mysqli_fetch_assoc($count_res);
$total = (int)$count_row['c'];
?>

<p>Conversions imported from CSV that did not match any phone in <b>webhook_ssdi</b>. Total: <b><?= $total ?></b></p>

<p><a href="index.php?sc=webhook_ssdi">&laquo; Back to Logs</a></p>

<style>
#nmTable th, #nmTable td { border:1px solid #000; padding:5px; }
#nmTable { border-collapse:collapse; }
</style>

<table id="nmTable" width="1000">
<tr style="background:#333; color:#fff;">
<th>Conv ID</th>
<th>Phone</th>
<th>Client</th>
<th>Conversion Date</th>
<th>Payout</th>
<th>Paid Date</th>
</tr>

<?
while ($r = mysqli_fetch_assoc($res)){
    $payout = (float)$r['payout'];
    echo "<tr>";
    echo "<td>".htmlspecialchars($r['conv_id'])."</td>";
    echo "<td>".htmlspecialchars($r['phone'])."</td>";
    echo "<td>".htmlspecialchars($r['client'])."</td>";
    echo "<td>".htmlspecialchars($r['conversion_date'])."</td>";
    echo "<td style='text-align:right;'>" . ($payout > 0 ? '$' . number_format($payout, 2) : '') . "</td>";
    echo "<td>".htmlspecialchars($r['paid_date'])."</td>";
    echo "</tr>";
}
?>

</table>

</td>
</tr>
</table>
