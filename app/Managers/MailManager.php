<?php

namespace App\Managers;

use PHPMailer\PHPMailer\Exception;
use PHPMailer\PHPMailer\PHPMailer;

class MailManager
{
    public function send(string $template, array $data, string $customerEmail, string $subject, ?string $pdfPath = null): void {
        $this->deliver($template, $data, $customerEmail, $subject, $pdfPath, []);
    }

    public function sendWithAttachments(string $template, array $data, string $email, string $subject, array $attachments): void {
        $this->deliver($template, $data, $email, $subject, null, $attachments);
    }

    public function render(string $template, array $data): string {
        extract($data, EXTR_SKIP);

        ob_start();

        try {
            require __DIR__ . "/../Mails/$template.php";

            return ob_get_contents();
        } finally {
            ob_end_clean();
        }
    }

    private function deliver(string $template, array $data, string $customerEmail, string $subject, ?string $pdfPath, array $attachments): void {
        $mail = new PHPMailer(true);

        $logoPath = 'Public/img/piw-paw.png';
        $mail->CharSet = 'UTF-8';
        $mail->isSMTP();
        $mail->Host = env('MAIL_HOST');
        $mail->Port = (int) env('MAIL_PORT', 587);
        $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
        $mail->SMTPAuth = true;
        $mail->Username = env('MAIL_USERNAME');
        $mail->Password = env('MAIL_PASSWORD');
        $mail->addEmbeddedImage($logoPath, 'logo_cid', 'logo.jpg');

        $mail->setFrom(env('MAIL_FROM_ADDRESS', env('MAIL_USERNAME')), env('MAIL_FROM_NAME', 'Piwonie Od Pawła'));
        $mail->addAddress($customerEmail);

        if($pdfPath) {
            $mail->addAttachment($pdfPath, preg_replace('/^[0-9a-f]{16}_/', '', basename($pdfPath)));
        }

        foreach ($attachments as $path => $name) {
            $mail->addAttachment($path, $name);
        }

        $mail->isHTML(true);
        $mail->Subject = $subject;
        $mail->Body = $this->render($template, $data);
        $mail->Debugoutput = 'html';

        $mail->send();

        if($pdfPath && is_file($pdfPath)) {
            unlink($pdfPath);
        }
    }
}