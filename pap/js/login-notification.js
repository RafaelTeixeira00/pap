(() => {
    const tokenInput = document.querySelector('form[action="logout.php"] input[name="auth_csrf_token"]');
    if (!tokenInput) return;

    fetch('login-notification.php', {
        method: 'POST',
        credentials: 'same-origin',
        headers: { 'Content-Type': 'application/x-www-form-urlencoded; charset=UTF-8' },
        body: new URLSearchParams({ auth_csrf_token: tokenInput.value }),
        keepalive: true,
    }).then((response) => {
        if (!response.ok) {
            console.error('Não foi possível enviar a notificação de início de sessão.');
        }
    }).catch((error) => {
        console.error('Falha ao enviar a notificação de início de sessão:', error);
    });
})();
