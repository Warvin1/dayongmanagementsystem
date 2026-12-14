// Kini nag-toggle tali sa plain text ug hidden password.
if (typeof document !== "undefined") {
  document.addEventListener("contextmenu", function (event) {
    if (event.target.closest("input, textarea, [contenteditable='true']")) return;
    event.preventDefault();
  });

  document.addEventListener("selectstart", function (event) {
    if (event.target.closest("input, textarea, [contenteditable='true']")) return;
    event.preventDefault();
  });

  document.addEventListener("copy", function (event) {
    if (event.target.closest("input, textarea, [contenteditable='true']")) return;
    event.preventDefault();
  });
}

document.querySelectorAll("[data-password-toggle]").forEach((button) => {
  const inputId = button.getAttribute("aria-controls") || button.dataset.passwordToggle;
  const input = document.getElementById(inputId);
  if (!input) return;

  button.addEventListener("click", () => {
    const showPassword = input.type === "password";
    input.type = showPassword ? "text" : "password";
    button.setAttribute("aria-label", showPassword ? "Hide password" : "Show password");
    button.setAttribute("aria-pressed", String(showPassword));
    const eyeOpen = button.querySelector(".eye-open");
    const eyeOff = button.querySelector(".eye-off");
    if (eyeOpen) eyeOpen.hidden = showPassword;
    if (eyeOff) eyeOff.hidden = !showPassword;
  });
});
