/* Shared retro theme switch for admin / contabilidad / historial / manage_apk */
(function () {
    var html = document.documentElement;
    var cb = document.getElementById('retro-switch');
    var label = document.getElementById('retro-switch-label');

    function apply(theme) {
        html.setAttribute('data-retro-theme', theme);
        localStorage.setItem('retro-theme', theme);
        if (cb) cb.checked = (theme === 'dark');
        if (label) label.textContent = (theme === 'dark') ? 'NOCHE' : 'DÍA';
    }

    var saved = localStorage.getItem('retro-theme');
    if (!saved) saved = localStorage.getItem('theme') === 'dark' ? 'dark' : 'light';
    apply(saved);

    if (cb) {
        cb.addEventListener('change', function () {
            apply(cb.checked ? 'dark' : 'light');
        });
    }

    window.applyRetroTheme = apply;
})();
