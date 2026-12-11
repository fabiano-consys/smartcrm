<?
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


// LOGOUT-----------------------------------------------------------------------
	setcookie("user_key",  "",0,"/");
	setcookie("name_key",  "",0,"/");
	setcookie("branch_key","",0,"/");
    	setcookie("level_key", "",0,"/");


// LOCATION---------------------------------------------------------------------
	$linkid = create_key(20);
	header("Location: index.php?linkid=$linkid");

?>
