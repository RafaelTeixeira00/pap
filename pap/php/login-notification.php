<?php
require_once __DIR__ . DIRECTORY_SEPARATOR . 'auth.php';
require_once __DIR__ . DIRECTORY_SEPARATOR . 'email.php';
start_app_session();

if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
    header('Allow: POST');
    http_response_code(405);
    exit;
}

$client = app_current_client();
if ($client === null || empty($_SESSION['login_notification_pending'])) {
    http_response_code(204);
    exit;
}

$token = $_POST['auth_csrf_token'] ?? '';
if (
    !is_string($token) ||
    !isset($_SESSION['auth_csrf_token']) ||
    !is_string($_SESSION['auth_csrf_token']) ||
    !hash_equals($_SESSION['auth_csrf_token'], $token)
) {
    http_response_code(403);
    exit;
}

unset($_SESSION['login_notification_pending']);
session_write_close();
ignore_user_abort(true);

if (!send_login_notification_email($client, app_admin_email())) {
    error_log('O PHP mail() não confirmou o envio da notificação de início de sessão.');
    http_response_code(500);
    exit;
}

http_response_code(204);
