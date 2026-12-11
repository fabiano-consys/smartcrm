<?


ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

function Limpa($str_in)
{
    $str_out = str_replace("'","",$str_in);
    $str_out = str_replace('"',"",$str_out);
    $str_out = str_replace(",","",$str_out);
    return $str_out;
}

function Limpa_phone($str_in)
{
    $str_out = preg_replace("/[^0-9]/", "", $str_in);
    return trim($str_out);
}


// DATES CONTROL----------------------------------------------------------------
date_default_timezone_set('America/New_York');

$date = date("Ymd");
$timestamp = time();


if (!isset($_GET['api_key']))
{
    echo "No Api Key";
    exit();
}

$api_key = $_GET['api_key'];

if ($api_key <> '2e465833-b9ae-4852-9efd-4031a77a2641')
{
    echo "Invalid Api Key";
    exit();
}



$inputJSON  = "";
$getJSON = "";
$postJSON = "";





$inputJSON  = file_get_contents('php://input');

if ($_GET)
$getJSON = json_encode($_GET);

if ($_POST)
$postJSON = json_encode($_POST);

if (!empty($inputJSON))
$inputJSON = base64_encode($inputJSON);

if (!empty($getJSON))
$getJSON = base64_encode($getJSON);

if (!empty($postJSON))
$postJSON = base64_encode($postJSON);

$source = "";
if (isset($_GET['source']))
$source = $_GET['source'];




ini_set("error_reporting", E_ALL & ~E_DEPRECATED);
// DATABASE CONNECT-------------------------------------------------------------
include 'crm_001_conn.php';
    


$sql = "INSERT INTO webhook_ringba (
date,
timestamp,
inputJSON,
getJSON,
postJSON,
source
) VALUES (
'$date',
'$timestamp',
'$inputJSON',
'$getJSON',
'$postJSON',
'$source'
)";

mysqli_query($dbh,$sql) or die('I could not select query because: ' . mysqli_error($dbh));


echo '{"result":"Success"}';

http_response_code(200);

///////////////////////////////////////////////////////
exit();
// 3ZP3ZuQNrwiTvKj
// assume $mysqli is your existing mysqli connection

$sql = "SELECT 
    intid,
    date,
    timestamp,
    source,
    source_token,
    inputJSON,
    getJSON,
    postJSON,
    status,
    buyer,
    phone,
    fname,
    lname,
    post_date,
    post_body,
    post_response,
    post_result,
    revenue,
    conversion
FROM webhook_ringba
WHERE status='0'
ORDER BY intid DESC";

$res = mysqli_query($dbh,$sql);
while ($row = mysqli_fetch_assoc($res)) 
{

    $intid = $row['intid'];
    $date = $row['date'];
    $timestamp = $row['timestamp'];
    $source = $row['source'];
    $source_token = $row['source_token'];
    $inputJSON = $row['inputJSON'];
    $getJSON = $row['getJSON'];
    $postJSON = $row['postJSON'];
    $status = $row['status'];
    $buyer = $row['buyer'];
    $phone = $row['phone'];
    $fname = $row['fname'];
    $lname = $row['lname'];
    $post_date = $row['post_date'];
    $post_body = $row['post_body'];
    $post_response = $row['post_response'];
    $post_result = $row['post_result'];
    $revenue = $row['revenue'];
    $conversion = $row['conversion'];

    $decoded = base64_decode($row['getJSON']);
    $json = json_decode($decoded, true);

    $api_key = $json['api_key'] ?? '';
    $target_id = $json['target_id'] ?? '';
    $target_name = $json['target_name'] ?? '';
    $prospect_phone = $json['prospect_phone'] ?? '';
    $campaign_id = $json['campaign_id'] ?? '';
    $campaign_name = $json['campaign_name'] ?? '';
    $prospect_phone1 = $json['prospect_phone1'] ?? '';
    $prospect_phone2 = $json['prospect_phone2'] ?? '';
    $prospect_phone3 = $json['prospect_phone3'] ?? '';

    // Example output
    $phone = preg_replace("/[^0-9]/", "", $prospect_phone2);
    $phone = substr($phone,1,10);
    //if ($phone == '2293763191')
    //{
    //echo "$campaign_name-$target_id-$target_name-$prospect_phone2<br>";

if ($target_name == 'INFINITI SSDI')
{
    //echo "$intid|$target_name<br>";
                $sql1 = "SELECT inputJSON FROM webhook_ssdi WHERE phone='$phone'";
                //echo $sql1;
                $res1 = mysqli_query($dbh,$sql1);
                if ($row1 = mysqli_fetch_assoc($res1)) 
                {
                        $input_json = base64_decode($row1['inputJSON']);
                        // 2. Remove token (everything before first '{')
                        $json = preg_replace('/\r\n|\r|\n/', '', $input_json);

                        // 3. Decode JSON
                        $lead = json_decode($json, true);
                        $firstname       = $lead['firstname'] ?? '';
                        $lastname        = $lead['lastname'] ?? '';
                        $phone           = $lead['phone'] ?? '';
                        $zip             = $lead['zip'] ?? '';
                        $jornayaID       = $lead['jornayaID'] ?? '';
                        $trustedformURL  = $lead['trustedformURL'] ?? '';
                        $siteid          = $lead['siteid'] ?? '';
                        $email = "";

                        $server_url = "https://display.ringba.com/enrich/2903892999794590926?"
                        .'callerid=+1'.urlencode($phone)
                        .'&first_name='.urlencode($firstname)
                        .'&last_name='.urlencode($lastname)
                        .'&email='.urlencode($email)
                        .'&trusted_form_cert_url='.urlencode($trustedformURL)
                        .'&source_url='.urlencode($siteid);

                        //echo $server_url;
                        $ch = curl_init($server_url);
                        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);   // return response as string
                        curl_setopt($ch, CURLOPT_TIMEOUT, 10);             // optional timeout
                        curl_setopt($ch, CURLOPT_HTTPGET, true);           // explicit GET (optional)
                        $response = curl_exec($ch);

                        if ($response === false) {
                        echo "cURL Error: " . curl_error($ch);
                        } else {
                        echo $response;
                        }
                        curl_close($ch);
                }
}

$sql2 = "UPDATE webhook_ringba SET status='1' WHERE intid='$intid'";
mysqli_query($dbh,$sql2);

}

?>