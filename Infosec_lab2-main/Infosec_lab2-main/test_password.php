<?php
// Quick password verification test
include("db.php");

$username = "admin";
$password = "admin123";

echo "<h2>Password Test</h2>";

$query = "SELECT id, username, password FROM users WHERE username = ?";
$stmt = mysqli_prepare($conn, $query);
mysqli_stmt_bind_param($stmt, "s", $username);
mysqli_stmt_execute($stmt);
$result = mysqli_stmt_get_result($stmt);

if($row = mysqli_fetch_assoc($result)) {
    echo "User found: " . htmlspecialchars($row['username']) . "<br>";
    echo "Stored hash: " . htmlspecialchars($row['password']) . "<br>";
    
    if(password_verify($password, $row['password'])) {
        echo "<h3 style='color: green;'>✅ PASSWORD VERIFICATION SUCCESSFUL!</h3>";
        echo "Password 'admin123' matches the stored hash.<br>";
    } else {
        echo "<h3 style='color: red;'>❌ PASSWORD VERIFICATION FAILED!</h3>";
        echo "Password 'admin123' does NOT match the stored hash.<br>";
        
        // Let's create a new hash
        $new_hash = password_hash($password, PASSWORD_DEFAULT);
        echo "<br>New hash for 'admin123': " . htmlspecialchars($new_hash) . "<br>";
        
        // Update the database
        $update_query = "UPDATE users SET password = ? WHERE username = ?";
        $update_stmt = mysqli_prepare($conn, $update_query);
        mysqli_stmt_bind_param($update_stmt, "ss", $new_hash, $username);
        if(mysqli_stmt_execute($update_stmt)) {
            echo "<h3 style='color: blue;'>🔄 PASSWORD UPDATED IN DATABASE!</h3>";
            echo "Try logging in again with: admin / admin123<br>";
        }
    }
} else {
    echo "<h3 style='color: red;'>❌ USER NOT FOUND!</h3>";
}

mysqli_stmt_close($stmt);
?>

<p><a href="login.php">Go to Login Page</a></p>
