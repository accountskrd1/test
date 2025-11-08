<?php
// contact.php
header('Content-Type: application/json');

// Database configuration
$db_host = 'localhost';
$db_name = 'dbone1111';
$db_user = 'root'; // Change to your MySQL username
$db_pass = ''; // Change to your MySQL password

// Email configuration
$receiving_email_address = 'contact@example.com'; // Replace with your real email

// Enable error reporting for debugging
error_reporting(E_ALL);
ini_set('display_errors', 1);

try {
    // Create database connection
    $pdo = new PDO("mysql:host=$db_host;dbname=$db_name;charset=utf8", $db_user, $db_pass);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

    // Validate POST data
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        throw new Exception('Invalid request method.');
    }

    // Sanitize and validate form data
    $name = trim($_POST['name'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $phone = trim($_POST['phone'] ?? '');
    $subject = trim($_POST['subject'] ?? '');
    $message = trim($_POST['message'] ?? '');
    $ip_address = $_SERVER['REMOTE_ADDR'];

    // Validate required fields
    if (empty($name)) throw new Exception('Name is required.');
    if (empty($email)) throw new Exception('Email is required.');
    if (empty($subject)) throw new Exception('Subject is required.');
    if (empty($message)) throw new Exception('Message is required.');
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) throw new Exception('Please enter a valid email address.');
    if (strlen($message) < 10) throw new Exception('Message should be at least 10 characters long.');

    // Store in database
    $stmt = $pdo->prepare("INSERT INTO contact_submissions (name, email, phone, subject, message, ip_address) VALUES (?, ?, ?, ?, ?, ?)");
    $stmt->execute([$name, $email, $phone, $subject, $message, $ip_address]);
    
    $submission_id = $pdo->lastInsertId();

    // Send email using PHP Email Form library
    $email_sent = false;
    if (file_exists($php_email_form = 'assets/vendor/php-email-form/php-email-form.php')) {
        include($php_email_form);
        
        $contact = new PHP_Email_Form;
        $contact->ajax = true;
        $contact->to = $receiving_email_address;
        $contact->from_name = $name;
        $contact->from_email = $email;
        $contact->subject = $subject;

        // Uncomment below code if you want to use SMTP to send emails
        /*
        $contact->smtp = array(
            'host' => 'example.com',
            'username' => 'example',
            'password' => 'pass',
            'port' => '587'
        );
        */

        $contact->add_message($name, 'From');
        $contact->add_message($email, 'Email');
        if (!empty($phone)) {
            $contact->add_message($phone, 'Phone');
        }
        $contact->add_message($message, 'Message', 5000);

        $email_result = $contact->send();
        
        // If email sent successfully via the form library
        if ($email_result) {
            $email_response = json_decode($email_result, true);
            if ($email_response['success']) {
                $email_sent = true;
            }
        }
    }

    // Return success response
    $response = [
        'success' => true, 
        'message' => 'Thank you! Your message has been sent successfully.',
        'submission_id' => $submission_id,
        'email_sent' => $email_sent
    ];
    
    echo json_encode($response);

} catch (Exception $e) {
    // Return error response
    $response = [
        'success' => false, 
        'message' => 'Error: ' . $e->getMessage()
    ];
    
    echo json_encode($response);
}
?>