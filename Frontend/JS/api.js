// Rol: cliente HTTP centralizado y gestión automática de token CSRF.
let csrfToken = null;

// Función setCsrfToken: Actualiza el estado de la interfaz o de una variable.
function setCsrfToken(token) {
  if (typeof token === "string" && token.length > 0) {
    csrfToken = token;
  }
}

// Función getCsrfHeaders: Ejecuta la operación getCsrfHeaders y actualiza el resultado correspondiente.
function getCsrfHeaders(extraHeaders = {}) {
  return {
    Accept: "application/json",
    ...(csrfToken ? { "X-CSRF-Token": csrfToken } : {}),
    ...extraHeaders,
  };
}
