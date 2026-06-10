(function () {
    'use strict';

    var root = document.querySelector('[data-jnp-popup]');

    if (!root || typeof JNPDirectChatPopupConfig === 'undefined') {
        return;
    }

    var openButton = root.querySelector('[data-jnp-open]');
    var closeButton = root.querySelector('[data-jnp-close]');
    var backdrop = root.querySelector('[data-jnp-backdrop]');
    var dialog = root.querySelector('[data-jnp-dialog]');
    var form = root.querySelector('[data-jnp-form]');
    var errorMessage = root.querySelector('[data-jnp-error]');
    var lastFocusedElement = null;

    function getFocusableElements() {
        return Array.prototype.slice.call(
            dialog.querySelectorAll('button, input, textarea, [href], [tabindex]:not([tabindex="-1"])')
        );
    }

    function openPopup() {
        lastFocusedElement = document.activeElement;
        backdrop.hidden = false;
        dialog.hidden = false;
        openButton.setAttribute('aria-expanded', 'true');
        document.body.classList.add('jnp-direct-chat-popup-is-open');

        var firstInput = dialog.querySelector('input');

        if (firstInput) {
            firstInput.focus();
        }
    }

    function closePopup() {
        backdrop.hidden = true;
        dialog.hidden = true;
        openButton.setAttribute('aria-expanded', 'false');
        document.body.classList.remove('jnp-direct-chat-popup-is-open');
        clearError();

        if (lastFocusedElement) {
            lastFocusedElement.focus();
        }
    }

    function clearError() {
        errorMessage.hidden = true;
        errorMessage.textContent = '';

        form.querySelectorAll('[aria-invalid="true"]').forEach(function (field) {
            field.removeAttribute('aria-invalid');
        });
    }

    function showError(message, invalidField) {
        errorMessage.textContent = message;
        errorMessage.hidden = false;

        if (invalidField) {
            invalidField.setAttribute('aria-invalid', 'true');
            invalidField.focus();
        }
    }

    function validateForm() {
        clearError();

        var requiredFields = Array.prototype.slice.call(form.querySelectorAll('[required]'));
        var invalidField = requiredFields.find(function (field) {
            return !field.value.trim() || !field.checkValidity();
        });

        if (!invalidField) {
            return true;
        }

        if (invalidField.type === 'email' && invalidField.value.trim()) {
            showError('Ingresa un correo electrónico válido.', invalidField);
            return false;
        }

        showError('Completa todos los campos obligatorios.', invalidField);
        return false;
    }

    function buildChatMessage(formData) {
        var lines = [
            JNPDirectChatPopupConfig.initialMessage,
            '',
            '*Nombre:* ' + formData.get('firstName').trim(),
            '*Apellido:* ' + formData.get('lastName').trim(),
            '*Correo:* ' + formData.get('email').trim(),
            '*Asunto:* ' + formData.get('subject').trim()
        ];

        return lines.join('\n');
    }

    function openChat(event) {
        event.preventDefault();

        if (!validateForm()) {
            return;
        }

        var formData = new FormData(form);
        var message = buildChatMessage(formData);
        var chatUrl = 'https://wa.me/' + JNPDirectChatPopupConfig.phone + '?text=' + encodeURIComponent(message);

        window.open(chatUrl, '_blank', 'noopener,noreferrer');
        form.reset();
        closePopup();
    }

    function trapFocus(event) {
        if (event.key !== 'Tab' || dialog.hidden) {
            return;
        }

        var focusableElements = getFocusableElements();

        if (!focusableElements.length) {
            return;
        }

        var firstElement = focusableElements[0];
        var lastElement = focusableElements[focusableElements.length - 1];

        if (event.shiftKey && document.activeElement === firstElement) {
            event.preventDefault();
            lastElement.focus();
        } else if (!event.shiftKey && document.activeElement === lastElement) {
            event.preventDefault();
            firstElement.focus();
        }
    }

    openButton.addEventListener('click', openPopup);
    closeButton.addEventListener('click', closePopup);
    backdrop.addEventListener('click', closePopup);
    form.addEventListener('submit', openChat);

    document.addEventListener('keydown', function (event) {
        if (event.key === 'Escape' && !dialog.hidden) {
            closePopup();
            return;
        }

        trapFocus(event);
    });
})();
