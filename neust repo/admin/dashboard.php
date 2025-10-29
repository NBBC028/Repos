<?php
require_once '../includes/session.php';
require_once '../includes/db.php';

// Restrict access to admin only
restrict_access(['admin']);

// Handle research approval
if (isset($_GET['approve']) && !empty($_GET['approve'])) {
    $research_id = (int)$_GET['approve'];
    $stmt = $conn->prepare("UPDATE research SET status = 'public' WHERE id = ?");
    $stmt->bind_param("i", $research_id);
    $stmt->execute();
    $_SESSION['message'] = "Research approved successfully.";
    $_SESSION['message_type'] = "success";
    header("Location: dashboard.php");
    exit;
}

// Handle research delete
if (isset($_GET['delete']) && !empty($_GET['delete'])) {
    $research_id = (int)$_GET['delete'];
    $stmt = $conn->prepare("DELETE FROM research WHERE id = ?");
    $stmt->bind_param("i", $research_id);
    $stmt->execute();
    $_SESSION['message'] = "Research deleted successfully.";
    $_SESSION['message_type'] = "danger";
    header("Location: dashboard.php");
    exit;
}

// Handle user verification
if (isset($_GET['verify_user']) && !empty($_GET['verify_user'])) {
    $user_id = (int)$_GET['verify_user'];
    $stmt = $conn->prepare("UPDATE users SET is_verified = 1 WHERE id = ?");
    $stmt->bind_param("i", $user_id);
    $stmt->execute();
    $_SESSION['message'] = "User verified successfully.";
    $_SESSION['message_type'] = "success";
    header("Location: dashboard.php");
    exit;
}

// Handle user rejection
if (isset($_GET['reject_user']) && !empty($_GET['reject_user'])) {
    $user_id = (int)$_GET['reject_user'];
    $stmt = $conn->prepare("DELETE FROM users WHERE id = ?");
    $stmt->bind_param("i", $user_id);
    $stmt->execute();
    $_SESSION['message'] = "User rejected and removed.";
    $_SESSION['message_type'] = "danger";
    header("Location: dashboard.php");
    exit;
}

// Statistics
$total_research  = $conn->query("SELECT COUNT(*) as count FROM research")->fetch_assoc()['count'];
$total_users     = $conn->query("SELECT COUNT(*) as count FROM users")->fetch_assoc()['count'];
$total_faculty   = $conn->query("SELECT COUNT(*) as count FROM users WHERE role = 'faculty'")->fetch_assoc()['count'];
$total_students  = $conn->query("SELECT COUNT(*) as count FROM users WHERE role = 'student'")->fetch_assoc()['count'];

// Recent uploads with uploader info
$recent_uploads = $conn->query("
    SELECT r.id, r.title, r.authors, r.department, r.year_published, r.year_section,
           r.tags, r.file_path, r.status, r.created_at,
           r.uploaded_by, u.full_name AS uploader_name
    FROM research r
    LEFT JOIN users u ON r.uploaded_by = u.id
    ORDER BY r.created_at DESC 
    LIMIT 10
");

// Top departments
$top_departments = $conn->query("
    SELECT department, COUNT(*) as count 
    FROM research 
    GROUP BY department 
    ORDER BY count DESC 
    LIMIT 5
");

// Pending users
$pending_users = $conn->query("
    SELECT id, full_name, role, year_section, email, 
           COALESCE(id_image, '') as id_image, 
           COALESCE(is_verified, 0) as is_verified, 
           created_at
    FROM users
    WHERE role IN ('faculty','student')
    ORDER BY created_at DESC
");
?>

<?php include '../includes/header.php'; ?>

<!-- Admin Actions -->
<div class="card mb-4">
    <div class="card-header bg-primary text-white">
        <h3 class="mb-0">Admin Actions</h3>
    </div>
    <div class="card-body">
        <div class="row">
            <div class="col-md-4 mb-3">
                <a href="manage_verification.php" class="btn btn-primary w-100 py-3">
                    <i class="fas fa-id-card me-2"></i> Manage Student Verifications
                    <?php $pending_verifications = $conn->query("SELECT COUNT(*) as count FROM users WHERE is_verified = 0")->fetch_assoc()['count']; ?>
                    <?php if ($pending_verifications > 0): ?>
                    <span class="badge bg-danger ms-2"><?= $pending_verifications ?></span>
                    <?php endif; ?>
                </a>
            </div>
            <div class="col-md-4 mb-3">
                <a href="manage_request.php" class="btn btn-primary w-100 py-3">
                    <i class="fas fa-file-alt me-2"></i> Manage Manuscript Requests
                    <?php 
                    $pending_requests = 0;
                    // Check if table exists before querying
                    $table_exists = $conn->query("SHOW TABLES LIKE 'requests'")->num_rows > 0;
                    if ($table_exists) {
                        $pending_requests = $conn->query("SELECT COUNT(*) as count FROM requests WHERE status = 'pending'")->fetch_assoc()['count'];
                    }
                    ?>
                    <?php if ($pending_requests > 0): ?>
                    <span class="badge bg-danger ms-2"><?= $pending_requests ?></span>
                    <?php endif; ?>
                </a>
            </div>
            <div class="col-md-4 mb-3">
                <a href="../views/upload_research.php" class="btn btn-primary w-100 py-3">
                    <i class="fas fa-upload me-2"></i> Upload New Research
                </a>
            </div>
        </div>
    </div>

</div>

<!-- Statistics -->
<div class="row">
    <?php
    $stats = [
        ["Total Research Papers", $total_research, "../views/search.php"],
        ["Total Users", $total_users, "../views/reports.php?report=users"],
        ["Faculty Members", $total_faculty, "../views/reports.php?report=faculty"],
        ["Students", $total_students, "../views/reports.php?report=students"]
    ];
    foreach ($stats as $stat): ?>
        <div class="col-md-3 mb-4">
            <div class="card text-white shadow-sm" style="background-color:#003366;">
                <div class="card-body text-center">
                    <h6 class="card-title"><?= $stat[0]; ?></h6>
                    <h2 class="fw-bold"><?= $stat[1]; ?></h2>
                    <a href="<?= $stat[2]; ?>" class="btn btn-light btn-sm mt-2">View</a>
                </div>
            </div>
        </div>
    <?php endforeach; ?>
</div>

<!-- Main Dashboard Sections -->
<div class="row">
    <div class="col-md-6 mb-4">
        <div class="card shadow-sm">
            <div class="card-header bg-primary text-white d-flex justify-content-between align-items-center">
                <h5>Research Uploads</h5>
                <a href="../views/search.php" class="btn btn-sm btn-light"><i class="fas fa-eye"></i> View All Uploads</a>
            </div>
            <div class="card-body">
                <div class="text-center mb-3">
                    <i class="fas fa-file-alt fa-3x text-primary"></i>
                </div>
                <h5 class="text-center">Manage Research Uploads</h5>
                <p class="text-muted text-center">View all research papers uploaded to the system</p>
                <a href="../views/search.php" class="btn btn-primary d-block w-100">View All Uploads</a>
            </div>
        </div>
    </div>

    <?php if ($_SESSION['role'] === 'admin' || $_SESSION['role'] === 'faculty'): ?>
    <div class="col-md-6 mb-4">
        <div class="card shadow-sm">
            <div class="card-header bg-primary text-white d-flex justify-content-between align-items-center">
                <h5>User Verification (Faculty & Students)</h5>
                <a href="#" class="btn btn-sm btn-light"><i class="fas fa-eye"></i> View All Users</a>
            </div>
            <div class="card-body">
                <div class="text-center mb-3">
                    <i class="fas fa-user-check fa-3x text-primary"></i>
                </div>
                <h5 class="text-center">Manage User Verifications</h5>
                <p class="text-muted text-center">Verify or reject user accounts in the system</p>
                <a href="#" class="btn btn-primary d-block w-100">View All Users</a>
            </div>
        </div>
    </div>
    <?php endif; ?>
</div>

<!-- Top Departments and Quick Actions -->
<div class="row">
    <div class="col-md-6 mb-4">
        <div class="card shadow-sm">
            <div class="card-header bg-primary text-white">
                <h5>Top Departments</h5>
            </div>
            <div class="card-body">
                <ul class="list-group">
                    <?php if ($top_departments->num_rows > 0): ?>
                        <?php while ($dept = $top_departments->fetch_assoc()): ?>
                            <li class="list-group-item d-flex justify-content-between align-items-center">
                                <?= htmlspecialchars($dept['department']); ?>
                                <span class="badge bg-primary rounded-pill"><?= $dept['count']; ?></span>
                            </li>
                        <?php endwhile; ?>
                    <?php else: ?>
                        <li class="list-group-item">No departments found.</li>
                    <?php endif; ?>
                </ul>
            </div>
        </div>
    </div>

    <div class="col-md-6 mb-4">
        <div class="card shadow-sm">
            <div class="card-header text-white" style="background-color:#003366;">
                <h5>Quick Actions</h5>
            </div>
            <div class="card-body d-grid gap-2">
                <a href="../views/upload_research.php" class="btn btn-primary"><i class="fas fa-upload"></i> Upload Research</a>
                <a href="../views/reports.php" class="btn btn-primary"><i class="fas fa-chart-bar"></i> Generate Reports</a>
                <a href="../views/search.php" class="btn btn-primary"><i class="fas fa-search"></i> Advanced Search</a>
            </div>
        </div>
    </div>
</div>

<!-- ID Modal (Single version only) -->
<div class="modal fade" id="idModal" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered modal-lg">
    <div class="modal-content">
      <div class="modal-header bg-primary text-white">
        <h5 class="modal-title">ID Preview</h5>
        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
      </div>
      <div class="modal-body text-center">
        <img src="" id="idModalImg" class="img-fluid rounded shadow" alt="ID Image">
      </div>
    </div>
  </div>
</div>

<script>
function showIdModal(imgPath) {
    document.getElementById("idModalImg").src = imgPath;
    var myModal = new bootstrap.Modal(document.getElementById('idModal'));
    myModal.show();
}
</script>

<?php include '../includes/footer.php'; ?>
