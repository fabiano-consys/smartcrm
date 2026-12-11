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
    "first_name",
    "last_name",
    "phone"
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
file_put_contents("/var/www/html/smartcrm/api/mvaleads/posts/posts.txt","$txt\n", FILE_APPEND);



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



$sql = "INSERT INTO webhook_mva (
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

$first_name= '';
$last_name= '';
$phone= '';
$email= '';
$ip_address= '';
$attorney= '';
$fault= '';
$channel= '';
$trusted_form_url= '';
$claimant_relationship= '';
$incident_state= '';
$incident_date= '';
$incident_position= '';
$wants_to_change_attorney= '';
$settlement= '';
$address= '';
$city= '';
$state= '';
$postal_code= '';



if (isset($input['first_name'])) $first_name = $input['first_name'];
if (isset($input['last_name'])) $last_name = $input['last_name'];
if (isset($input['phone'])) $phone = $input['phone'];
if (isset($input['email'])) $email = $input['email'];
if (isset($input['ip_address'])) $ip_address = $input['ip_address'];
if (isset($input['attorney'])) $attorney = $input['attorney'];
if (isset($input['fault'])) $fault = $input['fault'];
if (isset($input['channel'])) $channel = $input['channel'];
if (isset($input['trusted_form_url'])) $trusted_form_url = $input['trusted_form_url'];
if (isset($input['claimant_relationship'])) $claimant_relationship = $input['claimant_relationship'];
if (isset($input['incident_state'])) $incident_state = $input['incident_state'];
if (isset($input['incident_date'])) $incident_date = $input['incident_date'];
if (isset($input['incident_position'])) $incident_position = $input['incident_position'];
if (isset($input['wants_to_change_attorney'])) $wants_to_change_attorney = $input['wants_to_change_attorney'];
if (isset($input['settlement'])) $settlement = $input['settlement'];
if (isset($input['address'])) $address = $input['address'];
if (isset($input['city'])) $city = $input['city'];
if (isset($input['state'])) $state = $input['state'];
if (isset($input['postal_code'])) $postal_code = $input['postal_code'];

$server_url = "https://display.ringba.com/enrich/2896212441950062339?"
.'callerid=+1'.urlencode($phone)
.'&first_name='.urlencode($first_name)
.'&last_name='.urlencode($last_name)
.'&email='.urlencode($email)
.'&ip_address='.urlencode($ip_address)
.'&attorney='.urlencode($attorney)
.'&fault='.urlencode($fault)
.'&channel='.urlencode($channel)
.'&trusted_form_url='.urlencode($trusted_form_url)
.'&claimant_relationship='.urlencode($claimant_relationship)
.'&incident_state='.urlencode($incident_state)
.'&incident_date='.urlencode($incident_date)
.'&incident_position='.urlencode($incident_position)
.'&wants_to_change_attorney='.urlencode($wants_to_change_attorney)
.'&settlement='.urlencode($settlement)
.'&address='.urlencode($address)
.'&city='.urlencode($city)
.'&state='.urlencode($state)
.'&postal_code='.urlencode($postal_code);


$ch = curl_init($server_url);

curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);   // return response as string
curl_setopt($ch, CURLOPT_TIMEOUT, 10);             // optional timeout
curl_setopt($ch, CURLOPT_HTTPGET, true);           // explicit GET (optional)

$response = curl_exec($ch);

if ($response === false) {
    echo "cURL Error: " . curl_error($ch);
} else {
    //echo $response;
}

curl_close($ch);




$fname = urlencode($first_name);
$lname = urlencode($last_name);
$phone = urlencode($phone);
$post_date = date("Ymd");
$post_body = base64_encode($server_url);
$post_response = base64_encode($response);
$post_result = "POSTED";


$sql1 = "UPDATE webhook_mva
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






?>