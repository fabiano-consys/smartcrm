<script language="JavaScript" type="text/JavaScript">
<!--
// VERIFICA DADOS LOGIN----------------------------------------------------------
	function verifica_dados_login()
	{
        if (document.getElementById('username').value == "") 	{alert('Username Required'); return false;}
       	if (document.getElementById('pwd').value == "")  	{alert('Password Required'); return false;}
	}
//  End -->
</script>



<table width="600px"  border="0" align="center" cellpadding="15" cellspacing="0">
<tr>
<td height="60px" align="left"  class="arial16grey">&nbsp;</td>
</tr>
<tr>
<td align="left"  style='background:#CCCCCC;opacity: 0.9;'>


<br>
<form style='margin-bottom:0;'  action='crm_001_login_verify.php?linkid=<? echo $linkid; ?>' method='post' enctype='multipart/form-data' name='identifica_main' onSubmit="return verifica_dados_login();">

		<table width="90%"  border="0" align="center" cellpadding="5" cellspacing="2" >
		<tr>
		<td colspan=2 align=left  >
		
		<img src=<? echo $instance_logo; ?> width=220px><br><br>
		<strong>Enter your login information:</strong><br><br></td>
		</tr>
<?
// USERNAME COOKIE--------------------------------------------------------------
	$username = "";
	if (isset($_COOKIE['username_key']))
	{
		$username      	= $_COOKIE['username_key'];
	}
?>

		<tr align=left>
		<td bgcolor="#F7F7F7" width="35%">Username:</td>
		<td bgcolor="#F7F7F7" width="65%"><input name="username" type="text" id="username" size="40" maxlength="100" value="<? echo $username; ?>"></td>
		</tr>

		<tr bgcolor="#F7F7F7" align=left>
		<td >Password:</td>
		<td ><input name="pwd" type="password" id="pwd" size="40" maxlength="20"></td>
		</tr>

		<tr >
		<td>&nbsp;</td>
		<td align=left><input type="submit" name="Submit2" value="Login" class=btn_action></td>
		</tr>
<?
// MSG -------------------------------------------------------------------------
	if (isset($_GET['msg']))
	{
	$msg = base64_decode($_GET['msg']);
	echo "<tr>";
	echo "<td>&nbsp;</td>";
	echo "<td align=left class=arial12red>$msg</td>";
	echo "</tr>";
	}
?>
	</table>



</form>


<br>
<br>
<br>
<br>
<br>
</td>
</tr>
</table>
