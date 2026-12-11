<?php
// Moodle's public URL is localhost so that it opens naturally in a
// participant's browser.  From this container localhost is the workbench,
// therefore this small local proxy connects to the Moodle service while
// retaining the public Host header required by Moodle's URL checks.

declare(strict_types=1);

$canonicalhost = getenv('MOODLE_CANONICAL_HOST') ?: 'localhost:8080';
$target = 'http://moodle' . ($_SERVER['REQUEST_URI'] ?? '/');
$method = $_SERVER['REQUEST_METHOD'] ?? 'GET';
$body = file_get_contents('php://input');

$forwardbody = $body;
// GitSync gives CURLOPT_POSTFIELDS an array, which makes its request
// multipart/form-data. PHP's built-in server has already parsed such a body
// by the time this router runs, so pass its fields (and any uploaded file) on
// as a freshly encoded multipart request.
$reencodemultipart = !empty($_POST) || !empty($_FILES);
if ($reencodemultipart) {
    $forwardbody = [];
    $flattenfields = static function (array $fields, string $prefix = '') use (&$flattenfields, &$forwardbody): void {
        foreach ($fields as $key => $value) {
            $name = $prefix === '' ? (string)$key : $prefix . '[' . $key . ']';
            if (is_array($value)) {
                $flattenfields($value, $name);
            } else {
                $forwardbody[$name] = $value;
            }
        }
    };
    $flattenfields($_POST);
    foreach ($_FILES as $field => $file) {
        if (is_string($file['tmp_name'] ?? null) && is_uploaded_file($file['tmp_name'])) {
            $forwardbody[$field] = new CURLFile(
                $file['tmp_name'],
                $file['type'] ?: 'application/octet-stream',
                $file['name']
            );
        }
    }
}

$headers = ['Host: ' . $canonicalhost];
foreach ($_SERVER as $name => $value) {
    if (!str_starts_with($name, 'HTTP_')) {
        continue;
    }
    $headername = str_replace('_', '-', substr($name, 5));
    if (in_array(strtolower($headername), ['host', 'connection', 'content-length', 'content-type'], true)) {
        continue;
    }
    $headers[] = $headername . ': ' . $value;
}
if (!$reencodemultipart && isset($_SERVER['CONTENT_TYPE'])) {
    $headers[] = 'Content-Type: ' . $_SERVER['CONTENT_TYPE'];
}

$responseheaders = [];
$curl = curl_init($target);
curl_setopt_array($curl, [
    CURLOPT_CUSTOMREQUEST => $method,
    CURLOPT_HTTPHEADER => $headers,
    CURLOPT_RETURNTRANSFER => true,
    CURLOPT_FOLLOWLOCATION => false,
    CURLOPT_HEADERFUNCTION => static function ($curl, string $line) use (&$responseheaders): int {
        $trimmed = trim($line);
        if ($trimmed !== '' && !str_starts_with($trimmed, 'HTTP/')) {
            $responseheaders[] = $trimmed;
        }
        return strlen($line);
    },
]);
if ($method !== 'GET' && $method !== 'HEAD') {
    curl_setopt($curl, CURLOPT_POSTFIELDS, $forwardbody);
}
$response = curl_exec($curl);
if ($response === false) {
    http_response_code(502);
    header('Content-Type: text/plain; charset=utf-8');
    echo 'Unable to reach Moodle: ' . curl_error($curl);
    curl_close($curl);
    exit;
}

http_response_code((int)curl_getinfo($curl, CURLINFO_RESPONSE_CODE));
foreach ($responseheaders as $header) {
    $lower = strtolower($header);
    if (str_starts_with($lower, 'connection:') || str_starts_with($lower, 'transfer-encoding:') ||
            str_starts_with($lower, 'content-length:')) {
        continue;
    }
    header($header, false);
}
curl_close($curl);
echo $response;
