<?
// CONFIG-----------------------------------------------------------------------
	session_start();

	if ($_SERVER['SERVER_NAME'] == 'smartcompasscrm.com')
	{ header('Location: https://www.smartcompasscrm.com/index.php'); exit(); }


	if ($_SERVER['SERVER_NAME'] == 'www.smartcompasscrm.com' and $_SERVER['SERVER_PORT'] == 80 )
	{ header('Location: https://www.smartcompasscrm.com/index.php'); exit(); }



// CONNECTION-------------------------------------------------------------------
include 'crm_001_conn.php';



	$close_exit     = "<br><br><br></td></tr></table><br><div align=center class=arial12black>$company</div></body></html>";
	$img_top        = "sunshine_top2.jpg";



// ERROR REPORTING--------------------------------------------------------------
        error_reporting(E_ALL);

// CREATE KEY-------------------------------------------------------------------
	function create_key($len)
	{
	$str = "";
	for($i=1;$i<=$len;$i++)
	{
	$str.=base_convert( rand(0,15),10,16);
	}
	return $str;
	}

// DIA SEMANA-------------------------------------------------------------------
	function dia_semana($dia)
	{
	if ($dia == 0) return 'Sunday';
	if ($dia == 1) return 'Monday';
	if ($dia == 2) return 'Tuesday';
	if ($dia == 3) return 'Wednesday';
	if ($dia == 4) return 'Thursday';
	if ($dia == 5) return 'Friday';
	if ($dia == 6) return 'Saturday';
	}

// MES BR-----------------------------------------------------------------------
	function mes_br($mes)
	{
	if ($mes == '01') return 'January';
	if ($mes == '02') return 'February';
	if ($mes == '03') return 'March';
	if ($mes == '04') return 'April';
	if ($mes == '05') return 'May';
	if ($mes == '06') return 'June';
	if ($mes == '07') return 'July';
	if ($mes == '08') return 'August';
	if ($mes == '09') return 'September';
	if ($mes == '10') return 'October';
	if ($mes == '11') return 'November';
	if ($mes == '12') return 'December';
	}

// TODAY------------------------------------------------------------------------
        date_default_timezone_set('America/New_York');
        $feira 		= date("w");
        $mes 		= date("m");
        $ano 		= date("Y");
        $show_today 	= "Today is " . dia_semana($feira) . ", " . date("d") . " of " . mes_br($mes) . " $ano";
        $linkid = create_key(20);
        $aspas = '"';

// HEADER CONTROL---------------------------------------------------------------
	$img_header   	= 'media/spacer.gif';
	$label01      	= '&nbsp;';
	$label02      	= '&nbsp;';
	$content01    	= '&nbsp;';
	$content02    	= '&nbsp;';
	$class_header01 = '';
	$class_header02 = '';


	$branch_key = "MAIN";
	$img_header   	= "media/icon_mngmt.png";
	$label01      	= 'Branch';
	$content01    	= $branch_key;
	$class_header01 = 'rounduser';

	if (isset($_COOKIE['user_key']))
	{
		$name_key      = $_COOKIE['name_key'];
		$label02      	= 'Username';
		$content02    	= $name_key;
		$class_header02 = 'rounduser';
	}




// SEARCH STRING----------------------------------------------------------------
	$search_lead = "";
        if (isset($_POST['search_lead']))
        {
                $search_lead = trim($_POST['search_lead']);
	}


?>
<!DOCTYPE HTML PUBLIC "-//W3C//DTD HTML 4.01 Transitional//EN"
"http://www.w3.org/TR/html4/loose.dtd">
<html>
<head>
	<title><? echo $company; ?></title>
	<meta http-equiv="Content-Type" content="text/html; charset=iso-8859-1">
	<META HTTP-EQUIV="PRAGMA" CONTENT="NO-CACHE">
	<META HTTP-EQUIV="EXPIRES" CONTENT="Mon, 22 Jul 2002 11:12:01 GMT">
	<META HTTP-EQUIV="CACHE-CONTROL" CONTENT="NO-CACHE">

	<meta name="robots" content="noindex,nofollow" />
	<meta name="googlebot" content="noindex,nofollow">


	<link href="https://fonts.googleapis.com/css?family=Roboto&display=swap" rel="stylesheet">
	
	<link href="media/crm1.css" rel="stylesheet" type="text/css">

	<style type="text/css">
	body {
	background-color: #ffffff;
	margin-left: 0px;
	margin-top: 0px;
	margin-right: 0px;
	margin-bottom: 0px;
	font-family: 'Roboto', sans-serif;
	font-size: 14px;
	color: #000000;
	}


	.black_overlay{
		display: none;
		position: fixed;
		top:0px;
		left:0px;
		width: 100%;
		height: 100%;
		background-color: black;
		z-index:1201;
		-moz-opacity: 0.5;
		opacity:.50;
		filter: alpha(opacity=50);
		}
	.popup_content {
		display: none;
		width: 100%;
		height: 100%;
		position: absolute;
		top:100px;
		left:0px;
		z-index: 1202;
		}

	.red_dot {
	background: #FFF549;
	-webkit-border-radius: 10px;
	-moz-border-radius: 10px;
	border-radius: 10px;
	font-size: 12px;
	color: #000000;
	text-decoration:none;
	border:0;
	padding: 5px;
	}

	.menu_tlc 
{
	background: blue;
	-webkit-border-radius: 3px;
	-moz-border-radius: 3px;
	border-radius: 3px;
	font-size: 14px;
	color: #FFFFFF;
	text-decoration:none;
	font-weight:bold;
	cursor:pointer;
}

.menu_tlc:hover 
{
	color: #58585A;
}


.groupcontrol1 {
			position: fixed;
			bottom: 5px;
			width: 200px;
			right: 5px;
			background: #FFF95B;
			-webkit-border-radius: 10px;
			-moz-border-radius: 10px;
			border-radius: 10px;
			font-size: 12px;
			color: #000000;
			text-decoration:none;
			border:0;
			padding: 5px;
			text-align:center;
}


	</style>


<script language="JavaScript" type="text/JavaScript">

// VALIDATE FORM ---------------------------------------------------------------
	function validate_search()
	{
        	if (document.getElementById('search_lead').value == "")  	{alert('Empty Search String'); return false;}
	}
	
	
// CANCEL POP-------------------------------------------------------------------
	function Cancelar()
	{
	   document.getElementById('divpopup').style.display='none';
	   document.getElementById('divsombra').style.display='none';
	   document.getElementById('divpopup').innerHTML = "";
	}


// XML HTTP REQUEST-------------------------------------------------------------
        function callajaxrequest(url)
        {
        var req;
        req = null;
        if (window.XMLHttpRequest)
        {
        req = new XMLHttpRequest();
        }
        else if (window.ActiveXObject)
        {
        req = new ActiveXObject("Microsoft.XMLHTTP");
        }
        req.open("GET", url, false);
        req.send(null);
        return req.responseText;
        }

// DONT SHOW--------------------------------------------------------------------
	function SaveDontShow()
	{
  	   url = 'crm_001_dontshow_ajax.php?sc=dontshow';
	   callajaxrequest(url);
	}


</script>


</head>

<body>

	<div id="divpopup"  class="popup_content" align=center></div>
	<div id="divsombra" class="black_overlay"></div>

<?
// ACCESS CONTROL---------------------------------------------------------------







// CONTROLLER-------------------------------------------------------------------
	if (isset($_GET['sc']))
 		$sc = $_GET['sc'];
  	else
 		$sc = 'crm_001_login';



		 if (!isset($_COOKIE['user_key']))
		 $sc = 'crm_001_login';



if ($sc == 'crm_001_login')
{
echo "<style>
body { 
	background: url('".$instance_background."') no-repeat fixed center; 
  }
</style>";
}

$user_view = "";

if (isset($_COOKIE['user_key']))
{
$user_key  = $_COOKIE['user_key'];
$level_key = $_COOKIE['level_key'];
$linkid = rand(111111111,99999999999999);


$width = '200px';
$width = '70px';

$menu_type = 'existing';
if(isset($_COOKIE['menu_type']))
$menu_type = $_COOKIE['menu_type'];	

if ($menu_type == 'existing')
$bg_menu = "bgcolor='#CCCCCC'";
else
$bg_menu = "bgcolor='#014b72'";

$bg_menu = "bgcolor='#CCCCCC'";

		echo "<table width='100%' $bg_menu border='0' align='center' cellpadding='5px' cellspacing='0px'>";
		echo "<tr align=center>";
		echo "<td align=left><img width=$width src=".$instance_logo_menu."></td>
		<td align=left>";


		$level_key = $_COOKIE['level_key'];

		$branch_key = $_COOKIE['branch_key'];


			echo "<table width='1400px' border='0' cellpadding='10' cellspacing='5'>";
			echo "<tr align=center>";



			echo "<td  class=mainmenu><a href='index.php?sc=welcome&linkid=$linkid' class=mainmenu>Home</a></td>";

			echo "<td  class=mainmenu1><a href='index.php?sc=vendors&linkid=$linkid' class=mainmenu1>Traffic Providers</a></td>";
			//echo "<td  class=mainmenu1><a href='index.php?sc=buyers&linkid=$linkid' class=mainmenu1>Clients (Buyers)</a></td>";

			echo "<td  class=mainmenu1><a href='index.php?sc=webhook_ssdi&linkid=$linkid' class=mainmenu1>SSDI Campaign</a></td>";
			//echo "<td  class=mainmenu1><a href='index.php?sc=ytd_report_main&linkid=$linkid' class=mainmenu1>SSDI Reports</a></td>";

			echo "<td  class=mainmenu1><a href='index.php?sc=webhook_mva&linkid=$linkid' class=mainmenu1>MVA Campaign</a></td>";



			echo "<td  class=mainmenu1><a href='index.php?sc=users&linkid=$linkid' class=mainmenu1>Users</a></td>";
			echo "<td  class=mainmenu><a href='crm_001_logout.php?linkid=$linkid' class=mainmenu>Logout</a></td>";
			echo "</tr></table>";








		echo "<div>&nbsp;&nbsp;$branch_key->$content02";


		echo "</div></td></tr></table>";

}

?>
<!--
</td>
</tr>
</table>
-->
<?
// INCLUDE----------------------------------------------------------------------
	include $sc . ".php";
?>

<br>

</body>
</html>
