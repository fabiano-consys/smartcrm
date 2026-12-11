<?


	session_start();





	// CREATE KEY-------------------------------------------------------------------
	function create_key($len) {
		$str = "";

		for($i=1;$i<=$len;$i++) {
			$str.=base_convert( rand(0,15),10,16);
		}

		return $str;
	}

	// PREVENT INJECTION------------------------------------------------------------
	function cleanQuery($string) {
		if(get_magic_quotes_gpc()) {
			$string = stripslashes($string);
		}

		$badWords = array("/delete/i", "/update/i","/union/i","/insert/i","/drop/i","/http/i","/--/i");
		$string = preg_replace($badWords, "", $string);

		return $string;
	}


	// CONNECTION-------------------------------------------------------------------
	$linkid = create_key(20);
	include 'crm_001_conn.php';


	// LOGIN VERIFY-----------------------------------------------------------------
	$username 	= cleanQuery($_POST['username']);
	$pwd		= cleanQuery($_POST['pwd']);

	$sql	 = "SELECT * FROM et_users WHERE username='$username' AND password='$pwd' AND status='A'";
	$stid    = mysqli_query($dbh,$sql) or die('I could not select query because: ' . mysqli_error($dbh));



	if ($result  = mysqli_fetch_assoc($stid)) 
	{
			$level_key     	= $result['nivel'];
			$user_key      	= $result['userid'];
			$name_key      	= $result['firstname'] . " " . $result['lastname'];
			$username_key  	= $result['username'];
			$access			= $result['access'];
			$branch_key		= $result['branch'];

			setcookie("branch_key", "$branch_key",0,"/");
			setcookie("level_key", $level_key,0,"/");
			setcookie("user_key", $user_key,0,"/");
			setcookie("name_key", $name_key,0,"/");
			setcookie("username_key", $username_key,time()+30*24*3600,"/");

			header("Location: index.php?sc=placeholder&linkid=$linkid");
			exit;

	} 
	else 
	{

		$msg = base64_encode("Username or Password do not match!");
		header("Location: index.php?sc=crm_001_login&linkid=$linkid&msg=$msg");
		exit;
	}
?>
