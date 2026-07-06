<?php
include 'db.php';

// Strict Admin Security Check
if (!isset($_SESSION['user_role']) || $_SESSION['user_role'] !== 'admin') {
    header('Location: login.php');
    exit;
}

$action = $_GET['action'] ?? '';

// ACTION 1: DATABASE SQL BACKUP
if ($action === 'sql') {
    $filename = "manass_db_backup_" . date("Y-m-d_H-i-s") . ".sql";
    
    header('Content-Type: application/octet-stream');
    header('Content-Disposition: attachment; filename="' . $filename . '"');
    
    echo "-- MANASS Portal Database Backup\n";
    echo "-- Generated: " . date("Y-m-d H:i:s") . "\n\n";
    
    // Backup the Site Settings Table structure & data
    echo "DROP TABLE IF EXISTS site_settings;\n";
    echo "CREATE TABLE site_settings (status VARCHAR(50) DEFAULT 'open');\n";
    $status_check = $pdo->query("SELECT status FROM site_settings LIMIT 1")->fetchColumn();
    echo "INSERT INTO site_settings (status) VALUES ('" . ($status_check ?: 'open') . "');\n\n";
    
    // Backup Members Data
    echo "DROP TABLE IF EXISTS members;\n";
    // Quick fallback table scheme recreation string
    echo "CREATE TABLE members (
        id INT AUTO_INCREMENT PRIMARY KEY, app_number VARCHAR(100), first_name VARCHAR(100), 
        middle_name VARCHAR(100), last_name VARCHAR(100), passport VARCHAR(255), 
        state_of_origin VARCHAR(100), lga_of_origin VARCHAR(100), home_address TEXT, 
        tribe VARCHAR(100), nationality VARCHAR(100), gender VARCHAR(20), dob DATE, 
        nin VARCHAR(50), phone VARCHAR(50), email VARCHAR(100), full_address TEXT, 
        blood_group VARCHAR(10), home_residential VARCHAR(255), area_command VARCHAR(100), 
        guarantor_name VARCHAR(100), guarantor_phone VARCHAR(50), guarantor_address TEXT, 
        status VARCHAR(50) DEFAULT 'pending'
    );\n\n";
    
    $stmt = $pdo->query("SELECT * FROM members");
    while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
        $keys = array_keys($row);
        $values = array_values($row);
        
        $escaped_values = array_map(function($val) use ($pdo) {
            return $val === null ? "NULL" : $pdo->quote($val);
        }, $values);
        
        echo "INSERT INTO members (" . implode(", ", $keys) . ") VALUES (" . implode(", ", $escaped_values) . ");\n";
    }
    exit;
}

// ACTION 2: PRINTABLE MEMBERS LIST (SAVE TO PDF)
if ($action === 'pdf_list') {
    $stmt = $pdo->query("SELECT app_number, first_name, middle_name, last_name, gender, phone, area_command, status FROM members ORDER BY id DESC");
    $members = $stmt->fetchAll(PDO::FETCH_ASSOC);
    ?>
    <!DOCTYPE html>
    <html lang="en">
    <head>
        <meta charset="UTF-8">
        <title>MANASS Member Directory Backup</title>
        <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
        <style>
            @media print {
                .no-print { display: none; }
                body { padding: 0; background-color: #fff; }
                .table { width: 100%; border-collapse: collapse; }
            }
        </style>
    </head>
    <body class="bg-white p-4">
        <div class="container-fluid">
            <div class="d-flex justify-content-between align-items-center mb-4 pb-2 border-bottom">
                <div>
                    <h2 class="fw-bold text-uppercase m-0">MANASS One Nation</h2>
                    <p class="text-muted m-0">Official Registered Members Backup Registry — Exported on <?php echo date('d-M-Y H:i'); ?></p>
                </div>
                <div class="no-print">
                    <button onclick="window.print();" class="btn btn-primary px-4 fw-bold">💾 Save as PDF / Print List</button>
                    <a href="admin.php" class="btn btn-outline-secondary ms-2">Back to Admin</a>
                </div>
            </div>

            <table class="table table-bordered table-striped align-middle">
                <thead class="table-dark">
                    <tr>
                        <th>#</th>
                        <th>App Number</th>
                        <th>Full Name</th>
                        <th>Gender</th>
                        <th>Phone Number</th>
                        <th>Area Command</th>
                        <th>Status</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($members)): ?>
                        <tr><td colspan="7" class="text-center py-4">No member data exists in system database.</td></tr>
                    <?php else: $i = 1; foreach ($members as $m): ?>
                        <tr>
                            <td><?php echo $i++; ?></td>
                            <td class="fw-bold"><?php echo htmlspecialchars($m['app_number']); ?></td>
                            <td><?php echo htmlspecialchars($m['first_name'] . ' ' . $m['middle_name'] . ' ' . $m['last_name']); ?></td>
                            <td><?php echo htmlspecialchars($m['gender']); ?></td>
                            <td><?php echo htmlspecialchars($m['phone']); ?></td>
                            <td><?php echo htmlspecialchars($m['area_command']); ?></td>
                            <td>
                                <span class="badge <?php echo $m['status'] === 'approved' ? 'bg-success' : 'bg-warning text-dark'; ?>">
                                    <?php echo ucfirst($m['status']); ?>
                                </span>
                            </td>
                        </tr>
                    <?php endforeach; endif; ?>
                </tbody>
            </table>
        </div>
    </body>
    </html>
    <?php
    exit;
}
?>