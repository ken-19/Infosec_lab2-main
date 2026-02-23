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

if(isset($_POST['delete'])){
    
    // CSRF token validation
    if(!isset($_POST['csrf_token']) || $_POST['csrf_token'] !== $_SESSION['csrf_token']) {
        die("CSRF token validation failed");
    }
    
    // Input validation
    if(empty($_POST['id'])) {
        die("Student ID is required");
    }
    
    $id = validate_input($_POST['id']);
    
    // Validate that ID is a number
    if(!filter_var($id, FILTER_VALIDATE_INT)) {
        die("Invalid student ID");
    }
    
    // Use prepared statement to prevent SQL injection
    $query = "DELETE FROM students WHERE id = ?";
    
    $stmt = mysqli_prepare($conn, $query);
    mysqli_stmt_bind_param($stmt, "i", $id);
    
    if(mysqli_stmt_execute($stmt)) {
        $_SESSION['success_message'] = "Student deleted successfully";
    } else {
        $_SESSION['error_message'] = "Error deleting student: " . mysqli_error($conn);
    }
    
    mysqli_stmt_close($stmt);
} else {
    $_SESSION['error_message'] = "Invalid request method";
}

header("Location: dashboard.php");
exit();
?>
