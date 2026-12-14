<?php

function send_booking_notification_email(array $booking, $recipient)
{
    $subject = 'Novo pedido de horário - PowerLift Gym';
    $body = implode("\r\n", [
        'Foi recebido um novo pedido de horário:',
        '',
        'Nome: ' . $booking['name'],
        'Email: ' . $booking['email'],
        'Telefone: ' . $booking['phone'],
        ($booking['class_key'] !== null ? 'Aula: ' : 'Plano: ') . $booking['plan'],
        'Data: ' . $booking['date'],
        'Hora: ' . $booking['time'],
        'Recebido em: ' . $booking['created_at'],
    ]);
    $headers = [
        'From' => 'PowerLift Gym <PowerLiftGym0@gmail.com>',
        'Reply-To' => $booking['email'],
        'Content-Type' => 'text/plain; charset=UTF-8',
    ];
    $headerLines = [];
    foreach ($headers as $name => $value) {
        $headerLines[] = $name . ': ' . $value;
    }

    return mail(
        $recipient,
        $subject,
        $body,
        implode("\r\n", $headerLines)
    );
}

function send_login_notification_email(array $client, $recipient)
{
    $accountType = !empty($client['is_admin']) ? 'Administrador' : 'Cliente';
    $subject = 'Novo inicio de sessao - PowerLift Gym';
    $body = implode("\r\n", [
        'Foi iniciado um novo acesso ao PowerLift Gym:',
        '',
        'Nome: ' . $client['name'],
        'Email: ' . $client['email'],
        'Tipo de conta: ' . $accountType,
        'Data e hora: ' . date('Y-m-d H:i:s T'),
    ]);
    $headers = [
        'From' => 'PowerLift Gym <PowerLiftGym0@gmail.com>',
        'Content-Type' => 'text/plain; charset=UTF-8',
    ];
    $headerLines = [];
    foreach ($headers as $name => $value) {
        $headerLines[] = $name . ': ' . $value;
    }

    return mail(
        $recipient,
        $subject,
        $body,
        implode("\r\n", $headerLines)
    );
}
