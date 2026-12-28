<?php

/** Email every platform user who opted into platform updates after a resource is uploaded. */
function emailUsersAboutResourceUpload(PDO $pdo, array $resource): void
{
    try {
        $smtpStmt = $pdo->query('SELECT * FROM admin_smtp_settings LIMIT 1');
        $smtp = $smtpStmt->fetch(PDO::FETCH_ASSOC);
        if (!$smtp || empty($smtp['smtp_host']) || empty($smtp['smtp_username']) || empty($smtp['smtp_password'])) {
            error_log('Resource upload email skipped: SMTP settings are not configured.');
            return;
        }

        $usersStmt = $pdo->query("SELECT u.name, u.email
                                  FROM users u
                                  INNER JOIN user_settings us ON us.user_id = u.id
                                  WHERE us.email_updates = 1
                                    AND u.email IS NOT NULL AND TRIM(u.email) <> ''");
        $users = $usersStmt->fetchAll(PDO::FETCH_ASSOC);
        if (!$users) {
            return;
        }

        require_once __DIR__ . '/../PHPMailer/src/Exception.php';
        require_once __DIR__ . '/../PHPMailer/src/PHPMailer.php';
        require_once __DIR__ . '/../PHPMailer/src/SMTP.php';

        $escape = static fn($value): string => htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
        $safeTitle = $escape($resource['title'] ?? 'New resource');
        $safeSubject = $escape($resource['subject'] ?? '');
        $safeLevel = $escape($resource['level'] ?? '');
        $safeFormat = $escape($resource['format'] ?? '');
        $safeDescription = nl2br($escape($resource['description'] ?? ''));
        $safeUploader = $escape($resource['uploader'] ?? 'Kenya EduHub');
        $plainText = "A new learning resource is ready to explore.\n\n"
            . 'Title: ' . ($resource['title'] ?? '') . "\n"
            . 'Subject: ' . ($resource['subject'] ?? '') . "\n"
            . 'Education level: ' . ($resource['level'] ?? '') . "\n"
            . 'Format: ' . ($resource['format'] ?? '') . "\n\n"
            . "About this resource:\n" . ($resource['description'] ?? '') . "\n\n"
            . 'Uploaded by: ' . ($resource['uploader'] ?? 'Kenya EduHub') . "\n"
            . 'Sign in to your dashboard and open My Resources to view or download it.';
        foreach ($users as $user) {
            try {
                $mail = new \PHPMailer\PHPMailer\PHPMailer(true);
                $mail->isSMTP();
                $mail->Host = $smtp['smtp_host'];
                $mail->SMTPAuth = true;
                $mail->Username = $smtp['smtp_username'];
                $mail->Password = $smtp['smtp_password'];
                $mail->SMTPSecure = $smtp['encryption'] ?? 'tls';
                $mail->Port = (int) ($smtp['smtp_port'] ?? 587);
                $mail->setFrom($smtp['email_from'] ?: $smtp['smtp_username'], 'Kenya EduHub');
                $mail->addAddress($user['email'], $user['name'] ?? '');
                $mail->isHTML(true);
                $mail->Subject = 'New resource: ' . ($resource['title'] ?? 'Kenya EduHub');
                $mail->Body = '<div style="margin:0;background:#f0f4f9;padding:28px 12px;font-family:Arial,sans-serif;color:#202124">'
                    . '<div style="max-width:600px;margin:0 auto;background:#fff;border:1px solid #dadce0;border-radius:14px;overflow:hidden">'
                    . '<div style="padding:24px 28px;background:#e8f0fe;border-bottom:1px solid #d2e3fc">'
                    . '<div style="font-size:12px;font-weight:700;letter-spacing:1px;color:#1967d2;text-transform:uppercase">Kenya EduHub resource update</div>'
                    . '<h1 style="margin:10px 0 0;font-size:23px;line-height:1.3;font-weight:600">A new resource is ready to explore</h1></div>'
                    . '<div style="padding:24px 28px"><p style="margin:0 0 18px">Hello ' . $escape($user['name'] ?? 'there') . ', a new learning resource has been shared with the community.</p>'
                    . '<h2 style="margin:0 0 16px;font-size:20px">' . $safeTitle . '</h2>'
                    . '<table role="presentation" style="width:100%;border-collapse:collapse;margin:0 0 18px">'
                    . '<tr><td style="padding:9px 0;border-bottom:1px solid #e8eaed;color:#5f6368;width:145px">Subject</td><td style="padding:9px 0;border-bottom:1px solid #e8eaed;font-weight:600">' . $safeSubject . '</td></tr>'
                    . '<tr><td style="padding:9px 0;border-bottom:1px solid #e8eaed;color:#5f6368">Education level</td><td style="padding:9px 0;border-bottom:1px solid #e8eaed;font-weight:600">' . $safeLevel . '</td></tr>'
                    . '<tr><td style="padding:9px 0;border-bottom:1px solid #e8eaed;color:#5f6368">Format</td><td style="padding:9px 0;border-bottom:1px solid #e8eaed;font-weight:600">' . $safeFormat . '</td></tr>'
                    . '<tr><td style="padding:9px 0;color:#5f6368">Uploaded by</td><td style="padding:9px 0;font-weight:600">' . $safeUploader . '</td></tr></table>'
                    . '<div style="padding:16px;background:#f8fafd;border-radius:10px"><div style="margin-bottom:7px;color:#5f6368;font-size:12px;font-weight:700;text-transform:uppercase">About this resource</div>' . $safeDescription . '</div>'
                    . '<p style="margin:20px 0 0">Sign in to your dashboard and open <strong>My Resources</strong> to view or download it.</p>'
                    . '<p style="margin:22px 0 0;color:#5f6368">Happy learning,<br>Kenya EduHub</p></div></div></div>';
                $mail->AltBody = $plainText;
                $mail->send();
            } catch (Throwable $e) {
                error_log('Resource upload email failed for a recipient: ' . $e->getMessage());
            }
        }
    } catch (Throwable $e) {
        error_log('Could not send resource upload emails: ' . $e->getMessage());
    }
}
