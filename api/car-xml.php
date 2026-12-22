<?php
/**
 * AJAX XML Endpoint: returns full specifications and features for one published car as XML.
 * Built safely using PHP DOMDocument so all text nodes are properly escaped.
 */

require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/cars-repo.php';

header('Content-Type: application/xml; charset=utf-8');

/**
 * Append a child element with escaped text content to a DOM parent node.
 */
function appendXmlField(DOMDocument $dom, DOMElement $parent, string $tagName, string $value): void
{
    $el = $dom->createElement($tagName);
    $el->appendChild($dom->createTextNode($value));
    $parent->appendChild($el);
}

try {
    $pdo = getDbConnection();
    $slug = trim((string) ($_GET['slug'] ?? ''));

    $car = null;
    if ($slug !== '' && preg_match('/^[a-z0-9-]+$/', $slug)) {
        $car = getPublishedCarBySlug($pdo, $slug);
    }

    $dom = new DOMDocument('1.0', 'UTF-8');
    $dom->formatOutput = true;

    if ($car === null) {
        http_response_code(404);
        $errorEl = $dom->createElement('error');
        $dom->appendChild($errorEl);
        appendXmlField($dom, $errorEl, 'message', 'Vehicle not found.');
        echo $dom->saveXML();
        exit;
    }

    $carEl = $dom->createElement('car');
    $dom->appendChild($carEl);

    appendXmlField($dom, $carEl, 'slug', (string) $car['slug']);
    appendXmlField($dom, $carEl, 'name', (string) $car['name']);
    appendXmlField($dom, $carEl, 'brand', (string) $car['brand']);
    appendXmlField($dom, $carEl, 'model', (string) $car['model']);
    appendXmlField($dom, $carEl, 'year', (string) $car['model_year']);
    appendXmlField($dom, $carEl, 'category', (string) $car['category_name']);
    appendXmlField($dom, $carEl, 'transmission', (string) $car['transmission']);
    appendXmlField($dom, $carEl, 'seats', (string) $car['seats']);
    appendXmlField($dom, $carEl, 'luggage', (string) $car['luggage']);
    appendXmlField($dom, $carEl, 'fuel', (string) $car['fuel_type']);
    appendXmlField($dom, $carEl, 'pricePerDay', (string) $car['price_per_day']);
    appendXmlField($dom, $carEl, 'currency', (string) $car['currency']);
    appendXmlField($dom, $carEl, 'location', (string) $car['location_label']);
    appendXmlField($dom, $carEl, 'description', (string) $car['description']);

    $featuresEl = $dom->createElement('features');
    $carEl->appendChild($featuresEl);
    foreach ($car['features'] as $featureName) {
        appendXmlField($dom, $featuresEl, 'feature', (string) $featureName);
    }

    echo $dom->saveXML();
} catch (Throwable $e) {
    http_response_code(500);
    $dom = new DOMDocument('1.0', 'UTF-8');
    $dom->formatOutput = true;
    $errorEl = $dom->createElement('error');
    $dom->appendChild($errorEl);
    appendXmlField($dom, $errorEl, 'message', 'Unable to load vehicle specifications.');
    echo $dom->saveXML();
}
