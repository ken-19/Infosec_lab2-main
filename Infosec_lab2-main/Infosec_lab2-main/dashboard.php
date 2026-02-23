<?php
session_start();
include("db.php");

// Check if user is logged in
if(!isset($_SESSION['user_id'])){
    header("Location: login.php");
    exit();
}

// Session timeout check (30 minutes)
if(isset($_SESSION['last_activity']) && (time() - $_SESSION['last_activity'] > 1800)) {
    session_unset();
    session_destroy();
    header("Location: login.php?timeout=1");
    exit();
}
$_SESSION['last_activity'] = time();

// Function to sanitize output
function sanitize_output($data) {
    return htmlspecialchars($data, ENT_QUOTES, 'UTF-8');
}

// Generate CSRF token
if(empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}
?>

<!DOCTYPE html>
<html>
<head>
    <title>Dashboard - InfoSec Lab</title>
    <link rel="stylesheet" href="style.css">
    <link rel="icon" href="data:image/svg+xml,<svg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 100 100'><text y='.9em' font-size='90'>📊</text></svg>">
</head>
<body>

<div class="main-wrapper">
    <!-- Header -->
    <header class="app-header">
        <h1>
            <svg width="32" height="32" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                <path d="M3 9l9-7 9 7v11a2 2 0 01-2 2H5a2 2 0 01-2-2z"></path>
                <polyline points="9 22 9 12 15 12 15 22"></polyline>
            </svg>
            InfoSec Lab Dashboard
        </h1>
        <div class="subtitle">Secure Student Management System</div>
    </header>

    <!-- Navigation -->
    <nav class="nav-container">
        <div class="nav-links">
            <a href="dashboard.php" class="nav-link active">
                <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                    <rect x="3" y="3" width="7" height="7"></rect>
                    <rect x="14" y="3" width="7" height="7"></rect>
                    <rect x="14" y="14" width="7" height="7"></rect>
                    <rect x="3" y="14" width="7" height="7"></rect>
                </svg>
                Dashboard
            </a>
            <a href="add_student.php" class="nav-link">
                <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                    <circle cx="12" cy="12" r="10"></circle>
                    <line x1="12" y1="8" x2="12" y2="16"></line>
                    <line x1="8" y1="12" x2="16" y2="12"></line>
                </svg>
                Add Student
            </a>
        </div>
        
        <div class="user-info">
            <div class="user-avatar"><?php echo strtoupper(substr(sanitize_output($_SESSION['username']), 0, 1)); ?></div>
            <span><?php echo sanitize_output($_SESSION['username']); ?></span>
            <a href="logout.php" class="btn btn-danger" style="padding: 0.5rem 1rem; font-size: 0.875rem;">
                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                    <path d="M9 21H5a2 2 0 01-2-2V5a2 2 0 012-2h4"></path>
                    <polyline points="16 17 21 12 16 7"></polyline>
                    <line x1="21" y1="12" x2="9" y2="12"></line>
                </svg>
                Logout
            </a>
        </div>
    </nav>

    <!-- Main Content -->
    <main class="app-content">
        <?php if(isset($_SESSION['success_message'])): ?>
            <div class="alert alert-success fade-in">
                <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                    <polyline points="20 6 9 17 4 12"></polyline>
                </svg>
                <?php echo sanitize_output($_SESSION['success_message']); ?>
                <?php unset($_SESSION['success_message']); ?>
            </div>
        <?php endif; ?>

        <?php if(isset($_SESSION['error_message'])): ?>
            <div class="alert alert-danger fade-in">
                <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                    <circle cx="12" cy="12" r="10"></circle>
                    <line x1="12" y1="8" x2="12" y2="12"></line>
                    <line x1="12" y1="16" x2="12.01" y2="16"></line>
                </svg>
                <?php echo sanitize_output($_SESSION['error_message']); ?>
                <?php unset($_SESSION['error_message']); ?>
            </div>
        <?php endif; ?>

        <?php if(isset($_GET['timeout'])): ?>
            <div class="alert alert-warning fade-in">
                <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                    <circle cx="12" cy="12" r="10"></circle>
                    <polyline points="12 6 12 12 16 14"></polyline>
                </svg>
                Your session has expired due to inactivity. Please login again.
            </div>
        <?php endif; ?>

        <!-- Stats Cards -->
        <div class="stats-grid">
            <div class="stat-card">
                <div class="stat-value" id="studentCount">0</div>
                <div class="stat-label">Total Students</div>
            </div>
            <div class="stat-card">
                <div class="stat-value" id="courseCount">0</div>
                <div class="stat-label">Available Courses</div>
            </div>
            <div class="stat-card">
                <div class="stat-value" id="activeCount">0</div>
                <div class="stat-label">Active Students</div>
            </div>
        </div>

        <!-- Students Table -->
        <div class="card">
            <div class="card-header">
                <h3 class="card-title">Student List</h3>
            </div>
            <div class="card-body">
                <div class="table-container">
                    <table class="table">
                        <thead>
                            <tr>
                                <th>ID</th>
                                <th>Student ID</th>
                                <th>Full Name</th>
                                <th>Email</th>
                                <th>Course</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php
                            // Use prepared statement to prevent SQL injection
                            $query = "SELECT s.id, s.student_id, CONCAT(s.firstname, ' ', s.lastname) as fullname, s.email, c.course_name as course 
                                      FROM students s 
                                      LEFT JOIN courses c ON s.course_id = c.id 
                                      ORDER BY s.id DESC";
                            $stmt = mysqli_prepare($conn, $query);
                            mysqli_stmt_execute($stmt);
                            $result = mysqli_stmt_get_result($stmt);
                            
                            $student_count = 0;
                            while($row = mysqli_fetch_assoc($result)){
                                $student_count++;
                            ?>
                            <tr class="fade-in">
                                <td><strong><?php echo sanitize_output($row['id']); ?></strong></td>
                                <td>
                                    <span style="background: var(--bg-tertiary); padding: 0.25rem 0.5rem; border-radius: var(--radius-sm); font-family: monospace;">
                                        <?php echo sanitize_output($row['student_id']); ?>
                                    </span>
                                </td>
                                <td><?php echo sanitize_output($row['fullname']); ?></td>
                                <td><?php echo sanitize_output($row['email']); ?></td>
                                <td>
                                    <?php 
                                    if($row['course']) {
                                        echo '<span style="background: rgba(79, 70, 229, 0.1); color: var(--accent-color); padding: 0.25rem 0.5rem; border-radius: var(--radius-sm); font-size: 0.875rem;">';
                                        echo sanitize_output($row['course']);
                                        echo '</span>';
                                    } else {
                                        echo '<span style="color: var(--text-tertiary);">No Course</span>';
                                    }
                                    ?>
                                </td>
                                <td>
                                    <form method="POST" action="delete_student.php" style="display:inline;">
                                        <input type="hidden" name="id" value="<?php echo sanitize_output($row['id']); ?>">
                                        <input type="hidden" name="csrf_token" value="<?php echo sanitize_output($_SESSION['csrf_token']); ?>">
                                        <button type="submit" name="delete" class="btn btn-danger" style="padding: 0.5rem 1rem; font-size: 0.875rem;" onclick="return confirm('Are you sure you want to delete this student?')">
                                            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                                <polyline points="3 6 5 6 21 6"></polyline>
                                                <path d="M19 6v14a2 2 0 01-2 2H7a2 2 0 01-2-2V6m3 0V4a2 2 0 012-2h4a2 2 0 012 2v2"></path>
                                            </svg>
                                            Delete
                                        </button>
                                    </form>
                                </td>
                            </tr>
                            <?php } 
                            mysqli_stmt_close($stmt);
                            ?>
                        </tbody>
                    </table>
                    
                    <?php if($student_count == 0): ?>
                        <div style="text-align: center; padding: 3rem; color: var(--text-secondary);">
                            <svg width="48" height="48" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" style="margin: 0 auto 1rem; opacity: 0.3;">
                                <path d="M16 21v-2a4 4 0 00-4-4H5a4 4 0 00-4 4v2"></path>
                                <circle cx="8.5" cy="7" r="4"></circle>
                                <path d="M20 8v6M23 11h-6"></path>
                            </svg>
                            <p>No students found. <a href="add_student.php" style="color: var(--accent-color);">Add your first student</a>.</p>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </main>
</div>

<script>
// Update stats
document.addEventListener('DOMContentLoaded', function() {
    // Count students from table
    const studentRows = document.querySelectorAll('.table tbody tr');
    document.getElementById('studentCount').textContent = studentRows.length;
    
    // Count active students (you can enhance this with real data)
    document.getElementById('activeCount').textContent = studentRows.length;
    
    // Set course count (you can enhance this with real data)
    document.getElementById('courseCount').textContent = '4';
});
</script>

</body>
</html>
