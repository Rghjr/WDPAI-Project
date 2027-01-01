(function () {
    const passwordField = document.getElementById('password');
    const emailField = document.getElementById('email');
    const demoPassword = 'AssetFix2026!';

    document.querySelectorAll('.demo-account-pill').forEach(function (pill) {
        pill.addEventListener('click', function () {
            const email = pill.getAttribute('data-email') || '';
            if (emailField) {
                emailField.value = email;
            }
            if (passwordField) {
                passwordField.value = demoPassword;
            }
            if (emailField) {
                emailField.focus();
            }
        });
    });
})();
