<?php


// -----------------------------------------
// BM---------------------------------------
// -----------------------------------------
$siteid = "SmartCompassMedia";
$phone = '9999999999';
$fname = 'test';
$lname = 'test';
$zip = '33180';
$trustedformURL = 'rtrtsddsdsdadsds';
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


echo $server_url ."<hr>";

$ch = curl_init($server_url);

curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);   // return response as string
curl_setopt($ch, CURLOPT_TIMEOUT, 10);             // optional timeout
curl_setopt($ch, CURLOPT_HTTPGET, true);           // explicit GET (optional)

$response = curl_exec($ch);

if ($response === false) {
    echo "cURL Error: " . curl_error($ch);
} else {
    echo $response ."<hr>";
}

curl_close($ch);


$post_body_bm = base64_encode($server_url);
$post_response_bm = base64_encode($response);


$sql1 = "UPDATE webhook_ssdi
SET
post_body_bm='$post_body_bm',
post_response_bm='$post_response_bm'
WHERE intid='$intid'";

echo $sql1 ."<hr>";


//mysqli_query($dbh,$sql1) or die('I could not select query because: ' . mysqli_error($dbh));













?>