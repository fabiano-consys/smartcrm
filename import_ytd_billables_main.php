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
</script>

<table width="1200" border="0" align="center" cellpadding="15">
<tr>
<td class="arial16grey"><strong>SSDI Reports</strong></td>
</tr>

<tr>
<td>
<?
if (!isset($_COOKIE['user_key']))
{
    echo "You need to login";
    exit;
}

echo "<a href='index.php?sc=import_ytd_billables_main&linkid=$linkid' class=btn_action>Import SSDI</a>

&nbsp;
<a href='index.php?sc=ytd_report_main&linkid=$linkid' class=btn_action>Conversion Report</a><hr>";

include 'import_ytd_billables.php';

?>


</td>
</tr>
</table>