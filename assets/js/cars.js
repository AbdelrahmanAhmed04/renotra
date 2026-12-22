/**
 * Cars Catalogue interactions:
 * 1) Live filtering & sorting via AJAX JSON (api/cars.php parsed with JSON.parse).
 * 2) Quick Specs preview panel via AJAX XML (api/car-xml.php parsed with responseXML/DOMParser).
 */
(function (global) {
  "use strict";

  var searchTimer = null;

  function createEl(tagName, className, textValue) {
    var el = document.createElement(tagName);
    if (className) {
      el.className = className;
    }
    if (textValue !== undefined && textValue !== null) {
      el.textContent = String(textValue);
    }
    return el;
  }

  function clearNode(node) {
    while (node.firstChild) {
      node.removeChild(node.firstChild);
    }
  }

  function initMobileFilters() {
    var btn = document.getElementById("mobile-filter");
    var filters = document.getElementById("filters");
    if (!btn || !filters) {
      return;
    }
    btn.addEventListener("click", function () {
      filters.classList.toggle("open");
    });
  }

  /**
   * Build one .car-card DOM node safely without innerHTML.
   */
  function buildCarCardElement(car) {
    var v = global.RentoraValidation;
    var detailsUrl = "car-details.php?slug=" + encodeURIComponent(car.slug);
    var bookingUrl = "booking.php?car=" + encodeURIComponent(car.slug);
    var imageSrc = car.image_path || "assets/cars/placeholder.svg";

    var card = createEl("div", "car-card");

    var mediaLink = createEl("a", "car-card-media");
    mediaLink.href = detailsUrl;
    mediaLink.title = "View " + car.name;
    var img = createEl("img");
    img.src = imageSrc;
    img.alt = car.name;
    mediaLink.appendChild(img);
    card.appendChild(mediaLink);

    var body = createEl("div", "car-card-body");

    var kicker = createEl("div", "car-card-kicker");
    kicker.appendChild(createEl("span", "pill", car.category_slug || car.category_name));
    kicker.appendChild(createEl("span", "car-year", car.model_year));
    body.appendChild(kicker);

    var heading = createEl("div", "car-card-heading");
    var titleWrap = createEl("div");
    titleWrap.appendChild(createEl("span", "car-brand", car.brand));
    titleWrap.appendChild(createEl("h3", "", car.model));
    heading.appendChild(titleWrap);

    var priceDiv = createEl("div", "price");
    priceDiv.appendChild(document.createTextNode(v.formatCurrency(car.price_per_day, car.currency) + " "));
    priceDiv.appendChild(createEl("small", "", "per day"));
    heading.appendChild(priceDiv);
    body.appendChild(heading);

    var specRow = createEl("div", "spec-row");
    specRow.appendChild(createEl("span", "", car.seats + " seats"));
    specRow.appendChild(createEl("span", "", car.transmission));
    specRow.appendChild(createEl("span", "", car.luggage + " bags"));
    body.appendChild(specRow);

    var actions = createEl("div", "card-actions");
    var viewBtn = createEl("a", "btn card-primary", "View vehicle \u2192");
    viewBtn.href = detailsUrl;
    actions.appendChild(viewBtn);

    var reqLink = createEl("a", "card-request", "Start request");
    reqLink.href = bookingUrl;
    actions.appendChild(reqLink);

    var xmlBtn = createEl("button", "card-preview-btn", "Quick specs (XML)");
    xmlBtn.type = "button";
    xmlBtn.value = car.slug;
    actions.appendChild(xmlBtn);

    body.appendChild(actions);
    card.appendChild(body);
    return card;
  }

  function renderCarsList(cars) {
    var resultsEl = document.getElementById("catalogue-results");
    var labelEl = document.getElementById("results-label");
    if (!resultsEl || !labelEl) {
      return;
    }

    var count = cars.length;
    labelEl.textContent = count + " vehicle" + (count === 1 ? "" : "s") + " found";
    clearNode(resultsEl);

    if (count === 0) {
      var emptyPanel = createEl("div", "state-panel surface");
      emptyPanel.appendChild(createEl("h2", "", "No cars match"));
      emptyPanel.appendChild(createEl("p", "muted", "Try widening your price, category, or search."));
      var resetBtn = createEl("button", "btn btn-secondary btn-sm", "Reset filters");
      resetBtn.type = "button";
      resetBtn.addEventListener("click", resetFilters);
      emptyPanel.appendChild(resetBtn);
      resultsEl.appendChild(emptyPanel);
      return;
    }

    var grid = createEl("div", "car-grid");
    var i;
    for (i = 0; i < count; i += 1) {
      grid.appendChild(buildCarCardElement(cars[i]));
    }
    resultsEl.appendChild(grid);
  }

  function fetchFilteredCars() {
    var ajax = global.RentoraAjax;
    var searchEl = document.getElementById("car-search");
    var categoryEl = document.getElementById("category-filter");
    var priceEl = document.getElementById("price-filter");
    var sortEl = document.getElementById("sort-cars");
    var labelEl = document.getElementById("results-label");
    if (!ajax || !searchEl || !categoryEl || !priceEl || !sortEl) {
      return;
    }

    var query =
      "search=" + encodeURIComponent(searchEl.value.trim()) +
      "&category=" + encodeURIComponent(categoryEl.value) +
      "&max_price=" + encodeURIComponent(priceEl.value) +
      "&sort=" + encodeURIComponent(sortEl.value);

    labelEl.textContent = "Updating fleet...";
    ajax.requestJson(
      "api/cars.php?" + query,
      function (data) {
        if (data && data.status === "ok" && Array.isArray(data.cars)) {
          renderCarsList(data.cars);
        } else {
          labelEl.textContent = "Unable to update fleet";
        }
      },
      function () {
        labelEl.textContent = "Unable to load vehicles right now.";
      }
    );
  }

  function resetFilters() {
    document.getElementById("car-search").value = "";
    document.getElementById("category-filter").value = "";
    document.getElementById("price-filter").value = "";
    document.getElementById("sort-cars").value = "recommended";
    var preview = document.getElementById("xml-preview-container");
    if (preview) {
      preview.classList.add("is-hidden");
      clearNode(preview);
    }
    fetchFilteredCars();
  }

  /**
   * Render an XML <car> document inside #xml-preview-container safely without innerHTML.
   */
  function renderXmlPreview(xmlDoc) {
    var ajax = global.RentoraAjax;
    var v = global.RentoraValidation;
    var container = document.getElementById("xml-preview-container");
    if (!container || !ajax || !v) {
      return;
    }

    var carNode = xmlDoc.getElementsByTagName("car")[0];
    if (!carNode) {
      clearNode(container);
      container.appendChild(createEl("p", "notice notice-error no-margin", "Vehicle XML data was empty."));
      container.classList.remove("is-hidden");
      return;
    }

    var slug = ajax.getXmlText(carNode, "slug");
    var name = ajax.getXmlText(carNode, "name");
    var year = ajax.getXmlText(carNode, "year");
    var category = ajax.getXmlText(carNode, "category");
    var location = ajax.getXmlText(carNode, "location");
    var price = ajax.getXmlText(carNode, "pricePerDay");
    var currency = ajax.getXmlText(carNode, "currency");
    var description = ajax.getXmlText(carNode, "description");
    var transmission = ajax.getXmlText(carNode, "transmission");
    var seats = ajax.getXmlText(carNode, "seats");
    var luggage = ajax.getXmlText(carNode, "luggage");
    var fuel = ajax.getXmlText(carNode, "fuel");
    var featureNodes = carNode.getElementsByTagName("feature");

    clearNode(container);

    var header = createEl("div", "xml-preview-header");
    var titleWrap = createEl("div");
    titleWrap.appendChild(createEl("span", "xml-badge", "Loaded via AJAX XML"));
    titleWrap.appendChild(createEl("h3", "", name + " (" + year + ")"));
    titleWrap.appendChild(
      createEl(
        "p",
        "small muted no-margin",
        category + " \u00B7 " + location + " \u00B7 " + v.formatCurrency(price, currency) + " / day"
      )
    );
    header.appendChild(titleWrap);

    var closeBtn = createEl("button", "btn btn-secondary btn-sm", "Close");
    closeBtn.type = "button";
    closeBtn.addEventListener("click", function () {
      container.classList.add("is-hidden");
      clearNode(container);
    });
    header.appendChild(closeBtn);
    container.appendChild(header);

    container.appendChild(createEl("p", "muted", description));

    var specsGrid = createEl("div", "xml-specs-grid");
    var specs = [
      ["Transmission", transmission],
      ["Seats", seats + " people"],
      ["Luggage", luggage + " bags"],
      ["Fuel", fuel]
    ];
    var i;
    for (i = 0; i < specs.length; i += 1) {
      var box = createEl("div");
      box.appendChild(createEl("span", "", specs[i][0]));
      box.appendChild(createEl("strong", "", specs[i][1]));
      specsGrid.appendChild(box);
    }
    container.appendChild(specsGrid);

    if (featureNodes.length > 0) {
      var featList = createEl("ul", "xml-features-list");
      for (i = 0; i < featureNodes.length; i += 1) {
        featList.appendChild(createEl("li", "", String(featureNodes[i].textContent || "").trim()));
      }
      container.appendChild(featList);
    }

    var footerActions = createEl("div", "form-actions");
    var detailsBtn = createEl("a", "btn btn-sm", "View full details");
    detailsBtn.href = "car-details.php?slug=" + encodeURIComponent(slug);
    footerActions.appendChild(detailsBtn);

    var bookBtn = createEl("a", "btn btn-secondary btn-sm", "Start booking request");
    bookBtn.href = "booking.php?car=" + encodeURIComponent(slug);
    footerActions.appendChild(bookBtn);
    container.appendChild(footerActions);

    container.classList.remove("is-hidden");
    container.scrollIntoView({ behavior: "smooth", block: "nearest" });
  }

  function loadCarXmlPreview(slug) {
    var ajax = global.RentoraAjax;
    var container = document.getElementById("xml-preview-container");
    if (!ajax || !container || !slug) {
      return;
    }

    clearNode(container);
    container.appendChild(createEl("p", "muted no-margin", "Loading vehicle XML specifications..."));
    container.classList.remove("is-hidden");

    ajax.requestXml(
      "api/car-xml.php?slug=" + encodeURIComponent(slug),
      renderXmlPreview,
      function (errMsg) {
        clearNode(container);
        container.appendChild(createEl("p", "notice notice-error no-margin", errMsg));
        container.classList.remove("is-hidden");
      }
    );
  }

  document.addEventListener("DOMContentLoaded", function () {
    initMobileFilters();

    var form = document.getElementById("cars-filter-form");
    var searchInput = document.getElementById("car-search");
    var categorySelect = document.getElementById("category-filter");
    var priceSelect = document.getElementById("price-filter");
    var sortSelect = document.getElementById("sort-cars");
    var resetLink = document.getElementById("reset-filters");
    var resultsEl = document.getElementById("catalogue-results");

    if (form) {
      form.addEventListener("submit", function (event) {
        event.preventDefault();
        fetchFilteredCars();
      });
    }

    if (searchInput) {
      searchInput.addEventListener("input", function () {
        global.clearTimeout(searchTimer);
        searchTimer = global.setTimeout(fetchFilteredCars, 250);
      });
    }

    if (categorySelect) {
      categorySelect.addEventListener("change", fetchFilteredCars);
    }
    if (priceSelect) {
      priceSelect.addEventListener("change", fetchFilteredCars);
    }
    if (sortSelect) {
      sortSelect.addEventListener("change", fetchFilteredCars);
    }

    if (resetLink) {
      resetLink.addEventListener("click", function (event) {
        event.preventDefault();
        resetFilters();
      });
    }

    if (resultsEl) {
      resultsEl.addEventListener("click", function (event) {
        var target = event.target;
        if (target && target.classList && target.classList.contains("card-preview-btn")) {
          loadCarXmlPreview(target.value);
        }
      });
    }
  });
}(window));
