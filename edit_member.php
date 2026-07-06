<?php
include 'db.php';

if (!isset($_SESSION['user_role']) || $_SESSION['user_role'] !== 'admin') {
    header('Location: login.php');
    exit;
}

$id = isset($_GET['id']) ? intval($_GET['id']) : 0;
$stmt = $pdo->prepare("SELECT * FROM members WHERE id = ?");
$stmt->execute([$id]);
$member = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$member) {
    die("Member profile record not found.");
}

$message = '';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $passport_path = $member['passport'];
    
    // Check if new passport image is being provided
    if ($_FILES['passport']['name'] != '') {
        $target_dir = "uploads/";
        $passport_name = time() . '_' . basename($_FILES["passport"]["name"]);
        $target_file = $target_dir . $passport_name;
        if (move_uploaded_file($_FILES["passport"]["tmp_name"], $target_file)) {
            if (file_exists($passport_path)) { @unlink($passport_path); } // Clear old file
            $passport_path = $target_file;
        }
    }

    $stmt = $pdo->prepare("UPDATE members SET app_number=?, first_name=?, middle_name=?, last_name=?, passport=?, state_of_origin=?, lga_of_origin=?, home_address=?, tribe=?, nationality=?, gender=?, dob=?, nin=?, phone=?, email=?, full_address=?, blood_group=?, home_residential=?, area_command=?, guarantor_name=?, guarantor_phone=?, guarantor_address=? WHERE id=?");
    
    $stmt->execute([
        $_POST['app_number'], $_POST['first_name'], $_POST['middle_name'], $_POST['last_name'],
        $passport_path, $_POST['state_of_origin'], $_POST['lga_of_origin'], $_POST['home_address'],
        $_POST['tribe'], $_POST['nationality'], $_POST['gender'], $_POST['dob'],
        $_POST['nin'], $_POST['phone'], $_POST['email'], $_POST['full_address'],
        $_POST['blood_group'], $_POST['home_residential'], $_POST['area_command'],
        $_POST['guarantor_name'], $_POST['guarantor_phone'], $_POST['guarantor_address'], $id
    ]);
    
    header('Location: admin.php');
    exit;
}

$areas = ['Nasarawa', 'Angwan Ma\'azu', 'Kinkino', 'Rigasa', 'Barakallahu', 'Rigachikun', 'Ikra', 'Saminaka', 'Soba', 'Zaria'];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Edit Profile - MANASS</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="bg-light">
<div class="container my-5" style="max-width: 800px;">
    <div class="card p-4 shadow-sm">
        <div class="d-flex justify-content-between align-items-center mb-4">
            <h4 class="text-primary">Modify Member Information Record</h4>
            <a href="admin.php" class="btn btn-secondary btn-sm">Cancel & Return</a>
        </div>
        <form method="POST" enctype="multipart/form-data" class="row g-3">
            <div class="col-md-4"><label class="form-label">Application Number</label><input type="text" name="app_number" class="form-control" value="<?= htmlspecialchars($member['app_number']) ?>" required></div>
            <div class="col-md-4"><label class="form-label">First Name</label><input type="text" name="first_name" class="form-control" value="<?= htmlspecialchars($member['first_name']) ?>" required></div>
            <div class="col-md-4"><label class="form-label">Middle Name</label><input type="text" name="middle_name" class="form-control" value="<?= htmlspecialchars($member['middle_name']) ?>"></div>
            <div class="col-md-4"><label class="form-label">Last Name</label><input type="text" name="last_name" class="form-control" value="<?= htmlspecialchars($member['last_name']) ?>" required></div>
            
            <div class="col-md-4"><label class="form-label">Update Passport Photo (Leave blank to keep current)</label><input type="file" name="passport" class="form-control" accept="image/*"></div>
            
            <div class="col-md-4"><label class="form-label">State of Origin</label><input type="text" name="state_of_origin" class="form-control" value="<?= htmlspecialchars($member['state_of_origin']) ?>"></div>
            <div class="col-md-4"><label class="form-label">LGA of Origin</label><input type="text" name="lga_of_origin" class="form-control" value="<?= htmlspecialchars($member['lga_of_origin']) ?>"></div>
            <div class="col-md-4"><label class="form-label">Tribe</label><input type="text" name="tribe" class="form-control" value="<?= htmlspecialchars($member['tribe']) ?>"></div>
            <div class="col-md-4"><label class="form-label">Nationality</label><input type="text" name="nationality" class="form-control" value="<?= htmlspecialchars($member['nationality']) ?>"></div>
            <div class="col-md-3"><label class="form-label">Gender</label><select name="gender" class="form-select"><option value="Male" <?= $member['gender']=='Male'?'selected':'' ?>>Male</option><option value="Female" <?= $member['gender']=='Female'?'selected':'' ?>>Female</option></select></div>
            <div class="col-md-3"><label class="form-label">Date of Birth</label><input type="date" name="dob" class="form-control" value="<?= $member['dob'] ?>"></div>
            <div class="col-md-3"><label class="form-label">NIN Number</label><input type="text" name="nin" class="form-control" value="<?= htmlspecialchars($member['nin']) ?>"></div>
            <div class="col-md-3"><label class="form-label">Phone Number</label><input type="text" name="phone" class="form-control" value="<?= htmlspecialchars($member['phone']) ?>"></div>
            <div class="col-md-4"><label class="form-label">Email Address</label><input type="email" name="email" class="form-control" value="<?= htmlspecialchars($member['email']) ?>"></div>
            <div class="col-md-4"><label class="form-label">Blood Group</label><input type="text" name="blood_group" class="form-control" value="<?= htmlspecialchars($member['blood_group']) ?>"></div>
            <div class="col-md-4"><label class="form-label">Area Command</label>
                <select name="area_command" class="form-select" required>
                    <?php foreach($areas as $area): ?>
                        <option value="<?= $area ?>" <?= $member['area_command']==$area?'selected':'' ?>><?= $area ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-6"><label class="form-label">Home Address</label><textarea name="home_address" class="form-control" rows="2"><?= htmlspecialchars($member['home_address']) ?></textarea></div>
            <div class="col-md-6"><label class="form-label">Full Address</label><textarea name="full_address" class="form-control" rows="2"><?= htmlspecialchars($member['full_address']) ?></textarea></div>
            <div class="col-md-12"><label class="form-label">Home of Residential Details</label><input type="text" name="home_residential" class="form-control" value="<?= htmlspecialchars($member['home_residential']) ?>"></div>
            
            <h5 class="mt-4 text-primary">Emergency / Guarantor Registration</h5>
            <div class="col-md-4"><label class="form-label">Guarantor Full Name</label><input type="text" name="guarantor_name" class="form-control" value="<?= htmlspecialchars($member['guarantor_name']) ?>"></div>
            <div class="col-md-4"><label class="form-label">Guarantor Phone</label><input type="text" name="guarantor_phone" class="form-control" value="<?= htmlspecialchars($member['guarantor_phone']) ?>"></div>
            <div class="col-md-4"><label class="form-label">Guarantor Address</label><input type="text" name="guarantor_address" class="form-control" value="<?= htmlspecialchars($member['guarantor_address']) ?>"></div>
            
            <div class="col-12 mt-4"><button type="submit" class="btn btn-success w-100 py-2">Save Profile Updates</button></div>
        </form>
    </div>
</div>
</body>
</html>