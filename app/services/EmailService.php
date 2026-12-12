<?php

require_once __DIR__ . '/../helpers/security.php';

class EmailService
{
    private array $config;

    public function __construct()
    {
        $configPath = __DIR__ . '/../config/mail.php';
        $this->config = is_file($configPath) ? require $configPath : [];
    }

    public function sendNotification(
        string $recipientEmail,
        string $recipientName,
        string $subject,
        string $content,
        ?string $link,
        string $trackingToken
    ): bool {
        $requiredSettings = [
            'smtp_host',
            'smtp_port',
            'smtp_username',
            'smtp_password',
            'from_email',
            'from_name',
            'app_url'
        ];
        foreach ($requiredSettings as $setting) {
            if (empty($this->config[$setting])) {
                error_log('Email notification not sent: mail configuration is incomplete.');
                return false;
            }
        }

        $appScheme = parse_url((string) $this->config['app_url'], PHP_URL_SCHEME);
        if (!filter_var($recipientEmail, FILTER_VALIDATE_EMAIL)
            || !filter_var($this->config['from_email'], FILTER_VALIDATE_EMAIL)
            || !filter_var($this->config['app_url'], FILTER_VALIDATE_URL)
            || !in_array($appScheme, ['http', 'https'], true)
        ) {
            error_log('Email notification not sent: an email or application URL is invalid.');
            return false;
        }

        $autoloadPath = __DIR__ . '/../../vendor/autoload.php';
        if (is_file($autoloadPath)) {
            require_once $autoloadPath;
        }
        if (!class_exists(\PHPMailer\PHPMailer\PHPMailer::class)) {
            error_log('Email notification not sent: install the Composer dependencies first.');
            return false;
        }

        $appUrl = rtrim($this->config['app_url'], '/');
        $trackingUrl = $appUrl . '/index.php?page=email-track&token=' .
            rawurlencode($trackingToken);
        $safeLink = $link !== null
            ? $appUrl . '/' . ltrim($link, '/')
            : $appUrl . '/index.php?page=notifications';

        $mail = new \PHPMailer\PHPMailer\PHPMailer(true);

        try {
            $mail->isSMTP();
            $mail->Host = (string) $this->config['smtp_host'];
            $mail->SMTPAuth = true;
            $mail->Username = (string) $this->config['smtp_username'];
            $mail->Password = (string) $this->config['smtp_password'];
            $mail->SMTPSecure = \PHPMailer\PHPMailer\PHPMailer::ENCRYPTION_STARTTLS;
            $mail->Port = (int) $this->config['smtp_port'];
            $mail->Timeout = 10;
            $mail->CharSet = 'UTF-8';
            $mail->setFrom(
                (string) $this->config['from_email'],
                (string) $this->config['from_name']
            );
            $mail->addAddress($recipientEmail, $recipientName);
            $mail->isHTML(true);
            $mail->Subject = $subject;
            $mail->Body = $this->buildNotificationHtml(
                $recipientName,
                $content,
                $safeLink,
                $trackingUrl
            );
            $mail->AltBody = "Bonjour {$recipientName},\n\n{$content}\n\n"
                . "Ouvrir ImmoLoc : {$safeLink}\n\n"
                . "Vous recevez cet email car une notification a été créée "
                . "dans votre compte ImmoLoc.";
            $mail->send();

            return true;
        } catch (\PHPMailer\PHPMailer\Exception $exception) {
            error_log('Email notification failed: ' . $exception->getMessage());
            return false;
        }
    }

    public function sendPaymentReceipt(array $details, string $recipient): bool
    {
        if (!in_array($recipient, ['client', 'owner'], true)) {
            throw new InvalidArgumentException('Invalid payment email recipient.');
        }

        $email = (string) ($details[$recipient . '_email'] ?? '');
        $name = (string) ($details[$recipient . '_name'] ?? '');
        $requiredSettings = [
            'smtp_host',
            'smtp_port',
            'smtp_username',
            'smtp_password',
            'from_email',
            'from_name',
        ];
        foreach ($requiredSettings as $setting) {
            if (empty($this->config[$setting])) {
                error_log('Payment email not sent: mail configuration is incomplete.');
                return false;
            }
        }

        if (!filter_var($email, FILTER_VALIDATE_EMAIL)
            || !filter_var($this->config['from_email'], FILTER_VALIDATE_EMAIL)
        ) {
            error_log('Payment email not sent: an email address is invalid.');
            return false;
        }

        $autoloadPath = __DIR__ . '/../../vendor/autoload.php';
        if (is_file($autoloadPath)) {
            require_once $autoloadPath;
        }
        if (!class_exists(\PHPMailer\PHPMailer\PHPMailer::class)) {
            error_log('Payment email not sent: install the Composer dependencies first.');
            return false;
        }

        $isClient = $recipient === 'client';
        $subject = $isClient
            ? 'Paiement confirmé - ImmoLoc'
            : 'Réservation payée - ImmoLoc';
        $safeName = e($name);
        $safeTitle = e((string) $details['apartment_title']);
        $safeCity = e((string) $details['city']);
        $safeDates = e((string) $details['dates']);
        $safeAmountMad = e((string) $details['amount_mad']);
        $safeAmountCharged = e((string) $details['amount_charged']);
        $heading = $isClient ? 'Votre séjour est réglé !' : 'Une réservation a été payée';
        $message = $isClient
            ? 'Votre paiement a été confirmé par Stripe. Votre réservation est prête.'
            : 'Le client a réglé sa réservation. Les détails de son séjour sont ci-dessous.';
        $appUrl = rtrim((string) ($this->config['app_url'] ?? ''), '/');
        $reservationPage = $isClient ? 'my-reservations' : 'owner-reservations';
        $reservationUrl = $appUrl . '/index.php?page=' . $reservationPage;
        $safeUrl = e($reservationUrl);

        $html = '<!doctype html><html lang="fr"><head><meta charset="UTF-8">'
            . '<meta name="viewport" content="width=device-width,initial-scale=1">'
            . '<style>body{margin:0;background:#f2f5fb;font-family:Arial,sans-serif;color:#17233d}'
            . '.wrap{max-width:600px;margin:36px auto;background:#fff;border-radius:18px;overflow:hidden}'
            . '.head{padding:30px;background:linear-gradient(125deg,#18264b,#5366df);color:#fff}'
            . '.body{padding:32px}.box{padding:20px;background:#f7f8fc;border-radius:12px}'
            . '.row{padding:8px 0;border-bottom:1px solid #e6eaf2}.btn{display:inline-block;'
            . 'margin-top:20px;padding:13px 20px;background:#5366df;border-radius:8px;'
            . 'color:#fff;text-decoration:none;font-weight:bold}</style></head><body>'
            . '<div class="wrap"><div class="head"><strong style="letter-spacing:2px">IMMOLOC</strong>'
            . '<div style="margin-top:20px;font-size:26px;font-weight:bold">' . $heading . '</div>'
            . '</div><div class="body"><p>Bonjour ' . $safeName . ',</p><p>'
            . $message . '</p><div class="box"><div class="row"><strong>Appartement</strong><br>'
            . $safeTitle . ' · ' . $safeCity . '</div><div class="row"><strong>Dates</strong><br>'
            . $safeDates . '</div><div class="row"><strong>Montant payé</strong><br>'
            . $safeAmountCharged . '</div><div style="padding-top:10px;color:#667085">'
            . 'Prix affiché : ' . $safeAmountMad . ' DH</div></div><a class="btn" href="'
            . $safeUrl . '">Ouvrir mes réservations</a><p style="margin-top:28px;color:#7a8599;'
            . 'font-size:12px">Cet email automatique confirme le paiement traité par Stripe.</p>'
            . '</div></div></body></html>';
        $plainText = "Bonjour {$name},\n\n{$message}\n\n"
            . "Appartement : {$details['apartment_title']} ({$details['city']})\n"
            . "Dates : {$details['dates']}\nMontant payé : {$details['amount_charged']}\n"
            . "Prix affiché : {$details['amount_mad']} DH\n{$reservationUrl}";

        $mail = new \PHPMailer\PHPMailer\PHPMailer(true);
        try {
            $mail->isSMTP();
            $mail->Host = (string) $this->config['smtp_host'];
            $mail->SMTPAuth = true;
            $mail->Username = (string) $this->config['smtp_username'];
            $mail->Password = (string) $this->config['smtp_password'];
            $mail->SMTPSecure = \PHPMailer\PHPMailer\PHPMailer::ENCRYPTION_STARTTLS;
            $mail->Port = (int) $this->config['smtp_port'];
            $mail->Timeout = 10;
            $mail->CharSet = 'UTF-8';
            $mail->setFrom(
                (string) $this->config['from_email'],
                (string) $this->config['from_name']
            );
            $mail->addAddress($email, $name);
            $mail->isHTML(true);
            $mail->Subject = $subject;
            $mail->Body = $html;
            $mail->AltBody = $plainText;
            $mail->send();

            return true;
        } catch (\PHPMailer\PHPMailer\Exception $exception) {
            error_log('Payment confirmation email failed: ' . $exception->getMessage());
            return false;
        }
    }

    private function buildNotificationHtml(
        string $recipientName,
        string $content,
        string $safeLink,
        string $trackingUrl
    ): string {
        $safeName = e($recipientName);
        $safeContent = nl2br(e($content));
        $escapedLink = e($safeLink);
        $escapedTrackingUrl = e($trackingUrl);
        $preheader = e(mb_substr($content, 0, 140));

        return '<!doctype html>'
            . '<html lang="fr"><head><meta charset="UTF-8">'
            . '<meta name="viewport" content="width=device-width, initial-scale=1.0">'
            . '<meta name="color-scheme" content="light only">'
            . '<style>'
            . 'body{margin:0!important;padding:0!important;background:#f2f5fb;}'
            . 'table{border-collapse:collapse;}'
            . 'a{color:#5366df;}'
            . '@media only screen and (max-width:620px){'
            . '.email-shell{width:100%!important;border-radius:0!important;}'
            . '.email-pad{padding-left:22px!important;padding-right:22px!important;}'
            . '.email-title{font-size:25px!important;line-height:1.25!important;}'
            . '.email-outer-pad{padding:0!important;}'
            . '}'
            . '</style></head>'
            . '<body style="margin:0;padding:0;background-color:#f2f5fb;'
            . 'font-family:Arial,Helvetica,sans-serif;color:#1b2740;">'
            . '<div style="display:none!important;visibility:hidden;opacity:0;'
            . 'color:transparent;height:0;width:0;overflow:hidden;mso-hide:all;">'
            . $preheader
            . '</div>'
            . '<table role="presentation" width="100%" cellpadding="0" cellspacing="0" '
            . 'border="0" style="width:100%;background-color:#f2f5fb;">'
            . '<tr><td class="email-outer-pad" align="center" style="padding:38px 14px;">'
            . '<table class="email-shell" role="presentation" width="600" cellpadding="0" '
            . 'cellspacing="0" border="0" style="width:100%;max-width:600px;'
            . 'background-color:#ffffff;border:1px solid #e6eaf2;border-radius:18px;'
            . 'overflow:hidden;box-shadow:0 16px 42px rgba(27,39,64,.10);">'
            . '<tr><td class="email-pad" style="padding:25px 34px;'
            . 'background-color:#18264b;background-image:linear-gradient(125deg,#18264b,#3448a6);">'
            . '<table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0">'
            . '<tr><td width="46" valign="middle">'
            . '<div style="width:38px;height:38px;line-height:38px;border-radius:12px;'
            . 'background-color:#ffffff;color:#4055ce;font-size:21px;font-weight:800;'
            . 'text-align:center;">I</div></td>'
            . '<td valign="middle" style="padding-left:10px;">'
            . '<div style="color:#ffffff;font-size:17px;font-weight:800;letter-spacing:1.4px;">'
            . 'IMMOLOC</div>'
            . '<div style="padding-top:3px;color:#cbd4ff;font-size:9px;font-weight:700;'
            . 'letter-spacing:1.5px;">LOCATION EN TOUTE SÉRÉNITÉ</div>'
            . '</td><td align="right" valign="middle">'
            . '<span style="display:inline-block;padding:7px 10px;border:1px solid '
            . 'rgba(255,255,255,.25);border-radius:20px;color:#e4e9ff;font-size:9px;'
            . 'font-weight:700;letter-spacing:.8px;">NOTIFICATION</span>'
            . '</td></tr></table></td></tr>'
            . '<tr><td class="email-pad" style="padding:35px 40px 32px;">'
            . '<div style="margin-bottom:12px;color:#6678df;font-size:10px;'
            . 'font-weight:800;letter-spacing:1.5px;text-transform:uppercase;">'
            . 'ACTUALITÉ DE VOTRE COMPTE</div>'
            . '<h1 class="email-title" style="margin:0 0 12px;color:#17233d;'
            . 'font-size:29px;line-height:1.2;font-weight:750;">Bonjour '
            . $safeName . ',</h1>'
            . '<p style="margin:0 0 24px;color:#68758c;font-size:15px;line-height:1.7;">'
            . 'Une nouvelle notification vous attend dans votre espace ImmoLoc.</p>'
            . '<table role="presentation" width="100%" cellpadding="0" cellspacing="0" '
            . 'border="0" style="width:100%;margin:0 0 25px;">'
            . '<tr><td style="padding:19px 20px;border:1px solid #e5e9f4;'
            . 'border-left:4px solid #6678e8;border-radius:10px;background-color:#f7f8fc;'
            . 'color:#293650;font-size:15px;line-height:1.7;">'
            . $safeContent
            . '</td></tr></table>'
            . '<table role="presentation" cellpadding="0" cellspacing="0" border="0" '
            . 'style="margin:0 0 24px;">'
            . '<tr><td align="center" bgcolor="#5366df" style="border-radius:9px;'
            . 'background-color:#5366df;box-shadow:0 7px 15px rgba(83,102,223,.22);">'
            . '<a href="' . $escapedLink . '" style="display:inline-block;padding:14px 24px;'
            . 'border:1px solid #5366df;border-radius:9px;color:#ffffff;'
            . 'font-size:14px;font-weight:700;line-height:1.2;text-decoration:none;">'
            . 'Ouvrir ImmoLoc&nbsp;&nbsp;&rarr;</a></td></tr></table>'
            . '<p style="margin:0 0 7px;color:#7a8599;font-size:12px;line-height:1.6;">'
            . 'Le bouton ne fonctionne pas ? Copiez ce lien dans votre navigateur :</p>'
            . '<p style="margin:0;color:#5366df;font-size:11px;line-height:1.6;'
            . 'word-break:break-all;"><a href="' . $escapedLink . '" style="color:#5366df;'
            . 'text-decoration:underline;">' . $escapedLink . '</a></p>'
            . '</td></tr>'
            . '<tr><td class="email-pad" style="padding:20px 40px 24px;'
            . 'border-top:1px solid #edf0f5;background-color:#fafbfe;">'
            . '<p style="margin:0 0 7px;color:#3c4963;font-size:12px;font-weight:700;">'
            . 'ImmoLoc · Votre prochain séjour commence ici</p>'
            . '<p style="margin:0;color:#929bad;font-size:11px;line-height:1.6;">'
            . 'Vous recevez cet email car une notification a été créée dans votre compte ImmoLoc. '
            . 'Cet email automatique ne nécessite pas de réponse.</p>'
            . '</td></tr></table>'
            . '<table role="presentation" width="600" cellpadding="0" cellspacing="0" '
            . 'border="0" style="width:100%;max-width:600px;"><tr><td align="center" '
            . 'style="padding:18px 10px 0;color:#a0a9b8;font-family:Arial,Helvetica,sans-serif;'
            . 'font-size:10px;line-height:1.5;">'
            . '© ' . date('Y') . ' ImmoLoc · Tous droits réservés'
            . '</td></tr></table>'
            . '</td></tr></table>'
            . '<img src="' . $escapedTrackingUrl . '" width="1" height="1" alt="" '
            . 'style="display:block;width:1px;height:1px;border:0;outline:none;'
            . 'text-decoration:none;" aria-hidden="true">'
            . '</body></html>';
    }
}
