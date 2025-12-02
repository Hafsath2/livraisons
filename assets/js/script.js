document.addEventListener('DOMContentLoaded', function() {
    // Validation email
    const emailInputs = document.querySelectorAll('input[type="email"]');
    emailInputs.forEach(input => {
        input.addEventListener('blur', function() {
            const emailRegex = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
            if (!emailRegex.test(this.value)) {
                this.classList.add('is-invalid');
                showError(this, 'Email invalide');
            } else {
                this.classList.remove('is-invalid');
                clearError(this);
            }
        });
    });

    // Force du mot de passe
    const passwordInputs = document.querySelectorAll('input[type="password"]');
    passwordInputs.forEach(input => {
        input.addEventListener('input', function() {
            if (this.value.length > 0 && this.value.length < 8) {
                this.classList.add('is-invalid');
                showError(this, 'Le mot de passe doit contenir au moins 8 caractères');
            } else {
                this.classList.remove('is-invalid');
                clearError(this);
            }
        });
    });

    // Confirmation mot de passe
    const confirmPassword = document.getElementById('confirm_password');
    if (confirmPassword) {
        const password = document.getElementById('password');
        confirmPassword.addEventListener('input', function() {
            if (this.value !== password.value) {
                this.classList.add('is-invalid');
                showError(this, 'Les mots de passe ne correspondent pas');
            } else {
                this.classList.remove('is-invalid');
                clearError(this);
            }
        });
    }

    function showError(input, message) {
        clearError(input);
        const errorDiv = document.createElement('div');
        errorDiv.className = 'invalid-feedback';
        errorDiv.textContent = message;
        input.parentNode.appendChild(errorDiv);
    }

    function clearError(input) {
        const errorDiv = input.parentNode.querySelector('.invalid-feedback');
        if (errorDiv) {
            errorDiv.remove();
        }
    }
});