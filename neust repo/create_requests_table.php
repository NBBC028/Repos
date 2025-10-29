<?php
// Database connection
require_once 'includes/db.php';

// Create requests table
$sql = "CREATE TABLE IF NOT EXISTS requests (
    id INT AUTO_INCREMENT PRIMARY KEY,
    research_id INT NOT NULL,
    requester_name VARCHAR(255) NOT NULL,
    requester_id VARCHAR(50) NOT NULL,
    requester_section VARCHAR(100) NOT NULL,
    reason TEXT NOT NULL,
    status ENUM('pending', 'approved', 'rejected') DEFAULT 'pending',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
)";

if ($conn->query($sql) === TRUE) {
    echo "Table 'requests' created successfully";
} else {
    echo "Error creating table: " . $conn->error;
}

$conn->close();
?>