<?php
include 'db.php';

if (!isset($_SESSION['user_role']) || $_SESSION['user_role'] !== 'admin') {
    header('Location: login.php');
    exit;
}

$admin_msg = '';

// Handle System Controls Configuration Switch
if (isset($_POST['change_status'])) {
    $new_status = $_POST['change_status'];
    if (in_array($new_status, ['open', 'maintenance', 'closed'])) {
        $stmt = $pdo->prepare("UPDATE system_settings SET site_status = ? WHERE id = 1");
        $stmt->execute([$new_status]);
        $site_status = $new_status;
        $admin_msg = "<div class='alert alert-success'>System utility switch successfully updated to: <strong>".strtoupper($new_status)."</strong></div>";
    }
}

// Handle Approve / Reject / Delete Actions
if (isset($_GET['action']) && isset($_GET['id'])) {
    $id = intval($_GET['id']);
    if ($_GET['action'] === 'approve') {
        $stmt = $pdo->prepare("UPDATE members SET status = 'approved' WHERE id = ?");
        $stmt->execute([$id]);
    } elseif ($_GET['action'] === 'reject') {
        $stmt = $pdo->prepare("UPDATE members SET status = 'rejected' WHERE id = ?");
        $stmt->execute([$id]);
    } elseif ($_GET['action'] === 'delete') {
        // Fetch and remove old passport image file physically from disk
        $img_stmt = $pdo->prepare("SELECT passport FROM members WHERE id = ?");
        $img_stmt->execute([$id]);
        $img = $img_stmt->fetchColumn();
        if ($img && file_exists($img)) { @unlink($img); }
        
        $stmt = $pdo->prepare("DELETE FROM members WHERE id = ?");
        $stmt->execute([$id]);
        $admin_msg = "<div class='alert alert-danger'>Member account permanently deleted.</div>";
    }
    header('Location: admin.php');
    exit;
}

// Statistics calculations
$male_count = $pdo->query("SELECT COUNT(*) FROM members WHERE gender='Male'")->fetchColumn();
$female_count = $pdo->query("SELECT COUNT(*) FROM members WHERE gender='Female'")->fetchColumn();
$areas = ['Nassarawa', 'Anguwan Muazu', 'Kinkinau', 'Rigasa', 'Barakallahu', 'Rigachikun', 'Ikra', 'Saminaka', 'Soba', 'Zaria'];

$all_members = $pdo->query("SELECT * FROM members ORDER BY id DESC")->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Admin Dashboard Control - MANASS</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="bg-light">
<nav class="navbar navbar-dark bg-dark px-3">
    <span class="navbar-brand mb-0 h1">MANASS Master Admin Panel</span>
    <span class="text-warning">Status Mode: <strong><?= strtoupper($site_status) ?></strong></span>
    <a href="logout.php" class="btn btn-danger btn-sm">Log Out</a>
</nav>

<div class="container-fluid my-4">
    <?= $admin_msg ?>
    
    <div class="row">
        <!-- Site Action Switches Panel -->
        <div class="col-md-4 mb-4">
            <div class="card p-3 shadow-sm border-danger mb-3">
                <h5 class="text-danger">Core System Utilities Switches</h5>
                <hr>
                <form method="POST" class="d-flex flex-column gap-2">
                    <button type="submit" name="change_status" value="open" class="btn btn-outline-success <?= $site_status=='open'?'active':'' ?>">Online (Normal Operation Mode)</button>
                    <button type="submit" name="change_status" value="maintenance" class="btn btn-outline-warning <?= $site_status=='maintenance'?'active':'' ?>">Activate Maintenance Mode</button>
                    <button type="submit" name="change_status" value="closed" class="btn btn-outline-danger <?= $site_status=='closed'?'active':'' ?>">Shut Down & Close Application</button>
                </form>
            </div>

            <!-- SYSTEM DATA BACKUP & MAINTENANCE BOX -->
            <div class="card shadow-sm border-0 mb-3">
                <div class="card-header bg-dark text-white py-2">
                    <h6 class="card-title mb-0 d-flex align-items-center">
                        <span class="me-2">🗄️</span> System Security & Backups
                    </h6>
                </div>
                <div class="card-body bg-light p-3">
                    <p class="text-muted small mb-3">Protect your data repository. Regularly generate off-site backups to prevent operational loss.</p>
                    <div class="d-flex flex-column gap-2">
                        <a href="admin_backup_actions.php?action=sql" class="btn btn-sm btn-primary w-100 text-start d-flex justify-content-between align-items-center">
                            <span>📥 Database Backup (.SQL)</span>
                            <span class="badge bg-white text-primary">Get File</span>
                        </a>
                        <a href="admin_backup_actions.php?action=pdf_list" target="_blank" class="btn btn-sm btn-success w-100 text-start d-flex justify-content-between align-items-center">
                            <span>📄 Members Registry Document</span>
                            <span class="badge bg-white text-success">PDF List</span>
                        </a>
                    </div>
                </div>
            </div>
            
            <div class="card p-3 shadow-sm">
                <h5>Gender Distribution Demographics</h5>
                <table class="table table-sm text-center border">
                    <thead class="table-light"><tr><th>Gender</th><th>Registered Total</th></tr></thead>
                    <tbody>
                        <tr><td>Males</td><td><strong><?= $male_count ?></strong></td></tr>
                        <tr><td>Females</td><td><strong><?= $female_count ?></strong></td></tr>
                    </tbody>
                </table>
            </div>
        </div>

        <!-- Area Command Demographics List -->
        <div class="col-md-8 mb-4">
            <div class="card p-3 shadow-sm">
                <h5>Area Command Operational Metric Data</h5>
                <div class="row text-center mt-2">
                    <?php foreach($areas as $area): 
                        $stmt = $pdo->prepare("SELECT COUNT(*) FROM members WHERE area_command = ?");
                        $stmt->execute([$area]);
                        $c = $stmt->fetchColumn();
                    ?>
                    <div class="col-md-3 col-6 mb-2">
                        <div class="border p-2 bg-white rounded">
                            <small class="text-muted text-uppercase d-block"><?= $area ?></small>
                            <strong class="fs-5 text-dark"><?= $c ?></strong>
                        </div>
                    </div>
                    <?php endforeach; ?>
                </div>
            </div>
        </div>
    </div>

    <!-- Master Registry Table Data -->
    <div class="card p-3 shadow-sm">
        <div class="d-flex justify-content-between align-items-center mb-3">
            <h5>Master Membership Processing Database Table</h5>
            <a href="uploader.php?source=admin" class="btn btn-sm btn-primary">+ Direct Add New Member Profile</a>
        </div>
        <div class="table-responsive">
            <table class="table table-striped align-middle table-bordered text-sm">
                <thead class="table-dark">
                    <tr>
                        <th>Passport</th>
                        <th>App Number</th>
                        <th>Full Name</th>
                        <th>Gender</th>
                        <th>Area Command</th>
                        <th>Phone</th>
                        <th>Status</th>
                        <th>Actions Control</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if(empty($all_members)): ?><tr><td colspan="8" class="text-center">No registration submissions uploaded yet.</td></tr><?php endif; ?>
                    <?php foreach($all_members as $row): ?>
                    <tr>
                        <td><img src="<?= $row['passport'] ?>" style="width:45px; height:45px; object-fit:cover;" class="rounded border"></td>
                        <td><code><?= $row['app_number'] ?></code></td>
                        <td><?= htmlspecialchars($row['first_name'] . ' ' . $row['middle_name'] . ' ' . $row['last_name']) ?></td>
                        <td><?= $row['gender'] ?></td>
                        <td><?= $row['area_command'] ?></td>
                        <td><?= $row['phone'] ?></td>
                        <td>
                            <span class="badge bg-<?= $row['status']=='approved'?'success':($row['status']=='rejected'?'danger':'warning') ?>">
                                <?= strtoupper($row['status']) ?>
                            </span>
                        </td>
                        <td>
                            <div class="btn-group btn-group-sm">
                                <a href="admin.php?action=approve&id=<?= $row['id'] ?>" class="btn btn-success">Approve</a>
                                <a href="admin.php?action=reject&id=<?= $row['id'] ?>" class="btn btn-warning">Reject</a>
                                <a href="edit_member.php?id=<?= $row['id'] ?>" class="btn btn-primary">Edit</a>
                                <a href="admin.php?action=delete&id=<?= $row['id'] ?>" class="btn btn-danger" onclick="return confirm('Are you sure you want to delete this member profile permanently?');">Delete</a>
                            </div>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>
</body>
</html>