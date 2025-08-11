<?php
// URL Detection Checker
// This file helps debug URL detection issues

echo "<!DOCTYPE html>";
echo "<html><head><title>URL Check</title>";
echo "<style>body{font-family:Arial,sans-serif;margin:20px;} .debug{background:#f9f9f9;padding:15px;border:1px solid #ddd;margin:10px 0;} .good{color:green;} .bad{color:red;}</style>";
echo "</head><body>";

echo "<h1>URL Detection Debug</h1>";

// Include config to test URL detection
require_once 'config/config.php';

echo "<div class='debug'>";
echo "<h3>Server Variables</h3>";
echo "HTTP_HOST: " . $_SERVER['HTTP_HOST'] . "<br>";
echo "SERVER_NAME: " . $_SERVER['SERVER_NAME'] . "<br>";
echo "SCRIPT_NAME: " . $_SERVER['SCRIPT_NAME'] . "<br>";
echo "REQUEST_URI: " . $_SERVER['REQUEST_URI'] . "<br>";
echo "DOCUMENT_ROOT: " . $_SERVER['DOCUMENT_ROOT'] . "<br>";
echo "HTTPS: " . (isset($_SERVER['HTTPS']) ? $_SERVER['HTTPS'] : 'not set') . "<br>";
echo "SERVER_PORT: " . $_SERVER['SERVER_PORT'] . "<br>";
echo "</div>";

echo "<div class='debug'>";
echo "<h3>Detected Configuration</h3>";
echo "BASE_URL: " . BASE_URL . "<br>";
echo "</div>";

echo "<div class='debug'>";
echo "<h3>Test Links</h3>";
$test_links = [
    'index.php',
    'login.php',
    'checkin.php',
    'admin/dashboard.php',
    'admin/events.php',
    'assets/css/style.css'
];

foreach ($test_links as $link) {
    $full_url = BASE_URL . $link;
    echo "Test: <a href='$full_url' target='_blank'>$link</a> → $full_url<br>";
}
echo "</div>";

echo "<div class='debug'>";
echo "<h3>File System Check</h3>";
$current_dir = __DIR__;
echo "Current directory: $current_dir<br>";
echo "Config exists: " . (file_exists('config/config.php') ? '<span class="good">✓</span>' : '<span class="bad">✗</span>') . "<br>";
echo "Index exists: " . (file_exists('index.php') ? '<span class="good">✓</span>' : '<span class="bad">✗</span>') . "<br>";
echo "Admin folder exists: " . (is_dir('admin') ? '<span class="good">✓</span>' : '<span class="bad">✗</span>') . "<br>";
echo "</div>";

echo "</body></html>";
?>
