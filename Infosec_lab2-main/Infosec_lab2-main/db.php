<?php
// Secure database connection with error handling
$host = "localhost";
$username = "root";
$password = "";
$database = "infosec_lab";

// Create connection with SSL options (if available)
$conn = mysqli_init();

// Set secure connection options
mysqli_options($conn, MYSQLI_OPT_CONNECT_TIMEOUT, 10);
mysqli_options($conn, MYSQLI_OPT_LOCAL_INFILE, false);

// Establish connection
if (!mysqli_real_connect($conn, $host, $username, $password, $database)) {
    // Log error instead of displaying to user
    error_log("Database connection failed: " . mysqli_connect_error());
    die("Database connection error. Please try again later.");
}

// Set charset to prevent SQL injection through character encoding
mysqli_set_charset($conn, "utf8mb4");

// Enable strict mode for better security
mysqli_query($conn, "SET SESSION sql_mode = 'STRICT_TRANS_TABLES,ERROR_FOR_DIVISION_BY_ZERO,NO_AUTO_CREATE_USER,NO_ENGINE_SUBSTITUTION'");

// Error reporting mode (turn off for production, on for development)
// mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
?>
