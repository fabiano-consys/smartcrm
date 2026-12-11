<?php
// ssdi.php

// ===== CONFIG =====
$VALID_TOKEN = array('j4o180Or6OKqvPMWjoKkGjdsKd455FaxRBwIvl205qSREuXjF40PJFwMw3fUXeBw',
'Z4lK4H4adypRiej6ZEC95W1fY09vpRisU1flkZ0CBxI7YrlzRCgXcpMdXvQIXPUR',
'MK2SbgguhiFs4XHj9D1bY2o2ujeCH4g4rTtYz16z1CTj4i0o7iLBeqTVjgfXv4wy',
'abDtp816lQuRxEzOtuKDdaYgVbtwtXK7gXVgzR0A3tmbwJwl1ChXQks89joJzDmJ',
'mf4Ewo1suGQTq0xbw8mkXMR4RzmysMAwSOAP94GMDcsdrUVJFGdUR75fuz1L0CJo',
'M6uLSSahe8tA2xCcoi1dA5F0DB1o8Bc0a8Gj7fYhCvIxFFqBpCgqIOE8Qd19ax7D',
'FrgHYkERYpub07qTCVuhCMu9AWQq41clEi43BfcHLPL0EbWPSO1VGyFT4tqtEQ72',
'WWzCX3rhJigAmMLu1BhA1meYKjtpTdpvRCgHDuEdAMpOuyQZj624JK4fCWVxWdGF'); // replace with your real token

header("Content-Type: application/json");

// Only POST allowed
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode([
        "status" => "rejected",
        "message" => "Method Not Allowed"
    ]);
    exit;
}

// ===== AUTHORIZATION =====
$headers = getallheaders();
$authHeader = $headers['Authorization'] ?? $headers['authorization'] ?? null;

if (!$authHeader || !preg_match('/Bearer\s(\S+)/', $authHeader, $matches)) {
    http_response_code(401);
    echo json_encode([
        "status" => "rejected",
        "message" => "Unauthorized"
    ]);
    exit;
}

$incomingToken = $matches[1];

$tokenOk = in_array($incomingToken,$VALID_TOKEN);

// Not in the list above: check vendors created on the Traffic Vendors page
if (!$tokenOk) {
    include 'crm_001_conn.php';
    $tk  = mysqli_real_escape_string($dbh,$incomingToken);
    $res = mysqli_query($dbh,"SELECT sourceid FROM sources WHERE BINARY token='$tk' LIMIT 1");
    $tokenOk = ($res && mysqli_num_rows($res) > 0);
}

if (!$tokenOk) {
    http_response_code(403);
    echo json_encode([
        "status" => "rejected",
        "message" => "Unauthorized"
    ]);
    exit;
}

// ===== READ JSON =====
$input_json = file_get_contents("php://input");

$input = json_decode(file_get_contents("php://input"), true);

if (!$input) {
    http_response_code(400);
    echo json_encode([
        "status" => "rejected",
        "errors" => [
            ["field" => "body", "message" => "Invalid JSON"]
        ]
    ]);
    exit;
}

// ===== VALIDATION =====
$requiredFields = [
    "firstname",
    "lastname",
    "phone",
    "zip"
];

$errors = [];

// Required check
foreach ($requiredFields as $field) {
    if (empty($input[$field])) {
        $errors[] = [
            "field" => $field,
            "message" => "Required"
        ];
    }
}


if (!empty($errors)) {
    http_response_code(400);
    echo json_encode([
        "status" => "rejected",
        "errors" => $errors
    ]);
    exit;
}

// ===== SUCCESS =====
$leadId = "L-" . rand(100000, 999999);

http_response_code(200);
echo json_encode([
    "status" => "accepted",
    "lead_id" => $leadId,
    "message" => "OK"
]);


$txt = $incomingToken.preg_replace('/\r\n|\r|\n/', '', $input_json);
file_put_contents("/var/www/html/smartcrm/api/newleads/posts/posts.txt","$txt\n", FILE_APPEND);



$inputJSON  = "";
$getJSON = "";
$postJSON = "";

$inputJSON  = $input_json;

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


$date = date("Ymd");
$timestamp = time();
$source_token = $incomingToken;



$sql = "INSERT INTO webhook_ssdi (
date,
timestamp,
source_token,
inputJSON,
getJSON,
postJSON,
source
) VALUES (
'$date',
'$timestamp',
'$source_token',
'$inputJSON',
'$getJSON',
'$postJSON',
'$source'
)";

mysqli_query($dbh,$sql) or die('I could not select query because: ' . mysqli_error($dbh));


$intid = mysqli_insert_id($dbh);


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


    $phone = preg_replace("/[^0-9]/", "", $phone);

    if (substr($phone,0,1) == '1')
    $phone = substr($phone,1,10);



//--------------------------------------------------
// LISA POST----------------------------------------
//--------------------------------------------------
$mapped = array();
//$mapped['apiId'] = 'B17725F3F50E44BFB2F1BD84CAC1A8C5';
//$mapped['apiPassword'] = '0b0ebc19dc3eab7bd5d8bf19f';

//$mapped['apiId'] = '6F38B8170A814D3C913FB2E2DF270B14';
//$mapped['apiPassword'] = 'b845be570905a9a1416fe11414d0b';


$mapped['apiId'] = 'B17725F3F50E44BFB2F1BD84CAC1A8C5';
$mapped['apiPassword'] = '0b0ebc19dc3eab7bd5d8bf19f';


//$mapped['productId'] = 207;

$mapped['productId'] = 235;

//$mapped['price'] = '0.01';
$mapped['phoneNumber'] = $phone;
$mapped['centerCode'] = 'Lisa 88';
$mapped['email'] = 'noemail@yahoo.com';
$mapped['trustedFormURL'] = $trustedformURL;
$mapped['firstName'] = $firstname;
$mapped['lastname'] = $lastname;
$mapped['zip'] = $zip;
$mapped['practice_area_id'] = "169071";




$server_url = "https://leads-inst362-client.phonexa.com/store/setdata";
$ch = curl_init($server_url);
curl_setopt($ch, CURLOPT_POST, true);
curl_setopt($ch, CURLOPT_POSTFIELDS, http_build_query($mapped));
curl_setopt($ch, CURLOPT_HTTPHEADER, array("Expect:"));
curl_setopt($ch, CURLOPT_FAILONERROR, 1);
curl_setopt($ch, CURLOPT_HEADER, 1);
curl_setopt($ch, CURLOPT_RETURNTRANSFER, 1);
curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
curl_setopt($ch, CURLOPT_SSL_VERIFYHOST, false);

curl_setopt($ch, CURLOPT_TIMEOUT, 120);
curl_setopt($ch, CURLINFO_HEADER_OUT, true);
curl_setopt($ch, CURLOPT_HTTP_VERSION, CURL_HTTP_VERSION_1_1);
$Response = curl_exec($ch);

if (curl_errno($ch)) {
// Error
} else {
// Send Success
}
curl_close($ch);



$txt = $firstname."|".$lastname."|".'j4o180Or6OKqvPMWjoKkGjdsKd455FaxRBwIvl205qSREuXjF40PJFwMw3fUXeBw'.preg_replace('/\r\n|\r|\n/', '', $Response);
file_put_contents("/var/www/html/smartcrm/api/newleads/posts/results.txt","$txt\n", FILE_APPEND);




$fname = urlencode($firstname);
$lname = urlencode($lastname);
$phone = urlencode($phone);



$post_date = date("Ymd");
$post_body = base64_encode(json_encode($mapped));
$post_response = base64_encode($Response);
$post_result = "POSTED";


$sql1 = "UPDATE webhook_ssdi
SET
fname='$fname',
lname='$lname',
phone='$phone',
post_date='$post_date',
post_body='$post_body',
post_response='$post_response',
post_result='$post_result'
WHERE intid='$intid'";

mysqli_query($dbh,$sql1) or die('I could not select query because: ' . mysqli_error($dbh));




//--------------------------------------------------
// INFINITY---------------------------------------
//--------------------------------------------------

$siteid = "SmartCompassMedia";
$email = "";


$server_url = "https://display.ringba.com/enrich/2903892999794590926?"
.'callerid=+1'.urlencode($phone)
.'&first_name='.urlencode($fname)
.'&last_name='.urlencode($lname)
.'&email='.urlencode($email)
.'&zip='.urlencode($zip)
.'&trusted_form_cert_url='.urlencode($trustedformURL)
.'&source_url='.urlencode($siteid);

//echo $server_url;

// NEW RETREAVER POST----------------------------------------------------------
$server_url = "https://retreaverdata.com/data_writing?key=94cf22d4-229a-4bb3-95b7-6303d4204a23"
.'&caller_number=+1'.urlencode($phone)
.'&first_name='.urlencode($fname)
.'&last_name='.urlencode($lname)
.'&email='.urlencode($email)
.'&zip='.urlencode($zip)
.'&trusted_form_cert_url='.urlencode($trustedformURL)
.'&source_url='.urlencode($siteid);


$ch = curl_init($server_url);

curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);   // return response as string
curl_setopt($ch, CURLOPT_TIMEOUT, 10);             // optional timeout
curl_setopt($ch, CURLOPT_HTTPGET, true);           // explicit GET (optional)

$response = curl_exec($ch);

if ($response === false) {
    echo "cURL Error: " . curl_error($ch);
} else {
   // echo $response;
}

curl_close($ch);



$post_body_infinity = base64_encode($server_url);
$post_response_infinity = base64_encode($response);


$sql1 = "UPDATE webhook_ssdi
SET
post_body_infinity='$post_body_infinity',
post_response_infinity='$post_response_infinity'
WHERE intid='$intid'";

mysqli_query($dbh,$sql1) or die('I could not select query because: ' . mysqli_error($dbh));




// -----------------------------------------
// BM---------------------------------------
// -----------------------------------------
$siteid = "SmartCompassMedia";
$email = "";

$code = "cmw0xnopw028507gwcfbd0jkw";
//$code = "cmw0yp7djlwbs08jr5gbob077";


$server_url = "https://bid.callgrid.com/api/bid/$code"
.'?CallerId=+1'.urlencode($phone)
.'&first_name='.urlencode($fname)
.'&last_name='.urlencode($lname)
.'&email='.urlencode($email)
.'&zip='.urlencode($zip)
.'&trusted_form_cert_url='.urlencode($trustedformURL)
.'&source_url='.urlencode($siteid);


$ch = curl_init($server_url);

curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);   // return response as string
curl_setopt($ch, CURLOPT_TIMEOUT, 10);             // optional timeout
curl_setopt($ch, CURLOPT_HTTPGET, true);           // explicit GET (optional)

$response = curl_exec($ch);

if ($response === false) {
    echo "cURL Error: " . curl_error($ch);
} else {
   // echo $response;
}

curl_close($ch);


$post_body_bm = base64_encode($server_url);
$post_response_bm = base64_encode($response);


$sql1 = "UPDATE webhook_ssdi
SET
post_body_bm='$post_body_bm',
post_response_bm='$post_response_bm'
WHERE intid='$intid'";

mysqli_query($dbh,$sql1) or die('I could not select query because: ' . mysqli_error($dbh));


























?>