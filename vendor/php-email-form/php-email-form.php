<?php
/**
 * PHP Email Form
 * Version: 3.0
 * Website: https://bootstrapmade.com/php-email-form/
 * Author: BootstrapMade.com
 * License: https://bootstrapmade.com/license/
 */

class PHP_Email_Form {
    public $to;
    public $from_name;
    public $from_email;
    public $subject;
    public $ajax = false;
    public $smtp = array();
    
    private $messages = array();
    private $errors = array();
    
    public function add_message($value, $label, $max_length = 0) {
        $this->messages[] = array(
            'value' => $value,
            'label' => $label,
            'max_length' => $max_length
        );
    }
    
    public function send() {
        try {
            // Validate required fields
            $this->validate();
            
            if (!empty($this->errors)) {
                return $this->ajax ? json_encode(array('success' => false, 'errors' => $this->errors)) : false;
            }
            
            // Build email content
            $email_content = $this->build_email_content();
            $headers = $this->build_headers();
            
            // Send email
            if (!empty($this->smtp)) {
                $result = $this->send_smtp($email_content, $headers);
            } else {
                $result = mail($this->to, $this->subject, $email_content, $headers);
            }
            
            if ($result) {
                return $this->ajax ? json_encode(array('success' => true, 'message' => 'Your message has been sent. Thank you!')) : true;
            } else {
                throw new Exception('Failed to send email. Please try again.');
            }
            
        } catch (Exception $e) {
            $this->errors[] = $e->getMessage();
            return $this->ajax ? json_encode(array('success' => false, 'errors' => $this->errors)) : false;
        }
    }
    
    private function validate() {
        if (empty($this->to)) {
            $this->errors[] = 'Recipient email address is required.';
        } elseif (!filter_var($this->to, FILTER_VALIDATE_EMAIL)) {
            $this->errors[] = 'Recipient email address is invalid.';
        }
        
        if (empty($this->from_name)) {
            $this->errors[] = 'Your name is required.';
        }
        
        if (empty($this->from_email)) {
            $this->errors[] = 'Your email is required.';
        } elseif (!filter_var($this->from_email, FILTER_VALIDATE_EMAIL)) {
            $this->errors[] = 'Your email address is invalid.';
        }
        
        if (empty($this->subject)) {
            $this->errors[] = 'Subject is required.';
        }
        
        // Validate message content
        foreach ($this->messages as $message) {
            if (empty($message['value'])) {
                $this->errors[] = $message['label'] . ' is required.';
            } elseif ($message['max_length'] > 0 && strlen($message['value']) > $message['max_length']) {
                $this->errors[] = $message['label'] . ' must be less than ' . $message['max_length'] . ' characters.';
            }
        }
    }
    
    private function build_email_content() {
        $content = "You have received a new message from your website contact form.\n\n";
        $content .= "Here are the details:\n";
        
        foreach ($this->messages as $message) {
            $content .= $message['label'] . ": " . $this->sanitize_input($message['value']) . "\n";
        }
        
        $content .= "\nThis email was sent from: " . $this->from_email . " (" . $this->from_name . ")";
        
        return $content;
    }
    
    private function build_headers() {
        $headers = "From: " . $this->from_name . " <" . $this->from_email . ">\r\n";
        $headers .= "Reply-To: " . $this->from_email . "\r\n";
        $headers .= "X-Mailer: PHP/" . phpversion();
        $headers .= "MIME-Version: 1.0\r\n";
        $headers .= "Content-Type: text/plain; charset=UTF-8\r\n";
        
        return $headers;
    }
    
    private function send_smtp($content, $headers) {
        if (!function_exists('fsockopen')) {
            throw new Exception('SMTP requires fsockopen function to be enabled.');
        }
        
        $socket = fsockopen(
            $this->smtp['host'], 
            $this->smtp['port'], 
            $errno, 
            $errstr, 
            30
        );
        
        if (!$socket) {
            throw new Exception("SMTP Connection failed: $errstr ($errno)");
        }
        
        $response = fgets($socket, 515);
        
        // SMTP handshake
        $this->smtp_send($socket, "EHLO " . $this->smtp['host']);
        $this->smtp_send($socket, "AUTH LOGIN");
        $this->smtp_send($socket, base64_encode($this->smtp['username']));
        $this->smtp_send($socket, base64_encode($this->smtp['password']));
        $this->smtp_send($socket, "MAIL FROM: <" . $this->from_email . ">");
        $this->smtp_send($socket, "RCPT TO: <" . $this->to . ">");
        $this->smtp_send($socket, "DATA");
        
        // Send email content
        $email_data = "Subject: " . $this->subject . "\r\n";
        $email_data .= $headers . "\r\n\r\n";
        $email_data .= $content . "\r\n.\r\n";
        
        $this->smtp_send($socket, $email_data);
        $this->smtp_send($socket, "QUIT");
        
        fclose($socket);
        
        return true;
    }
    
    private function smtp_send($socket, $command) {
        fputs($socket, $command . "\r\n");
        return fgets($socket, 515);
    }
    
    private function sanitize_input($data) {
        $data = trim($data);
        $data = stripslashes($data);
        $data = htmlspecialchars($data);
        return $data;
    }
}
?>