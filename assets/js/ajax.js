/**
 * Reusable safe AJAX helpers for JSON and XML requests.
 * Parses JSON with JSON.parse() and XML with responseXML / DOMParser (never eval).
 */
(function (global) {
  "use strict";

  /**
   * Send an asynchronous GET request and parse the JSON response safely.
   */
  function requestJson(url, onSuccess, onError) {
    var xhr = new XMLHttpRequest();
    xhr.open("GET", url, true);
    xhr.setRequestHeader("Accept", "application/json");
    xhr.onreadystatechange = function () {
      if (xhr.readyState !== 4) {
        return;
      }
      if (xhr.status >= 200 && xhr.status < 300) {
        try {
          var data = JSON.parse(xhr.responseText);
          onSuccess(data);
        } catch (err) {
          onError("Invalid JSON response received from the server.");
        }
      } else {
        onError("Server returned status " + xhr.status + ".");
      }
    };
    xhr.onerror = function () {
      onError("Network error while loading data.");
    };
    xhr.send();
  }

  /**
   * Send an asynchronous GET request and parse the XML response safely.
   */
  function requestXml(url, onSuccess, onError) {
    var xhr = new XMLHttpRequest();
    xhr.open("GET", url, true);
    xhr.setRequestHeader("Accept", "application/xml");
    xhr.onreadystatechange = function () {
      if (xhr.readyState !== 4) {
        return;
      }
      if (xhr.status >= 200 && xhr.status < 300) {
        var xmlDoc = xhr.responseXML;
        if (!xmlDoc && xhr.responseText && typeof DOMParser !== "undefined") {
          xmlDoc = new DOMParser().parseFromString(xhr.responseText, "application/xml");
        }
        if (!xmlDoc || xmlDoc.getElementsByTagName("parsererror").length > 0) {
          onError("Unable to parse XML specifications.");
          return;
        }
        onSuccess(xmlDoc);
      } else {
        onError("Vehicle specifications could not be loaded (status " + xhr.status + ").");
      }
    };
    xhr.onerror = function () {
      onError("Network error while loading XML specifications.");
    };
    xhr.send();
  }

  /**
   * Safely read the trimmed text content of the first matching XML child element.
   */
  function getXmlText(parentNode, tagName) {
    if (!parentNode) {
      return "";
    }
    var list = parentNode.getElementsByTagName(tagName);
    if (!list || list.length === 0) {
      return "";
    }
    return String(list[0].textContent || "").trim();
  }

  global.RentoraAjax = {
    requestJson: requestJson,
    requestXml: requestXml,
    getXmlText: getXmlText
  };
}(window));
