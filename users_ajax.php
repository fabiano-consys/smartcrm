<?


	session_start();

// *****************************************************************************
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



// NO CACHE---------------------------------------------------------------------
        header( "Expires: Mon, 26 Jul 1997 05:00:00 GMT" );  // disable IE caching
        header( "Last-Modified: " . gmdate( "D, d M Y H:i:s" ) . " GMT" );
        header( "Cache-Control: no-cache, must-revalidate" );
        header( "Pragma: no-cache" );
	header( "Content-Type: text/html; charset=windows-1252");

// VARS-------------------------------------------------------------------------
	$sc     	= $_GET['sc'];
	$req    	= '';
	$aspas      	= '"';
	$linkid      	= create_key(20);

// CONNECT----------------------------------------------------------------------
	include 'crm_001_conn.php';



    function Limpa($str_in)
	{
		$str_out = str_replace("'","",$str_in);
		$str_out = str_replace('"',"",$str_out);
		$str_out = str_replace(",","",$str_out);
		return $str_out;
    }
    
// BLOCK USER-------------------------------------------------------------------
/*	if ($sc == 'block_user')
	{
 

		$userid   	= $_GET['userid'];

	// UPDATE STUDENTS------------------------------------------------------
		$sql      = "UPDATE et_users SET
			status 	= 'D'
		WHERE
		userid = '$userid'
		";
		mysqli_query($dbh,$sql) or die('I could not select query because: ' . mysqli_error($dbh));

		header("Location: index.php?sc=users&linkid=$linkid");
		exit();
	}

*/

// CHANGE TEAM--------------------------------------------------------------------
if ($sc == 'change_team')
{

        $cond_return = "";
        if (isset($_GET['team_code']))
        {
            $team_code = $_GET['team_code'];
            $cond_return = "&team_code=". urlencode($team_code);
            //$cond_return = urlencode($cond_return);
        }



        $new_team = $_POST['new_team'];
        $update_userids = "";

        foreach ($_POST as $key=>$value)
        {
            if ($key <> 'new_team' and $key <> 'Submit')
            $update_userids = $update_userids .  "'$key',";
        }

        $update_userids = trim($update_userids,",");



        if (!empty($new_team) and !empty($update_userids))
        {
        $sql      = "UPDATE et_users SET team = '$new_team'
        WHERE
        userid in  ($update_userids)
        ";
        echo $sql;
        // ok 
        mysqli_query($dbh,$sql) or die('I could not select query because: ' . mysqli_error($dbh));
        $msg='ok';
        }
        else
        $msg='fail';

        header("Location: index.php?sc=users$cond_return&msg=$msg");


}




















if ($_POST)
{




// SAVE USER--------------------------------------------------------------------
	if ($sc == 'save_user')
	{



        	$useridcr   	= $_COOKIE['user_key'];
            date_default_timezone_set('America/New_York');
        	$datecr		= date("Ymd");
        	$status  	= 'A';
        	$nivel  	= $_POST['level'];
        	$firstname  	= $_POST['fname'];
        	$lastname 	= $_POST['lname'];
			$username  	= $_POST['username'];
			
        	$branch_key 	= $_COOKIE['branch_key'];


            $password 	= $_POST['pwd'];
			$email 	= $_POST['email'];
			$hire 	= "";
			$team 	= "";

			$sql = 	"INSERT INTO et_users (" .
			"branch,".
			"useridcr ,".
			"datecr ,".
			"status ,".
			"nivel ,".
			"firstname ,".
			"lastname ,".
            "username ,".
			"email ,".
			"hire ,".
			"team ,".
			"password".
		") VALUES (" .
		"'$branch_key'," .
			"'$useridcr'," .
			"'$datecr'," .
			"'$status'," .
			"'$nivel'," .
			"'$firstname'," .
			"'$lastname'," .
            "'$username'," .
			"'$email'," .
			"'$hire'," .
			"'$team'," .
			"'$password'" .
  	 	")";
		mysqli_query($dbh,$sql) or die('I could not select query because: ' . mysqli_error($dbh));



        $sql = "UPDATE et_users SET sorder=nivel";
        mysqli_query($dbh,$sql) or die('I could not select query because: ' . mysqli_error($dbh));
        $sql = "UPDATE et_users SET sorder='2a' WHERE nivel='5'";
        mysqli_query($dbh,$sql) or die('I could not select query because: ' . mysqli_error($dbh));


		header("Location: index.php?sc=users&linkid=$linkid");

	}


// SAVE EDIT USER---------------------------------------------------------------
	if ($sc == 'save_edit_user')
	{


		$userid   	= $_GET['userid'];
		$nivel  	= $_POST['level'];
		$firstname  	= $_POST['fname'];
		$lastname 	= $_POST['lname'];
		$username  	= $_POST['username'];
		$password 	= $_POST['pwd'];
        $email 	= $_POST['email'];
		
	// UPDATE STUDENTS------------------------------------------------------
		$sql      = "UPDATE et_users SET
			nivel  		  = '$nivel',
			firstname  	  = '$firstname',
			lastname   	  = '$lastname',
            username   	  = '$username',
            email	  	  = '$email',
			password 	  = '$password'
           

		WHERE
			userid = '$userid'
		";
		mysqli_query($dbh,$sql) or die('I could not select query because: ' . mysqli_error($dbh));


        header("Location: index.php?sc=users&linkid=$linkid");
            

	}



// SAVE MY ACCOUNT--------------------------------------------------------------
	if ($sc == 'save_myaccount')
	{


		$userid   	= $_GET['userid'];

		$firstname  	= $_POST['fname'];
		$lastname 	= $_POST['lname'];
		$username  	= $_POST['username'];
		$password 	= $_POST['pwd'];


	// UPDATE STUDENTS------------------------------------------------------
		$sql      = "UPDATE et_users SET
			firstname  = '$firstname',
			lastname  = '$lastname',
			password = '$password'
		WHERE
		userid = '$userid'
		";
		mysqli_query($dbh,$sql) or die('I could not select query because: ' . mysqli_error($dbh));

		header("Location: index.php?sc=winopoly_myaccount&msg=oklinkid=$linkid");

	}



//------------------------------------------------------------------------------
}
else
{
        $ip01   = $_SERVER['REMOTE_ADDR'];
        echo "<h1>Not Allowed</h1>";
}
?>
