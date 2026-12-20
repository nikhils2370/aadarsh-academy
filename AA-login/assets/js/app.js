
document.addEventListener("DOMContentLoaded", () => {
  const password = document.getElementById("password");
  const toggle = document.getElementById("togglePassword");
  const form = document.getElementById("loginForm");
  const email = document.getElementById("email");

  if (toggle && password) {
    toggle.addEventListener("click", () => {
      const show = password.type === "password";
      password.type = show ? "text" : "password";
      toggle.setAttribute("aria-pressed", String(show));
      toggle.setAttribute(
        "aria-label",
        show ? "Hide password" : "Show password"
      );
    });
  }

  if (form) {
    form.addEventListener("submit", (event) => {
      let valid = true;

      const emailError = document.getElementById("emailError");
      const passwordError = document.getElementById("passwordError");

      const emailValue = email.value.trim();

      emailError.textContent = "";
      passwordError.textContent = "";

      // Correct email validation
      const emailPattern = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;

      if (!emailValue || !emailPattern.test(emailValue)) {
        emailError.textContent = "Enter a valid email address.";
        valid = false;
      }

      if (!password.value) {
        passwordError.textContent = "Enter your password.";
        valid = false;
      }

      if (!valid) {
        event.preventDefault();

        if (emailError.textContent) {
          email.focus();
        } else {
          password.focus();
        }
      }
    });
  }
});
