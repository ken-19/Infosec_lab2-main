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

// Function to validate input
function validate_input($data) {
    $data = trim($data);
    $data = stripslashes($data);
    $data = htmlspecialchars($data);
    return $data;
}

// Function to sanitize output
function sanitize_output($data) {
    return htmlspecialchars($data, ENT_QUOTES, 'UTF-8');
}

// Generate CSRF token if not exists
if(empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

if(isset($_POST['add'])){
    
    // CSRF token validation
    if(!isset($_POST['csrf_token']) || $_POST['csrf_token'] !== $_SESSION['csrf_token']) {
        die("CSRF token validation failed");
    }
    
    // Input validation
    $errors = [];
    
    if(empty($_POST['student_id'])) {
        $errors[] = "Student ID is required";
    } elseif(!preg_match("/^[A-Z0-9]{6,12}$/", $_POST['student_id'])) {
        $errors[] = "Student ID must be 6-12 alphanumeric characters (uppercase letters and numbers only)";
    }
    
    if(empty($_POST['firstname'])) {
        $errors[] = "First name is required";
    } elseif(strlen($_POST['firstname']) < 2 || strlen($_POST['firstname']) > 50) {
        $errors[] = "First name must be between 2 and 50 characters";
    } elseif(!preg_match("/^[a-zA-Z\s\-\.]+$/", $_POST['firstname'])) {
        $errors[] = "First name can only contain letters, spaces, hyphens, and periods";
    }
    
    if(empty($_POST['lastname'])) {
        $errors[] = "Last name is required";
    } elseif(strlen($_POST['lastname']) < 2 || strlen($_POST['lastname']) > 50) {
        $errors[] = "Last name must be between 2 and 50 characters";
    } elseif(!preg_match("/^[a-zA-Z\s\-\.]+$/", $_POST['lastname'])) {
        $errors[] = "Last name can only contain letters, spaces, hyphens, and periods";
    }
    
    if(empty($_POST['email'])) {
        $errors[] = "Email is required";
    } elseif(!filter_var($_POST['email'], FILTER_VALIDATE_EMAIL)) {
        $errors[] = "Invalid email format";
    }
    
    if(empty($_POST['course_id'])) {
        $errors[] = "Course is required";
    } elseif(!filter_var($_POST['course_id'], FILTER_VALIDATE_INT)) {
        $errors[] = "Invalid course selection";
    }
    
    if(empty($errors)) {
        $student_id = validate_input($_POST['student_id']);
        $firstname = validate_input($_POST['firstname']);
        $lastname = validate_input($_POST['lastname']);
        $email = validate_input($_POST['email']);
        $course_id = validate_input($_POST['course_id']);

        // Use prepared statement to prevent SQL injection
        $query = "INSERT INTO students (student_id, firstname, lastname, email, course_id) 
                  VALUES (?, ?, ?, ?, ?)";
        
        $stmt = mysqli_prepare($conn, $query);
        mysqli_stmt_bind_param($stmt, "ssssi", $student_id, $firstname, $lastname, $email, $course_id);
        
        if(mysqli_stmt_execute($stmt)) {
            $_SESSION['success_message'] = "Student added successfully";
            header("Location: dashboard.php");
            exit();
        } else {
            $error = "Error adding student: " . mysqli_error($conn);
        }
        mysqli_stmt_close($stmt);
    }
}
?>

<!DOCTYPE html>
<html>
<head>
    <title>Add Student - InfoSec Lab</title>
    <link rel="stylesheet" href="style.css">
    <link rel="icon" href="data:image/svg+xml,<svg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 100 100'><text y='.9em' font-size='90'>➕</text></svg>">
</head>
<body>

<div class="main-wrapper">
    <!-- Header -->
    <header class="app-header">
        <h1>
            <svg width="32" height="32" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                <path d="M16 21v-2a4 4 0 00-4-4H5a4 4 0 00-4 4v2"></path>
                <circle cx="8.5" cy="7" r="4"></circle>
                <line x1="20" y1="8" x2="20" y2="14"></line>
                <line x1="23" y1="11" x2="17" y2="11"></line>
            </svg>
            Add New Student
        </h1>
        <div class="subtitle">Register a new student in the system</div>
    </header>

    <!-- Navigation -->
    <nav class="nav-container">
        <div class="nav-links">
            <a href="dashboard.php" class="nav-link">
                <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                    <rect x="3" y="3" width="7" height="7"></rect>
                    <rect x="14" y="3" width="7" height="7"></rect>
                    <rect x="14" y="14" width="7" height="7"></rect>
                    <rect x="3" y="14" width="7" height="7"></rect>
                </svg>
                Dashboard
            </a>
            <a href="add_student.php" class="nav-link active">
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
        <?php if(isset($errors) && !empty($errors)): ?>
            <div class="alert alert-danger fade-in">
                <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                    <circle cx="12" cy="12" r="10"></circle>
                    <line x1="12" y1="8" x2="12" y2="12"></line>
                    <line x1="12" y1="16" x2="12.01" y2="16"></line>
                </svg>
                <div>
                    <strong>Please fix the following errors:</strong>
                    <ul style="margin: 0.5rem 0 0 1.25rem;">
                        <?php foreach($errors as $error): ?>
                            <li><?php echo sanitize_output($error); ?></li>
                        <?php endforeach; ?>
                    </ul>
                </div>
            </div>
        <?php endif; ?>

        <?php if(isset($error)): ?>
            <div class="alert alert-danger fade-in">
                <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                    <circle cx="12" cy="12" r="10"></circle>
                    <line x1="12" y1="8" x2="12" y2="12"></line>
                    <line x1="12" y1="16" x2="12.01" y2="16"></line>
                </svg>
                <?php echo sanitize_output($error); ?>
            </div>
        <?php endif; ?>

        <div class="card">
            <div class="card-header">
                <h3 class="card-title">Student Information</h3>
            </div>
            <div class="card-body">
                <form method="POST">
                    <input type="hidden" name="csrf_token" value="<?php echo sanitize_output($_SESSION['csrf_token']); ?>">
                    
                    <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 1.5rem;">
                        <!-- Left Column -->
                        <div>
                            <div class="form-group">
                                <label for="student_id" class="form-label">Student ID *</label>
                                <input type="text" 
                                       id="student_id" 
                                       name="student_id" 
                                       class="form-input" 
                                       placeholder="e.g., STU001" 
                                       required 
                                       pattern="[A-Z0-9]{6,12}" 
                                       title="6-12 alphanumeric characters (uppercase letters and numbers only)">
                            </div>
                            
                            <div class="form-group">
                                <label for="firstname" class="form-label">First Name *</label>
                                <input type="text" 
                                       id="firstname" 
                                       name="firstname" 
                                       class="form-input" 
                                       placeholder="Enter first name" 
                                       required 
                                       minlength="2" 
                                       maxlength="50" 
                                       pattern="[a-zA-Z\s\-\.]+" 
                                       title="Letters, spaces, hyphens, and periods only">
                            </div>
                            
                            <div class="form-group">
                                <label for="lastname" class="form-label">Last Name *</label>
                                <input type="text" 
                                       id="lastname" 
                                       name="lastname" 
                                       class="form-input" 
                                       placeholder="Enter last name" 
                                       required 
                                       minlength="2" 
                                       maxlength="50" 
                                       pattern="[a-zA-Z\s\-\.]+" 
                                       title="Letters, spaces, hyphens, and periods only">
                            </div>
                        </div>
                        
                        <!-- Right Column -->
                        <div>
                            <div class="form-group">
                                <label for="email" class="form-label">Email Address *</label>
                                <input type="email" 
                                       id="email" 
                                       name="email" 
                                       class="form-input" 
                                       placeholder="student@example.com" 
                                       required>
                            </div>
                            
                            <div class="form-group">
                                <label for="course_id" class="form-label">Course *</label>
                                <select id="course_id" name="course_id" class="form-input" required>
                                    <option value="">Select a course</option>
                                    <?php
                                    // Fetch courses from database
                                    $course_query = "SELECT id, course_code, course_name FROM courses ORDER BY course_name";
                                    $course_stmt = mysqli_prepare($conn, $course_query);
                                    mysqli_stmt_execute($course_stmt);
                                    $course_result = mysqli_stmt_get_result($course_stmt);
                                    
                                    while($course_row = mysqli_fetch_assoc($course_result)) {
                                        echo '<option value="' . sanitize_output($course_row['id']) . '">' . 
                                             sanitize_output($course_row['course_code'] . ' - ' . $course_row['course_name']) . 
                                             '</option>';
                                    }
                                    mysqli_stmt_close($course_stmt);
                                    ?>
                                </select>
                            </div>
                            
                            <div class="form-group">
                                <label class="form-label">Required Fields</label>
                                <div style="background: var(--bg-tertiary); padding: 1rem; border-radius: var(--radius-md); border-left: 4px solid var(--accent-color);">
                                    <small style="color: var(--text-secondary);">
                                        <strong>Note:</strong> All fields marked with * are required. Student ID must be 6-12 characters (uppercase letters and numbers only).
                                    </small>
                                </div>
                            </div>
                        </div>
                    </div>
                    
                    <div style="display: flex; gap: 1rem; margin-top: 2rem; padding-top: 2rem; border-top: 1px solid var(--border-color);">
                        <button type="submit" name="add" class="btn btn-primary">
                            <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                <circle cx="12" cy="12" r="10"></circle>
                                <line x1="12" y1="8" x2="12" y2="16"></line>
                                <line x1="8" y1="12" x2="16" y2="12"></line>
                            </svg>
                            Add Student
                        </button>
                        <a href="dashboard.php" class="btn btn-secondary">
                            <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                <line x1="19" y1="12" x2="5" y2="12"></line>
                                <polyline points="12 19 5 12 12 5"></polyline>
                            </svg>
                            Back to Dashboard
                        </a>
                    </div>
                </form>
            </div>
        </div>
    </main>
</div>

</body>
</html>
