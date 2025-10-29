<?php
require_once '../includes/session.php';

// Get recent public research papers
$recent_research = $conn->query("SELECT r.id, r.title, r.abstract, r.authors, r.department, r.year_published, u.full_name 
                                FROM research r 
                                JOIN users u ON r.uploaded_by = u.id 
                                WHERE r.status = 'public' 
                                ORDER BY r.created_at DESC 
                                LIMIT 10");

// Get departments for filter
$departments = $conn->query("SELECT DISTINCT department FROM research WHERE status = 'public' ORDER BY department");
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Student Access - NEUST Repository System</title>
    <link rel="stylesheet" href="../assets/css/style.css">
    <!-- Bootstrap CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- Font Awesome -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">

</head>
<body>
    <header>
        <nav class="navbar navbar-expand-lg navbar-dark bg-primary">
            <div class="container">
                <a class="navbar-brand" href="../index.php">
                     <img src="http://localhost/mgt%20repo/img/neust_logo.png" alt="NEUST Logo" height="40">
                   
                </a>
                
                  
                   <img src="https://scontent.fcrk3-4.fna.fbcdn.net/v/t1.15752-9/552581069_2011437836268230_2095169435658182307_n.png?stp=dst-png_s480x480&_nc_cat=108&ccb=1-7&_nc_sid=0024fc&_nc_ohc=RFTC0FtlFD4Q7kNvwEOgxNP&_nc_oc=AdlahWZ7H5zNFTrs9GwoA_7D_88GxfM-WBs0v3hERJ0q-vWSno9dzVN9dsXFeH3GvTo&_nc_ad=z-m&_nc_cid=0&_nc_zt=23&_nc_ht=scontent.fcrk3-4.fna&oh=03_Q7cD3gEO_gTiW1DkAop2jWFsLzInFbaqAxBWNQ1jzdDbJTTOYw&oe=6926D5B8" alt="NEUST Logo" height="40">
                    <img src="https://scontent.fcrk3-3.fna.fbcdn.net/v/t1.15752-9/552295913_801033142295719_7514254484468521732_n.png?stp=dst-png_s480x480&_nc_cat=100&ccb=1-7&_nc_sid=0024fc&_nc_ohc=KrR3CxfhIYAQ7kNvwHI-ktX&_nc_oc=AdnAbgfXcDBh8izv2co2x9Ik_5LUglcYXDbOJDtfo7VG1Iy5JoLVY5bTV18zfHtu5uQ&_nc_ad=z-m&_nc_cid=0&_nc_zt=23&_nc_ht=scontent.fcrk3-3.fna&oh=03_Q7cD3gEHtRpd0vI9UtLTkEiIXNEoseUCi477Y_3T468TUC-AaA&oe=6926CD3F" alt="NEUST Logo" height="40">
                    <img src="https://scontent.fcrk3-2.fna.fbcdn.net/v/t1.15752-9/552085111_803108978879860_1283386021329109856_n.png?stp=dst-png_s480x480&_nc_cat=101&ccb=1-7&_nc_sid=0024fc&_nc_ohc=oE3Vm4UiRD0Q7kNvwFDZ6ZE&_nc_oc=AdnU8vCmnVqdO1_Aehkk9zdRbRh9MFU9pVjnopi1GnmlayOGymFxwdKR4VUc3eyi-28&_nc_ad=z-m&_nc_cid=0&_nc_zt=23&_nc_ht=scontent.fcrk3-2.fna&oh=03_Q7cD3gGj5vv9kHPSH9kExowL_SwPSqypW-uKm6VsSwhZSTot-g&oe=6926FEB9" alt="NEUST Logo" height="40">
                </a>
                </a>
                <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav">
                    <span class="navbar-toggler-icon"></span>
                </button>
                <div class="collapse navbar-collapse" id="navbarNav">
                    <ul class="navbar-nav ms-auto">
                        <li class="nav-item">
                            <a class="nav-link active" href="dashboard.php">
                                <i class="fas fa-book"></i> Browse
                            </a>
                        </li>
                        <?php if (isset($_SESSION['user_id'])): ?>
                        <li class="nav-item dropdown">
                            <a class="nav-link dropdown-toggle" href="#" id="notificationsDropdown" role="button" data-bs-toggle="dropdown" aria-expanded="false">
                                <i class="fas fa-bell"></i>
                                <?php 
                                $unread_count = count_unread_notifications();
                                if ($unread_count > 0): 
                                ?>
                                <span class="badge bg-danger"><?php echo $unread_count; ?></span>
                                <?php endif; ?>
                            </a>
                            <ul class="dropdown-menu dropdown-menu-end" aria-labelledby="notificationsDropdown">
                                <li><h6 class="dropdown-header">Notifications</h6></li>
                                <?php 
                                $notifications = get_unread_notifications(5);
                                if (count($notifications) > 0):
                                    foreach ($notifications as $notification):
                                ?>
                                <li>
                                    <a class="dropdown-item" href="#">
                                        <small class="text-muted"><?php echo date('M d, g:i a', strtotime($notification['created_at'])); ?></small>
                                        <p class="mb-0"><?php echo $notification['message']; ?></p>
                                    </a>
                                </li>
                                <li><hr class="dropdown-divider"></li>
                                <?php 
                                    endforeach;
                                else:
                                ?>
                                <li><a class="dropdown-item" href="#">No new notifications</a></li>
                                <?php endif; ?>
                                <li><a class="dropdown-item text-primary" href="../request_manuscript.php">Request Full Paper</a></li>
                            </ul>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" href="../logout.php">Logout</a>
                        </li>
                        <?php else: ?>
                        <li class="nav-item">
                            <a class="nav-link" href="../login.php">Login</a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" href="../register.php">Register</a>
                        </li>
                        <?php endif; ?>
                    </ul>
                </div>
            </div>
        </nav>
    </header>
    
    <main class="container mt-4">
        <?php if (isset($_SESSION['success_message'])): ?>
            <div class="alert alert-success alert-dismissible fade show" role="alert">
                <?php 
                    echo $_SESSION['success_message']; 
                    unset($_SESSION['success_message']);
                ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
            </div>
        <?php endif; ?>
        
        <?php if (isset($_SESSION['error_messages']) && is_array($_SESSION['error_messages'])): ?>
            <div class="alert alert-danger alert-dismissible fade show" role="alert">
                <ul class="mb-0">
                    <?php 
                        foreach ($_SESSION['error_messages'] as $error) {
                            echo '<li>' . $error . '</li>';
                        }
                        unset($_SESSION['error_messages']);
                    ?>
                </ul>
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
            </div>
        <?php endif; ?>
        
        <!-- Notification Area for Approved Manuscript Requests -->
        <?php
        // Get approved manuscript request notifications
        if (isset($_SESSION['user_id'])) {
            $user_id = $_SESSION['user_id'];
            $stmt = $conn->prepare("SELECT n.*, r.research_id 
                                  FROM notifications n
                                  LEFT JOIN requests r ON n.message LIKE CONCAT('%', r.requester_name, '%') 
                                  WHERE n.user_id = ? AND n.type = 'request_approved' AND n.is_read = 0");
            $stmt->bind_param("i", $user_id);
            $stmt->execute();
            $approved_requests = $stmt->get_result();
            
            if ($approved_requests->num_rows > 0):
            ?>
            <div class="alert alert-success alert-dismissible fade show" role="alert">
                <h4 class="alert-heading"><i class="fas fa-check-circle"></i> Full Paper Access Approved!</h4>
                <p>Your request(s) for full paper access have been approved:</p>
                <ul>
                <?php while($notification = $approved_requests->fetch_assoc()): 
                    // Get research title
                    $research_id = $notification['research_id'];
                    $stmt = $conn->prepare("SELECT title FROM research WHERE id = ?");
                    $stmt->bind_param("i", $research_id);
                    $stmt->execute();
                    $research = $stmt->get_result()->fetch_assoc();
                ?>
                    <li>
                        <?= $notification['message'] ?>
                        <?php if ($research): ?>
                        <a href="view_research.php?id=<?= $research_id ?>" class="btn btn-sm btn-primary">
                            <i class="fas fa-eye"></i> View Full Paper
                        </a>
                        <?php endif; ?>
                    </li>
                <?php 
                    // Mark notification as read
                    $stmt = $conn->prepare("UPDATE notifications SET is_read = 1 WHERE id = ?");
                    $stmt->bind_param("i", $notification['id']);
                    $stmt->execute();
                    endwhile; 
                ?>
                </ul>
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
            </div>
            <?php endif; 
        }
        ?>
        <!-- End Notification Area -->
        
        <div class="card mb-4">
            <div class="card-header bg-primary text-white">
                <h5 class="mb-0">NEUST TALAVERA OFF-CAMPUS DIGITAL REPOSITORY OF COMPLETED RESEARCH PROJECT</h5>
            </div>
            <div class="card-body">
                <p class="lead">Browse Research Abstracts from Nueva Ecija University of Science and Technology.</p>
            </div>
        
        <div class="row">
            <div class="col-md-4 mb-4">
                <div class="card">
                    <div class="card-header bg-primary text-white">
                        <h5 class="mb-0">Search Abstracts</h5>
                    </div>
                    <div class="card-body">
                        <form action="dashboard.php" method="get">
                            <div class="mb-3">
                                <label for="keywords" class="form-label">Keywords</label>
                                <input type="text" class="form-control" id="keywords" name="keywords" 
                                       value="<?php echo isset($_GET['keywords']) ? htmlspecialchars($_GET['keywords']) : ''; ?>" 
                                       placeholder="Enter keywords...">
                            </div>
                            <div class="mb-3">
                                <label for="department" class="form-label">Department</label>
                                <select class="form-select" id="department" name="department">
                                    <option value="">All Departments</option>
                                    <option value="Bachelor of Elementary Education">Bachelor of Elementary Education</option>
                                    <option value="Bachelor of Science in Information Technology">Bachelor of Science in Information Technology</option>
                                    <option value="Bachelor of Science in Business Administration">Bachelor of Science in Business Administration</option>
                                </select>
                            </div>
                            <div class="mb-3">
                                <label for="year" class="form-label">Year Published</label>
                                <select class="form-select" id="year" name="year">
                                    <option value="">All Years</option>
                                    <?php for ($i = date('Y'); $i >= 2000; $i--): ?>
                                        <option value="<?php echo $i; ?>" 
                                                <?php echo (isset($_GET['year']) && $_GET['year'] == $i) ? 'selected' : ''; ?>>
                                            <?php echo $i; ?>
                                        </option>
                                    <?php endfor; ?>
                                </select>
                            </div>
                            <div class="d-grid">
                                <button type="submit" class="btn btn-primary">Search</button>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
            
            <div class="col-md-8">
                <div class="card">
                    <div class="card-header bg-primary text-white">
                        <h5 class="mb-0">Research Abstracts</h5>
                    </div>
                    <div class="card-body">
                        <?php
                        // Process search if submitted
                        if (isset($_GET['keywords']) || isset($_GET['department']) || isset($_GET['year'])) {
                            $keywords = isset($_GET['keywords']) ? sanitize_input($_GET['keywords']) : '';
                            $department = isset($_GET['department']) ? sanitize_input($_GET['department']) : '';
                            $year = isset($_GET['year']) ? sanitize_input($_GET['year']) : '';
                            
                            $search_results = search_research($keywords, $department, $year, $conn);
                            
                            if ($search_results->num_rows > 0) {
                                while ($research = $search_results->fetch_assoc()) {
                                    echo '<div class="card mb-3">';
                                    echo '<div class="card-header bg-light">';
                                    echo '<h5 class="card-title">' . $research['title'] . '</h5>';
                                    echo '<h6 class="card-subtitle mb-2 text-muted">Authors: ' . $research['authors'] . ' | ' . $research['year_published'] . '</h6>';
                                    echo '</div>';
                                    echo '<div class="card-body">';
                                    echo '<p class="card-text">' . substr($research['abstract'], 0, 300) . '...</p>';
                                    echo '<a href="view_research.php?id=' . $research['id'] . '" class="btn btn-info btn-sm mt-2">View Details</a>';
                                    echo '</div>';
                                    echo '<div class="card-footer bg-light">';
                                    echo '<small class="text-muted">Department: ' . $research['department'] . '</small>';
                                    echo '<div class="mt-2">
                                        <button class="btn btn-sm btn-primary" data-bs-toggle="modal" data-bs-target="#studentVerifyModal' . $research['id'] . '">
                                            <i class="fas fa-id-card"></i> Request Full Paper (Student Verification)
                                        </button>
                                        <a href="../request_full_paper.php?id=' . $research['id'] . '" class="btn btn-sm btn-success">
                                            <i class="fas fa-file-alt"></i> Request Full Manuscript
                                        </a>
                                    </div>';
                                    echo '</div>';
                                    
                                    // Student Verification Modal
                                    echo '<div class="modal fade" id="studentVerifyModal' . $research['id'] . '" tabindex="-1" aria-hidden="true">
                                        <div class="modal-dialog">
                                            <div class="modal-content">
                                                <div class="modal-header bg-primary text-white">
                                                    <h5 class="modal-title">Student Verification</h5>
                                                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                                                </div>
                                                <form action="../verify_student.php" method="post" enctype="multipart/form-data">
                                                    <div class="modal-body">
                                                        <input type="hidden" name="research_id" value="' . $research['id'] . '">
                                                        
                                                        <div class="alert alert-info">
                                                            <i class="fas fa-info-circle"></i> Please provide your student information to request access to the full manuscript.
                                                        </div>
                                                        
                                                        <div class="mb-3">
                                                            <label for="student_name" class="form-label">Full Name</label>
                                                            <input type="text" class="form-control" id="student_name" name="student_name" required>
                                                        </div>
                                                        
                                                        <div class="mb-3">
                                                            <label for="student_id" class="form-label">Student ID</label>
                                                            <input type="text" class="form-control" id="student_id" name="student_id" required>
                                                        </div>
                                                        
                                                        <div class="mb-3">
                                                            <label for="section" class="form-label">Section</label>
                                                            <input type="text" class="form-control" id="section" name="section" required>
                                                        </div>
                                                        
                                                        <div class="mb-3">
                                                            <label for="id_photo" class="form-label">Upload Student ID (Photo)</label>
                                                            <input type="file" class="form-control" id="id_photo" name="id_photo" accept="image/*" required>
                                                            <small class="form-text text-muted">Upload a clear photo of your student ID for verification.</small>
                                                        </div>
                                                        
                                                        <div class="mb-3">
                                                            <label for="reason" class="form-label">Reason for Request</label>
                                                            <textarea class="form-control" id="reason" name="reason" rows="3" required></textarea>
                                                        </div>
                                                    </div>
                                                    <div class="modal-footer">
                                                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                                                        <button type="submit" class="btn btn-primary">Submit Request</button>
                                                    </div>
                                                </form>
                                            </div>
                                        </div>
                                    </div>';
                                    echo '</div>';
                                }
                            } else {
                                echo '<div class="alert alert-info">No research papers found matching your search criteria.</div>';
                            }
                        } else {
                            // Display recent research papers
                            if ($recent_research->num_rows > 0) {
                                while ($research = $recent_research->fetch_assoc()) {
                                    echo '<div class="card mb-3">';
                                    echo '<div class="card-header bg-light">';
                                    echo '<h5 class="card-title">' . $research['title'] . '</h5>';
                                    echo '<h6 class="card-subtitle mb-2 text-muted">Authors: ' . $research['authors'] . ' | ' . $research['year_published'] . '</h6>';
                                    echo '</div>';
                                    echo '<div class="card-body">';
                                    echo '<p class="card-text">' . substr($research['abstract'], 0, 300) . '...</p>';
                                    echo '</div>';
                                    echo '<div class="card-footer bg-light">';
                                    echo '<small class="text-muted">Department: ' . $research['department'] . '</small>';
                                    echo '<div class="mt-2">
                                        <a href="../view_research.php?id=' . $research['id'] . '" class="btn btn-sm btn-info">
                                            <i class="fas fa-eye"></i> View Details
                                        </a>
                                        <button class="btn btn-sm btn-primary" data-bs-toggle="modal" data-bs-target="#studentVerifyModal' . $research['id'] . '">
                                            <i class="fas fa-id-card"></i> Request Full Paper
                                        </button>
                                    </div>';
                                    echo '</div>';
                                    
                                    // Student Verification Modal
                                    echo '<div class="modal fade" id="studentVerifyModal' . $research['id'] . '" tabindex="-1" aria-hidden="true">
                                        <div class="modal-dialog">
                                            <div class="modal-content">
                                                <div class="modal-header bg-primary text-white">
                                                    <h5 class="modal-title">Student Verification</h5>
                                                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                                                </div>
                                                <form action="../verify_student.php" method="post" enctype="multipart/form-data">
                                                    <div class="modal-body">
                                                        <input type="hidden" name="research_id" value="' . $research['id'] . '">
                                                        
                                                        <div class="alert alert-info">
                                                            <i class="fas fa-info-circle"></i> Please provide your student information to request access to the full manuscript.
                                                        </div>
                                                        
                                                        <div class="mb-3">
                                                            <label for="student_name" class="form-label">Full Name</label>
                                                            <input type="text" class="form-control" id="student_name" name="student_name" required>
                                                        </div>
                                                        
                                                        <div class="mb-3">
                                                            <label for="student_id" class="form-label">Student ID</label>
                                                            <input type="text" class="form-control" id="student_id" name="student_id" required>
                                                        </div>
                                                        
                                                        <div class="mb-3">
                                                            <label for="section" class="form-label">Section</label>
                                                            <input type="text" class="form-control" id="section" name="section" required>
                                                        </div>
                                                        
                                                        <div class="mb-3">
                                                            <label for="id_photo" class="form-label">Upload Student ID (Photo)</label>
                                                            <input type="file" class="form-control" id="id_photo" name="id_photo" accept="image/*" required>
                                                            <small class="form-text text-muted">Upload a clear photo of your student ID for verification.</small>
                                                        </div>
                                                        
                                                        <div class="mb-3">
                                                            <label for="reason" class="form-label">Reason for Request</label>
                                                            <textarea class="form-control" id="reason" name="reason" rows="3" required></textarea>
                                                        </div>
                                                    </div>
                                                    <div class="modal-footer">
                                                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                                                        <button type="submit" class="btn btn-primary">Submit Request</button>
                                                    </div>
                                                </form>
                                            </div>
                                        </div>
                                    </div>';
                                    echo '</div>';
                                }
                            } else {
                                echo '<div class="alert alert-info">No research papers available at the moment.</div>';
                            }
                        }
                        ?>
                    </div>
                </div>
            </div>
        </div>
    </main>
    
    
    
    <footer class="bg-blue text-white mt-5 py-3">
        <div class="container text-center">
           
        </div>
    </footer>

    <!-- Bootstrap JS Bundle with Popper -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <!-- Custom JavaScript -->
    <script src="/NEUST_REPOSITORY_SYSTEM/assets/js/script.js"></script>
</body>
</html>

