<?php
require_once __DIR__ . DIRECTORY_SEPARATOR . 'auth.php';
require_once __DIR__ . DIRECTORY_SEPARATOR . 'idioma.php';
start_app_session();
$client = require_client();

function e($value)
{
    return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

$notice = $_SESSION['client_notice'] ?? '';
$noticeIsError = false;
unset($_SESSION['client_notice']);

if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST' && isset($_POST['cancel_booking_id'])) {
    $token = $_POST['auth_csrf_token'] ?? '';
    $bookingIdInput = $_POST['cancel_booking_id'];
    $bookingId = is_string($bookingIdInput) ? filter_var($bookingIdInput, FILTER_VALIDATE_INT) : false;

    if (
        !is_string($token) ||
        !isset($_SESSION['auth_csrf_token']) ||
        !hash_equals($_SESSION['auth_csrf_token'], $token) ||
        $bookingId === false ||
        $bookingId < 1
    ) {
        $notice = 'Não foi possível cancelar a marcação. Atualiza a página e tenta novamente.';
        $noticeIsError = true;
        http_response_code(400);
    } else {
        $connection = app_database();
        $statement = $connection->prepare(
            'SELECT id, status, booking_date FROM bookings '
            . 'WHERE id = :id AND client_account_id = :client_id LIMIT 1'
        );
        $statement->execute([
            'id' => $bookingId,
            'client_id' => (int) $client['id'],
        ]);
        $booking = $statement->fetch();

        if (!$booking) {
            $notice = 'A marcação não existe ou não pertence à tua conta.';
            $noticeIsError = true;
            http_response_code(404);
        } elseif ($booking['status'] === 'cancelled') {
            $notice = 'Esta marcação já foi cancelada.';
        } elseif ($booking['booking_date'] < (new DateTimeImmutable('today'))->format('Y-m-d')) {
            $notice = 'Não é possível cancelar uma marcação passada.';
            $noticeIsError = true;
            http_response_code(400);
        } else {
            $update = $connection->prepare(
                "UPDATE bookings SET status = 'cancelled' WHERE id = :id AND client_account_id = :client_id"
            );
            $update->execute([
                'id' => $bookingId,
                'client_id' => (int) $client['id'],
            ]);
            $_SESSION['client_notice'] = 'A marcação foi cancelada.';
            header('Location: area-cliente.php');
            exit;
        }
    }
}

$bookingStatement = app_database()->prepare(
    'SELECT id, booking_date, booking_time, plan_key, class_key, status FROM bookings '
    . 'WHERE client_account_id = :client_id ORDER BY booking_date DESC, booking_time DESC'
);
$bookingStatement->execute(['client_id' => (int) $client['id']]);
$bookings = $bookingStatement->fetchAll();
$classDefinitions = require __DIR__ . DIRECTORY_SEPARATOR . 'aulas-config.php';
$classNames = [];
foreach ($classDefinitions as $key => $class) {
    $classNames[$key] = $class['title'];
}
?>
<!doctype html>
<html lang="<?= e(app_language_tag()) ?>">
<head>
    <script src="../js/site-navigation.js"></script>
    <meta charset="utf-8">
    <link rel="icon" type="image/png" href="../assets/images/Icon.png">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#090909">
    <title><?= e(t('Área de cliente')) ?> — PowerLift Gym</title>
    <script src="../js/login-notification.js" defer></script>
    <link rel="stylesheet" href="../css/area-cliente.css">
</head>
<body>
    <main>
        <?= language_selector() ?>
        <p class="eyebrow"><?= e(t('Área de cliente')) ?></p>
        <h1><?= e(t('Olá, ')) ?><?= e($client['name'] ?? '') ?></h1>
        <p><?= e(t('A tua sessão foi iniciada com sucesso.')) ?></p>
        <?php if ($notice !== ''): ?>
            <p class="notice<?= $noticeIsError ? ' error' : '' ?>" role="<?= $noticeIsError ? 'alert' : 'status' ?>"><?= e(t($notice)) ?></p>
        <?php endif; ?>
        <div class="account">
            <strong><?= e(t('Email da conta')) ?></strong>
            <?= e($client['email'] ?? '') ?>
        </div>
        <section class="bookings" aria-labelledby="bookings-title">
            <h2 id="bookings-title"><?= e(t('As minhas marcações')) ?></h2>
            <?php if (count($bookings) === 0): ?>
                <p><?= e(t('Ainda não tens marcações associadas à tua conta.')) ?></p>
            <?php else: ?>
                <?php foreach ($bookings as $booking): ?>
                    <?php
                    $planNames = [
                        'base' => t('Base'),
                        'power' => t('Power'),
                        'personal' => t('Personal Training'),
                    ];
                    $bookingLabel = $booking['class_key'] !== null && isset($classNames[$booking['class_key']])
                        ? t($classNames[$booking['class_key']])
                        : t($planNames[$booking['plan_key']] ?? $booking['plan_key']);
                    $canCancel = $booking['status'] !== 'cancelled' &&
                        $booking['booking_date'] >= (new DateTimeImmutable('today'))->format('Y-m-d');
                    ?>
                    <article class="booking">
                        <strong><?= e(date('d/m/Y', strtotime($booking['booking_date']))) ?> — <?= e(substr($booking['booking_time'], 0, 5)) ?></strong>
                        <p><?= e($bookingLabel) ?> · <?= e(t($booking['status'] === 'pending' ? 'Pendente' : ($booking['status'] === 'confirmed' ? 'Confirmada' : 'Cancelada'))) ?></p>
                        <?php if ($canCancel): ?>
                            <form method="post">
                                <input type="hidden" name="auth_csrf_token" value="<?= e(app_csrf_token()) ?>">
                                <input type="hidden" name="cancel_booking_id" value="<?= e($booking['id']) ?>">
                                <button class="cancel-button" type="submit"><?= e(t('Cancelar marcação')) ?></button>
                            </form>
                        <?php endif; ?>
                    </article>
                <?php endforeach; ?>
            <?php endif; ?>
        </section>
        <form method="post" action="logout.php">
            <input type="hidden" name="auth_csrf_token" value="<?= e(app_csrf_token()) ?>">
            <button class="button" type="submit"><?= e(t('Terminar sessão')) ?></button>
            <a href="index.php"><?= e(t('Voltar ao site')) ?></a>
        </form>
    </main>
</body>
</html>
