<?
include 'crm_001_conn.php';

$id = isset($_POST['id']) ? intval($_POST['id']) : 0;

$ringba_buyer_id = mysqli_real_escape_string($dbh,$_POST['ringba_buyer_id']);
$did             = mysqli_real_escape_string($dbh,$_POST['did']);
$post_url        = mysqli_real_escape_string($dbh,$_POST['post_url']);
$post_method     = mysqli_real_escape_string($dbh,$_POST['post_method']);
$headers_json    = mysqli_real_escape_string($dbh,$_POST['headers_json']);
$payload_template= mysqli_real_escape_string($dbh,$_POST['payload_template']);
$active          = intval($_POST['active']);

if ($id)
{
    $sql = "UPDATE buyer_targets SET
        ringba_buyer_id='$ringba_buyer_id',
        did='$did',
        post_url='$post_url',
        post_method='$post_method',
        headers_json='$headers_json',
        payload_template='$payload_template',
        active='$active'
        WHERE id='$id'";
}
else
{
    $sql = "INSERT INTO buyer_targets
    (ringba_buyer_id,did,post_url,post_method,headers_json,payload_template,active)
    VALUES
    ('$ringba_buyer_id','$did','$post_url','$post_method','$headers_json','$payload_template','$active')";
}

mysqli_query($dbh,$sql);

header("Location: index.php?sc=buyers");
exit;
?>