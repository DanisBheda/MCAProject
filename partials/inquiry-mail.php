<?php
use PHPMailer\PHPMailer\Exception as PHPMailerException;
use PHPMailer\PHPMailer\PHPMailer;

function send_inquiry_quote_email(array $inquiry, string $price, string $minimumOrderQuantity, int $inquiryId): void
{
    $appPassword = getenv('AURELIA_GMAIL_APP_PASSWORD');
    if (!is_string($appPassword) || trim($appPassword) === '') {
        throw new RuntimeException(
            'Gmail email is not configured. Set AURELIA_GMAIL_APP_PASSWORD to an app password for aureliaexports@gmail.com and restart Apache.'
        );
    }

    $autoloadPath = dirname(__DIR__) . '/vendor/autoload.php';
    if (!is_file($autoloadPath)) {
        throw new RuntimeException('The email library is missing. Run Composer install in the project directory.');
    }
    require_once $autoloadPath;

    $mail = new PHPMailer(true);

    try {
        $mail->isSMTP();
        $mail->Host = 'smtp.gmail.com';
        $mail->SMTPAuth = true;
        $mail->Username = 'aureliaexports@gmail.com';
        $mail->Password = str_replace(' ', '', trim($appPassword));
        $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
        $mail->Port = 587;
        $mail->Timeout = 20;
        $mail->CharSet = PHPMailer::CHARSET_UTF8;
        $mail->setFrom('aureliaexports@gmail.com', 'Aurelia Exports');
        $mail->addAddress((string) $inquiry['email'], (string) $inquiry['customer_name']);
        $mail->addReplyTo('aureliaexports@gmail.com', 'Aurelia Exports');
        $mail->Subject = 'Aurelia Exports pricing and MOQ for inquiry #' . $inquiryId;
        $mail->Body = "Hello {$inquiry['customer_name']},\n\n"
            . "Thank you for your inquiry about {$inquiry['product_name']}.\n\n"
            . "Our current offer:\n"
            . "Price: {$price}\n"
            . "Minimum order quantity (MOQ): {$minimumOrderQuantity}\n\n"
            . "Please reply to this email if you have any questions.\n\n"
            . "Aurelia Exports";
        $mail->send();
    } catch (PHPMailerException $exception) {
        error_log('Aurelia quote email delivery failed: ' . $exception->getMessage());
        throw new RuntimeException(
            'The quote email could not be sent. Check the Gmail app password, Google account security settings, and SMTP network access, then try again.',
            0,
            $exception
        );
    }
}
