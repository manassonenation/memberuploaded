<?php
include 'db.php';

$error = '';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $login_id = trim($_POST['login_id']);
    $password = trim($_POST['password']);
    
    // Normalize string spaces if typed with spaces
    $clean_id = str_replace(' ', '', $login_id);
    
    if ($clean_id === 'MNS90003' && $password === 'manass24') {
        $_SESSION['user_role'] = 'uploader';
        header('Location: uploader.php');
        exit;
    } elseif ($clean_id === 'MNS90003' && $password === 'M@ryam24') {
        $_SESSION['user_role'] = 'admin';
        header('Location: admin.php');
        exit;
    } else {
        $error = 'Invalid Login ID or Password Configuration.';
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Manass One Nation - Login</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
<link rel="shortcut icon" href="logo/001.png" type="image/x-icon">
<style>
    body{
        background-image:url(logo/002.png);
        background-repeat:no-repeat;
        background-position:center;
        background-size:cover;
        background-attachment: fixed;
        box-shadow:0 4px 20px rgba(0,0,0,0.2);
       
    }
</style>
</head>
<body class="bg-light">
<div class="container d-flex justify-content-center align-items-center vh-100">
    <div class="card p-4 shadow" style="width: 400px;">
        <h3 class="text-center text-primary mb-3">MANASS ONE NATION</h3>
        <p class="text-muted text-center text-xs">Kaduna State Regus Youth Empowerment</p>
        <hr>
        <?php if($error): ?>
            <div class="alert alert-danger"><?= $error ?></div>
        <?php endif; ?>
        <form method="POST">
            <div class="mb-3">
                <label class="form-label">Login ID</label>
                <input type="text" name="login_id" class="form-control" placeholder="e.g. MNS90009" required>
            </div>
            <div class="mb-3">
                <label class="form-label">Password</label>
                <input type="password" name="password" class="form-control" placeholder="e.g. mmmmssss" required>
            </div>
            <button type="submit" class="btn btn-primary w-100">Access Portal</button>
        </form>
    </div>
</div>
</body>
</html>