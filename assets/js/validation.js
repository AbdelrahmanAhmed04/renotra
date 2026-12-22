/**
 * Client-side validation, regex checks, date calculations, and formatting helpers.
 * Mirrors includes/validation.php so every input is validated in JS and PHP.
 */
(function (global) {
  "use strict";

  var MAX_RENTAL_DAYS = 30;
  var NAME_REGEX = /^[A-Za-z\u00C0-\u024F\u0600-\u06FF][A-Za-z\u00C0-\u024F\u0600-\u06FF\s'.-]{1,79}$/;
  var EMAIL_REGEX = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
  var EGYPT_PHONE_REGEX = /^(?:\+?20|0)?1[0125]\d{8}$/;
  var ISO_DATE_REGEX = /^\d{4}-\d{2}-\d{2}$/;

  /**
   * Remove spaces, parentheses, and dashes from a phone number.
   */
  function normalizePhone(phone) {
    return String(phone || "").replace(/[\s()-]+/g, "").trim();
  }

  /**
   * Validate a full name using a regular expression.
   */
  function validateFullName(name) {
    var trimmed = String(name || "").trim();
    if (!NAME_REGEX.test(trimmed)) {
      return "Enter your full name (2 to 80 characters, starting with a letter).";
    }
    return "";
  }

  /**
   * Validate an email address using a regular expression.
   */
  function validateEmail(email) {
    var trimmed = String(email || "").trim();
    if (trimmed === "" || trimmed.length > 254 || !EMAIL_REGEX.test(trimmed)) {
      return "Enter a valid email address.";
    }
    return "";
  }

  /**
   * Validate an Egyptian mobile number (010, 011, 012, or 015).
   */
  function validateEgyptianPhone(phone) {
    var normalized = normalizePhone(phone);
    if (normalized === "" || !EGYPT_PHONE_REGEX.test(normalized)) {
      return "Enter a valid Egyptian mobile number (e.g. 01012345678).";
    }
    return "";
  }

  /**
   * Validate password strength (at least 8 characters, 1 letter, 1 number).
   */
  function validatePassword(password) {
    var value = String(password || "");
    if (value.length < 8) {
      return "Use at least 8 characters.";
    }
    if (!/[A-Za-z]/.test(value) || !/\d/.test(value)) {
      return "Include at least one letter and one number.";
    }
    return "";
  }

  /**
   * Verify a string matches YYYY-MM-DD and represents a real calendar date.
   */
  function isValidIsoDate(dateStr) {
    var trimmed = String(dateStr || "").trim();
    if (!ISO_DATE_REGEX.test(trimmed)) {
      return false;
    }
    var parts = trimmed.split("-");
    var year = Number(parts[0]);
    var month = Number(parts[1]);
    var day = Number(parts[2]);
    var check = new Date(Date.UTC(year, month - 1, day));
    return (
      check.getUTCFullYear() === year &&
      check.getUTCMonth() === month - 1 &&
      check.getUTCDate() === day
    );
  }

  /**
   * Return today's local calendar date in YYYY-MM-DD format.
   */
  function todayIsoDate() {
    var now = new Date();
    var year = String(now.getFullYear());
    var month = String(now.getMonth() + 1);
    var day = String(now.getDate());
    if (month.length < 2) {
      month = "0" + month;
    }
    if (day.length < 2) {
      day = "0" + day;
    }
    return year + "-" + month + "-" + day;
  }

  /**
   * Calculate whole calendar days between two YYYY-MM-DD dates in UTC.
   */
  function calculateRentalDays(pickupDate, returnDate) {
    if (!isValidIsoDate(pickupDate) || !isValidIsoDate(returnDate)) {
      return 0;
    }
    var p = pickupDate.split("-");
    var r = returnDate.split("-");
    var pUtc = Date.UTC(Number(p[0]), Number(p[1]) - 1, Number(p[2]));
    var rUtc = Date.UTC(Number(r[0]), Number(r[1]) - 1, Number(r[2]));
    return Math.round((rUtc - pUtc) / 86400000);
  }

  /**
   * Validate pickup and return dates (today or later, return > pickup, max 30 days).
   */
  function validateRentalDates(pickupDate, returnDate) {
    var pickup = String(pickupDate || "").trim();
    var ret = String(returnDate || "").trim();
    if (pickup === "" || ret === "") {
      return "Choose both pickup and return dates.";
    }
    if (!isValidIsoDate(pickup) || !isValidIsoDate(ret)) {
      return "Enter valid dates in YYYY-MM-DD format.";
    }
    if (pickup < todayIsoDate()) {
      return "Pickup date cannot be in the past.";
    }
    var days = calculateRentalDays(pickup, ret);
    if (days < 1) {
      return "Return date must be after the pickup date.";
    }
    if (days > MAX_RENTAL_DAYS) {
      return "Rental requests are limited to " + MAX_RENTAL_DAYS + " days.";
    }
    return "";
  }

  /**
   * Format an integer amount with currency code (e.g. "EGP 2,200").
   */
  function formatCurrency(amount, currency) {
    var code = currency || "EGP";
    var num = Math.round(Number(amount) || 0);
    return code + " " + num.toLocaleString("en-US");
  }

  /**
   * Display or clear a field validation error and toggle .is-invalid on the input.
   * Returns true when valid (message is empty), false otherwise.
   */
  function setFieldError(inputId, errorId, message) {
    var input = document.getElementById(inputId);
    var errorEl = document.getElementById(errorId);
    var hasError = message !== "";
    if (input) {
      if (hasError) {
        input.classList.add("is-invalid");
      } else {
        input.classList.remove("is-invalid");
      }
    }
    if (errorEl) {
      errorEl.textContent = message;
    }
    return !hasError;
  }

  global.RentoraValidation = {
    MAX_RENTAL_DAYS: MAX_RENTAL_DAYS,
    normalizePhone: normalizePhone,
    validateFullName: validateFullName,
    validateEmail: validateEmail,
    validateEgyptianPhone: validateEgyptianPhone,
    validatePassword: validatePassword,
    isValidIsoDate: isValidIsoDate,
    todayIsoDate: todayIsoDate,
    calculateRentalDays: calculateRentalDays,
    validateRentalDates: validateRentalDates,
    formatCurrency: formatCurrency,
    setFieldError: setFieldError
  };
}(window));
