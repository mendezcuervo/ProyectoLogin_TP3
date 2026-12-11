/* ======================================================================
   AuthApp — JavaScript Vanilla
   Manejo de formularios de autenticación mediante Fetch API + async/await.
   ====================================================================== */

window.Auth = (function () {
    'use strict';

    /**
     * Muestra un mensaje temporal (flash) en la parte superior del formulario.
     */
    function showMessage(message, type = 'info') {
        removeExistingMessages();
        const wrapper = document.querySelector('.auth-card form') || document.querySelector('.dashboard-main');
        if (!wrapper) return;

        const el = document.createElement('div');
        el.className = 'alert alert-' + (type === 'success' ? 'success' : 'error');
        el.textContent = message;
        el.style.marginBottom = '14px';
        wrapper.prepend(el);

        setTimeout(() => {
            el.style.opacity = '0';
            setTimeout(() => el.remove(), 220);
        }, 4500);
    }

    function removeExistingMessages() {
        document.querySelectorAll('.auth-card form > .alert, .dashboard-main > .alert').forEach((el) => el.remove());
    }

    /**
     * Muestra errores de validación debajo de cada campo correspondiente.
     * Busca un span con id "<nombreCampo>Error".
     */
    function showErrors(errors, form) {
        removeFieldErrors(form);
        if (!Array.isArray(errors)) {
            errors = [String(errors)];
        }
        errors.forEach(function (err) {
            // Si el error menciona un campo, intenta asociarlo
            const lower = String(err).toLowerCase();
            let target = null;
            ['email', 'password', 'first_name', 'last_name', 'password_confirm'].forEach(function (field) {
                if (lower.includes(field) && !target) {
                    target = form.querySelector('#' + field + 'Error');
                }
            });
            const node = document.createElement('span');
            node.className = 'field-error';
            node.textContent = err;
            if (target) {
                target.textContent = err;
            } else {
                showMessage(err, 'error');
            }
        });
    }

    function removeFieldErrors(form) {
        form.querySelectorAll('.field-error').forEach(function (el) { el.textContent = ''; });
    }

    /**
     * Envía un FormData mediante fetch y devuelve la respuesta JSON.
     * Añade el token CSRF si no viene en el FormData.
     */
    async function submitForm(url, formData) {
        if (!formData.has('csrf_token')) {
            const tokenEl = document.querySelector('input[name="csrf_token"]');
            if (tokenEl) {
                formData.set('csrf_token', tokenEl.value);
            }
        }

        const response = await fetch(url, {
            method: 'POST',
            credentials: 'same-origin',
            headers: {
                'Accept': 'application/json',
                'X-Requested-With': 'XMLHttpRequest',
            },
            body: formData,
        });

        let data;
        try {
            data = await response.json();
        } catch (e) {
            return { success: false, errors: ['Respuesta del servidor inválida.'] };
        }

        if (!response.ok) {
            return {
                success: false,
                errors: data && data.errors ? data.errors : [data.error || 'Error del servidor.'],
            };
        }
        return data;
    }

    /**
     * Petición JSON genérica (usada por logout).
     */
    async function fetchJson(url, options = {}) {
        const response = await fetch(url, {
            method: options.method || 'POST',
            credentials: 'same-origin',
            headers: {
                'Accept': 'application/json',
                'X-Requested-With': 'XMLHttpRequest',
                'Content-Type': 'application/json',
            },
            body: options.body || undefined,
        });
        try {
            return await response.json();
        } catch (e) {
            return null;
        }
    }

    /**
     * Alterna la visibilidad de una contraseña.
     */
    function setupToggleButtons() {
        document.querySelectorAll('.toggle-password').forEach(function (btn) {
            btn.addEventListener('click', function () {
                const field = btn.closest('.password-field');
                if (!field) return;
                const input = field.querySelector('input');
                if (!input) return;
                const showing = input.type === 'text';
                input.type = showing ? 'password' : 'text';
                btn.textContent = showing ? '👁' : '🙈';
                btn.setAttribute('aria-label', showing ? 'Mostrar contraseña' : 'Ocultar contraseña');
            });
        });
    }

    function init() {
        setupToggleButtons();
    }

    return {
        init: init,
        submitForm: submitForm,
        fetchJson: fetchJson,
        showMessage: showMessage,
        showErrors: showErrors,
    };
})();

document.addEventListener('DOMContentLoaded', window.Auth.init);
