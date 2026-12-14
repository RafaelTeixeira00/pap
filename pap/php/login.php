<?php
require_once __DIR__ . DIRECTORY_SEPARATOR . 'auth.php';
require_once __DIR__ . DIRECTORY_SEPARATOR . 'idioma.php';
start_app_session();

function e($value)
{
    return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

$loginError = '';
$loginStatus = 200;
$email = '';

$currentClient = app_current_client();
if ($currentClient !== null && ($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
    header('Location: ' . (!empty($currentClient['is_admin']) ? 'admin.php' : 'area-cliente.php'));
    exit;
}

if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
    $emailValue = $_POST['email'] ?? '';
    $password = $_POST['password'] ?? '';
    $token = $_POST['auth_csrf_token'] ?? '';
    $email = is_string($emailValue) ? trim($emailValue) : '';
    $emailLookup = strtolower($email);

    if (
        !is_string($token) ||
        !isset($_SESSION['auth_csrf_token']) ||
        !hash_equals($_SESSION['auth_csrf_token'], $token)
    ) {
        $loginError = 'A sessão expirou. Atualiza a página e tenta novamente.';
        $loginStatus = 400;
    } elseif (!is_string($password) || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $loginError = 'Email ou palavra-passe incorretos.';
        $loginStatus = 401;
    } else {
        try {
            $statement = app_database()->prepare(
                'SELECT id, name, email, password_hash, is_admin FROM client_accounts '
                . 'WHERE LOWER(email) = :email AND is_active = 1 LIMIT 1'
            );
            $statement->execute(['email' => $emailLookup]);
            $client = $statement->fetch();

            if ($client && password_verify($password, $client['password_hash'])) {
                session_regenerate_id(true);
                $_SESSION['client'] = [
                    'id' => (int) $client['id'],
                    'name' => $client['name'],
                    'email' => $client['email'],
                    'is_admin' => app_is_admin_account($client),
                ];
                unset($_SESSION['auth_csrf_token']);
                $_SESSION['login_notification_pending'] = true;
                header('Location: ' . ($_SESSION['client']['is_admin'] ? 'admin.php' : 'area-cliente.php'));
                exit;
            }

            $loginError = 'Email ou palavra-passe incorretos.';
            $loginStatus = 401;
        } catch (PDOException $error) {
            error_log('Falha na autenticação do cliente: ' . $error->getMessage());
            $loginError = 'Não foi possível ligar à área de cliente. Tenta novamente mais tarde.';
            $loginStatus = 503;
        } catch (RuntimeException $error) {
            error_log('Falha de configuração da autenticação: ' . $error->getMessage());
            $loginError = 'A autenticação ainda não está configurada. Contacta a receção.';
            $loginStatus = 503;
        }
    }
}

if ($loginError !== '') {
    http_response_code($loginStatus);
}
?>
<!doctype html>
<html lang="<?= e(app_language_tag()) ?>">
<head>
    <script src="../js/site-navigation.js"></script>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#090909">
    <link rel="icon" type="image/png" href="../assets/images/Icon.png">
    <title><?= e(t('Login')) ?> — PowerLift Gym</title>
    <link rel="stylesheet" href="../css/login.css">
</head>
<body>
    <main class="login-shell">
        <a class="brand" href="index.php" aria-label="<?= e(t('PowerLift Gym, início')) ?>">
            <?php include __DIR__ . DIRECTORY_SEPARATOR . 'Icon.php'; ?>
        </a>
        <?= language_selector() ?>
        <section class="panel" aria-labelledby="login-title">
            <p class="eyebrow"><?= e(t('Área de cliente')) ?></p>
            <h1 id="login-title"><?= e(t('Inicia sessão')) ?></h1>
            <p class="intro"><?= e(t('Entra na tua conta PowerLift.')) ?></p>
            <form method="post" action="SignIn.php">
                <input type="hidden" name="auth_csrf_token" value="<?= e(app_csrf_token()) ?>">
                <div class="field">
                    <label for="email"><?= e(t('Email')) ?></label>
                    <input id="email" name="email" type="email" autocomplete="email" required value="<?= e($email) ?>">
                </div>
                <div class="field">
                    <label for="password"><?= e(t('Palavra-passe')) ?></label>
                    <input id="password" name="password" type="password" autocomplete="current-password" required>
                </div>
                <button class="button" type="submit"><?= e(t('Entrar')) ?></button>
            </form>
            <?php if ($loginError !== ''): ?>
                <p class="notice" role="alert"><?= e(t($loginError)) ?></p>
            <?php endif; ?>
            <p class="register-link"><?= e(t('Ainda não tens conta?')) ?> <a href="registar.php"><?= e(t('Criar conta')) ?></a></p>
        </section>
        <a class="back-link" href="index.php"><?= e(t('← Voltar à página inicial')) ?></a>
    </main>
</body>
</html>
