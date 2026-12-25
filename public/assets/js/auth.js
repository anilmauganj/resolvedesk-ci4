"use strict";

document.addEventListener("DOMContentLoaded", () => {
  initializePasswordToggles();
  initializePasswordConfirmation();
});

/**
 * Enable password visibility controls.
 */
function initializePasswordToggles() {
  const buttons = document.querySelectorAll("[data-password-toggle]");

  buttons.forEach((button) => {
    const input = document.getElementById(button.dataset.passwordToggle);

    if (!(input instanceof HTMLInputElement)) {
      return;
    }

    button.addEventListener("click", () => {
      const isHidden = input.type === "password";

      input.type = isHidden ? "text" : "password";
      button.textContent = isHidden ? "Hide" : "Show";

      button.setAttribute(
        "aria-label",
        isHidden ? "Hide password" : "Show password",
      );

      button.setAttribute("aria-pressed", String(isHidden));
    });
  });
}

/**
 * Validate password confirmation on registration.
 */
function initializePasswordConfirmation() {
  const password = document.getElementById("password");
  const confirmation = document.getElementById("password_confirm");

  if (
    !(password instanceof HTMLInputElement) ||
    !(confirmation instanceof HTMLInputElement)
  ) {
    return;
  }

  function validateConfirmation() {
    const mismatch =
      confirmation.value !== "" && password.value !== confirmation.value;

    confirmation.setCustomValidity(mismatch ? "Passwords do not match." : "");
  }

  password.addEventListener("input", validateConfirmation);
  confirmation.addEventListener("input", validateConfirmation);
}
