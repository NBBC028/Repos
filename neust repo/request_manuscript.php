<?php
require_once 'includes/session.php';
require_once 'includes/db.php';
require_once 'includes/functions.php';

// Handle manuscript request submission
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $research_id = (int)$_POST['research_id'];
    $requester_name = sanitize_input($_POST['requester_name']);
    $requester_id = sanitize_input($_POST['requester_id']);
    $requester_section = sanitize_input($_POST['requester_section']);
    $reason = sanitize_input($_POST['reason']);
    
    // Validate inputs
    if (empty($research_id) || empty($requester_name) || empty($requester_id) || empty($requester_section) || empty($reason)) {
        $_SESSION['message'] = "Please fill in all required fields.";
        $_SESSION['message_type'] = "danger";
        header("Location: search_result.php?id=" . $research_id);
        exit;
    }
    
    // Check if research exists
    $stmt = $conn->prepare("SELECT id FROM research WHERE id = ?");
    $stmt->bind_param("i", $research_id);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($result->num_rows == 0) {
        $_SESSION['message'] = "Research not found.";
        $_SESSION['message_type'] = "danger";
        header("Location: index.php");
        exit;
    }
    
    // Check if student ID exists in verification system
    $stmt = $conn->prepare("SELECT id FROM student_verification WHERE student_id = ? AND status = 'approved'");
    $stmt->bind_param("s", $requester_id);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($result->num_rows == 0) {
        // Student ID not verified, proceed with verification
        $_SESSION['message'] = "Your student ID needs verification. Please complete the verification process.";
        $_SESSION['message_type'] = "warning";
        $_SESSION['temp_request_data'] = [
            'research_id' => $research_id,
            'requester_name' => $requester_name,
            'requester_id' => $requester_id,
            'requester_section' => $requester_section,
            'reason' => $reason
        ];
        
        // Create notification for admin
        $notification_message = "New student verification needed: $requester_name ($requester_id)";
        create_notification($notification_message, 'verification');
        
        header("Location: verify_student.php");
        exit;
    }
    
    // Insert manuscript request
    $stmt = $conn->prepare("INSERT INTO requests (research_id, requester_name, requester_id, requester_section, reason, status) VALUES (?, ?, ?, ?, ?, 'pending')");
    $stmt->bind_param("issss", $research_id, $requester_name, $requester_id, $requester_section, $reason);
    
    if ($stmt->execute()) {
        // Get research title for notification
        $research_stmt = $conn->prepare("SELECT title FROM research WHERE id = ?");
        $research_stmt->bind_param("i", $research_id);
        $research_stmt->execute();
        $research_result = $research_stmt->get_result();
        $research_title = $research_result->fetch_assoc()['title'];
        
        // Create notification for admin
        $notification_message = "New manuscript request: $research_title by $requester_name ($requester_id)";
        create_notification($notification_message, 'request');
        
        $_SESSION['message'] = "Your request has been submitted successfully. Please wait for approval.";
        $_SESSION['message_type'] = "success";
    } else {
        $_SESSION['message'] = "Error submitting request: " . $conn->error;
        $_SESSION['message_type'] = "danger";
    }
    
    header("Location: search_result.php?id=" . $research_id);
    exit;
}

// If not POST request, redirect to home
header("Location: index.php");
exit;
?>