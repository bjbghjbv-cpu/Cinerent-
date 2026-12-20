// Mobile menu, flash close button, and confirm prompts for destructive actions.
document.addEventListener('DOMContentLoaded', function () {
    var topbar = document.querySelector('.topbar');
    var toggle = document.querySelector('.menu-toggle');
    if (toggle && topbar) {
        toggle.addEventListener('click', function () {
            var open = topbar.classList.toggle('open');
            toggle.setAttribute('aria-expanded', open ? 'true' : 'false');
        });
    }

    document.querySelectorAll('.alert-close').forEach(function (btn) {
        btn.addEventListener('click', function () { btn.parentElement.remove(); });
    });

    document.querySelectorAll('form[data-confirm]').forEach(function (form) {
        form.addEventListener('submit', function (event) {
            if (!window.confirm(form.getAttribute('data-confirm'))) {
                event.preventDefault();
            }
        });
    });
});
