<?

date_default_timezone_set("America/Los_Angeles");
// LOGIN TEST-------------------------------------------------------------------
	if (!isset($_COOKIE['user_key']))
	{

		echo "<table width=900 border=0 align=center cellpadding=0 cellspacing=0>";
		echo "<tr>";
		echo "<td align=center bgcolor=#E3E3E3 height=60>";
		echo "<span class=arial12red>You need to be logged to continue </span><a href=index.php>Login</a>";
		echo "</td>";
		echo "</tr>";
		echo "</table>";
		echo "<div align=center>&nbsp;</div>";
		echo "<div align=center class=arial12white>EDU First Tracking System - All Rights Reserved</div>";
		echo "<div align=center>&nbsp;</div>";
		echo "</body>";
		echo "</html>";
		exit;

	}

	function Limpa($str_in)
	{
		$str_out = str_replace("'","",$str_in);
		$str_out = str_replace('"',"",$str_out);
		$str_out = str_replace(",","",$str_out);
		return $str_out;
	}



?>


<table width="1400px" border="0" align="center" cellpadding="0" cellspacing="0">
<tr>
<td width="100%" valign="top" bgcolor="#F7F7F7">



<table width="100%"  border="0" cellspacing="0" cellpadding="15">
<tr>
<td height="40" align="left" bgcolor="#FFFFFF" class="arial16grey">Smart Media CRM</strong></td>
</tr>
<tr>
<td align="left" bgcolor="#E6EBFF" class="arial14black">


&nbsp;<br>
<h2>Welcome to Smart Compass Media CRM</h2>
&nbsp;<br>
&nbsp;<br>
&nbsp;<br>
&nbsp;<br>
&nbsp;<br>
&nbsp;<br>
&nbsp;<br>
&nbsp;<br>


    </td>
  </tr>
</table>
    </td>
  </tr>
</table>
