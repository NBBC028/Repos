<?php
require_once 'includes/session.php';
require_once 'includes/db.php';
require_once 'includes/functions.php';

// Check if user is logged in
if (!is_logged_in() || $_SESSION['role'] !== 'student') {
    $_SESSION['message'] = "You must be logged in as a student to request full papers.";
    $_SESSION['message_type'] = "warning";
    header("Location: login.php");
    exit;
}

// Process form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Validate inputs
    $research_id = isset($_POST['research_id']) ? (int)$_POST['research_id'] : 0;
    $reason = isset($_POST['reason']) ? sanitize_input($_POST['reason']) : '';
    
    // Validate research ID
    if ($research_id <= 0) {
        $_SESSION['message'] = "Invalid research paper selected.";
        $_SESSION['message_type'] = "danger";
        header("Location: student/dashboard.php");
        exit;
    }
    
    // Validate reason
    if (empty($reason)) {
        $_SESSION['message'] = "Please provide a reason for your request.";
        $_SESSION['message_type'] = "danger";
        header("Location: request_full_paper.php?id=" . $research_id);
        exit;
    }
    
    // Check if research exists
    $stmt = $conn->prepare("SELECT title FROM research WHERE id = ?");
    $stmt->bind_param("i", $research_id);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($result->num_rows === 0) {
        $_SESSION['message'] = "Research paper not found.";
        $_SESSION['message_type'] = "danger";
        header("Location: student/dashboard.php");
        exit;
    }
    
    $research = $result->fetch_assoc();
    
    // Check if user already has a pending request for this research
    $stmt = $conn->prepare("SELECT id FROM requests WHERE research_id = ? AND requester_id = ? AND status = 'pending'");
    $stmt->bind_param("ii", $research_id, $_SESSION['user_id']);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($result->num_rows > 0) {
        $_SESSION['message'] = "You already have a pending request for this research paper.";
        $_SESSION['message_type'] = "warning";
        header("Location: student/dashboard.php");
        exit;
    }
    
    // Insert request into database
    $stmt = $conn->prepare("INSERT INTO requests (research_id, requester_name, requester_id, requester_section, reason, status, created_at) VALUES (?, ?, ?, ?, ?, 'pending', NOW())");
    $stmt->bind_param("iisss", $research_id, $_SESSION['full_name'], $_SESSION['user_id'], $_SESSION['section'], $reason);
    
    if ($stmt->execute()) {
        // Create notification for admin
        $notification_message = "New full paper request for '" . $research['title'] . "' from " . $_SESSION['full_name'];
        $stmt = $conn->prepare("INSERT INTO notifications (user_id, message, created_at) VALUES (1, ?, NOW())");
        $stmt->bind_param("s", $notification_message);
        $stmt->execute();
        
        $_SESSION['message'] = "Your request has been submitted successfully. You will be notified once it's approved.";
        $_SESSION['message_type'] = "success";
    } else {
        $_SESSION['message'] = "Error submitting your request. Please try again.";
        $_SESSION['message_type'] = "danger";
    }
    
    header("Location: student/dashboard.php");
    exit;
}

// Get research ID from URL
$research_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

if ($research_id <= 0) {
    $_SESSION['message'] = "Invalid research paper selected.";
    $_SESSION['message_type'] = "danger";
    header("Location: student/dashboard.php");
    exit;
}

// Get research details
$stmt = $conn->prepare("SELECT title, authors FROM research WHERE id = ?");
$stmt->bind_param("i", $research_id);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows === 0) {
    $_SESSION['message'] = "Research paper not found.";
    $_SESSION['message_type'] = "danger";
    header("Location: student/dashboard.php");
    exit;
}

$research = $result->fetch_assoc();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Request Full Paper - NEUST Repository</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
</head>
<body class="bg-light">
    <div class="container py-5">
        <div class="row justify-content-center">
            <div class="col-md-8">
                <div class="card shadow">
                    <div class="card-header bg-primary text-white">
                        <h4 class="mb-0">Request Full Paper Access</h4>
                    </div>
                    <div class="card-body">
                        <h5 class="card-title"><?= htmlspecialchars($research['title']) ?></h5>
                        <p class="text-muted">Authors: <?= htmlspecialchars($research['authors']) ?></p>
                        
                        <hr>
                        
                        <form action="request_full_paper.php" method="POST">
                            <input type="hidden" name="research_id" value="<?= $research_id ?>">
                            
                            <div class="mb-3">
                                <label for="reason" class="form-label">Reason for Request <span class="text-danger">*</span></label>
                                <textarea class="form-control" id="reason" name="reason" rows="4" required></textarea>
                                <div class="form-text">Please explain why you need access to the full paper.</div>
                            </div>
                            
                            <div class="d-flex justify-content-between">
                                <a href="student/dashboard.php" class="btn btn-secondary">
                                    <i class="fas fa-arrow-left"></i> Back
                                </a>
                                <button type="submit" class="btn btn-primary">
                                    <i class="fas fa-paper-plane"></i> Submit Request
                                </button>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>