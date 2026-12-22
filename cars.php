<?php
/**
 * Cars Catalogue page: filter by name, category, max daily price, and sort order.
 * Works via standard PHP GET form submission and will also support live AJAX JSON/XML in Step 4.
 */

require_once __DIR__ . '/includes/db.php';
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/cars-repo.php';
require_once __DIR__ . '/includes/layout.php';

$pdo = getDbConnection();
$user = getCurrentUser($pdo);
$categories = getCategories($pdo);

// Remember valid search dates passed from the home page quick search
$pickupParam = trim((string) ($_GET['pickup'] ?? ''));
$returnParam = trim((string) ($_GET['return'] ?? ''));
if (validateIsoDate($pickupParam) && validateIsoDate($returnParam)) {
    startAppSession();
    $_SESSION['search_dates'] = [
        'pickup_date' => $pickupParam,
        'return_date' => $returnParam,
    ];
}

$search = trim((string) ($_GET['search'] ?? ''));
$category = trim((string) ($_GET['category'] ?? ''));
$maxPrice = isset($_GET['max_price']) && $_GET['max_price'] !== '' ? (int) $_GET['max_price'] : 0;
$sort = trim((string) ($_GET['sort'] ?? 'recommended'));

$cars = searchPublishedCars($pdo, $search, $category, $maxPrice, $sort);
$count = count($cars);
$countText = $count . ' vehicle' . ($count === 1 ? '' : 's') . ' found';

$priceOptions = [
    '' => 'Any price',
    '1800' => 'Up to EGP 1,800',
    '2500' => 'Up to EGP 2,500',
    '3500' => 'Up to EGP 3,500',
    '5000' => 'Up to EGP 5,000',
];

$sortOptions = [
    'recommended' => 'Recommended',
    'price-asc' => 'Price: low to high',
    'price-desc' => 'Price: high to low',
    'name' => 'Name A–Z',
];

renderPageStart('Browse Cars | Rentora', $user, 'cars');
?>
    <!-- Catalogue Header -->
    <div class="page-hero">
      <div class="container">
        <div class="breadcrumbs">
          <a href="index.php">Home</a>
          <span>/</span>
          <span>Cars</span>
        </div>
        <span class="eyebrow">The Rentora fleet</span>
        <h1>Choose the shape of your journey.</h1>
        <p class="lead">From nimble city cars to seven-seat family SUVs, every vehicle includes a clear daily estimate.</p>
      </div>
    </div>

    <!-- Catalogue Grid & Filter Sidebar -->
    <div class="container catalogue-layout">
      <div class="filters surface" id="filters">
        <div class="filters-head">
          <h2>Filters</h2>
          <a class="filter-reset" id="reset-filters" href="cars.php">Reset all</a>
        </div>
        <form id="cars-filter-form" action="cars.php" method="get">
          <div class="filter-stack">
            <div class="field">
              <label for="car-search">Search by name</label>
              <input id="car-search" name="search" type="text" maxlength="60" value="<?php echo escapeHtml($search); ?>" />
              <span class="field-hint">Example: Corolla, Kia, MG</span>
            </div>
            <div class="field">
              <label for="category-filter">Category</label>
              <select id="category-filter" name="category">
                <option value="">All categories</option>
<?php foreach ($categories as $cat): ?>
                <option value="<?php echo escapeHtml((string) $cat['slug']); ?>"<?php echo $category === (string) $cat['slug'] ? ' selected="selected"' : ''; ?>><?php echo escapeHtml((string) $cat['name']); ?></option>
<?php endforeach; ?>
              </select>
            </div>
            <div class="field">
              <label for="price-filter">Maximum daily price</label>
              <select id="price-filter" name="max_price">
<?php foreach ($priceOptions as $val => $label): ?>
                <option value="<?php echo escapeHtml((string) $val); ?>"<?php echo (string) ($maxPrice > 0 ? $maxPrice : '') === (string) $val ? ' selected="selected"' : ''; ?>><?php echo escapeHtml($label); ?></option>
<?php endforeach; ?>
              </select>
            </div>
            <div class="field">
              <label for="sort-cars">Sort by</label>
              <select id="sort-cars" name="sort">
<?php foreach ($sortOptions as $val => $label): ?>
                <option value="<?php echo escapeHtml($val); ?>"<?php echo $sort === $val ? ' selected="selected"' : ''; ?>><?php echo escapeHtml($label); ?></option>
<?php endforeach; ?>
              </select>
            </div>
            <div>
              <button class="btn btn-sm filter-apply-btn" type="submit">Apply filters</button>
            </div>
          </div>
        </form>
      </div>

      <div class="catalogue-main">
        <div class="catalogue-toolbar">
          <div>
            <button class="btn btn-secondary btn-sm mobile-filter-btn" id="mobile-filter" type="button">Filters</button>
            <p class="results-label" id="results-label"><?php echo escapeHtml($countText); ?></p>
          </div>
          <p class="small muted no-margin">Click Quick specs (XML) on any car or filter live.</p>
        </div>

        <!-- Hidden XML Quick Preview Panel populated via AJAX in Step 4 -->
        <div id="xml-preview-container" class="xml-preview-box is-hidden"></div>

        <!-- Cars Grid -->
        <div id="catalogue-results">
<?php if ($count > 0): ?>
          <div class="car-grid">
<?php foreach ($cars as $car): ?>
<?php echo renderCarCard($car, true); ?>
<?php endforeach; ?>
          </div>
<?php else: ?>
          <div class="state-panel surface">
            <h2>No cars match</h2>
            <p class="muted">Try widening your price, category, or search.</p>
            <a class="btn btn-secondary btn-sm" href="cars.php">Reset filters</a>
          </div>
<?php endif; ?>
        </div>
      </div>
    </div>
<?php
renderPageEnd(false, [
    'assets/js/validation.js',
    'assets/js/ajax.js',
    'assets/js/app.js',
    'assets/js/cars.js',
]);
?>
