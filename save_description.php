<?php
session_start();
header("Content-Type: application/json; charset=utf-8");

$role = $_SESSION["role"] ?? "";
if (!isset($_SESSION["role"]) || !in_array($role, ["IT", "user"], true)) {
    http_response_code(403);
    echo json_encode(["ok" => false, "error" => "forbidden"]);
    exit;
}

$raw = file_get_contents("php://input");
$body = json_decode($raw, true);
if (!is_array($body)) {
    http_response_code(400);
    echo json_encode(["ok" => false, "error" => "invalid_json"]);
    exit;
}

$file = $body["file"] ?? "";
$description = $body["description"] ?? "";

if (!is_string($file) || !is_string($description)) {
    http_response_code(400);
    echo json_encode(["ok" => false, "error" => "invalid_payload"]);
    exit;
}

$file = str_replace(["\0", "\\\\"], ["", "\\"], $file);
$file = str_replace("\\", "/", $file);
if (strpos($file, "../") !== false || strpos($file, "..\\") !== false) {
    http_response_code(400);
    echo json_encode(["ok" => false, "error" => "invalid_path"]);
    exit;
}

$isPdf  = substr($file, 0, 4) === "pdf/";
$isWord = substr($file, 0, 5) === "word/";
if (!($isPdf || $isWord)) {
    http_response_code(400);
    echo json_encode(["ok" => false, "error" => "invalid_root"]);
    exit;
}

if ($role === "user" && !$isPdf) {
    http_response_code(403);
    echo json_encode(["ok" => false, "error" => "forbidden"]);
    exit;
}

$ext = strtolower(pathinfo($file, PATHINFO_EXTENSION));
if (!in_array($ext, ["pdf", "doc", "docx"], true)) {
    http_response_code(400);
    echo json_encode(["ok" => false, "error" => "invalid_type"]);
    exit;
}

$abs = __DIR__ . "/" . $file;
$real = realpath($abs);
if ($real === false || !is_file($real)) {
    http_response_code(404);
    echo json_encode(["ok" => false, "error" => "file_not_found"]);
    exit;
}

$baseRoot = __DIR__ . "/" . ($isPdf ? "pdf" : "word");
$baseReal = realpath($baseRoot);
if ($baseReal === false || strpos($real, $baseReal) !== 0) {
    http_response_code(400);
    echo json_encode(["ok" => false, "error" => "invalid_path"]);
    exit;
}

$description = trim(preg_replace('/\s+/u', ' ', $description));
if (mb_strlen($description, "UTF-8") > 240) {
    $description = mb_substr($description, 0, 240, "UTF-8");
}

$dbFile = __DIR__ . "/descriptions.json";
$fp = fopen($dbFile, "c+");
if (!$fp) {
    http_response_code(500);
    echo json_encode(["ok" => false, "error" => "open_failed"]);
    exit;
}

flock($fp, LOCK_EX);
$contents = stream_get_contents($fp);
$data = json_decode($contents ?: "{}", true);
if (!is_array($data)) $data = [];

if ($description === "") {
    unset($data[$file]);
} else {
    $data[$file] = $description;
}

ftruncate($fp, 0);
rewind($fp);
fwrite($fp, json_encode($data, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT));
fflush($fp);
flock($fp, LOCK_UN);
fclose($fp);

echo json_encode(["ok" => true, "file" => $file, "description" => $description], JSON_UNESCAPED_UNICODE);

