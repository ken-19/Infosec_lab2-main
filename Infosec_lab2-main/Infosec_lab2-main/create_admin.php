<?php
include("db.php");

echo "<h2>Creating Admin User</h2>";

$username = "admin";
$password = "admin123"; // This is the password you'll use
$email = "admin@infolab.edu";
$role = "admin";

// Create the password hash
$hashed_password = password_hash($password, PASSWORD_DEFAULT);

echo "Creating admin user with:<br>";
echo "Username: " . htmlspecialchars($username) . "<br>";
echo "Password: " . htmlspecialchars($password) . "<br>";
echo "Hash: " . htmlspecialchars($hashed_password) . "<br><br>";

// Delete existing admin user
$delete_query = "DELETE FROM users WHERE username = ?";
$delete_stmt = mysqli_prepare($conn, $delete_query);
mysqli_stmt_bind_param($delete_stmt, "s", $username);
mysqli_stmt_execute($delete_stmt);

// Insert new admin user
$insert_query = "INSERT INTO users (username, password, email, role) VALUES (?, ?, ?, ?)";
$insert_stmt = mysqli_prepare($conn, $insert_query);
mysqli_stmt_bind_param($insert_stmt, "ssss", $username, $hashed_password, $email, $role);

if(mysqli_stmt_execute($insert_stmt)) {
    echo "<h3 style='color: green;'>✅ ADMIN USER CREATED SUCCESSFULLY!</h3>";
    echo "You can now login with:<br>";
    echo "<strong>Username:</strong> admin<br>";
    echo "<strong>Password:</strong> admin123<br><br>";
    echo '<a href="login.php" style="background: #007cba; color: white; padding: 10px 20px; text-decoration: none; border-radius: 5px;">Go to Login Page</a>';
} else {
    echo "<h3 style='color: red;'>❌ ERROR CREATING ADMIN USER</h3>";
    echo "Error: " . mysqli_error($conn);
}

mysqli_stmt_close($delete_stmt);
mysqli_stmt_close($insert_stmt);
?>
