<?php
require_once 'includes/session.php';
require_once 'includes/db.php';
require_once 'includes/functions.php';

// Check if form is submitted
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Validate inputs
    $student_name = isset($_POST['student_name']) ? sanitize_input($_POST['student_name']) : '';
    $student_id = isset($_POST['student_id']) ? sanitize_input($_POST['student_id']) : '';
    $section = isset($_POST['section']) ? sanitize_input($_POST['section']) : '';
    $research_id = isset($_POST['research_id']) ? (int)$_POST['research_id'] : 0;
    
    // Validate file upload
    if (!isset($_FILES['id_photo']) || $_FILES['id_photo']['error'] !== UPLOAD_ERR_OK) {
        $_SESSION['message'] = "Please upload your ID photo.";
        $_SESSION['message_type'] = "danger";
        header("Location: student_verification.php?id=" . $research_id);
        exit;
    }
    
    // Process ID photo upload
    $upload_dir = 'uploads/ids/';
    if (!is_dir($upload_dir)) {
        mkdir($upload_dir, 0755, true);
    }
    
    $file_extension = pathinfo($_FILES['id_photo']['name'], PATHINFO_EXTENSION);
    $new_filename = 'id_' . uniqid() . '.' . $file_extension;
    $upload_path = $upload_dir . $new_filename;
    
    if (!move_uploaded_file($_FILES['id_photo']['tmp_name'], $upload_path)) {
        $_SESSION['message'] = "Failed to upload ID photo. Please try again.";
        $_SESSION['message_type'] = "danger";
        header("Location: student_verification.php?id=" . $research_id);
        exit;
    }
    
    // Insert verification request into database
    $stmt = $conn->prepare("INSERT INTO student_verification (student_name, student_id, section, id_photo, research_id, status, created_at) VALUES (?, ?, ?, ?, ?, 'pending', NOW())");
    $stmt->bind_param("ssssi", $student_name, $student_id, $section, $upload_path, $research_id);
    
    if ($stmt->execute()) {
        // Create notification for admin
        $notification_message = "New student verification request from " . $student_name . " (ID: " . $student_id . ")";
        $stmt = $conn->prepare("INSERT INTO notifications (user_id, message, type, created_at) VALUES (1, ?, 'verification_request', NOW())");
        $stmt->bind_param("s", $notification_message);
        $stmt->execute();
        
        $_SESSION['message'] = "Your verification request has been submitted. You will be notified once it's approved.";
        $_SESSION['message_type'] = "success";
        header("Location: index.php");
        exit;
    } else {
        $_SESSION['message'] = "Failed to submit verification request. Please try again.";
        $_SESSION['message_type'] = "danger";
        header("Location: student_verification.php?id=" . $research_id);
        exit;
    }
} else {
    // Redirect if accessed directly
    header("Location: index.php");
    exit;
}
?>