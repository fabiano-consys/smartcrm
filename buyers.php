<?
error_reporting(E_ALL);
ini_set("display_errors",1);
$aspas = '"';

?>

<script>
function validate_form()
{
    if (document.getElementById('ringba_buyer_id').value==""){ alert('Ringba Buyer ID required'); return false; }
    if (document.getElementById('post_url').value==""){ alert('Post URL required'); return false; }
    return true;
}
</script>

<table width="1200" border="0" align="center" cellpadding="15">
<tr>
<td class="arial16grey"><strong>Buyer Targets</strong></td>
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

$edit_id = isset($_GET['id']) ? intval($_GET['id']) : 0;

$ringba_buyer_id="";
$did="";
$post_url="";
$post_method="POST";
$headers_json="";
$payload_template="";
$active=1;


    $display ='none';

if ($edit_id)
{
    $sql = "SELECT * FROM buyer_targets WHERE id='$edit_id'";
    $res = mysqli_query($dbh,$sql);
    $row = mysqli_fetch_assoc($res);

    $ringba_buyer_id = $row['ringba_buyer_id'];
    $did             = $row['did'];
    $post_url        = $row['post_url'];
    $post_method     = $row['post_method'];
    $headers_json    = $row['headers_json'];
    $payload_template= $row['payload_template'];
    $active          = $row['active'];

    $display ='';

}


echo "<a href='#' onClick=$aspas document.getElementById('add_new').style.display=''; return false;$aspas>Add Buyer</a><br>

<div id=add_new style='display:$display;'>";

?>

<form method="post" action="buyers_ajax.php" onsubmit="return validate_form();">
<input type="hidden" name="id" value="<?=$edit_id?>">

<table border="0" cellpadding="5">

<tr>
<td>Ringba Buyer ID</td>
<td><input type="text" name="ringba_buyer_id" id="ringba_buyer_id" value="<?=$ringba_buyer_id?>"></td>
</tr>

<tr>
<td>DID</td>
<td><input type="text" name="did" value="<?=$did?>"></td>
</tr>

<tr>
<td>Post URL</td>
<td><input type="text" name="post_url" id="post_url" size="80" value="<?=$post_url?>"></td>
</tr>

<tr>
<td>Method</td>
<td>
<select name="post_method">
<option value="POST" <?=$post_method=='POST'?'selected':''?>>POST</option>
<option value="GET"  <?=$post_method=='GET'?'selected':''?>>GET</option>
</select>
</td>
</tr>

<tr>
<td>Headers JSON</td>
<td><textarea name="headers_json" rows="4" cols="80"><?=$headers_json?></textarea></td>
</tr>

<tr>
<td>Payload Template</td>
<td><textarea name="payload_template" rows="6" cols="80"><?=$payload_template?></textarea></td>
</tr>

<tr>
<td>Active</td>
<td>
<select name="active">
<option value="1" <?=$active?'selected':''?>>Yes</option>
<option value="0" <?=!$active?'selected':''?>>No</option>
</select>
</td>
</tr>

<tr>
<td colspan="2">
<button type="submit" name="action" value="save">Save Buyer</button>
<a href='index.php?sc=buyers'>Cancel</a>
</td>
</tr>

</table>
</form>
</div>

<hr>
<?php


if (!$edit_id)
{
?>

<b>Buyer List</b><br><br>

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
<th>Ringba ID</th>
<th>DID</th>
<th>Post URL</th>
<th>Method</th>
<th>Active</th>
<th>Actions</th>
</tr>

<?
$sql = "SELECT * FROM buyer_targets ORDER BY id ASC";
$res = mysqli_query($dbh,$sql);

while($r = mysqli_fetch_assoc($res))
{
echo "<tr>";
echo "<td>{$r['id']}</td>";
echo "<td>{$r['ringba_buyer_id']}</td>";
echo "<td>{$r['did']}</td>";
echo "<td>{$r['post_url']}</td>";
echo "<td>{$r['post_method']}</td>";
echo "<td>".($r['active']?'Yes':'No')."</td>";
echo "<td><a href='index.php?sc=buyers&id={$r['id']}'>Edit</a></td>";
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