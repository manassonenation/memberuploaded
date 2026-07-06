<?php
if (session_status() == PHP_SESSION_NONE) {
    session_start();
}

$host = 'localhost';
$dbname = 'manass_db';
$username = 'root'; 
$password = '';     

try {
    $pdo = new PDO("mysql:host=$host;dbname=$dbname;charset=utf8", $username, $password);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
} catch (PDOException $e) {
    die("Database connection failed: " . $e->getMessage());
}

// Fetch Global Website Status with an absolute fallback to avoid line 13 warnings
$site_status = 'open'; 
try {
    $stmt = $pdo->query("SELECT site_status FROM system_settings WHERE id = 1");
    $settings = $stmt->fetch(PDO::FETCH_ASSOC);
    if ($settings && isset($settings['site_status'])) {
        $site_status = $settings['site_status'];
    } else {
        // Auto-create row if it's missing
        $pdo->query("INSERT IGNORE INTO system_settings (id, site_status) VALUES (1, 'open')");
    }
} catch (PDOException $e) {
    // Keep default 'open' if things are rocky
}

$current_script = basename($_SERVER['SCRIPT_NAME']);
$user_role = isset($_SESSION['user_role']) ? $_SESSION['user_role'] : '';

// Enforce Site Visibility status rules ONLY for regular uploaders or visitors
if ($user_role !== 'admin' && $current_script !== 'login.php' && $current_script !== 'logout.php') {
    if ($site_status === 'closed') {
        die("<div style='text-align:center; margin-top:100px; font-family:sans-serif;'><h1>The web application is closed.</h1></div>");
    } elseif ($site_status === 'maintenance') {
        die("<div style='text-align:center; margin-top:100px; font-family:sans-serif;'><h1>The site is under maintenance.</h1><p>Please check back later.</p></div>");
    }
}
?>