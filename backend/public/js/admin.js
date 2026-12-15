(function () {
    'use strict';

    var toggle = document.getElementById('sidebar-toggle');
    var sidebar = document.getElementById('sidebar');
    var backdrop = document.querySelector('.sidebar-backdrop');

    function setSidebar(open) {
        if (!toggle || !sidebar || !backdrop) return;
        document.body.classList.toggle('sidebar-open', open);
        backdrop.hidden = !open;
        toggle.setAttribute('aria-expanded', open ? 'true' : 'false');
    }

    if (toggle) {
        toggle.addEventListener('click', function () {
            setSidebar(!document.body.classList.contains('sidebar-open'));
        });
    }
    if (backdrop) {
        backdrop.addEventListener('click', function () {
            setSidebar(false);
        });
    }
    document.querySelectorAll('[data-sidebar-close]').forEach(function (element) {
        element.addEventListener('click', function () {
            setSidebar(false);
        });
    });

    document.querySelectorAll('form[data-confirm]').forEach(function (form) {
        form.addEventListener('submit', function (event) {
            if (!window.confirm(form.getAttribute('data-confirm') || '')) {
                event.preventDefault();
            }
        });
    });

    var themeToggle = document.getElementById('theme-toggle');
    if (themeToggle) {
        try {
            if (localStorage.getItem('afms-theme') === 'dark') {
                document.documentElement.classList.add('dark');
            }
        } catch (error) {
            /* storage unavailable */
        }
        themeToggle.addEventListener('click', function () {
            var dark = document.documentElement.classList.toggle('dark');
            try {
                localStorage.setItem('afms-theme', dark ? 'dark' : 'light');
            } catch (error) {
                /* ignore */
            }
        });
    }
})();
