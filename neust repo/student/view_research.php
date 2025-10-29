<?php
require_once '../includes/session.php';
require_once '../includes/db.php';
require_once '../includes/functions.php';

// Check if user is logged in as student
if (!is_logged_in() || $_SESSION['role'] !== 'student') {
    $_SESSION['message'] = "You must be logged in as a student to view this page.";
    $_SESSION['message_type'] = "warning";
    header("Location: ../login.php");
    exit;
}

// Validate ID
if (!isset($_GET['id']) || empty($_GET['id'])) {
    header("Location: dashboard.php");
    exit;
}

$id = (int)$_GET['id'];
$user_id = $_SESSION['user_id'];

// Check if user has approved request for this research
$stmt = $conn->prepare("SELECT * FROM requests WHERE research_id = ? AND requester_id = ? AND status = 'approved'");
$stmt->bind_param("ii", $id, $user_id);
$stmt->execute();
$request_result = $stmt->get_result();

$has_access = ($request_result->num_rows > 0);

// Get research details
$stmt = $conn->prepare("SELECT * FROM research WHERE id = ?");
$stmt->bind_param("i", $id);
$stmt->execute();
$research = $stmt->get_result()->fetch_assoc();

if (!$research) {
    $_SESSION['message'] = "Research not found.";
    $_SESSION['message_type'] = "danger";
    header("Location: dashboard.php");
    exit;
}

$file_path = "../" . htmlspecialchars($research['file_path']);
$file_ext = strtolower(pathinfo($file_path, PATHINFO_EXTENSION));
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title><?= htmlspecialchars($research['title']); ?> | NEUST Repository</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
</head>
<body style="background-color:#f5f7fa;">
    <div class="container-fluid p-4">
        <div class="d-flex justify-content-between align-items-center mb-4">
            <h4 class="text-primary fw-bold"><?= htmlspecialchars($research['title']); ?></h4>
            <a href="dashboard.php" class="btn btn-secondary">
                <i class="fas fa-arrow-left"></i> Back to Dashboard
            </a>
        </div>

        <div class="card shadow-sm p-4">
            <div class="row mb-3">
                <div class="col-md-6">
                    <p><strong>Author(s):</strong> <?= htmlspecialchars($research['authors']); ?></p>
                    <p><strong>Department:</strong> <?= htmlspecialchars($research['department']); ?></p>
                </div>
                <div class="col-md-6">
                    <p><strong>Year Published:</strong> <?= htmlspecialchars($research['year_published']); ?></p>
                    <p><strong>Tags:</strong> <?= htmlspecialchars($research['tags']); ?></p>
                </div>
            </div>

            <hr>

            <?php if ($has_access): ?>
                <div class="text-center mb-3">
                    <h5><strong>Full Research Paper</strong></h5>
                    <div class="alert alert-success">
                        <i class="fas fa-check-circle"></i> Your request for full access has been approved.
                    </div>
                </div>

                <?php if ($file_ext === 'pdf'): ?>
                    <iframe src="<?= $file_path; ?>" width="100%" height="700px" style="border:1px solid #ccc;"></iframe>
                <?php elseif (in_array($file_ext, ['doc', 'docx'])): ?>
                    <iframe src="https://view.officeapps.live.com/op/embed.aspx?src=<?= urlencode('http://localhost/NEUST_REPOSITORY_SYSTEM/' . $file_path); ?>"
                            width="100%" height="700px" style="border:1px solid #ccc;"></iframe>
                <?php else: ?>
                    <div class="text-center">
                        <p>Preview not available. <a href="<?= $file_path; ?>" target="_blank" class="btn btn-primary btn-sm">Download File</a></p>
                    </div>
                <?php endif; ?>
            <?php else: ?>
                <div class="text-center mb-3">
                    <h5><strong>Abstract</strong></h5>
                    <div class="alert alert-warning">
                        <i class="fas fa-exclamation-triangle"></i> You don't have access to the full paper yet. Please request access from the dashboard.
                    </div>
                </div>
                
                <div class="card mb-4">
                    <div class="card-body">
                        <h6 class="card-subtitle mb-2 text-muted">Abstract</h6>
                        <p><?= nl2br(htmlspecialchars($research['abstract'])); ?></p>
                    </div>
                </div>
                
                <div class="text-center">
                    <a href="../request_full_paper.php?id=<?= $id ?>" class="btn btn-primary">
                        <i class="fas fa-file-alt"></i> Request Full Paper Access
                    </a>
                </div>
            <?php endif; ?>
        </div>
    </div>
    
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>