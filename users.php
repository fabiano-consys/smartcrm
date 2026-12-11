<?
error_reporting(E_ALL);
ini_set('error_reporting', E_ALL);
ini_set("display_errors", 1);

// ok now add the same team schedule section to users edit sections


?>



<script language="JavaScript" type="text/JavaScript">
<!--

// VALIDATE FORM ---------------------------------------------------------------
function validate_form()
{
if (document.getElementById('level').options[document.getElementById('level').selectedIndex].value== "")  		{alert('Level Required'); return false;}
if (document.getElementById('fname').value == "")  									{alert('First Name Required'); return false;}
if (document.getElementById('lname').value == "")  									{alert('Last Name Required'); return false;}
//if (document.getElementById('email').value == "")  									{alert('Email Required'); return false;}
if (document.getElementById('username').value == "")  									{alert('Username Required'); return false;}
if (document.getElementById('pwd').value == "")  									{alert('Password Required'); return false;}
if (document.getElementById('team').options[document.getElementById('team').selectedIndex].value== "")  		{alert('Team Required'); return false;}
if (document.getElementById('status').options[document.getElementById('status').selectedIndex].value== "D") 
if (document.getElementById('term_date').value == "")  			{alert('Termination Date Required'); return false;}

}

//  End -->
</script>

<style>
th {
  background: white;
  position: sticky;
  top: 0; 
  box-shadow: 0 2px 2px -1px rgba(0, 0, 0, 0.4);
}

</style>

<table width="1400px"  border="0" align="center" cellpadding="15" cellspacing="0">
<tr>
<td height="30px" align="left" bgcolor="#FFFFFF" class="arial16grey"><strong>User Management</strong></td>
</tr>
<tr>
<td align="left"  class=maintile>
<?
// LOGIN TEST-------------------------------------------------------------------
        if (!isset($_COOKIE['user_key']))
	{
		echo "You need to be logged to continue <a href=index.php class=btn_action>Login</a></span>";
		echo $close_exit;
                exit();
	}

        $userid = $_COOKIE['user_key'];
	if (empty($user_key))
	{
		echo "You need to be logged to continue <a href=index.php class=btn_action>Login</a></span>";
		echo $close_exit;
                exit();
	}

// LEVEL CONTROL----------------------------------------------------------------
        $level = $_COOKIE['level_key'];

/*
        $userid_array = array('1315','1242','1264','1278','1281','1301','1341');
        
	if (!in_array($userid,$userid_array ))
	{
		echo "Not Authorized";
		echo $close_exit;
                exit();
	}
*/

?>


<?
// CONTENT----------------------------------------------------------------------
	if (isset($_GET['action']))
	        $action = $_GET['action'];
	else
	        $action = "";

// USER TYPES-------------------------------------------------------------------
        include 'users_types.php';

// ACTION NEW-------------------------------------------------------------------
	if ($action == 'new')
	{
		echo "<FORM method='post' action='users_ajax.php?sc=save_user' onSubmit='return validate_form();'>";
		echo "<table width='100%'  border='0' align='left' cellpadding='5' cellspacing='2'>";
		echo "<tr align='left'>";
		echo "<td width='40%' class=arial16grey><strong><b>New User</b></strong></td>";
		echo "<td width='60%' align='right'>&nbsp;</td>";
		echo "</tr>";

		echo "<tr bgcolor='#F7F7F7' align='left'>";
		echo "<td>Level:</td>";
		echo "<td><select name='level' id='level'>";
		echo "<option value='' selected>Select</option>";
		echo $user_options;
		echo "</select></td>";
		echo "</tr>";

		echo "<tr bgcolor='#F7F7F7' align='left'>";
		echo "<td>First Name :</td>";
		echo "<td><input name='fname' type='text' id='fname' size='30' maxlength='50'></td>";
		echo "</tr>";

		echo "<tr bgcolor='#F7F7F7' align='left'>";
		echo "<td>Last Name :</td>";
		echo "<td><input name='lname' type='text' id='lname' size='30' maxlength='50'></td>";
		echo "</tr>";

		echo "<tr bgcolor='#F7F7F7' align='left'>";
		echo "<td>Username:</td>";
		echo "<td><input name='username' type='text' id='username' size='30' maxlength='50'></td>";
		echo "</tr>";

		echo "<tr bgcolor='#F7F7F7' align='left'>";
		echo "<td>Password:</td>";
		echo "<td><input name='pwd' type='text' id='pwd' size='20' maxlength='20'></td>";
		echo "</tr>";


		echo "<tr bgcolor='#F7F7F7' align='left'>";
		echo "<td>Email:</td>";
		echo "<td><input name='email' type='text' id='email' size='30' maxlength='50'></td>";
		echo "</tr>";



        echo "<tr bgcolor='#F7F7F7' align='left'>";
		echo "<td>&nbsp;</td>";
		echo "<td><input type='submit' class=btn_action value='Save User'>&nbsp;&nbsp;";
		echo "<a href='index.php?sc=users' class=btn_action>Cancel</a></td>";
		echo "</tr>";
		echo "</table>";
		echo "</form><br><br>";
	}


// ACTION EDIT------------------------------------------------------------------
	if ($action == 'edit')
	{
        $userid       = $_GET['userid'];

		$sql	      = "SELECT * FROM et_users WHERE userid='$userid'";
	 	$stid         = mysqli_query($dbh,$sql) or die('I could not select query because: ' . mysqli_error($dbh));
		$result       = mysqli_fetch_assoc($stid);

		$nivel        = $result['nivel'];
		$firstname    = $result['firstname'];
		$lastname     = $result['lastname'];
		$username     = $result['username'];
		$password     = $result['password'];
		$email     = $result['email'];
		$status     = $result['status'];
		$team   = $result['team'];
		$team1    = $result['team1'];
		$team2    = $result['team2'];
		$hire     = $result['hire'];
		$start     = $result['start'];
		$end     = $result['end'];
		$hours    = $result['hours'];
		$hourly_rate    = $result['hourly_rate'];
		$term_date    = $result['term_date'];
		$dialer_userid    = $result['dialer_userid'];
		$inbound_allowed    = $result['inbound_allowed'];

		$billable    = $result['billable'];
		



		$nivel_txt = nivel_txt($nivel);

		echo "<FORM method='post' action='users_ajax.php?sc=save_edit_user&userid=$userid' onSubmit='return validate_form();'>";
		echo "<table width='100%'  border='0' align='left' cellpadding='5' cellspacing='2'>";
		echo "<tr align='left'>";
		echo "<td width='40%' class=arial16grey><strong>Edit User</strong></td>";
		echo "<td width='60%' align='right'>&nbsp;</td>";
		echo "</tr>";
		echo "<tr bgcolor='#F7F7F7' align='left'>";
		echo "<td>Level:</td>";
		echo "<td><select name='level' id='level'>";
		echo "<option value='$nivel' selected>$nivel_txt</option>";
		echo $user_options;
		echo "</select></td>";
		echo "</tr>";

	
		echo "<tr bgcolor='#F7F7F7' align='left'>";
		echo "<td>First Name :</td>";
		echo "<td><input name='fname' type='text' id='fname' size='30' maxlength='50' value='$firstname'></td>";
		echo "</tr>";

		echo "<tr bgcolor='#F7F7F7' align='left'>";
		echo "<td>Last Name :</td>";
		echo "<td><input name='lname' type='text' id='lname' size='30' maxlength='50' value='$lastname'></td>";
		echo "</tr>";

		echo "<tr bgcolor='#F7F7F7' align='left'>";
		echo "<td>Username:</td>";
		echo "<td><input name='username' type='text' id='username' size='30' maxlength='50' value='$username'></td>";
		echo "</tr>";

		echo "<tr bgcolor='#F7F7F7' align='left'>";
		echo "<td>Password:</td>";
		echo "<td><input name='pwd' type='password' id='pwd' size='20' maxlength='20' value='$password'></td>";
		echo "</tr>";

		echo "<tr bgcolor='#F7F7F7' align='left'>";
		echo "<td>Email:</td>";
		echo "<td><input name='email' type='text' id='email' size='30' maxlength='50' value='$email'></td>";
		echo "</tr>";

	

        echo "<tr bgcolor='#F7F7F7' align='left'>";
		echo "<td>&nbsp;</td>";
		echo "<td><input type='submit' class=btn_action value='Save User'>&nbsp;&nbsp;";
		echo "<a href='index.php?sc=users' class=btn_action>Cancel</a>&nbsp;&nbsp;";
		echo "</td>";
		echo "</tr>";



		echo "</table>";
		echo "</form><br><br>";
	}


// ACTION BLOCK-----------------------------------------------------------------
	if ($action == 'block')
	{
                $userid       = $_GET['userid'];

		$sql	      = "SELECT * FROM et_users WHERE userid='$userid'";
	 	$stid         = mysqli_query($dbh,$sql) or die('I could not select query because: ' . mysqli_error($dbh));
		$result       = mysqli_fetch_assoc($stid);

		$nivel        = $result['nivel'];
		$firstname    = $result['firstname'];
		$lastname     = $result['lastname'];
		$username     = $result['username'];
		$password     = $result['password'];

		$nivel_txt = nivel_txt($nivel);

		echo "<FORM method='post' action='users_ajax.php?sc=block_user&userid=$userid'>";
		echo "<table width='100%'  border='0' align='left' cellpadding='5' cellspacing='2'>";
		echo "<tr align='left'>";
		echo "<td width='40%' class=arial16grey><strong>Block User </strong></td>";
		echo "<td width='60%' align='right'>&nbsp; </td>";
		echo "</tr>";
		echo "<tr bgcolor='#F7F7F7' align='left'>";
		echo "<td>Level:</td>";
		echo "<td>$nivel_txt</td>";
		echo "</tr>";
		echo "<tr bgcolor='#F7F7F7' align='left'>";
		echo "<td>First Name :</td>";
		echo "<td>$firstname</td>";
		echo "</tr>";
		echo "<tr bgcolor='#F7F7F7' align='left'>";
		echo "<td>Last Name :</td>";
		echo "<td>$lastname</td>";
		echo "</tr>";
		echo "<tr bgcolor='#F7F7F7' align='left'>";
		echo "<td>Username:</td>";
		echo "<td>$username</td>";
		echo "</tr>";
        echo "<tr bgcolor='#F7F7F7' align='left'>";
		echo "<td>&nbsp;</td>";
		echo "<td><input type='submit' class=btn_action value='Yes'>&nbsp;&nbsp;";
		echo "<a href='index.php?sc=users' class=btn_action>Cancel</a></td>";
		echo "</tr>";
		echo "</table>";
		echo "</form><br><br>";
	}



if (empty($action))
{

	$branch_key = $_COOKIE['branch_key'];

	$cond_return = "";


	echo "	<table width='100%'  align='center'  border='0' cellspacing='2' cellpadding='5'  class='arial2black'>";
	echo "	<tr align='left' height=60px>";
	echo "	<td colspan=9 class=arial16grey><strong>List of Active Users on -> <span style='color:red;'>$branch_key</span></strong></td>";
	echo "	<td colspan=1 align='right' ><a href='index.php?sc=users&action=new' class=btn_action>Add User</a></td>";
	echo "	</tr>";
	echo "</table>";	






	echo "<table width='100%'  style='position:relative;' align='center'  border='0' cellspacing='2' cellpadding='5'  class='arial2black'>";



echo "<thead>";

	echo "<tr align='center'>";
	echo "<th bgcolor=#cccccc>Status</th>";
	echo "<th bgcolor=#cccccc>UserId</th>";
	echo "<th bgcolor=#cccccc>Level</th>";
	echo "<th bgcolor=#cccccc>First Name</th>";
	echo "<th bgcolor=#cccccc>Last Name</th>";
	echo "<th bgcolor=#cccccc>Username</th>";
	echo "<th  bgcolor=#cccccc>Action</th>";
	echo "</tr>";
echo "</thead>";
echo "<tbody>";


// QUERY USERS------------------------------------------------------------------
$filter_cond = "branch='$branch_key'";

if ($branch_key == 'CORP')
$filter_cond = "";


$add_cond = "";






	$sql  = "SELECT * FROM et_users WHERE nivel<>'0' ORDER BY status,sorder, firstname";
	$stid = mysqli_query($dbh,$sql) or die('I could not select query because: ' . mysqli_error($dbh));
	$num_rows = mysqli_num_rows($stid);


	$count = 0;
	while ($result = mysqli_fetch_assoc($stid))
	{
		$userid = $result['userid'];

		$nivel        = $result['nivel'];
		$firstname    = $result['firstname'];
		$lastname     = $result['lastname'];
		$username     = $result['username'];
		$password     = $result['password'];
		$access	      = $result['access'];
		$status	      = $result['status'];
		$email     = $result['email'];
		$team    	= $result['team'];
		$team1    	= $result['team1'];
		$team2    	= $result['team2'];
		$hire     = $result['hire'];
		$term_date    = $result['term_date'];
		$hourly_rate    = $result['hourly_rate'];
		$dialer_userid     = $result['dialer_userid'];
		$reservegroup     = $result['reservegroup'];
		$inbound_allowed    = $result['inbound_allowed'];

		$billable    = $result['billable'];


		$status = 'A';

		$bgoth = '#ffffff';
		if (fmod($count,2) == 0) $bgoth = '#EAEAEA';


		$bg_group     = $bgoth;
		if ($reservegroup    == '0')
		$bg_group     = "#6EFF60";

		if ($reservegroup    == '1')
		$bg_group     = "#FFE66D";

		$nivel_txt = nivel_txt($nivel);


		if ($status == 'A')
		$status_text = 'Active';

		if ($status == 'D')
		$status_text = 'Terminated';

		if ($status == 'M')
		$status_text = 'Medical';

		
		if ($status == 'E')
		$status_text = 'Duplicate';

		if ($status == 'A')
		$bgoth1 = '#ABEBC6';
	
		if ($status == 'D' 
		or $status == 'E')
		$bgoth1 = '#F5B7B1';

		if ($status == 'M')
		$bgoth1 = '#F7DC6F';

		$bgoth2 = $bgoth;
		if ($dialer_userid == '')
		$bgoth2 = '#F5B7B1';


		
		if ($inbound_allowed == 'Yes')
		$bgallowed = '#ABEBC6';
		else
		$bgallowed = '#F5B7B1';


		
		if ($billable == 'Yes')
		$bgbillable = '#ABEBC6';
		else
		$bgbillable = '#F5B7B1';



		echo "<tr align='left' class=arial12black>";
		echo "<td bgcolor=$bgoth1>$status_text</td>";
		echo "<td bgcolor=$bgoth>$userid</td>";
		echo "<td bgcolor=$bgoth>$nivel_txt</td>";
		echo "<td bgcolor=$bgoth>$firstname</td>";
		echo "<td bgcolor=$bgoth>$lastname</td>";
		echo "<td bgcolor=$bgoth>$username</td>";

		echo "<td align=center width=100 bgcolor=$bgoth height=25px><a href='index.php?sc=users&action=edit&userid=$userid' class=btn_action>Edit</a> </td>";
		//echo "<td align=center width=100 bgcolor=$bgoth height=25px><a href='index.php?sc=users&action=block&userid=$userid' class=btn_action>Block</a></td>";
		echo "</tr>";
		$count = $count + 1;

	}

	echo "</tbody>";
	echo "</table>";

}


?>

<br>
<br>
<br>
</td>
</tr>
</table>





<!--UPDATE et_users as A, agent_hours_win as B SET A.dialer_userid=B.AgentID WHERE A.firstname=B.FirstName and B.PaidHours>0

-->