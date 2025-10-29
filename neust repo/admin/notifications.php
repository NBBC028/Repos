<?php
require_once '../includes/session.php';
require_once '../includes/db.php';
require_once '../includes/functions.php';

// Check if user is admin
if (!is_admin()) {
    $_SESSION['message'] = "You don't have permission to access this page.";
    $_SESSION['message_type'] = "danger";
    header("Location: ../index.php");
    exit;
}

// Mark all notifications as read
if (isset($_GET['mark_all_read'])) {
    $conn->query("UPDATE notifications SET is_read = 1 WHERE is_read = 0");
    $_SESSION['message'] = "All notifications marked as read.";
    $_SESSION['message_type'] = "success";
    header("Location: notifications.php");
    exit;
}

// Mark single notification as read
if (isset($_GET['mark_read']) && is_numeric($_GET['mark_read'])) {
    $notification_id = $_GET['mark_read'];
    mark_notification_as_read($notification_id);
    $_SESSION['message'] = "Notification marked as read.";
    $_SESSION['message_type'] = "success";
    header("Location: notifications.php");
    exit;
}

// Get all notifications
$query = "SELECT * FROM notifications ORDER BY created_at DESC";
$result = $conn->query($query);
$notifications = [];
while ($row = $result->fetch_assoc()) {
    $notifications[] = $row;
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Notifications - NEUST Repository</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0-alpha1/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <link rel="stylesheet" href="../assets/css/style.css">
</head>
<body>
    <?php include '../includes/navbar.php'; ?>

    <div class="container mt-4">
        <div class="row">
            <div class="col-md-12">
                <div class="card">
                    <div class="card-header d-flex justify-content-between align-items-center">
                        <h4>Notifications</h4>
                        <a href="notifications.php?mark_all_read=1" class="btn btn-sm btn-primary">Mark All as Read</a>
                    </div>
                    <div class="card-body">
                        <?php if (isset($_SESSION['message'])): ?>
                            <div class="alert alert-<?php echo $_SESSION['message_type']; ?> alert-dismissible fade show" role="alert">
                                <?php 
                                    echo $_SESSION['message']; 
                                    unset($_SESSION['message']);
                                    unset($_SESSION['message_type']);
                                ?>
                                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                            </div>
                        <?php endif; ?>

                        <?php if (count($notifications) > 0): ?>
                            <div class="list-group">
                                <?php foreach ($notifications as $notification): ?>
                                    <div class="list-group-item list-group-item-action <?php echo $notification['is_read'] ? '' : 'list-group-item-primary'; ?>">
                                        <div class="d-flex w-100 justify-content-between">
                                            <h5 class="mb-1">
                                                <?php if ($notification['type'] == 'verification'): ?>
                                                    <i class="fas fa-id-card text-primary me-2"></i>
                                                <?php elseif ($notification['type'] == 'request'): ?>
                                                    <i class="fas fa-file-alt text-success me-2"></i>
                                                <?php else: ?>
                                                    <i class="fas fa-bell text-info me-2"></i>
                                                <?php endif; ?>
                                                <?php echo $notification['message']; ?>
                                            </h5>
                                            <small><?php echo date('M d, g:i a', strtotime($notification['created_at'])); ?></small>
                                        </div>
                                        <div class="d-flex justify-content-between align-items-center mt-2">
                                            <a href="<?php echo $notification['type'] === 'verification' ? 'manage_verification.php' : 'manage_request.php'; ?>" class="btn btn-sm btn-outline-primary">
                                                View Details
                                            </a>
                                            <?php if (!$notification['is_read']): ?>
                                                <a href="notifications.php?mark_read=<?php echo $notification['id']; ?>" class="btn btn-sm btn-outline-secondary">
                                                    Mark as Read
                                                </a>
                                            <?php endif; ?>
                                        </div>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        <?php else: ?>
                            <div class="alert alert-info">No notifications found.</div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0-alpha1/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>