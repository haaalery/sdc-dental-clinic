<?php
/**
 * SDC Dental Care Management System
 * SMTP Email Configuration (Gmail / Standard SMTP STARTTLS or SSL)
 *
 * Set your Gmail App Password via environment variable SDC_MAIL_PASS
 * or directly in MAIL_SMTP_PASS below when deploying live.
 */

$envHost = getenv('SDC_MAIL_HOST');
$envPort = getenv('SDC_MAIL_PORT');
$envUser = getenv('SDC_MAIL_USER');
$envPass = getenv('SDC_MAIL_PASS');
$envEnabled = getenv('SDC_MAIL_ENABLED');

define('MAIL_HOST', $envHost !== false && $envHost !== '' ? $envHost : 'smtp.gmail.com');
define('MAIL_PORT', $envPort !== false && $envPort !== '' ? (int)$envPort : 587);
define('MAIL_ENCRYPTION', MAIL_PORT === 465 ? 'ssl' : 'tls');
define('MAIL_SMTP_USER', $envUser !== false && $envUser !== '' ? $envUser : 'sdcsmiledental@gmail.com');
define('MAIL_SMTP_PASS', $envPass !== false ? $envPass : '');
define('MAIL_FROM_EMAIL', MAIL_SMTP_USER);
define('MAIL_FROM_NAME', defined('APP_NAME') ? APP_NAME : 'SDC Dental Care');
define('MAIL_ENABLED', $envEnabled !== false ? filter_var($envEnabled, FILTER_VALIDATE_BOOLEAN) : (MAIL_SMTP_PASS !== ''));
