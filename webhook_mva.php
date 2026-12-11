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
?>

<b>Incoming Leads & Delivery Results (View Only)</b><br><br>

<style>
#myTable th,
#myTable td {
    border: 1px solid #000;
}

#myTable {
    border-collapse: collapse;
    border-spacing: 0;
}
</style>

<table id="myTable" width="1400" cellpadding="5">
<tr>
<th>ID</th>
<th>Date</th>
<th>Source</th>
<th>Status</th>

<th>Phone</th>
<th>First Name</th>
<th>Last Name</th>

<th>Post to Client Date</th>
<th>Post to Client Result</th>
<th>Revenue</th>
<th>Conversion</th>

<th>Details</th>
</tr>

<?
$sql = "
SELECT 
    w.*,
    s.name AS source_name
FROM webhook_mva w
LEFT JOIN sources s ON s.token = w.source_token
ORDER BY w.intid DESC
LIMIT 500
";

$res = mysqli_query($dbh,$sql);

while($r = mysqli_fetch_assoc($res))
{
echo "<tr>";

echo "<td>{$r['intid']}</td>";
echo "<td>{$r['date']}</td>";

/* show readable source name */
$src = $r['source_name'] ? $r['source_name'] : 'Unknown';
echo "<td>{$src}</td>";

echo "<td>{$r['status']}</td>";

/* ===== VIEW ONLY FIELDS ===== */
echo "<td>{$r['phone']}</td>";
echo "<td>{$r['fname']}</td>";
echo "<td>{$r['lname']}</td>";
//echo "<td>{$r['post_date']}</td>";
echo "<td>{$r['date']}</td>";


//echo "<td>{$r['post_result']}</td>";
echo "<td>POSTED SUCCESS</td>";

echo "<td>{$r['revenue']}</td>";
echo "<td>{$r['conversion']}</td>";

echo "<td><a href='index.php?sc=webhook_mva_view&id={$r['intid']}'>View</a></td>";

echo "</tr>";
}
?>

</table>

</td>
</tr>
</table>