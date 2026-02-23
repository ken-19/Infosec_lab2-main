-- InfoSec Lab - Improved Database Schema
-- Normalized and secure database structure

-- Drop existing tables if they exist (for fresh installation)
DROP TABLE IF EXISTS students;
DROP TABLE IF EXISTS courses;
DROP TABLE IF EXISTS users;

-- Create users table with proper security
CREATE TABLE users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    username VARCHAR(50) NOT NULL UNIQUE,
    password VARCHAR(255) NOT NULL, -- Hashed passwords
    email VARCHAR(100) UNIQUE,
    role ENUM('admin', 'user') DEFAULT 'user',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    last_login TIMESTAMP NULL,
    is_active BOOLEAN DEFAULT TRUE,
    INDEX idx_username (username),
    INDEX idx_email (email)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Create courses table (normalized)
CREATE TABLE courses (
    id INT AUTO_INCREMENT PRIMARY KEY,
    course_code VARCHAR(20) NOT NULL UNIQUE,
    course_name VARCHAR(100) NOT NULL,
    description TEXT,
    credits INT DEFAULT 3,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX idx_course_code (course_code)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Create students table (normalized)
CREATE TABLE students (
    id INT AUTO_INCREMENT PRIMARY KEY,
    student_id VARCHAR(20) NOT NULL UNIQUE,
    firstname VARCHAR(50) NOT NULL,
    lastname VARCHAR(50) NOT NULL,
    email VARCHAR(100) NOT NULL UNIQUE,
    phone VARCHAR(20),
    date_of_birth DATE,
    address TEXT,
    course_id INT,
    enrollment_date DATE DEFAULT CURRENT_DATE,
    status ENUM('active', 'inactive', 'graduated') DEFAULT 'active',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (course_id) REFERENCES courses(id) ON DELETE SET NULL,
    INDEX idx_student_id (student_id),
    INDEX idx_email (email),
    INDEX idx_course (course_id),
    INDEX idx_status (status)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Create audit log table for security tracking
CREATE TABLE audit_log (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT,
    action VARCHAR(50) NOT NULL,
    table_name VARCHAR(50),
    record_id INT,
    old_values JSON,
    new_values JSON,
    ip_address VARCHAR(45),
    user_agent TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE SET NULL,
    INDEX idx_user (user_id),
    INDEX idx_action (action),
    INDEX idx_table (table_name),
    INDEX idx_created (created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Create login_attempts table for brute force protection
CREATE TABLE login_attempts (
    id INT AUTO_INCREMENT PRIMARY KEY,
    username VARCHAR(50) NOT NULL,
    ip_address VARCHAR(45) NOT NULL,
    attempt_time TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    success BOOLEAN DEFAULT FALSE,
    INDEX idx_username (username),
    INDEX idx_ip (ip_address),
    INDEX idx_time (attempt_time)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Insert default admin user (password: admin123)
-- Password hash for 'admin123': $2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi
INSERT INTO users (username, password, email, role) VALUES 
('admin', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'admin@infolab.edu', 'admin');

-- Insert sample courses
INSERT INTO courses (course_code, course_name, description, credits) VALUES 
('CS101', 'Introduction to Computer Science', 'Basic concepts of computer science and programming', 3),
('CS201', 'Data Structures', 'Advanced data structures and algorithms', 4),
('CS301', 'Database Systems', 'Database design and management', 3),
('CS401', 'Information Security', 'Fundamentals of information security', 3),
('CS501', 'Web Development', 'Modern web development practices', 4);

-- Insert sample students (for testing)
INSERT INTO students (student_id, firstname, lastname, email, phone, course_id) VALUES 
('STU001', 'John', 'Doe', 'john.doe@email.com', '123-456-7890', 1),
('STU002', 'Jane', 'Smith', 'jane.smith@email.com', '098-765-4321', 2),
('STU003', 'Bob', 'Johnson', 'bob.johnson@email.com', '555-123-4567', 3);

-- Create view for student details with course information
CREATE VIEW student_details AS
SELECT 
    s.id,
    s.student_id,
    s.firstname,
    s.lastname,
    s.email,
    s.phone,
    s.enrollment_date,
    s.status,
    c.course_code,
    c.course_name,
    c.credits,
    s.created_at
FROM students s
LEFT JOIN courses c ON s.course_id = c.id;

-- Create stored procedure for secure student insertion
DELIMITER //
CREATE PROCEDURE sp_add_student(
    IN p_student_id VARCHAR(20),
    IN p_firstname VARCHAR(50),
    IN p_lastname VARCHAR(50),
    IN p_email VARCHAR(100),
    IN p_phone VARCHAR(20),
    IN p_course_id INT
)
BEGIN
    DECLARE EXIT HANDLER FOR SQLEXCEPTION
    BEGIN
        ROLLBACK;
        RESIGNAL;
    END;
    
    START TRANSACTION;
    
    INSERT INTO students (student_id, firstname, lastname, email, phone, course_id)
    VALUES (p_student_id, p_firstname, p_lastname, p_email, p_phone, p_course_id);
    
    COMMIT;
END //
DELIMITER ;

-- Create trigger for audit logging
DELIMITER //
CREATE TRIGGER tr_students_audit_insert
AFTER INSERT ON students
FOR EACH ROW
BEGIN
    INSERT INTO audit_log (action, table_name, record_id, new_values)
    VALUES ('INSERT', 'students', NEW.id, JSON_OBJECT(
        'student_id', NEW.student_id,
        'firstname', NEW.firstname,
        'lastname', NEW.lastname,
        'email', NEW.email,
        'course_id', NEW.course_id
    ));
END //
DELIMITER ;

DELIMITER //
CREATE TRIGGER tr_students_audit_update
AFTER UPDATE ON students
FOR EACH ROW
BEGIN
    INSERT INTO audit_log (action, table_name, record_id, old_values, new_values)
    VALUES ('UPDATE', 'students', NEW.id, 
        JSON_OBJECT('student_id', OLD.student_id, 'email', OLD.email),
        JSON_OBJECT('student_id', NEW.student_id, 'email', NEW.email)
    );
END //
DELIMITER ;

DELIMITER //
CREATE TRIGGER tr_students_audit_delete
AFTER DELETE ON students
FOR EACH ROW
BEGIN
    INSERT INTO audit_log (action, table_name, record_id, old_values)
    VALUES ('DELETE', 'students', OLD.id, JSON_OBJECT(
        'student_id', OLD.student_id,
        'firstname', OLD.firstname,
        'lastname', OLD.lastname,
        'email', OLD.email
    ));
END //
DELIMITER ;
