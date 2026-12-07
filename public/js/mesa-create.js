(function () {
  'use strict';

  var input = document.getElementById('archivos');
  var preview = document.getElementById('archivos-preview');
  var form = document.getElementById('mesaForm');
  var maxFileSize = 5 * 1024 * 1024; // 5MB

  if (!input || !preview) return;

  function hayArchivoMuyGrande() {
    return seleccion.some(function (file) {
      return file.size > maxFileSize;
    });
  }

  // Archivos seleccionados. El navegador REEMPLAZA la selección cada vez que se abre el
  // selector; aquí se van acumulando para que el ciudadano pueda agregar uno por uno.
  var MAX_ARCHIVOS = 5;
  var seleccion = [];

  function escaparHtml(texto) {
    var div = document.createElement('div');
    div.textContent = texto;
    return div.innerHTML;
  }

  function mismoArchivo(a, b) {
    return a.name === b.name && a.size === b.size && a.lastModified === b.lastModified;
  }

  // Vuelca la lista acumulada al input real (es lo que se envía con el formulario)
  function sincronizar() {
    var dt = new DataTransfer();
    seleccion.forEach(function (f) { dt.items.add(f); });
    input.files = dt.files; // asignar files no dispara 'change'
    renderizar();
  }

  function renderizar() {
    preview.innerHTML = '';
    if (seleccion.length === 0) return;

    var contador = document.createElement('div');
    contador.className = 'small text-muted mb-2';
    contador.textContent = seleccion.length + ' de ' + MAX_ARCHIVOS + ' archivos' +
      (seleccion.length < MAX_ARCHIVOS ? ' — puedes seleccionar más para agregarlos.' : ' (máximo alcanzado).');
    preview.appendChild(contador);

    var container = document.createElement('div');
    container.className = 'row g-2';

    seleccion.forEach(function (file, index) {
      var isValid = file.size <= maxFileSize;
      var sizeMB = (file.size / 1024 / 1024).toFixed(2);
      var sizeText = sizeMB < 1 ? (file.size / 1024).toFixed(1) + ' KB' : sizeMB + ' MB';

      var icon = 'file-earmark';
      if (file.type.includes('pdf')) icon = 'file-pdf';
      else if (file.type.includes('word')) icon = 'file-word';
      else if (file.type.includes('image')) icon = 'file-image';

      var nombre = escaparHtml(file.name);
      var col = document.createElement('div');
      col.className = 'col-12 col-sm-6 col-md-4';
      col.innerHTML = `
        <div class="card file-preview-card ${isValid ? '' : 'border-danger'}">
          <div class="card-body p-2">
            <div class="d-flex align-items-start">
              <i class="bi bi-${icon} fs-3 text-primary me-2"></i>
              <div class="flex-grow-1 min-w-0">
                <div class="small fw-semibold text-truncate" title="${nombre}">${nombre}</div>
                <div class="text-muted" style="font-size: 0.75rem">${sizeText}</div>
                ${!isValid ? '<div class="text-danger small">Archivo muy grande (máx. 5 MB)</div>' : ''}
              </div>
              <button type="button" class="btn btn-sm btn-link text-danger p-0 ms-2" data-index="${index}"
                      title="Quitar archivo" aria-label="Quitar ${nombre}">
                <i class="bi bi-x-circle"></i>
              </button>
            </div>
          </div>
        </div>
      `;
      container.appendChild(col);
    });

    preview.appendChild(container);

    preview.querySelectorAll('[data-index]').forEach(function (btn) {
      btn.addEventListener('click', function () {
        seleccion.splice(parseInt(this.getAttribute('data-index'), 10), 1);
        sincronizar();
      });
    });
  }

  input.addEventListener('change', function () {
    var nuevos = Array.prototype.slice.call(this.files || []);
    var descartados = 0;

    nuevos.forEach(function (f) {
      if (seleccion.some(function (s) { return mismoArchivo(s, f); })) return; // ya estaba
      if (seleccion.length >= MAX_ARCHIVOS) { descartados++; return; }
      seleccion.push(f);
    });

    sincronizar();

    if (descartados > 0) {
      showValidationMessage('Solo puedes adjuntar hasta ' + MAX_ARCHIVOS + ' archivos. ' +
        descartados + ' archivo(s) no se agregaron.', 'warning');
    }
  });

  // Validación del formulario con feedback visual mejorado
  if (form) {
    var submitButton = form.querySelector('button[type="submit"]');
    var originalButtonText = submitButton ? submitButton.innerHTML : '';
    var isSubmitting = false;

    form.addEventListener('submit', function(e) {
      // Prevenir múltiples envíos
      if (isSubmitting) {
        e.preventDefault();
        e.stopPropagation();
        return;
      }

      // Validar formulario
      if (!form.checkValidity()) {
        e.preventDefault();
        e.stopPropagation();
        form.classList.add('was-validated');

        // Mostrar alerta de campos requeridos
        var firstInvalidField = form.querySelector(':invalid');
        if (firstInvalidField) {
          // Scroll al primer campo inválido
          firstInvalidField.scrollIntoView({ behavior: 'smooth', block: 'center' });
          firstInvalidField.focus();

          // Mostrar mensaje de error
          showValidationMessage('Por favor, complete todos los campos obligatorios marcados con (*)', 'error');
        }
        return;
      }

      // Bloquear envío si algún archivo supera el máximo permitido
      if (hayArchivoMuyGrande()) {
        e.preventDefault();
        e.stopPropagation();
        preview.scrollIntoView({ behavior: 'smooth', block: 'center' });
        showValidationMessage('Uno o más archivos superan el tamaño máximo de 5MB. Quítalos o reemplázalos antes de enviar.', 'error');
        return;
      }

      // Si es válido, marcar como enviando y cambiar botón
      form.classList.add('was-validated');
      isSubmitting = true;

      if (submitButton) {
        submitButton.disabled = true;
        submitButton.innerHTML = '<span class="spinner-border spinner-border-sm me-2" role="status" aria-hidden="true"></span>Enviando...';
      }
    });

    // Resetear estado si hay error de servidor
    window.addEventListener('pageshow', function() {
      isSubmitting = false;
      if (submitButton) {
        submitButton.disabled = false;
        submitButton.innerHTML = originalButtonText;
      }
    });
  }

  // Función para mostrar mensajes de validación
  function showValidationMessage(message, type) {
    // Buscar si ya existe un mensaje
    var existingAlert = document.querySelector('.validation-alert');
    if (existingAlert) {
      existingAlert.remove();
    }

    // Crear alerta
    var alertClass = type === 'error' ? 'alert-danger' : 'alert-warning';
    var iconClass = type === 'error' ? 'bi-exclamation-circle-fill' : 'bi-exclamation-triangle-fill';

    var alert = document.createElement('div');
    alert.className = 'alert ' + alertClass + ' alert-dismissible fade show validation-alert shadow-sm';
    alert.setAttribute('role', 'alert');
    alert.style.animation = 'slideInDown 0.3s ease-out';
    alert.innerHTML = `
      <div class="d-flex align-items-center">
        <i class="bi ${iconClass} fs-4 me-3"></i>
        <div class="flex-grow-1">${message}</div>
      </div>
      <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Cerrar"></button>
    `;

    // Insertar antes del formulario
    var formCard = document.querySelector('.mesa-form-card');
    if (formCard) {
      formCard.parentNode.insertBefore(alert, formCard);
    }

    // Auto-cerrar después de 5 segundos
    setTimeout(function() {
      if (alert && alert.parentNode) {
        alert.classList.remove('show');
        setTimeout(function() {
          if (alert.parentNode) alert.remove();
        }, 150);
      }
    }, 5000);
  }

  // Validación en tiempo real del DNI
  var dniInput = document.getElementById('dni');
  if (dniInput) {
    dniInput.addEventListener('input', function() {
      this.value = this.value.replace(/\D/g, '').substring(0, 8);
    });
  }
})();
