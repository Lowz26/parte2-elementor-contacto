(function () {
  'use strict';

  var EMAIL_REGEX = /^[^\s@]+@[^\s@]+\.[^\s@]{2,}$/;

  var form = document.getElementById('lsn-contact-form');
  if (!form) {
    return;
  }

  var nombreInput = document.getElementById('lsn-nombre');
  var emailInput = document.getElementById('lsn-email');
  var mensajeInput = document.getElementById('lsn-mensaje');
  var sensitiveTooltip = document.getElementById('lsn-sensitive-tooltip');
  var feedbackBox = document.getElementById('lsn-form-feedback');
  var submitBtn = document.getElementById('lsn-submit-btn');
  var submitBtnText = submitBtn ? submitBtn.querySelector('.lsn-btn-text') : null;

  var fields = {
    nombre: {
      input: nombreInput,
      wrapper: form.querySelector('[data-field="nombre"]'),
      errorEl: document.getElementById('lsn-nombre-error'),
    },
    email: {
      input: emailInput,
      wrapper: form.querySelector('[data-field="email"]'),
      errorEl: document.getElementById('lsn-email-error'),
    },
    mensaje: {
      input: mensajeInput,
      wrapper: form.querySelector('[data-field="mensaje"]'),
      errorEl: document.getElementById('lsn-mensaje-error'),
    },
  };

  function setFieldError(fieldKey, message) {
    var field = fields[fieldKey];
    if (!field) {
      return;
    }

    if (message) {
      field.wrapper.classList.add('lsn-field--error');
      field.input.setAttribute('aria-invalid', 'true');
      field.errorEl.textContent = message;
    } else {
      field.wrapper.classList.remove('lsn-field--error');
      field.input.removeAttribute('aria-invalid');
      field.errorEl.textContent = '';
    }
  }

  function clearAllErrors() {
    Object.keys(fields).forEach(function (key) {
      setFieldError(key, '');
    });
  }

  function showFeedback(type, message) {
    if (!feedbackBox) {
      return;
    }

    feedbackBox.hidden = false;
    feedbackBox.className = 'lsn-feedback ' + (type === 'success' ? 'lsn-feedback--success' : 'lsn-feedback--error');
    feedbackBox.textContent = message;
  }

  function clearFeedback() {
    if (!feedbackBox) {
      return;
    }

    feedbackBox.hidden = true;
    feedbackBox.className = 'lsn-feedback';
    feedbackBox.textContent = '';
  }

  function showSensitiveTooltip() {
    if (!sensitiveTooltip) {
      return;
    }
    sensitiveTooltip.classList.add('is-visible');
    sensitiveTooltip.setAttribute('aria-hidden', 'false');
  }

  function hideSensitiveTooltip() {
    if (!sensitiveTooltip) {
      return;
    }
    sensitiveTooltip.classList.remove('is-visible');
    sensitiveTooltip.setAttribute('aria-hidden', 'true');
  }

  function validateField(fieldKey) {
    var field = fields[fieldKey];
    if (!field) {
      return '';
    }

    var value = field.input.value.trim();

    if (fieldKey === 'nombre') {
      if (!value) {
        return 'El nombre es obligatorio.';
      }
      if (value.length < 2) {
        return 'Ingresa al menos 2 caracteres para tu nombre.';
      }
      if (value.length > 120) {
        return 'El nombre no puede superar los 120 caracteres.';
      }
    }

    if (fieldKey === 'email') {
      if (!value) {
        return 'El correo electrónico es obligatorio.';
      }
      if (value.length > 180 || !EMAIL_REGEX.test(value)) {
        return 'Ingresa un correo electrónico con formato válido.';
      }
    }

    if (fieldKey === 'mensaje') {
      if (!value) {
        return 'El mensaje no puede estar vacío.';
      }
      if (value.length > 2000) {
        return 'El mensaje no puede superar los 2000 caracteres.';
      }
    }

    return '';
  }

  function validateForm() {
    var errors = {};
    var firstInvalidInput = null;

    ['nombre', 'email', 'mensaje'].forEach(function (key) {
      var errorMsg = validateField(key);
      setFieldError(key, errorMsg);
      if (errorMsg) {
        errors[key] = errorMsg;
        if (!firstInvalidInput) {
          firstInvalidInput = fields[key].input;
        }
      }
    });

    if (firstInvalidInput) {
      firstInvalidInput.focus();
      showFeedback('error', 'Por favor corrige los campos marcados en rojo antes de enviar.');
      return false;
    }

    return true;
  }

  function setLoading(isLoading) {
    if (!submitBtn) {
      return;
    }
    submitBtn.disabled = isLoading;
    if (submitBtnText) {
      submitBtnText.textContent = isLoading ? 'Enviando...' : 'Enviar';
    }
  }

  // Limpia errores en tiempo real al corregir cada campo
  ['nombre', 'email', 'mensaje'].forEach(function (key) {
    var field = fields[key];
    if (!field) {
      return;
    }

    field.input.addEventListener('input', function () {
      if (field.wrapper.classList.contains('lsn-field--error')) {
        var err = validateField(key);
        setFieldError(key, err);
      }

      if (key === 'mensaje') {
        if (field.input.value.length > 0) {
          showSensitiveTooltip();
        } else {
          hideSensitiveTooltip();
        }
      }
    });
  });

  if (mensajeInput) {
    mensajeInput.addEventListener('blur', function () {
      hideSensitiveTooltip();
    });
  }

  form.addEventListener('submit', async function (event) {
    event.preventDefault();
    clearFeedback();

    if (!validateForm()) {
      return;
    }

    var endpoint = form.getAttribute('data-endpoint') || './api/contacto.php';
    var payload = {
      nombre: nombreInput.value.trim(),
      email: emailInput.value.trim(),
      mensaje: mensajeInput.value.trim(),
    };

    setLoading(true);

    try {
      var response = await fetch(endpoint, {
        method: 'POST',
        headers: {
          'Content-Type': 'application/json',
          Accept: 'application/json',
        },
        body: JSON.stringify(payload),
      });

      var result = await response.json().catch(function () {
        return {};
      });

      if (!response.ok || !result.success) {
        if (result.errors && typeof result.errors === 'object') {
          Object.keys(result.errors).forEach(function (key) {
            setFieldError(key, result.errors[key]);
          });
        }

        showFeedback(
          'error',
          result.message || 'No se pudo enviar el formulario. Revisa los datos e intenta nuevamente.'
        );
        return;
      }

      clearAllErrors();
      form.reset();
      hideSensitiveTooltip();
      showFeedback('success', result.message || 'Gracias por contactarnos');
    } catch (_err) {
      showFeedback(
        'error',
        'No se pudo conectar con el servidor. Verifica tu conexión e intenta nuevamente.'
      );
    } finally {
      setLoading(false);
    }
  });
})();
