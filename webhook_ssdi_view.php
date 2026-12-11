<?
error_reporting(E_ALL);
ini_set("display_errors",1);

if (!isset($_COOKIE['user_key'])) {
    echo "You need to login";
    exit;
}

include 'crm_001_conn.php';

function h($s) {
    return htmlspecialchars((string)$s, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function prettyJsonOrRaw($str) {
    $str = (string)$str;
    $trim = trim($str);
    if ($trim === '') return '';

    // Try decode as JSON
    $decoded = json_decode($trim, true);
    if (json_last_error() === JSON_ERROR_NONE) {
        return json_encode($decoded, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES);
    }

    // If not valid JSON, return raw
    return $str;
}

$intid = isset($_GET['id']) ? (int)$_GET['id'] : 0;
if ($intid <= 0) {
    echo "Missing id";
    exit;
}

$sql = "
SELECT
    w.*,
    s.name AS source_name
FROM webhook_ssdi w
LEFT JOIN sources s ON s.token = w.source_token
WHERE w.intid = $intid
LIMIT 1
";

$res = mysqli_query($dbh, $sql);
if (!$res || mysqli_num_rows($res) === 0) {
    echo "Record not found";
    exit;
}

$r = mysqli_fetch_assoc($res);

$sourceName = $r['source_name'] ? $r['source_name'] : 'Unknown';

$inputJSON     = prettyJsonOrRaw($r['inputJSON'] ?? '');
$post_body     = prettyJsonOrRaw($r['post_body'] ?? '');
$post_response = prettyJsonOrRaw($r['post_response'] ?? '');
$getJSON       = prettyJsonOrRaw($r['getJSON'] ?? '');
$postJSON      = prettyJsonOrRaw($r['postJSON'] ?? '');
$post_body_infinity     = prettyJsonOrRaw($r['post_body_infinity'] ?? '');
$post_response_infinity = prettyJsonOrRaw($r['post_response_infinity'] ?? '');
$post_body_bm           = prettyJsonOrRaw($r['post_body_bm'] ?? '');
$post_response_bm       = prettyJsonOrRaw($r['post_response_bm'] ?? '');



?>

<table width="1400" border="0" align="center" cellpadding="15">
<tr>
<td class="arial16grey"><strong>Webhook SSDI Log - Details</strong></td>
</tr>

<tr>
<td>

<a href="index.php?sc=webhook_ssdi">← Back to logs</a>
<br><br>

<style>
#myTable th,
#myTable td {
    border: 1px solid #000;
}

#myTable {
    border-collapse: collapse;
    border-spacing: 0;
}
</style>

<table id="myTable" width="1400" cellpadding="5">
<tr><td width="220"><b>ID</b></td><td><?=h($r['intid'])?></td></tr>
<tr><td><b>Date</b></td><td><?=h($r['date'])?></td></tr>
<tr><td><b>Timestamp</b></td><td><?=h($r['timestamp']) . " - " .date("H:i",$r['timestamp']); ?></td></tr>
<tr><td><b>Source</b></td><td><?=h($sourceName)?></td></tr>
<tr><td><b>Status</b></td><td><?=h($r['status'])?></td></tr>

<tr><td><b>Phone</b></td><td><?=h($r['phone'])?></td></tr>
<tr><td><b>First Name</b></td><td><?=h($r['fname'])?></td></tr>
<tr><td><b>Last Name</b></td><td><?=h($r['lname'])?></td></tr>

<tr><td><b>Post to Client Date</b></td><td><?=h($r['post_date'])?></td></tr>
<tr><td><b>Post to Client Result</b></td><td><?=h($r['post_result'])?></td></tr>
<tr><td><b>Revenue</b></td><td><?=h($r['revenue'])?></td></tr>
<tr><td><b>Conversion</b></td><td><?=h($r['conversion'])?></td></tr>
<tr><td colspan=2 style="word-break: break-word; overflow-wrap: anywhere;">

<b>Data Received from Source</b><br>
<div style="border:1px solid #ccc; padding:10px; background:#f7f7f7; overflow:auto; max-height:350px;"><?=h(base64_decode($inputJSON))?></div>

<b>Post Body to Lisa</b><br>
<div style="border:1px solid #ccc; padding:10px; background:#f7f7f7; overflow:auto; max-height:350px;"><?=h((base64_decode($post_body)))?></div>

<b>Post Response from Lisa</b><br>
<div style="border:1px solid #ccc; padding:10px; background:#f7f7f7; overflow:auto; max-height:350px;"><?=h(base64_decode($post_response))?></div>

<b>Post Body to Infinity</b><br>
<div style="border:1px solid #ccc; padding:10px; background:#f7f7f7; overflow:auto; max-height:350px;"><?=h((base64_decode($post_body_infinity)))?></div>

<b>Post Response from Infinity</b><br>
<div style="border:1px solid #ccc; padding:10px; background:#f7f7f7; overflow:auto; max-height:350px;"><?=h(base64_decode($post_response_infinity))?></div>

<b>Post Body to Infinity2</b><br>
<div style="border:1px solid #ccc; padding:10px; background:#f7f7f7; overflow:auto; max-height:350px;"><?=h(base64_decode($post_body_bm))?></div>

<b>Post Response from Infinity2</b><br>
<div style="border:1px solid #ccc; padding:10px; background:#f7f7f7; overflow:auto; max-height:350px;"><?=h(base64_decode($post_response_bm))?></div>



<? if ($getJSON !== '') { ?>
<b>getJSON</b><br>
<div style="border:1px solid #ccc; padding:10px; background:#f7f7f7; overflow:auto; max-height:350px;"><?=h($getJSON)?></div>
<? } ?>

<? if ($postJSON !== '') { ?>
<b>postJSON</b><br>
<div style="border:1px solid #ccc; padding:10px; background:#f7f7f7; overflow:auto; max-height:350px;"><?=h($postJSON)?></div>
<? } ?>
</td></tr>
</table>

</td>
</tr>
</table>