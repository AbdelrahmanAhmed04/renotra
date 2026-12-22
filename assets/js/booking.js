/**
 * Booking page interactions:
 * 1) Live estimate updates when pickup or return dates change.
 * 2) Client-side regex validation matching server-side PHP rules.
 */
(function (global) {
  "use strict";

  function updateBookingSummary() {
    var v = global.RentoraValidation;
    var pickupEl = document.getElementById("pickupDate");
    var returnEl = document.getElementById("returnDate");
    var rateEl = document.getElementById("daily-rate-value");
    var currencyEl = document.getElementById("currency-value");
    var daysEl = document.getElementById("summary-days");
    var totalEl = document.getElementById("summary-total");

    if (!v || !pickupEl || !returnEl || !rateEl || !daysEl || !totalEl) {
      return;
    }

    var days = v.calculateRentalDays(pickupEl.value, returnEl.value);
    var rate = Number(rateEl.value || 0);
    var currency = currencyEl ? currencyEl.value : "EGP";

    if (days >= 1 && days <= v.MAX_RENTAL_DAYS) {
      daysEl.textContent = String(days);
      totalEl.textContent = v.formatCurrency(days * rate, currency);
    } else {
      daysEl.textContent = "\u2014";
      totalEl.textContent = "\u2014";
    }
  }

  function validateBookingForm(event) {
    var v = global.RentoraValidation;
    if (!v) {
      return;
    }

    var nameVal = document.getElementById("customerName").value;
    var emailVal = document.getElementById("customerEmail").value;
    var phoneVal = document.getElementById("customerPhone").value;
    var pickupVal = document.getElementById("pickupDate").value;
    var returnVal = document.getElementById("returnDate").value;

    var dateErr = v.validateRentalDates(pickupVal, returnVal);
    var okName = v.setFieldError("customerName", "customerName-error", v.validateFullName(nameVal));
    var okEmail = v.setFieldError("customerEmail", "customerEmail-error", v.validateEmail(emailVal));
    var okPhone = v.setFieldError("customerPhone", "customerPhone-error", v.validateEgyptianPhone(phoneVal));
    var okPickup = v.setFieldError("pickupDate", "pickupDate-error", dateErr);
    var okReturn = v.setFieldError("returnDate", "returnDate-error", dateErr);

    if (!okName || !okEmail || !okPhone || !okPickup || !okReturn) {
      event.preventDefault();
    }
  }

  document.addEventListener("DOMContentLoaded", function () {
    var form = document.getElementById("booking-form");
    var pickupEl = document.getElementById("pickupDate");
    var returnEl = document.getElementById("returnDate");

    if (!form) {
      return;
    }

    if (pickupEl) {
      pickupEl.addEventListener("input", updateBookingSummary);
      pickupEl.addEventListener("change", updateBookingSummary);
    }
    if (returnEl) {
      returnEl.addEventListener("input", updateBookingSummary);
      returnEl.addEventListener("change", updateBookingSummary);
    }

    form.addEventListener("submit", validateBookingForm);
  });
}(window));
