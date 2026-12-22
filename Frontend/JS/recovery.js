// Rol: controla el flujo de 3 pantallas de "Recuperar contraseña" (solicitar, verificar, restablecer).
// Relación: consume ../backend/controllers/recuperacion.php y reutiliza validaciones, toasts y navegación de sesión.

const recoveryRequestForm = document.querySelector("#recovery-request-form");
const recoveryVerifyForm = document.querySelector("#recovery-verify-form");
const recoveryResetForm = document.querySelector("#recovery-reset-form");
const recoveryResendBtn = document.querySelector("#recovery-resend-btn");
const recoveryEmailInput = document.querySelector("#recovery-email");
const recoveryCodeInput = document.querySelector("#recovery-code");

let recoveryEmail = "";
let resendCooldownTimer = null;
let resendSecondsLeft = 0;

function hideRecoveryForms() {
  if (recoveryRequestForm) recoveryRequestForm.hidden = true;
  if (recoveryVerifyForm) recoveryVerifyForm.hidden = true;
  if (recoveryResetForm) recoveryResetForm.hidden = true;
  if (typeof clearFormValidation === "function") {
    clearFormValidation(recoveryRequestForm);
    clearFormValidation(recoveryVerifyForm);
    clearFormValidation(recoveryResetForm);
  }
}

function setAuthSwitchToLogin() {
  const authSwitch = document.querySelector("#auth-switch");
  if (!authSwitch) return;
  authSwitch.innerHTML = "¿Recordaste tu contraseña? <button type=\"button\" id=\"show-login\">Inicia sesión</button>";
  const showLoginBtn = document.querySelector("#show-login");
  if (showLoginBtn) showLoginBtn.addEventListener("click", showLoginForm);
}

function startResendCooldown(seconds = 60) {
  if (!recoveryResendBtn) return;
  clearInterval(resendCooldownTimer);
  resendSecondsLeft = seconds;
  recoveryResendBtn.disabled = true;
  recoveryResendBtn.textContent = `Reenviar código (${resendSecondsLeft}s)`;
  resendCooldownTimer = setInterval(() => {
    resendSecondsLeft -= 1;
    if (resendSecondsLeft <= 0) {
      clearInterval(resendCooldownTimer);
      resendCooldownTimer = null;
      recoveryResendBtn.disabled = false;
      recoveryResendBtn.textContent = "Reenviar código";
      return;
    }
    recoveryResendBtn.textContent = `Reenviar código (${resendSecondsLeft}s)`;
  }, 1000);
}

function showRecoveryRequestForm() {
  loginForm.hidden = true;
  registerForm.hidden = true;
  hideRecoveryForms();
  if (!recoveryRequestForm) return;
  recoveryRequestForm.hidden = false;
  document.querySelector("#recovery-request-error").textContent = "";
  document.querySelector("#auth-title").textContent = "Recuperar contraseña";
  document.querySelector("#auth-subtitle").textContent = "Ingresa tu correo para recibir un código de 6 dígitos.";
  setAuthSwitchToLogin();
  if (recoveryEmailInput) {
    recoveryEmailInput.value = recoveryEmail;
    recoveryEmailInput.focus();
  }
}

function showRecoveryVerifyForm(message = "") {
  loginForm.hidden = true;
  registerForm.hidden = true;
  hideRecoveryForms();
  if (!recoveryVerifyForm) return;
  recoveryVerifyForm.hidden = false;
  document.querySelector("#recovery-verify-error").textContent = "";
  const infoEl = document.querySelector("#recovery-verify-info");
  if (infoEl) {
    infoEl.textContent = message || "Si el correo está registrado, recibirás un código.";
  }
  document.querySelector("#auth-title").textContent = "Verifica tu código";
  document.querySelector("#auth-subtitle").textContent = "Escribe el código de 6 dígitos enviado a tu correo.";
  setAuthSwitchToLogin();
  if (recoveryCodeInput) {
    recoveryCodeInput.value = "";
    recoveryCodeInput.focus();
  }
}

async function showRecoveryResetForm() {
  try {
    const state = await requestJson("../backend/controllers/recuperacion.php", "GET");
    if (!state || !state.verificado) {
      showRecoveryRequestForm();
      document.querySelector("#recovery-request-error").textContent = "Debes verificar un código válido antes de cambiar tu contraseña.";
      return;
    }
  } catch (err) {
    showRecoveryRequestForm();
    document.querySelector("#recovery-request-error").textContent = err.message;
    return;
  }

  loginForm.hidden = true;
  registerForm.hidden = true;
  hideRecoveryForms();
  if (!recoveryResetForm) return;
  recoveryResetForm.reset();
  recoveryResetForm.hidden = false;
  document.querySelector("#recovery-reset-error").textContent = "";
  document.querySelector("#auth-title").textContent = "Nueva contraseña";
  document.querySelector("#auth-subtitle").textContent = "Crea una contraseña segura de al menos 8 caracteres.";
  setAuthSwitchToLogin();
  const pwdInput = document.querySelector("#recovery-password");
  if (pwdInput) pwdInput.focus();
}

const showRecoveryBtn = document.querySelector("#show-recovery");
if (showRecoveryBtn) {
  showRecoveryBtn.addEventListener("click", showRecoveryRequestForm);
}

const changeEmailBtn = document.querySelector("#recovery-change-email");
if (changeEmailBtn) {
  changeEmailBtn.addEventListener("click", showRecoveryRequestForm);
}

if (recoveryCodeInput) {
  recoveryCodeInput.addEventListener("input", () => {
    const cleaned = recoveryCodeInput.value.replace(/\D+/g, "").slice(0, 6);
    if (recoveryCodeInput.value !== cleaned) recoveryCodeInput.value = cleaned;
  });
}

if (recoveryRequestForm) {
  recoveryRequestForm.addEventListener("submit", async event => {
    event.preventDefault();
    if (typeof validateRecoveryRequestForm === "function" && !validateRecoveryRequestForm()) return;
    const errorEl = document.querySelector("#recovery-request-error");
    const submitBtn = recoveryRequestForm.querySelector("button[type='submit']");
    const email = recoveryEmailInput.value.trim().toLowerCase();
    errorEl.textContent = "";
    submitBtn.disabled = true;
    try {
      const result = await requestJson("../backend/controllers/recuperacion.php", "POST", {
        accion: "solicitar",
        email,
      });
      recoveryEmail = email;
      startResendCooldown(60);
      showRecoveryVerifyForm(result.mensaje || "Si el correo está registrado, recibirás un código.");
    } catch (requestError) {
      errorEl.textContent = requestError.message;
    } finally {
      submitBtn.disabled = false;
    }
  });
}

if (recoveryResendBtn) {
  recoveryResendBtn.addEventListener("click", async () => {
    if (!recoveryEmail || resendSecondsLeft > 0) return;
    const errorEl = document.querySelector("#recovery-verify-error");
    const infoEl = document.querySelector("#recovery-verify-info");
    errorEl.textContent = "";
    recoveryResendBtn.disabled = true;
    try {
      const result = await requestJson("../backend/controllers/recuperacion.php", "POST", {
        accion: "reenviar",
        email: recoveryEmail,
      });
      if (infoEl) infoEl.textContent = result.mensaje || "Si el correo está registrado, recibirás un código.";
      if (recoveryCodeInput) {
        recoveryCodeInput.value = "";
        recoveryCodeInput.focus();
      }
      startResendCooldown(60);
    } catch (requestError) {
      errorEl.textContent = requestError.message;
      recoveryResendBtn.disabled = false;
    }
  });
}

if (recoveryVerifyForm) {
  recoveryVerifyForm.addEventListener("submit", async event => {
    event.preventDefault();
    if (typeof validateRecoveryVerifyForm === "function" && !validateRecoveryVerifyForm()) return;
    const errorEl = document.querySelector("#recovery-verify-error");
    const submitBtn = recoveryVerifyForm.querySelector("button[type='submit']");
    const codigo = recoveryCodeInput.value.trim();
    errorEl.textContent = "";
    submitBtn.disabled = true;
    try {
      await requestJson("../backend/controllers/recuperacion.php", "POST", {
        accion: "verificar",
        email: recoveryEmail,
        codigo,
      });
      await showRecoveryResetForm();
    } catch (requestError) {
      errorEl.textContent = requestError.message;
    } finally {
      submitBtn.disabled = false;
    }
  });
}

if (recoveryResetForm) {
  recoveryResetForm.addEventListener("submit", async event => {
    event.preventDefault();
    if (typeof validateRecoveryResetForm === "function" && !validateRecoveryResetForm()) return;
    const errorEl = document.querySelector("#recovery-reset-error");
    const submitBtn = recoveryResetForm.querySelector("button[type='submit']");
    const contrasena = document.querySelector("#recovery-password").value;
    const confirmar = document.querySelector("#recovery-password-confirm").value;
    errorEl.textContent = "";
    submitBtn.disabled = true;
    try {
      const result = await requestJson("../backend/controllers/recuperacion.php", "POST", {
        accion: "restablecer",
        contrasena,
        confirmar_contrasena: confirmar,
      });
      recoveryEmail = "";
      clearInterval(resendCooldownTimer);
      resendCooldownTimer = null;
      resendSecondsLeft = 0;
      showLogin();
      if (typeof showToast === "function") {
        showToast(result.mensaje || "Contraseña actualizada correctamente. Ya puedes iniciar sesión.", "success");
      }
    } catch (requestError) {
      errorEl.textContent = requestError.message;
    } finally {
      submitBtn.disabled = false;
    }
  });
}
