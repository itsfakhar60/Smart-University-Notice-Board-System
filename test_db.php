<?php
// Enable error reporting for debugging
error_reporting(E_ALL);
ini_set('display_errors', 1);

// Database credentials
$db_host = 'localhost';
$db_user = 'root';
$db_pass = '';
$db_name = 'notice_board';

echo "<h1>Database Connection Test</h1>";

// Test database connection
try {
    $conn = new mysqli($db_host, $db_user, $db_pass);
    
    if ($conn->connect_error) {
        die("<p style='color:red'>Connection to MySQL server failed: " . $conn->connect_error . "</p>");
    }
    
    echo "<p style='color:green'>Successfully connected to MySQL server.</p>";
    
    // Check if database exists
    $result = $conn->query("SHOW DATABASES LIKE '$db_name'");
    
    if ($result->num_rows == 0) {
        echo "<p style='color:red'>Database '$db_name' does not exist. Creating it now...</p>";
        
        // Create database
        if ($conn->query("CREATE DATABASE IF NOT EXISTS $db_name")) {
            echo "<p style='color:green'>Database '$db_name' created successfully.</p>";
        } else {
            die("<p style='color:red'>Error creating database: " . $conn->error . "</p>");
        }
    } else {
        echo "<p style='color:green'>Database '$db_name' exists.</p>";
    }
    
    // Connect to the database
    $conn->select_db($db_name);
    
    // Check if users table exists and has admin user
    $result = $conn->query("SHOW TABLES LIKE 'users'");
    
    if ($result->num_rows == 0) {
        echo "<p style='color:red'>Table 'users' does not exist. You need to import the schema.</p>";
        echo "<p>Please go to <a href='http://localhost/phpmyadmin' target='_blank'>phpMyAdmin</a>, select the '$db_name' database, and import the schema from 'c:\\xampp\\htdocs\\notice\\database\\schema.sql'</p>";
    } else {
        echo "<p style='color:green'>Table 'users' exists.</p>";
        
        // Check if admin user exists
        $result = $conn->query("SELECT * FROM users WHERE username = 'admin'");
        
        if ($result->num_rows == 0) {
            echo "<p style='color:red'>Admin user does not exist. Creating default admin user...</p>";
            
            // Create admin user with password 'admin123'
            $username = 'admin';
            $password = password_hash('admin123', PASSWORD_DEFAULT);
            $fullName = 'System Administrator';
            $email = 'admin@university.edu';
            $role = 'admin';
            
            $stmt = $conn->prepare("INSERT INTO users (username, password, full_name, email, role) VALUES (?, ?, ?, ?, ?)");
            $stmt->bind_param("sssss", $username, $password, $fullName, $email, $role);
            
            if ($stmt->execute()) {
                echo "<p style='color:green'>Admin user created successfully.</p>";
            } else {
                echo "<p style='color:red'>Error creating admin user: " . $stmt->error . "</p>";
            }
        } else {
            $user = $result->fetch_assoc();
            echo "<p style='color:green'>Admin user exists.</p>";
            
            // Verify if the password hash is correct for 'admin123'
            if (password_verify('admin123', $user['password'])) {
                echo "<p style='color:green'>Admin password is correct. You should be able to login with:</p>";
                echo "<ul>";
                echo "<li>Username: admin</li>";
                echo "<li>Password: admin123</li>";
                echo "</ul>";
            } else {
                echo "<p style='color:red'>Admin password hash doesn't match 'admin123'. Updating password...</p>";
                
                // Update admin password
                $password = password_hash('admin123', PASSWORD_DEFAULT);
                $stmt = $conn->prepare("UPDATE users SET password = ? WHERE username = 'admin'");
                $stmt->bind_param("s", $password);
                
                if ($stmt->execute()) {
                    echo "<p style='color:green'>Admin password updated successfully. You can now login with:</p>";
                    echo "<ul>";
                    echo "<li>Username: admin</li>";
                    echo "<li>Password: admin123</li>";
                    echo "</ul>";
                } else {
                    echo "<p style='color:red'>Error updating admin password: " . $stmt->error . "</p>";
                }
            }
        }
    }
    
    $conn->close();
    
} catch (Exception $e) {
    die("<p style='color:red'>Error: " . $e->getMessage() . "</p>");
}

echo "<hr>";
echo "<h2>Next Steps:</h2>";
echo "<ol>";
echo "<li>Make sure Apache and MySQL services are running in XAMPP Control Panel</li>";
echo "<li>If the database tests above passed, try to <a href='http://localhost/notice/views/auth/login.php'>login</a> with the admin credentials</li>";
echo "<li>If you still have issues, check the Apache error logs in XAMPP</li>";
echo "</ol>";
?>
