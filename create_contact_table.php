<?php
// create_contact_table.php

// Load configuration
require_once 'config.php';

try {
    // Create database connection
    $pdo = new PDO(
        "mysql:host=" . Config::get('DB_HOST') . ";dbname=" . Config::get('DB_NAME') . ";charset=utf8", 
        Config::get('DB_USER'), 
        Config::get('DB_PASS')
    );
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    
    // Create table
    $create_table_sql = "
    CREATE TABLE IF NOT EXISTS contact_submissions (
        id INT AUTO_INCREMENT PRIMARY KEY,
        name VARCHAR(100) NOT NULL,
        email VARCHAR(150) NOT NULL,
        phone VARCHAR(20),
        subject VARCHAR(255) NOT NULL,
        message TEXT NOT NULL,
        submission_date TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        ip_address VARCHAR(45),
        status ENUM('new', 'read', 'replied', 'spam') DEFAULT 'new',
        admin_notes TEXT
    )";
    
    $pdo->exec($create_table_sql);
    
    // Create indexes
    $pdo->exec("CREATE INDEX IF NOT EXISTS idx_email ON contact_submissions(email)");
    $pdo->exec("CREATE INDEX IF NOT EXISTS idx_status ON contact_submissions(status)");
    $pdo->exec("CREATE INDEX IF NOT EXISTS idx_submission_date ON contact_submissions(submission_date)");
    
    echo "Table 'contact_submissions' created successfully in database '" . Config::get('DB_NAME') . "'!";
    
} catch (PDOException $e) {
    die("Error creating table: " . $e->getMessage());
}
?>