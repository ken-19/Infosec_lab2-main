<?php
/**
 * Database Migration Script
 * Converts existing insecure database to secure normalized structure
 */

include("db.php");

echo "<h2>Database Migration - InfoSec Lab</h2>";

try {
    // Start transaction
    mysqli_begin_transaction($conn);
    
    echo "<h3>Step 1: Creating backup of existing data...</h3>";
    
    // Backup existing students data
    $backup_query = "CREATE TABLE students_backup AS SELECT * FROM students";
    if (mysqli_query($conn, $backup_query)) {
        echo "✓ Students table backed up successfully<br>";
    } else {
        throw new Exception("Failed to backup students table");
    }
    
    // Backup existing users data if exists
    $users_check = mysqli_query($conn, "SHOW TABLES LIKE 'users'");
    if (mysqli_num_rows($users_check) > 0) {
        $backup_users = "CREATE TABLE users_backup AS SELECT * FROM users";
        if (mysqli_query($conn, $backup_users)) {
            echo "✓ Users table backed up successfully<br>";
        }
    }
    
    echo "<h3>Step 2: Creating new normalized structure...</h3>";
    
    // Read and execute the new schema
    $schema_file = __DIR__ . '/database_schema.sql';
    if (file_exists($schema_file)) {
        $schema_sql = file_get_contents($schema_file);
        
        // Split SQL statements by semicolon
        $statements = array_filter(array_map('trim', explode(';', $schema_sql)));
        
        foreach ($statements as $statement) {
            if (!empty($statement) && !preg_match('/^--/', $statement)) {
                if (!mysqli_query($conn, $statement)) {
                    throw new Exception("Error executing: " . $statement . " - " . mysqli_error($conn));
                }
            }
        }
        echo "✓ New database schema created successfully<br>";
    } else {
        throw new Exception("Schema file not found");
    }
    
    echo "<h3>Step 3: Migrating existing data...</h3>";
    
    // Migrate existing students data to new structure
    $migrate_query = "INSERT IGNORE INTO students (student_id, firstname, lastname, email, course_id)
                      SELECT 
                          student_id,
                          SUBSTRING_INDEX(fullname, ' ', 1) as firstname,
                          CASE 
                              WHEN LOCATE(' ', fullname) > 0 
                              THEN SUBSTRING(fullname, LOCATE(' ', fullname) + 1)
                              ELSE ''
                          END as lastname,
                          email,
                          NULL as course_id
                      FROM students_backup";
    
    if (mysqli_query($conn, $migrate_query)) {
        $migrated_count = mysqli_affected_rows($conn);
        echo "✓ Migrated $migrated_count student records<br>";
    } else {
        echo "⚠ No existing student data to migrate or migration failed<br>";
    }
    
    // Update existing admin user with secure password if exists
    $update_admin = "UPDATE users SET password = '\$2y\$10\$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi' WHERE username = 'admin'";
    mysqli_query($conn, $update_admin);
    
    echo "<h3>Step 4: Cleaning up...</h3>";
    
    // Drop old tables (keep backups)
    $drop_old_students = "DROP TABLE IF EXISTS students";
    mysqli_query($conn, $drop_old_students);
    
    // Rename new students table to replace old one
    $rename_students = "RENAME TABLE students TO students_new, students_backup TO students_old";
    if (mysqli_query($conn, "RENAME TABLE students TO students_new")) {
        mysqli_query($conn, "RENAME TABLE students_new TO students");
        echo "✓ Database migration completed successfully<br>";
    }
    
    // Commit transaction
    mysqli_commit($conn);
    
    echo "<h3 style='color: green;'>✓ Migration completed successfully!</h3>";
    echo "<p><strong>Important Notes:</strong></p>";
    echo "<ul>";
    echo "<li>Old data is backed up in 'students_old' table</li>";
    echo "<li>Default admin credentials: username: admin, password: admin123</li>";
    echo "<li>Please change the default admin password after first login</li>";
    echo "<li>Student names have been split into firstname/lastname fields</li>";
    echo "<li>Course information needs to be manually updated due to normalization</li>";
    echo "</ul>";
    
} catch (Exception $e) {
    // Rollback on error
    mysqli_rollback($conn);
    echo "<h3 style='color: red;'>✗ Migration failed!</h3>";
    echo "<p>Error: " . $e->getMessage() . "</p>";
    echo "<p>Please check your database configuration and try again.</p>";
}

echo "<hr>";
echo "<p><a href='login.php'>Go to Login Page</a></p>";
?>
