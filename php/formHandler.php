<?php

// Import PHPMailer classes into the global namespace
use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

// Load Composer's autoloader
require __DIR__ . '/../vendor/autoload.php';

// Load .env variables
$dotenv = Dotenv\Dotenv::createImmutable(__DIR__ . '/../');
$dotenv->load();

// Validate POST request
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $formType = $_POST['form_type'] ?? ''; // get form type from hidden element

    // reCAPTCHA validation
    $recaptchaSecret = $_ENV['RECAPTCHA_SECRET'];
    $recaptchaResponse = $_POST['g-recaptcha-response'] ?? '';

    if (!$recaptchaResponse) {
        exit('Please verify that you are not a robot.');
    }

    $verify = file_get_contents(
        "https://www.google.com/recaptcha/api/siteverify?secret={$recaptchaSecret}&response={$recaptchaResponse}"
    );
    $responseData = json_decode($verify);

    if (!$responseData->success) {
        exit('reCAPTCHA verification failed. Please try again.');
    }

    // Create PHPMailer instance
    $mail = new PHPMailer(true);

    try {
        // SMTP setup
        $mail->isSMTP();
        $mail->Host       = $_ENV['MAIL_HOST'];
        $mail->SMTPAuth   = true;
        $mail->Username   = $_ENV['MAIL_USERNAME'];
        $mail->Password   = $_ENV['MAIL_PASSWORD'];
        $mail->SMTPSecure = $_ENV['MAIL_ENCRYPTION'];
        $mail->Port       = $_ENV['MAIL_PORT'];

        // Recipient
        $mail->setFrom($_ENV['MAIL_USERNAME'], 'Medica Pharmacy Website');
        $mail->addAddress($_ENV['MAIL_TO']);
        $mail->isHTML(true);

        switch ($formType) {
            case 'transfer':
                $firstname = $_POST['firstname'] ?? '';
                $lastname = $_POST['lastname'] ?? '';
                $phone = $_POST['phonenumber'] ?? '';
                $dob = $_POST['dob'] ?? '';
                $pharmName = $_POST['pharmName'] ?? '';
                $currentNum = $_POST['currentNum'] ?? '';
                $message = $_POST['message'] ?? '';

                $mail->Subject = "New Transfer Request from $firstname $lastname";
                $mail->Body = "
                    <p><strong>First Name:</strong> $firstname</p>
                    <p><strong>Last Name:</strong> $lastname</p>
                    <p><strong>Phone Number:</strong> $phone</p>
                    <p><strong>Date of Birth:</strong> $dob</p>
                    <p><strong>Current Pharmacy Name:</strong> $pharmName</p>
                    <p><strong>Current Pharmacy Phone:</strong> $currentNum</p>
                    <p><strong>Comments:</strong> " . nl2br($message) . "</p>
                    <hr>
                    <p>Submitted via the Transfer Form on the Medica Pharmacy website.</p>";

                // reply-To fallback
                $replyTo = $_POST['email'] ?? $_ENV['MAIL_USERNAME'];
                $mail->addReplyTo($replyTo, "$firstname $lastname");
                break;

            case 'refill':
                $firstname = $_POST['firstname'] ?? '';
                $lastname = $_POST['lastname'] ?? '';
                $phone = $_POST['phonenumber'] ?? '';
                $rxnumber = $_POST['rxnumber'] ?? ''; // match HTML
                $rxname = $_POST['rxname'] ?? '';
                $message = $_POST['message'] ?? '';

                $mail->Subject = "New Refill Request from $firstname $lastname";
                $mail->Body = "
                    <p><strong>First Name:</strong> $firstname</p>
                    <p><strong>Last Name:</strong> $lastname</p>
                    <p><strong>Phone Number:</strong> $phone</p>
                    <p><strong>Rx Number:</strong> $rxnumber</p>
                    <p><strong>Rx Name:</strong> $rxname</p>
                    <p><strong>Comments:</strong> " . nl2br($message) . "</p>
                    <hr>
                    <p>Submitted via the Refill Form on the Medica Pharmacy website.</p>";

                // reply-To fallback
                $replyTo = $_POST['email'] ?? $_ENV['MAIL_USERNAME'];
                $mail->addReplyTo($replyTo, "$firstname $lastname");
                break;

            default:
                exit("Invalid form type.");
        }

        // Send email
        $mail->send();
        echo "Message has been sent succesfully!";

    } catch (Exception $e) {
        echo "Message could not be sent. Mailer Error: {$mail->ErrorInfo}";
    }
}
?>
