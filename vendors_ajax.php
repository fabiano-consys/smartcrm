<?
session_start();
if (!isset($_COOKIE['user_key']))
{
    echo "You need to login";
    exit;
}

include 'crm_001_conn.php';

function clean($s){
    return mysqli_real_escape_string($GLOBALS['dbh'],$s);
}

$action = $_REQUEST['action'];

if ($action == "save")
{
    $id    = $_POST['sourceid'];
    $date  = date("Ymd");
    $type  = clean($_POST['type']);
    $name  = clean($_POST['name']);
    //$token = clean($_POST['token']);

    if ($id)
    {
        $sql="UPDATE sources SET
            date='$date',
            type='$type',
            name='$name'
        WHERE sourceid='$id'";
    }
    else
    {
        $token = bin2hex(random_bytes(32)); // 64 chars, same length as existing tokens

        $sql="INSERT INTO sources
            (date,type,name,token)
        VALUES
            ('$date','$type','$name','$token')";
    }

    mysqli_query($dbh,$sql) or die(mysqli_error($dbh));
    header("Location: index.php?sc=vendors");
    exit;
}

if ($action == "delete")
{
    $id = $_GET['sourceid'];
    mysqli_query($dbh,"DELETE FROM sources WHERE sourceid='$id'");
    header("Location: index.php?sc=vendors");
    exit;
}
?>