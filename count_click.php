<?php
date_default_timezone_set('Asia/Bangkok');

$file = $_GET['file'] ?? '';
if(empty($file)) { header("Location: index.php"); exit(); }

// Update click_count.txt (legacy totals — structure unchanged)
$countFile = "click_count.txt";
$data = file_exists($countFile) ? (json_decode(file_get_contents($countFile), true) ?? []) : [];
$data[$file] = ($data[$file] ?? 0) + 1;
file_put_contents($countFile, json_encode($data));

// Also append click_log.json (date, time, month, year)
$logFile = "click_log.json";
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

header("Location: " . $file);
exit;
