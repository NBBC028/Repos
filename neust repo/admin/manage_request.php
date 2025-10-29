<?php
require_once '../includes/session.php';
require_once '../includes/db.php';
require_once '../includes/functions.php';

// Check if user is admin
if (!is_admin()) {
    header("Location: ../unauthorized.php");
    exit;
}

// Handle request actions
if (isset($_GET['action']) && isset($_GET['id'])) {
    $action = $_GET['action'];
    $id = $_GET['id'];
    
    if ($action === 'approve') {
        // Approve manuscript request
        $stmt = $conn->prepare("UPDATE requests SET status = 'approved', updated_at = NOW() WHERE id = ?");
        $stmt->bind_param("i", $id);
        if ($stmt->execute()) {
            // Get request details for notification
            $stmt = $conn->prepare("
                SELECT r.*, rs.title 
                FROM requests r
                JOIN research rs ON r.research_id = rs.id
                WHERE r.id = ?
            ");
            $stmt->bind_param("i", $id);
            $stmt->execute();
            $result = $stmt->get_result();
            $request = $result->fetch_assoc();
            
            // Create notification for admin
            $message = "Manuscript request approved for: " . $request['title'] . " by " . $request['requester_name'];
            $stmt = $conn->prepare("INSERT INTO notifications (message, type, created_at) VALUES (?, 'request_approved', NOW())");
            $stmt->bind_param("s", $message);
            $stmt->execute();
            
            // Create notification for student
            $student_message = "Your request for full paper access to '" . $request['title'] . "' has been approved.";
            $stmt = $conn->prepare("INSERT INTO notifications (user_id, message, type, created_at) VALUES (?, ?, 'request_approved', NOW())");
            $stmt->bind_param("is", $request['requester_id'], $student_message);
            $stmt->execute();
            
            $_SESSION['message'] = "Manuscript request approved successfully.";
            $_SESSION['message_type'] = "success";
        } else {
            $_SESSION['message'] = "Failed to approve manuscript request.";
            $_SESSION['message_type'] = "danger";
        }
    } elseif ($action === 'reject') {
        // Reject manuscript request
        $stmt = $conn->prepare("UPDATE requests SET status = 'rejected', updated_at = NOW() WHERE id = ?");
        $stmt->bind_param("i", $id);
        if ($stmt->execute()) {
            // Get request details for notification
            $stmt = $conn->prepare("
                SELECT r.*, rs.title 
                FROM requests r
                JOIN research rs ON r.research_id = rs.id
                WHERE r.id = ?
            ");
            $stmt->bind_param("i", $id);
            $stmt->execute();
            $result = $stmt->get_result();
            $request = $result->fetch_assoc();
            
            // Create notification
            $message = "Manuscript request rejected for: " . $request['title'] . " by " . $request['requester_name'];
            $stmt = $conn->prepare("INSERT INTO notifications (message, type, created_at) VALUES (?, 'request_rejected', NOW())");
            $stmt->bind_param("s", $message);
            $stmt->execute();
            
            $_SESSION['message'] = "Manuscript request rejected.";
            $_SESSION['message_type'] = "warning";
        } else {
            $_SESSION['message'] = "Failed to reject manuscript request.";
            $_SESSION['message_type'] = "danger";
        }
    } elseif ($action === 'delete') {
        // Delete manuscript request
        $stmt = $conn->prepare("DELETE FROM requests WHERE id = ?");
        $stmt->bind_param("i", $id);
        if ($stmt->execute()) {
            $_SESSION['message'] = "Manuscript request deleted successfully.";
            $_SESSION['message_type'] = "success";
        } else {
            $_SESSION['message'] = "Failed to delete manuscript request.";
            $_SESSION['message_type'] = "danger";
        }
    }
    
    header("Location: manage_request.php");
    exit;
}

// Get requests with filter
$status_filter = isset($_GET['status']) ? $_GET['status'] : 'all';
$search = isset($_GET['search']) ? $_GET['search'] : '';

$sql = "
    SELECT r.*, rs.title as research_title 
    FROM requests r
    JOIN research rs ON r.research_id = rs.id
    WHERE 1=1
";
$params = [];
$types = "";

if ($status_filter !== 'all') {
    $sql .= " AND mr.status = ?";
    $params[] = $status_filter;
    $types .= "s";
}

if (!empty($search)) {
    $search_term = "%$search%";
    $sql .= " AND (mr.requester_name LIKE ? OR mr.requester_id LIKE ? OR r.title LIKE ?)";
    $params[] = $search_term;
    $params[] = $search_term;
    $params[] = $search_term;
    $types .= "sss";
}

$sql .= " ORDER BY r.created_at DESC";

// Check if table exists before querying
$table_exists = $conn->query("SHOW TABLES LIKE 'requests'")->num_rows > 0;
if (!$table_exists) {
    // Create the requests table if it doesn't exist
    $create_table_sql = "CREATE TABLE IF NOT EXISTS requests (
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
    $conn->query($create_table_sql);
}

$stmt = $conn->prepare($sql);
if (!empty($params)) {
    $stmt->bind_param($types, ...$params);
}
$stmt->execute();
$result = $stmt->get_result();
$requests = $result->fetch_all(MYSQLI_ASSOC);

include '../includes/header.php';
?>

<div class="container mt-4">
    <div class="row mb-4">
        <div class="col-md-12">
            <div class="card">
                <div class="card-header bg-primary text-white d-flex justify-content-between align-items-center">
                    <h5 class="mb-0">Manage Manuscript Requests</h5>
                </div>
                <div class="card-body">
                    <!-- Filters and Search -->
                    <div class="row mb-3">
                        <div class="col-md-6">
                            <form action="manage_requests.php" method="GET" class="d-flex">
                                <select name="status" class="form-select me-2">
                                    <option value="all" <?php echo $status_filter === 'all' ? 'selected' : ''; ?>>All Status</option>
                                    <option value="pending" <?php echo $status_filter === 'pending' ? 'selected' : ''; ?>>Pending</option>
                                    <option value="approved" <?php echo $status_filter === 'approved' ? 'selected' : ''; ?>>Approved</option>
                                    <option value="rejected" <?php echo $status_filter === 'rejected' ? 'selected' : ''; ?>>Rejected</option>
                                </select>
                                <button type="submit" class="btn btn-primary">Filter</button>
                            </form>
                        </div>
                        <div class="col-md-6">
                            <form action="manage_requests.php" method="GET" class="d-flex">
                                <input type="hidden" name="status" value="<?php echo $status_filter; ?>">
                                <input type="text" name="search" class="form-control me-2" placeholder="Search by name, ID, or research title" value="<?php echo htmlspecialchars($search); ?>">
                                <button type="submit" class="btn btn-primary">Search</button>
                            </form>
                        </div>
                    </div>
                    
                    <!-- Requests Table -->
                    <div class="table-responsive">
                        <table class="table table-striped table-hover">
                            <thead>
                                <tr>
                                    <th>ID</th>
                                    <th>Research Title</th>
                                    <th>Requester Name</th>
                                    <th>Student ID</th>
                                    <th>Section</th>
                                    <th>Status</th>
                                    <th>Requested</th>
                                    <th>Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if (count($requests) > 0): ?>
                                    <?php foreach ($requests as $request): ?>
                                        <tr>
                                            <td><?php echo $request['id']; ?></td>
                                            <td><?php echo htmlspecialchars($request['research_title']); ?></td>
                                            <td><?php echo htmlspecialchars($request['requester_name']); ?></td>
                                            <td><?php echo htmlspecialchars($request['requester_id']); ?></td>
                                            <td><?php echo htmlspecialchars($request['requester_section']); ?></td>
                                            <td>
                                                <?php if ($request['status'] === 'pending'): ?>
                                                    <span class="badge bg-warning">Pending</span>
                                                <?php elseif ($request['status'] === 'approved'): ?>
                                                    <span class="badge bg-success">Approved</span>
                                                <?php elseif ($request['status'] === 'rejected'): ?>
                                                    <span class="badge bg-danger">Rejected</span>
                                                <?php endif; ?>
                                            </td>
                                            <td><?php echo date('M d, Y h:i A', strtotime($request['created_at'])); ?></td>
                                            <td>
                                                <!-- View Button - Opens Modal -->
                                                <button type="button" class="btn btn-sm btn-info" data-bs-toggle="modal" data-bs-target="#viewModal<?php echo $request['id']; ?>">
                                                    <i class="fas fa-eye"></i>
                                                </button>
                                                
                                                <?php if ($request['status'] === 'pending'): ?>
                                                    <!-- Approve Button -->
                                                    <a href="manage_requests.php?action=approve&id=<?php echo $request['id']; ?>" class="btn btn-sm btn-success" onclick="return confirm('Are you sure you want to approve this request?');">
                                                        <i class="fas fa-check"></i>
                                                    </a>
                                                    
                                                    <!-- Reject Button -->
                                                    <a href="manage_requests.php?action=reject&id=<?php echo $request['id']; ?>" class="btn btn-sm btn-danger" onclick="return confirm('Are you sure you want to reject this request?');">
                                                        <i class="fas fa-times"></i>
                                                    </a>
                                                <?php endif; ?>
                                                
                                                <!-- Delete Button -->
                                                <a href="manage_requests.php?action=delete&id=<?php echo $request['id']; ?>" class="btn btn-sm btn-danger" onclick="return confirm('Are you sure you want to delete this request? This action cannot be undone.');">
                                                    <i class="fas fa-trash"></i>
                                                </a>
                                            </td>
                                        </tr>
                                        
                                        <!-- View Modal -->
                                        <div class="modal fade" id="viewModal<?php echo $request['id']; ?>" tabindex="-1" aria-labelledby="viewModalLabel<?php echo $request['id']; ?>" aria-hidden="true">
                                            <div class="modal-dialog modal-lg">
                                                <div class="modal-content">
                                                    <div class="modal-header">
                                                        <h5 class="modal-title" id="viewModalLabel<?php echo $request['id']; ?>">Manuscript Request Details</h5>
                                                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                                                    </div>
                                                    <div class="modal-body">
                                                        <div class="row">
                                                            <div class="col-md-6">
                                                                <h6>Research Information</h6>
                                                                <p><strong>Title:</strong> <?php echo htmlspecialchars($request['research_title']); ?></p>
                                                                <p><strong>Research ID:</strong> <?php echo $request['research_id']; ?></p>
                                                            </div>
                                                            <div class="col-md-6">
                                                                <h6>Requester Information</h6>
                                                                <p><strong>Name:</strong> <?php echo htmlspecialchars($request['requester_name']); ?></p>
                                                                <p><strong>Student ID:</strong> <?php echo htmlspecialchars($request['requester_id']); ?></p>
                                                                <p><strong>Section:</strong> <?php echo htmlspecialchars($request['requester_section']); ?></p>
                                                            </div>
                                                        </div>
                                                        
                                                        <div class="row mt-3">
                                                            <div class="col-md-12">
                                                                <h6>Request Details</h6>
                                                                <p><strong>Reason for Request:</strong></p>
                                                                <div class="p-3 bg-light rounded">
                                                                    <?php echo nl2br(htmlspecialchars($request['reason'])); ?>
                                                                </div>
                                                                
                                                                <p class="mt-3"><strong>Status:</strong> 
                                                                    <?php if ($request['status'] === 'pending'): ?>
                                                                        <span class="badge bg-warning">Pending</span>
                                                                    <?php elseif ($request['status'] === 'approved'): ?>
                                                                        <span class="badge bg-success">Approved</span>
                                                                    <?php elseif ($request['status'] === 'rejected'): ?>
                                                                        <span class="badge bg-danger">Rejected</span>
                                                                    <?php endif; ?>
                                                                </p>
                                                                <p><strong>Requested:</strong> <?php echo date('M d, Y h:i A', strtotime($request['created_at'])); ?></p>
                                                                <?php if (!empty($request['processed_at'])): ?>
                                                                    <p><strong>Processed:</strong> <?php echo date('M d, Y h:i A', strtotime($request['processed_at'])); ?></p>
                                                                <?php endif; ?>
                                                            </div>
                                                        </div>
                                                    </div>
                                                    <div class="modal-footer">
                                                        <?php if ($request['status'] === 'pending'): ?>
                                                            <a href="manage_requests.php?action=approve&id=<?php echo $request['id']; ?>" class="btn btn-success">Approve</a>
                                                            <a href="manage_requests.php?action=reject&id=<?php echo $request['id']; ?>" class="btn btn-danger">Reject</a>
                                                        <?php endif; ?>
                                                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                    <?php endforeach; ?>
                                <?php else: ?>
                                    <tr>
                                        <td colspan="8" class="text-center">No manuscript requests found.</td>
                                    </tr>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<?php include '../includes/footer.php'; ?>