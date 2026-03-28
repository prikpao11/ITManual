<?php
date_default_timezone_set('Asia/Bangkok');

$file = $_GET['file'] ?? '';
if(empty($file)) { header("Location: index.php"); exit(); }

// allow only pdf/word paths under this project
$file = str_replace(["\0", "\\\\"], ["", "\\"], $file);
$file = str_replace("\\", "/", $file);

// Basic validation: must be under pdf/ or word/ and not contain traversal
if(strpos($file, "../") !== false || strpos($file, "..\\") !== false){
    header("HTTP/1.1 400 Bad Request");
    exit("Invalid path");
}
$isPdf  = substr($file, 0, 4) === "pdf/";
$isWord = substr($file, 0, 5) === "word/";
if(!($isPdf || $isWord)){
    header("HTTP/1.1 400 Bad Request");
    exit("Invalid file");
}

$ext = strtolower(pathinfo($file, PATHINFO_EXTENSION));
if(!in_array($ext, ["pdf","doc","docx"], true)){
    header("HTTP/1.1 400 Bad Request");
    exit("Invalid file type");
}

$abs = __DIR__ . "/" . $file;
$real = realpath($abs);
if($real === false || !is_file($real)){
    header("HTTP/1.1 404 Not Found");
    exit("File not found");
}

$baseRoot = __DIR__ . "/" . ($isPdf ? "pdf" : "word");
$baseReal = realpath($baseRoot);
if($baseReal === false || strpos($real, $baseReal) !== 0){
    header("HTTP/1.1 400 Bad Request");
    exit("Invalid path");
}

// Update download_count.txt
$countFile = "download_count.txt";
$data = file_exists($countFile) ? (json_decode(file_get_contents($countFile), true) ?? []) : [];
$data[$file] = ($data[$file] ?? 0) + 1;
file_put_contents($countFile, json_encode($data));

// Append download_log.json (date/time/month/year)
$logFile = "download_log.json";
$logs = file_exists($logFile) ? (json_decode(file_get_contents($logFile), true) ?? []) : [];
$logs[] = [
    "file"  => $file,
    "name"  => pathinfo(basename($file), PATHINFO_FILENAME),
    "date"  => date("Y-m-d"),
    "time"  => date("H:i:s"),
    "month" => date("Y-m"),
    "year"  => date("Y"),
];
if(count($logs) > 50000) $logs = array_slice($logs, -50000);
file_put_contents($logFile, json_encode($logs, JSON_UNESCAPED_UNICODE));

// Send download
$downloadName = basename($real);
header("Content-Description: File Transfer");
header("Content-Type: application/octet-stream");
header('Content-Disposition: attachment; filename="' . str_replace('"', '', $downloadName) . '"');
header("Content-Length: " . filesize($real));
header("Cache-Control: private");
readfile($real);
exit;

