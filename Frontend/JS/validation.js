// Rol: validaciones en cliente, feedback visual por campo, ver/ocultar contraseña, medidor de fortaleza y contadores de caracteres.
// Relación: se carga antes de common.js y expone helpers globales reutilizados por autenticación, modales y formularios administrativos/cliente.

const NAME_REGEX = /^[A-Za-zÁÉÍÓÚÜÑáéíóúüñ]+(?:\s+[A-Za-zÁÉÍÓÚÜÑáéíóúüñ]+)*$/;
const EMAIL_REGEX = /^[^\s@]+@[^\s@]+\.[^\s@]{2,}$/;
const PHONE_REGEX = /^\d{7,15}$/;
const MAX_VIDEO_BYTES = 220 * 1024 * 1024;

const EYE_OPEN_SVG = `<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/><circle cx="12" cy="12" r="3"/></svg>`;
const EYE_OFF_SVG = `<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M17.94 17.94A10.07 10.07 0 0 1 12 20c-7 0-11-8-11-8a18.45 18.45 0 0 1 5.06-5.94"/><path d="M9.9 4.24A9.12 9.12 0 0 1 12 4c7 0 11 8 11 8a18.5 18.5 0 0 1-2.16 3.19"/><line x1="1" y1="1" x2="23" y2="23"/></svg>`;

function isStrongEnoughPassword(pwd) {
  return pwd.length >= 8
    && pwd.trim().length > 0
    && /[A-Za-zÁÉÍÓÚÜÑáéíóúüñ]/.test(pwd)
    && /\d/.test(pwd);
}

function getFieldContainer(input) {
  if (!input) return null;
  return input.closest(".field") || input.closest(".terms-checkbox-wrap");
}

function setFieldError(input, message) {
  const field = getFieldContainer(input);
  if (!field) return false;
  field.classList.add("is-invalid");
  field.classList.remove("is-valid");
  input.setAttribute("aria-invalid", "true");
  let errorEl = field.querySelector(":scope > .field-error");
  if (!errorEl) {
    errorEl = document.createElement("span");
    errorEl.className = "field-error";
    errorEl.setAttribute("role", "alert");
    field.appendChild(errorEl);
  }
  errorEl.textContent = message;
  errorEl.hidden = false;
  return false;
}

function setFieldValid(input, markValid = true) {
  const field = getFieldContainer(input);
  if (!field) return true;
  field.classList.remove("is-invalid");
  const hasValue = input.type === "checkbox"
    ? input.checked
    : input.type === "file"
      ? Boolean(input.files && input.files.length > 0)
      : String(input.value || "").trim() !== "";
  field.classList.toggle("is-valid", Boolean(markValid && hasValue));
  input.removeAttribute("aria-invalid");
  const errorEl = field.querySelector(":scope > .field-error");
  if (errorEl) {
    errorEl.textContent = "";
    errorEl.hidden = true;
  }
  return true;
}

function clearFormValidation(formEl) {
  if (!formEl) return;
  formEl.querySelectorAll(".field, .terms-checkbox-wrap").forEach(container => {
    container.classList.remove("is-invalid", "is-valid");
    container.querySelectorAll(":scope > .field-error").forEach(err => {
      err.textContent = "";
      err.hidden = true;
    });
  });
  formEl.querySelectorAll("input, select, textarea").forEach(el => {
    el.removeAttribute("aria-invalid");
    delete el.dataset.touched;
  });
  formEl.querySelectorAll(".password-input-wrap").forEach(wrap => {
    const input = wrap.querySelector("input");
    const btn = wrap.querySelector(".password-toggle");
    if (input) input.type = "password";
    if (btn) {
      btn.setAttribute("aria-pressed", "false");
      btn.setAttribute("aria-label", "Mostrar contraseña");
      btn.innerHTML = EYE_OPEN_SVG;
    }
  });
  const strengthEl = formEl.querySelector("#register-password-strength");
  if (strengthEl) {
    strengthEl.hidden = true;
    strengthEl.classList.remove("is-weak", "is-fair", "is-strong");
  }
  refreshCharCounters(formEl);
}

function initPasswordToggles() {
  const ids = ["login-password", "register-password", "register-password-confirm", "barber-password", "recovery-password", "recovery-password-confirm"];
  ids.forEach(id => {
    const input = document.getElementById(id);
    if (!input || input.parentElement.classList.contains("password-input-wrap")) return;
    const wrap = document.createElement("div");
    wrap.className = "password-input-wrap";
    input.parentNode.insertBefore(wrap, input);
    wrap.appendChild(input);

    const toggle = document.createElement("button");
    toggle.type = "button";
    toggle.className = "password-toggle";
    toggle.setAttribute("aria-label", "Mostrar contraseña");
    toggle.setAttribute("aria-pressed", "false");
    toggle.title = "Mostrar u ocultar contraseña";
    toggle.innerHTML = EYE_OPEN_SVG;
    toggle.addEventListener("click", () => {
      const showing = input.type === "text";
      input.type = showing ? "password" : "text";
      toggle.setAttribute("aria-pressed", String(!showing));
      toggle.setAttribute("aria-label", showing ? "Mostrar contraseña" : "Ocultar contraseña");
      toggle.innerHTML = showing ? EYE_OPEN_SVG : EYE_OFF_SVG;
      input.focus();
    });
    wrap.appendChild(toggle);
  });
}

function updateRegisterPasswordStrength() {
  const input = document.getElementById("register-password");
  const container = document.getElementById("register-password-strength");
  const label = document.getElementById("register-password-label");
  if (!input || !container || !label) return;
  const val = input.value;
  container.classList.remove("is-weak", "is-fair", "is-strong");
  if (!val) {
    container.hidden = true;
    return;
  }
  container.hidden = false;
  if (!isStrongEnoughPassword(val)) {
    container.classList.add("is-weak");
    label.textContent = "Débil: usa mínimo 8 caracteres con letras y números";
    return;
  }
  const hasUpper = /[A-ZÁÉÍÓÚÜÑ]/.test(val);
  const hasLower = /[a-záéíóúüñ]/.test(val);
  const hasSymbol = /[^A-Za-zÁÉÍÓÚÜÑáéíóúüñ\d\s]/.test(val);
  if (val.length >= 10 || (hasUpper && hasLower && (hasSymbol || val.length >= 9))) {
    container.classList.add("is-strong");
    label.textContent = "Contraseña segura";
  } else {
    container.classList.add("is-fair");
    label.textContent = "Aceptable: cumple con letras y números";
  }
}

function updateSingleCounter(textarea) {
  const max = Number(textarea.getAttribute("maxlength"));
  if (!max) return;
  const field = textarea.closest(".field") || textarea.parentElement;
  const counter = field ? field.querySelector(".char-counter") : null;
  if (!counter) return;
  const len = textarea.value.length;
  counter.textContent = `${len.toLocaleString("es-CO")} / ${max.toLocaleString("es-CO")}`;
  counter.classList.toggle("near-limit", len >= max * 0.9 && len < max);
  counter.classList.toggle("at-limit", len >= max);
}

function initCharCounters() {
  document.querySelectorAll("textarea[maxlength]").forEach(textarea => {
    if (textarea.dataset.counterReady === "1") return;
    textarea.dataset.counterReady = "1";
    const row = document.createElement("div");
    row.className = "char-counter-row";
    const span = document.createElement("span");
    span.className = "char-counter";
    row.appendChild(span);
    textarea.insertAdjacentElement("afterend", row);
    textarea.addEventListener("input", () => updateSingleCounter(textarea));
    updateSingleCounter(textarea);
  });
}

function refreshCharCounters(root = document) {
  if (!root) return;
  root.querySelectorAll("textarea[maxlength]").forEach(updateSingleCounter);
}

function validateSingleField(input) {
  if (!input || !input.id) return true;
  const value = String(input.value || "");
  const trimmed = value.trim();

  switch (input.id) {
    case "login-identifier":
      return trimmed.length >= 3
        ? setFieldValid(input)
        : setFieldError(input, "Ingresa tu usuario o correo electrónico (mínimo 3 caracteres).");
    case "login-password":
      return value.length >= 1
        ? setFieldValid(input)
        : setFieldError(input, "Ingresa tu contraseña.");
    case "register-name":
    case "nombre":
      return (trimmed.length >= 2 && trimmed.length <= 50 && NAME_REGEX.test(trimmed))
        ? setFieldValid(input)
        : setFieldError(input, "Ingresa un nombre válido (solo letras, mínimo 2 caracteres).");
    case "register-lastname":
    case "apellido":
      return (trimmed.length >= 2 && trimmed.length <= 50 && NAME_REGEX.test(trimmed))
        ? setFieldValid(input)
        : setFieldError(input, "Ingresa un apellido válido (solo letras, mínimo 2 caracteres).");
    case "register-email":
    case "email":
      return (trimmed.length <= 100 && EMAIL_REGEX.test(trimmed))
        ? setFieldValid(input)
        : setFieldError(input, "Ingresa un correo electrónico válido (ej. nombre@dominio.com).");
    case "register-phone":
    case "telefono":
      return PHONE_REGEX.test(trimmed)
        ? setFieldValid(input)
        : setFieldError(input, "El teléfono debe tener entre 7 y 15 dígitos numéricos.");
    case "register-password":
      return isStrongEnoughPassword(value)
        ? setFieldValid(input)
        : setFieldError(input, "Mínimo 8 caracteres incluyendo al menos una letra y un número.");
    case "register-password-confirm": {
      const pwd = document.getElementById("register-password");
      return (value.length > 0 && pwd && value === pwd.value)
        ? setFieldValid(input)
        : setFieldError(input, "Las contraseñas no coinciden.");
    }
    case "accept-terms":
      return input.checked
        ? setFieldValid(input, false)
        : setFieldError(input, "Debes leer y aceptar los Términos y Condiciones.");
    case "especialidad":
      if (input.closest("[hidden]")) return true;
      return (trimmed.length >= 3 && trimmed.length <= 100)
        ? setFieldValid(input)
        : setFieldError(input, "Indica la especialidad del barbero (mínimo 3 caracteres).");
    case "barber-password":
      if (input.closest("[hidden]")) return true;
      if (input.required && value === "") {
        return setFieldError(input, "Define una contraseña para habilitar la cuenta del barbero.");
      }
      if (value !== "" && !isStrongEnoughPassword(value)) {
        return setFieldError(input, "Mínimo 8 caracteres incluyendo al menos una letra y un número.");
      }
      return setFieldValid(input, value !== "");
    case "service-name":
      return (trimmed.length >= 3 && trimmed.length <= 100)
        ? setFieldValid(input)
        : setFieldError(input, "El nombre del servicio debe tener entre 3 y 100 caracteres.");
    case "service-price": {
      const num = Number(trimmed);
      return (trimmed !== "" && Number.isFinite(num) && num >= 1000 && num <= 99999999)
        ? setFieldValid(input)
        : setFieldError(input, "Ingresa un precio válido desde $1.000 COP.");
    }
    case "service-duration": {
      const num = Number(trimmed);
      return (trimmed !== "" && Number.isInteger(num) && num >= 5 && num <= 720)
        ? setFieldValid(input)
        : setFieldError(input, "La duración debe ser un número entero entre 5 y 720 minutos.");
    }
    case "service-description":
      return trimmed.length <= 2000
        ? setFieldValid(input, trimmed.length > 0)
        : setFieldError(input, "La descripción no puede superar 2.000 caracteres.");
    case "video-title":
      return (trimmed.length >= 3 && trimmed.length <= 120)
        ? setFieldValid(input)
        : setFieldError(input, "El título del video debe tener entre 3 y 120 caracteres.");
    case "video-description":
      return trimmed.length <= 2000
        ? setFieldValid(input, trimmed.length > 0)
        : setFieldError(input, "La descripción no puede superar 2.000 caracteres.");
    case "video-file": {
      if (!input.files || input.files.length === 0) return setFieldValid(input, false);
      const file = input.files[0];
      const isMp4 = file.type === "video/mp4" || /\.mp4$/i.test(file.name);
      if (!isMp4) {
        return setFieldError(input, "Selecciona únicamente un archivo en formato MP4.");
      }
      if (file.size <= 0 || file.size > MAX_VIDEO_BYTES) {
        return setFieldError(input, "El archivo supera el límite permitido de 220 MB.");
      }
      return setFieldValid(input, true);
    }
    case "manual-title":
      return (trimmed.length >= 3 && trimmed.length <= 120)
        ? setFieldValid(input)
        : setFieldError(input, "El título del manual debe tener entre 3 y 120 caracteres.");
    case "manual-content":
      return (trimmed.length >= 15 && trimmed.length <= 100000)
        ? setFieldValid(input)
        : setFieldError(input, "El contenido del manual debe tener al menos 15 caracteres.");
    case "suggestion-title":
      return (trimmed.length >= 4 && trimmed.length <= 120)
        ? setFieldValid(input)
        : setFieldError(input, "Escribe un asunto claro (mínimo 4 caracteres).");
    case "suggestion-detail":
      return (trimmed.length >= 10 && trimmed.length <= 2000)
        ? setFieldValid(input)
        : setFieldError(input, "Describe los detalles con al menos 10 caracteres.");
    case "quality-title":
      return (trimmed.length >= 4 && trimmed.length <= 120)
        ? setFieldValid(input)
        : setFieldError(input, "Escribe un título descriptivo (mínimo 4 caracteres).");
    case "quality-detail":
      return (trimmed.length >= 10 && trimmed.length <= 2000)
        ? setFieldValid(input)
        : setFieldError(input, "Describe el detalle con al menos 10 caracteres.");
    case "recovery-email":
      return (trimmed.length <= 100 && EMAIL_REGEX.test(trimmed))
        ? setFieldValid(input)
        : setFieldError(input, "Ingresa un correo electrónico válido (ej. nombre@dominio.com).");
    case "recovery-code":
      return /^\d{6}$/.test(trimmed)
        ? setFieldValid(input)
        : setFieldError(input, "Ingresa el código numérico de 6 dígitos.");
    case "recovery-password":
      return (value.length >= 8 && value.trim().length > 0)
        ? setFieldValid(input)
        : setFieldError(input, "La nueva contraseña debe tener al menos 8 caracteres.");
    case "recovery-password-confirm": {
      const pwd = document.getElementById("recovery-password");
      return (value.length > 0 && pwd && value === pwd.value)
        ? setFieldValid(input)
        : setFieldError(input, "Las contraseñas no coinciden.");
    }
    default:
      return true;
  }
}

function validateIds(ids) {
  let firstInvalid = null;
  let allValid = true;
  ids.forEach(id => {
    const el = document.getElementById(id);
    if (!el) return;
    el.dataset.touched = "1";
    const ok = validateSingleField(el);
    if (!ok) {
      allValid = false;
      if (!firstInvalid) firstInvalid = el;
    }
  });
  if (firstInvalid && typeof firstInvalid.focus === "function") {
    firstInvalid.focus();
  }
  return allValid;
}

function validateLoginForm() {
  return validateIds(["login-identifier", "login-password"]);
}

function validateRegisterForm() {
  return validateIds([
    "register-name",
    "register-lastname",
    "register-email",
    "register-phone",
    "register-password",
    "register-password-confirm",
    "accept-terms",
  ]);
}

function validateUserModalForm(type) {
  const ids = ["nombre", "apellido", "email", "telefono"];
  if (type === "barberos") {
    ids.push("especialidad", "barber-password");
  }
  return validateIds(ids);
}

function validateServiceForm() {
  return validateIds(["service-name", "service-price", "service-duration", "service-description"]);
}

function validateVideoForm() {
  return validateIds(["video-title", "video-description", "video-file"]);
}

function validateManualForm() {
  return validateIds(["manual-title", "manual-content"]);
}

function validateSuggestionForm() {
  return validateIds(["suggestion-title", "suggestion-detail"]);
}

function validateQualityForm() {
  return validateIds(["quality-title", "quality-detail"]);
}

function validateRecoveryRequestForm() {
  return validateIds(["recovery-email"]);
}

function validateRecoveryVerifyForm() {
  return validateIds(["recovery-code"]);
}

function validateRecoveryResetForm() {
  return validateIds(["recovery-password", "recovery-password-confirm"]);
}

function initLiveValidation() {
  const watchedIds = [
    "login-identifier", "login-password",
    "register-name", "register-lastname", "register-email", "register-phone",
    "register-password", "register-password-confirm", "accept-terms",
    "nombre", "apellido", "email", "telefono", "especialidad", "barber-password",
    "service-name", "service-price", "service-duration", "service-description",
    "video-title", "video-description", "video-file",
    "manual-title", "manual-content",
    "suggestion-title", "suggestion-detail",
    "quality-title", "quality-detail",
    "recovery-email", "recovery-code", "recovery-password", "recovery-password-confirm",
  ];

  // Sanitiza teléfonos para aceptar únicamente dígitos (máx. 15).
  ["register-phone", "telefono"].forEach(id => {
    const input = document.getElementById(id);
    if (!input) return;
    input.addEventListener("input", () => {
      const cleaned = input.value.replace(/\D+/g, "").slice(0, 15);
      if (input.value !== cleaned) input.value = cleaned;
    });
  });

  // Medidor de fortaleza y revalidación de confirmación al editar la contraseña de registro.
  const registerPassword = document.getElementById("register-password");
  if (registerPassword) {
    registerPassword.addEventListener("input", () => {
      updateRegisterPasswordStrength();
      const confirmInput = document.getElementById("register-password-confirm");
      if (confirmInput && (confirmInput.dataset.touched === "1" || confirmInput.value.length > 0)) {
        validateSingleField(confirmInput);
      }
    });
  }

  watchedIds.forEach(id => {
    const input = document.getElementById(id);
    if (!input) return;
    input.addEventListener("blur", () => {
      if (input.type === "checkbox" || input.type === "file") return;
      input.dataset.touched = "1";
      validateSingleField(input);
    });
    const eventName = (input.type === "checkbox" || input.type === "file") ? "change" : "input";
    input.addEventListener(eventName, () => {
      const field = getFieldContainer(input);
      if (input.type === "checkbox" || input.type === "file" || input.dataset.touched === "1" || (field && field.classList.contains("is-invalid"))) {
        validateSingleField(input);
      }
    });
  });
}

initPasswordToggles();
initCharCounters();
initLiveValidation();
