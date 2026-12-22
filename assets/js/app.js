/**
 * Shared site-wide JavaScript: mobile navigation toggle, password visibility toggle,
 * quick-search / auth regex validation, and booking cancellation modal.
 */
(function (global) {
  "use strict";

  function initMobileMenu() {
    var toggle = document.getElementById("menu-toggle");
    var nav = document.getElementById("site-nav");
    if (!toggle || !nav) {
      return;
    }
    toggle.addEventListener("click", function () {
      var isOpen = nav.classList.toggle("open");
      if (isOpen) {
        document.body.classList.add("menu-open");
      } else {
        document.body.classList.remove("menu-open");
      }
    });
  }

  function initPasswordToggle() {
    var button = document.getElementById("toggle-password");
    var input = document.getElementById("password");
    if (!button || !input) {
      return;
    }
    button.addEventListener("click", function () {
      var reveal = input.type === "password";
      input.type = reveal ? "text" : "password";
      button.textContent = reveal ? "Hide" : "Show";
    });
  }

  function initQuickSearchValidation() {
    var form = document.getElementById("quick-search-form");
    var v = global.RentoraValidation;
    if (!form || !v) {
      return;
    }
    form.addEventListener("submit", function (event) {
      var pickup = document.getElementById("quick-pickup").value;
      var ret = document.getElementById("quick-return").value;
      var dateErr = v.validateRentalDates(pickup, ret);
      var okPickup = v.setFieldError("quick-pickup", "quick-pickup-error", dateErr);
      var okReturn = v.setFieldError("quick-return", "quick-return-error", dateErr);
      if (!okPickup || !okReturn) {
        event.preventDefault();
      }
    });
  }

  function initLoginValidation() {
    var form = document.getElementById("login-form");
    var v = global.RentoraValidation;
    if (!form || !v) {
      return;
    }
    form.addEventListener("submit", function (event) {
      var email = document.getElementById("email").value;
      var password = document.getElementById("password").value;
      var okEmail = v.setFieldError("email", "email-error", v.validateEmail(email));
      var okPass = v.setFieldError(
        "password",
        "password-error",
        password !== "" ? "" : "Enter your password."
      );
      if (!okEmail || !okPass) {
        event.preventDefault();
      }
    });
  }

  function initRegisterValidation() {
    var form = document.getElementById("register-form");
    var v = global.RentoraValidation;
    if (!form || !v) {
      return;
    }
    form.addEventListener("submit", function (event) {
      var name = document.getElementById("displayName").value;
      var email = document.getElementById("email").value;
      var phone = document.getElementById("phone").value;
      var password = document.getElementById("password").value;

      var okName = v.setFieldError("displayName", "name-error", v.validateFullName(name));
      var okEmail = v.setFieldError("email", "email-error", v.validateEmail(email));
      var okPhone = v.setFieldError("phone", "phone-error", v.validateEgyptianPhone(phone));
      var okPass = v.setFieldError("password", "password-error", v.validatePassword(password));

      if (!okName || !okEmail || !okPhone || !okPass) {
        event.preventDefault();
      }
    });
  }

  function initResetPasswordValidation() {
    var form = document.getElementById("reset-form");
    var v = global.RentoraValidation;
    if (!form || !v) {
      return;
    }
    form.addEventListener("submit", function (event) {
      var email = document.getElementById("email").value;
      var phone = document.getElementById("phone").value;
      var password = document.getElementById("password").value;

      var okEmail = v.setFieldError("email", "email-error", v.validateEmail(email));
      var okPhone = v.setFieldError("phone", "phone-error", v.validateEgyptianPhone(phone));
      var okPass = v.setFieldError("password", "password-error", v.validatePassword(password));

      if (!okEmail || !okPhone || !okPass) {
        event.preventDefault();
      }
    });
  }

  function initCancelModal() {
    var modal = document.getElementById("cancel-modal");
    var confirmBtn = document.getElementById("confirm-cancel");
    var keepBtn = document.getElementById("keep-booking");
    if (!modal || !confirmBtn || !keepBtn) {
      return;
    }

    var pendingForm = null;
    var forms = document.querySelectorAll(".cancel-form");
    var i;

    function closeModal() {
      modal.classList.remove("is-open");
      pendingForm = null;
    }

    for (i = 0; i < forms.length; i += 1) {
      forms[i].addEventListener("submit", function (event) {
        event.preventDefault();
        pendingForm = event.currentTarget;
        modal.classList.add("is-open");
      });
    }

    keepBtn.addEventListener("click", closeModal);
    modal.addEventListener("click", function (event) {
      if (event.target === modal) {
        closeModal();
      }
    });
    document.addEventListener("keydown", function (event) {
      if (event.key === "Escape" && modal.classList.contains("is-open")) {
        closeModal();
      }
    });
    confirmBtn.addEventListener("click", function () {
      if (pendingForm) {
        confirmBtn.disabled = true;
        confirmBtn.textContent = "Cancelling...";
        pendingForm.submit();
      }
    });
  }

  document.addEventListener("DOMContentLoaded", function () {
    initMobileMenu();
    initPasswordToggle();
    initQuickSearchValidation();
    initLoginValidation();
    initRegisterValidation();
    initResetPasswordValidation();
    initCancelModal();
  });
}(window));
