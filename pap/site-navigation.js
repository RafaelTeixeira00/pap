(() => {
    if (window.top !== window.self) return;

    const shellUrl = new URL('site-shell.php', window.location.href);
    const pagePath = window.location.pathname.endsWith('/')
        ? `${window.location.pathname}index.php`
        : window.location.pathname;
    shellUrl.searchParams.set('path', `${pagePath}${window.location.search}${window.location.hash}`);
    window.location.replace(shellUrl.toString());
})();
