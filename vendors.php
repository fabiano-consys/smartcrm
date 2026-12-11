<?
error_reporting(E_ALL);
ini_set("display_errors",1);
?>

<script>
function validate_form()
{
    if (document.getElementById('type').value==""){ alert('Type required'); return false; }
    if (document.getElementById('name').value==""){ alert('Name required'); return false; }
    return true;
}

function editSettlement(sourceid, currentVal){
    var input = prompt('Settlement amount for this vendor:', currentVal);
    if (input === null) return; // cancelled
    input = input.replace(/[^0-9.]/g, '');
    if (input === '' || isNaN(parseFloat(input))){
        alert('Invalid amount.');
        return;
    }
    var amount = parseFloat(input);

    var xhr = new XMLHttpRequest();
    xhr.open('POST', 'vendors_settlement_save.php', true);
    xhr.setRequestHeader('Content-Type', 'application/x-www-form-urlencoded');
    xhr.onreadystatechange = function(){
        if (xhr.readyState === 4){
            var body = xhr.responseText.trim();
            if (xhr.status !== 200 || body.indexOf('ok') !== 0){
                alert('Failed to save: ' + body);
                return;
            }
            var cell = document.getElementById('sa_val_' + sourceid);
            if (cell) cell.textContent = '$' + amount.toFixed(2).replace(/\B(?=(\d{3})+(?!\d))/g, ',');
            var btn  = document.getElementById('sa_btn_' + sourceid);
            if (btn)  btn.setAttribute('data-val', amount.toFixed(2));
        }
    };
    xhr.send('sourceid=' + encodeURIComponent(sourceid) + '&settlement_amount=' + encodeURIComponent(amount));
}
</script>

<table width="1200" border="0" align="center" cellpadding="15">
<tr>
<td class="arial16grey"><strong>Traffic Vendors</strong></td>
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

$edit_id = isset($_GET['sourceid']) ? $_GET['sourceid'] : 0;
$is_new  = isset($_GET['new']) ? 1 : 0;

$date="";
$type="";
$name="";
$token="";

if ($edit_id)
{
    $sql = "SELECT * FROM sources WHERE sourceid='$edit_id'";
    $res = mysqli_query($dbh,$sql);
    $row = mysqli_fetch_assoc($res);

    $date  = $row['date'];
    $type  = $row['type'];
    $name  = $row['name'];
    $token = $row['token'];
}

if ($edit_id || $is_new)
{
?>

<form method="post" action="vendors_ajax.php" onsubmit="return validate_form();">
<input type="hidden" name="sourceid" value="<?=$edit_id?>">

<table border="0" cellpadding="5">

<tr>

<tr>
<td>Type</td>
<td><select name="type" id="type">
<option value=''>Select</option>
<option value='SSDI'>SSDI</option>
<option value='MVA'>MVA</option>
</select>

</td>
</tr>

<tr>
<td>Name</td>
<td><input type="text" name="name" id="name" value="<?=$name?>"></td>
</tr>

<tr>
<td>Token</td>
<td><?=$edit_id ? $token : '<i>Generated automatically on save</i>'?></td>
</tr>

<tr>
<td colspan="2">
<button type="submit" name="action" value="save">Save Vendor</button>
<a href='index.php?sc=vendors'>Cancel</a>
</td>
</tr>

</table>
</form>

<hr>
<?php

}

if (!$edit_id && !$is_new)
{

?>

<b>Vendor List</b> &nbsp; <button type="button" onclick="location.href='index.php?sc=vendors&new=1'">+ New Vendor</button><br><br>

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
<th>Type</th>
<th>Name</th>
<th>Token</th>
<th>Settlement Amt</th>
<th>Specs</th>
<th>Actions</th>
</tr>

<?
$sql = "SELECT * FROM sources ORDER BY sourceid ASC";
$res = mysqli_query($dbh,$sql);

while($r = mysqli_fetch_assoc($res))
{
echo "<tr>";
echo "<td>{$r['sourceid']}</td>";
echo "<td>{$r['date']}</td>";
echo "<td>{$r['type']}</td>";
echo "<td>{$r['name']}</td>";
echo "<td>{$r['token']}</td>";

$sa_val = (float)(isset($r['settlement_amount']) ? $r['settlement_amount'] : 0);
$sa_disp = $sa_val > 0 ? '$' . number_format($sa_val, 2) : '$0.00';
echo "<td style='text-align:right;'>";
echo "<span id='sa_val_{$r['sourceid']}'>{$sa_disp}</span> ";
echo "<button type='button' id='sa_btn_{$r['sourceid']}' data-val='" . number_format($sa_val, 2, '.', '') . "' onclick=\"editSettlement({$r['sourceid']}, this.getAttribute('data-val'))\">Edit $</button>";
echo "</td>";

$type = $r['type'];

if ($type == 'MVA')
echo "<td><a href='media/SmatCompassMedia_MVA LEADS POST SPECS_Rev1.pdf' target=_blank>View</a></td>";
else
if ($type == 'SSDI')
echo "<td><a href='media/SmatCompassMedia_SSDI LEADS POST SPECS_Rev4.pdf' target=_blank>View</a></td>";
else
echo "<td>&nbsp;</td>";   





echo "<td>";

if (empty($r['name']) or empty($r['type']))
echo "<a href='index.php?sc=vendors&sourceid={$r['sourceid']}'>Edit</a>";
else
echo '&nbsp;';

echo "</td>";
echo "</tr>";
}
?>


</table>
<?php
}

?>



</td>
</tr>
</table>