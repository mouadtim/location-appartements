<?php

$autoloadPath = __DIR__ . '/../vendor/autoload.php';
if (is_file($autoloadPath)) {
    require_once $autoloadPath;
}

require_once __DIR__ . '/../app/config/database.php';
require_once __DIR__ . '/../app/controllers/StripeWebhookController.php';

(new StripeWebhookController(getDBConnection()))->handle();
