<?php
include 'db.php';

// 1. Strict Session Authentication Guard
if (!isset($_SESSION['user_role']) || ($_SESSION['user_role'] !== 'uploader' && $_SESSION['user_role'] !== 'admin')) {
    header('Location: login.php');
    exit;
}

// 2. STOPS UPLOADERS IMMEDIATELY IF ADMIN CLOSED OR SET TO MAINTENANCE
if ($_SESSION['user_role'] !== 'admin') {
    if ($site_status === 'closed') {
        die("
        <!DOCTYPE html>
        <html lang='en'>
        <head>
            <meta charset='UTF-8'>
            <title>Portal Closed - MANASS</title>
            <link href='https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css' rel='stylesheet'>
        </head>
        <body class='bg-light d-flex align-items-center vh-100'>
            <div class='container text-center'>
                <div class='card p-5 shadow-sm mx-auto' style='max-width: 600px; border-top: 5px solid #dc3545;'>
                    <h1 class='text-danger mb-3'>Web Application is Closed</h1>
                    <p class='text-muted fs-5'>The portal has been closed by the Administrator. We cannot upload any member data right now until the admin opens the site.</p>
                    <a href='logout.php' class='btn btn-outline-secondary mt-3'>Exit Portal</a>
                </div>
            </div>
        </body>
        </html>");
    } elseif ($site_status === 'maintenance') {
        die("
        <!DOCTYPE html>
        <html lang='en'>
        <head>
            <meta charset='UTF-8'>
            <title>Maintenance Mode - MANASS</title>
            <link href='https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css' rel='stylesheet'>
        </head>
        <body class='bg-light d-flex align-items-center vh-100'>
            <div class='container text-center'>
                <div class='card p-5 shadow-sm mx-auto' style='max-width: 600px; border-top: 5px solid #ffc107;'>
                    <h1 class='text-warning mb-3'>System Under Maintenance</h1>
                    <p class='text-muted fs-5'>The data collection portal is currently undergoing scheduled maintenance. Data uploading is locked until the admin removes this status.</p>
                    <a href='logout.php' class='btn btn-outline-secondary mt-3'>Exit Portal</a>
                </div>
            </div>
        </body>
        </html>");
    }
}

$message = '';

// Handle Member Entry Upload
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['upload_member'])) {
    $target_dir = "uploads/";
    if (!file_exists($target_dir)) { mkdir($target_dir, 0777, true); }
    
    $passport_name = time() . '_' . basename($_FILES["passport"]["name"]);
    $target_file = $target_dir . $passport_name;
    
    if (move_uploaded_file($_FILES["passport"]["tmp_name"], $target_file)) {
        $stmt = $pdo->prepare("INSERT INTO members (app_number, first_name, middle_name, last_name, passport, state_of_origin, lga_of_origin, home_address, tribe, nationality, gender, dob, nin, phone, email, full_address, blood_group, home_residential, area_command, guarantor_name, guarantor_phone, guarantor_address, status) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 'pending')");
        
        try {
            $stmt->execute([
                $_POST['app_number'], $_POST['first_name'], $_POST['middle_name'], $_POST['last_name'],
                $target_file, $_POST['state_of_origin'], $_POST['lga_of_origin'], $_POST['home_address'],
                $_POST['tribe'], $_POST['nationality'], $_POST['gender'], $_POST['dob'],
                $_POST['nin'], $_POST['phone'], $_POST['email'], $_POST['full_address'],
                $_POST['blood_group'], $_POST['home_residential'], $_POST['area_command'],
                $_POST['guarantor_name'], $_POST['guarantor_phone'], $_POST['guarantor_address']
            ]);
            
            if (isset($_GET['source']) && $_GET['source'] === 'admin') {
                header('Location: admin.php');
                exit;
            }
            
            $message = "<div class='alert alert-success'>Member profile uploaded successfully! Awaiting Admin Approval.</div>";
        } catch (PDOException $e) {
            $message = "<div class='alert alert-danger'>Error uploading: App Number might already exist.</div>";
        }
    } else {
        $message = "<div class='alert alert-danger'>Failed to upload passport photo.</div>";
    }
}

// Handle Search Query
$search_result = null;
if (isset($_GET['search_id']) && !empty($_GET['search_id'])) {
    $stmt = $pdo->prepare("SELECT * FROM members WHERE app_number = ?");
    $stmt->execute([$_GET['search_id']]);
    $search_result = $stmt->fetch(PDO::FETCH_ASSOC);
}

// Stats Queries
$male_count = $pdo->query("SELECT COUNT(*) FROM members WHERE gender='Male'")->fetchColumn();
$female_count = $pdo->query("SELECT COUNT(*) FROM members WHERE gender='Female'")->fetchColumn();

$areas = ['Nassarawa', 'Anguwan Muazu', 'Kinkinau', 'Rigasa', 'Barakallahu', 'Rigachikun', 'Ikra', 'Saminaka', 'Soba', 'Zaria'];
$area_stats = [];
foreach ($areas as $area) {
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM members WHERE area_command = ?");
    $stmt->execute([$area]);
    $area_stats[$area] = $stmt->fetchColumn();
}
?>
<style>
    img{
        width: 100px;
        height: 100px;
        border-radius: 10px;
    }
</style>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Uploader Dashboard - Manass One Nation</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="bg-light">
<nav class="navbar navbar-dark bg-primary px-3">
    <img src="logo/001.png" alt="logo">
    <span class="navbar-brand mb-0 h1">Manass One Nation Kaduna State Regus <span> Youth Empowerment </span>Portal (Data Entry)</span>
    <img src="logo/002.png" alt="logo">
    <a href="logout.php" class="btn btn-danger btn-sm">Log Out</a>
</nav>

<div class="container my-4">
    <?= $message ?>

    <!-- STATS DASHBOARD DISPLAY -->
    <div class="row text-center mb-4">
        <div class="col-md-3">
            <div class="card bg-white p-3 shadow-sm"><h5>Total Males</h5><h2 class="text-primary"><?= $male_count ?></h2></div>
        </div>
        <div class="col-md-3">
            <div class="card bg-white p-3 shadow-sm"><h5>Total Females</h5><h2 class="text-danger"><?= $female_count ?></h2></div>
        </div>
        <div class="col-md-6">
            <div class="card bg-white p-2 shadow-sm" style="max-height:105px; overflow-y:auto;">
                <h6>Area Command Summary Counts</h6>
                <div class="d-flex flex-wrap justify-content-center gap-2">
                    <?php foreach($area_stats as $name => $count): ?>
                        <span class="badge bg-secondary"><?= $name ?>: <?= $count ?></span>
                    <?php endforeach; ?>
                </div>
            </div>
        </div>
    </div>

    <!-- SEARCH MODULE -->
    <div class="card p-3 mb-4 shadow-sm">
        <h5>Search Registered Profile</h5>
        <form method="GET" class="row g-2">
            <div class="col-md-9">
                <input type="text" name="search_id" class="form-control" placeholder="Enter Member Application ID Number" value="<?= isset($_GET['search_id']) ? htmlspecialchars($_GET['search_id']) : '' ?>">
            </div>
            <div class="col-md-3">
                <button type="submit" class="btn btn-dark w-100">Search Profile</button>
            </div>
        </form>

        <?php if (isset($_GET['search_id'])): ?>
            <div class="mt-3 p-3 border rounded bg-white">
                <?php if ($search_result): ?>
                    <div class="row">
                        <div class="col-md-3 text-center">
                            <img src="<?= $search_result['passport'] ?>" class="img-thumbnail img-fluid mb-2" style="max-width:150px;">
                            <span class="badge bg-<?= $search_result['status']=='approved'?'success':($search_result['status']=='rejected'?'danger':'warning') ?>"><?= strtoupper($search_result['status']) ?></span>
                        </div>
                        <div class="col-md-9">
                            <h4><?= $search_result['first_name'].' '.$search_result['middle_name'].' '.$search_result['last_name'] ?></h4>
                            <p><strong>App ID:</strong> <?= $search_result['app_number'] ?> | <strong>NIN:</strong> <?= $search_result['nin'] ?> | <strong>Gender:</strong> <?= $search_result['gender'] ?></p>
                            <p><strong>Area Command:</strong> <?= $search_result['area_command'] ?> | <strong>Phone:</strong> <?= $search_result['phone'] ?></p>
                            <p><strong>Home Address:</strong> <?= $search_result['home_address'] ?></p>
                            <hr>
                            <h6>Guarantor / Emergency Details:</h6>
                            <p><strong>Name:</strong> <?= $search_result['guarantor_name'] ?> | <strong>Phone:</strong> <?= $search_result['guarantor_phone'] ?> | <strong>Address:</strong> <?= $search_result['guarantor_address'] ?></p>
                        </div>
                    </div>
                <?php else: ?>
                    <p class="text-danger mb-0">No profile matches found for that Application Number.</p>
                <?php endif; ?>
            </div>
        <?php endif; ?>
    </div>

    <!-- UPLOAD ENTRY FORM -->
    <div class="card p-4 shadow-sm">
        <h4 class="mb-3 text-secondary">Upload New Member Registration Details</h4>
        <form method="POST" enctype="multipart/form-data" class="row g-3">
            <input type="hidden" name="upload_member" value="1">
            <div class="col-md-4"><label class="form-label">Application Number *</label><input type="text" name="app_number" class="form-control" required></div>
            <div class="col-md-4"><label class="form-label">First Name *</label><input type="text" name="first_name" class="form-control" required></div>
            <div class="col-md-4"><label class="form-label">Middle Name</label><input type="text" name="middle_name" class="form-control"></div>
            <div class="col-md-4"><label class="form-label">Last Name *</label><input type="text" name="last_name" class="form-control" required></div>
            <div class="col-md-4"><label class="form-label">Passport Photo *</label><input type="file" name="passport" class="form-control" accept="image/*" required></div>
            <div class="col-md-4"><label class="form-label">State of Origin</label><select name="state_of_origin" class="form-select"><option value="Kaduna">Kaduna</option><option value="Other">Other State</option>
            


            
        </select></div>
            <div class="col-md-4"><label class="form-label">LGA of Origin</label><input type="text" name="lga_of_origin" class="form-control"></div>
            <div class="col-md-4"><label class="form-label">Tribe</label><input type="text" name="tribe" class="form-control"></div>
            <div class="col-md-4"><label class="form-label">Nationality</label><input type="text" name="nationality" class="form-control" value="Nigerian"></div>
            <div class="col-md-3"><label class="form-label">Gender</label><select name="gender" class="form-select"><option value="Male">Male</option><option value="Female">Female</option></select></div>
            <div class="col-md-3"><label class="form-label">Date of Birth</label><input type="date" name="dob" class="form-control"></div>
            <div class="col-md-3"><label class="form-label">NIN Number</label><input type="text" name="nin" class="form-control"></div>
            <div class="col-md-3"><label class="form-label">Phone Number</label><input type="text" name="phone" class="form-control"></div>
            <div class="col-md-4"><label class="form-label">Email Address</label><input type="email" name="email" class="form-control"></div>
            <div class="col-md-4"><label class="form-label">Blood Group</label><input type="text" name="blood_group" class="form-control" placeholder="e.g. O+"></div>
            <div class="col-md-4"><label class="form-label">Area Command *</label>
                <select name="area_command" class="form-select" required>
                    <?php foreach($areas as $area): ?><option value="<?= $area ?>"><?= $area ?></option><?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-6"><label class="form-label">Home Address</label><textarea name="home_address" class="form-control" rows="2"></textarea></div>
            <div class="col-md-6"><label class="form-label">Full Address</label><textarea name="full_address" class="form-control" rows="2"></textarea></div>
            <div class="col-md-12"><label class="form-label">Home of Residential Details</label><input type="text" name="home_residential" class="form-control"></div>
            
            <h5 class="mt-4 text-primary">Emergency / Guarantor Registration</h5>
            <div class="col-md-4"><label class="form-label">Guarantor Full Name</label><input type="text" name="guarantor_name" class="form-control"></div>
            <div class="col-md-4"><label class="form-label">Guarantor Phone</label><input type="text" name="guarantor_phone" class="form-control"></div>
            <div class="col-md-4"><label class="form-label">Guarantor Address</label><input type="text" name="guarantor_address" class="form-control"></div>
            
            <div class="col-12 mt-3"><button type="submit" class="btn btn-success w-100 py-2">Submit and Save Profile</button></div>
        </form>
    </div>
</div>
</body>
</html>