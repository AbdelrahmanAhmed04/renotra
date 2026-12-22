<?php
/**
 * Shared XHTML 1.0 Strict layout helpers (header, footer, and car card component).
 * Every rendered page is well-formed XHTML 1.0 Strict with zero inline CSS.
 */

require_once __DIR__ . '/validation.php';

/**
 * Output the XHTML 1.0 Strict document head, skip link, and site navigation bar.
 */
function renderPageStart(
    string $title,
    ?array $user = null,
    string $activeNav = '',
    bool $hideChrome = false,
    string $description = 'Rentora — a student-built car rental booking request experience for Egypt.'
): void {
    header('Content-Type: text/html; charset=utf-8');
    $navLinks = [
        'home' => ['index.php', 'Home'],
        'cars' => ['cars.php', 'Cars'],
        'about' => ['about.php', 'About'],
        'contact' => ['contact.php', 'Contact'],
    ];

    echo '<!DOCTYPE html PUBLIC "-//W3C//DTD XHTML 1.0 Strict//EN" "http://www.w3.org/TR/xhtml1/DTD/xhtml1-strict.dtd">' . "\n";
    echo '<html xmlns="http://www.w3.org/1999/xhtml" xml:lang="en" lang="en">' . "\n";
    echo '<head>' . "\n";
    echo '  <meta http-equiv="Content-Type" content="text/html; charset=utf-8" />' . "\n";
    echo '  <meta name="viewport" content="width=device-width, initial-scale=1.0" />' . "\n";
    echo '  <meta name="description" content="' . escapeHtml($description) . '" />' . "\n";
    echo '  <link rel="icon" type="image/svg+xml" href="assets/brand/favicon.svg" />' . "\n";
    echo '  <link rel="stylesheet" type="text/css" href="https://fonts.googleapis.com/css2?family=Instrument+Serif:ital@0;1&amp;family=Manrope:wght@400;500;600;700;800&amp;display=swap" />' . "\n";
    echo '  <link rel="stylesheet" type="text/css" href="assets/css/base.css" />' . "\n";
    echo '  <link rel="stylesheet" type="text/css" href="assets/css/pages.css" />' . "\n";
    echo '  <title>' . escapeHtml($title) . '</title>' . "\n";
    echo '</head>' . "\n";
    echo '<body>' . "\n";
    echo '  <!-- Skip navigation link for keyboard accessibility -->' . "\n";
    echo '  <div class="skip-wrap"><a class="skip-link" href="#main-content">Skip to content</a></div>' . "\n";

    if (!$hideChrome) {
        echo '  <!-- Site Header -->' . "\n";
        echo '  <div class="site-header">' . "\n";
        echo '    <div class="container nav-wrap">' . "\n";
        echo '      <a class="brand" href="index.php" title="Rentora home">' . "\n";
        echo '        <img class="brand-horizontal" src="assets/brand/logo-horizontal.svg" alt="Rentora" />' . "\n";
        echo '        <img class="brand-compact" src="assets/brand/logo-mark.svg" alt="Rentora mark" />' . "\n";
        echo '      </a>' . "\n";
        echo '      <div id="site-nav" class="site-nav">' . "\n";

        foreach ($navLinks as $key => [$href, $label]) {
            $classAttr = ($activeNav === $key) ? ' class="is-active"' : '';
            echo '        <a href="' . escapeHtml($href) . '"' . $classAttr . '>' . escapeHtml($label) . '</a>' . "\n";
        }

        if ($user !== null) {
            echo '        <a href="my-bookings.php" class="mobile-account-link">My bookings</a>' . "\n";
        } else {
            echo '        <a href="login.php" class="mobile-account-link">Log in</a>' . "\n";
        }

        echo '      </div>' . "\n";
        echo '      <div class="nav-actions">' . "\n";

        if ($user !== null) {
            echo '        <a class="btn btn-secondary btn-sm" href="account.php"><span class="account-label">Account</span></a>' . "\n";
        } else {
            echo '        <a class="btn btn-secondary btn-sm" href="login.php">Log in</a>' . "\n";
        }

        echo '        <a class="btn btn-sm" href="cars.php">Find a car</a>' . "\n";
        echo '        <button id="menu-toggle" class="menu-toggle" type="button" title="Toggle navigation menu">&#9776;</button>' . "\n";
        echo '      </div>' . "\n";
        echo '    </div>' . "\n";
        echo '  </div>' . "\n";
    }

    echo '  <!-- Main Content -->' . "\n";
    echo '  <div id="main-content">' . "\n";
}

/**
 * Close the main content container, render the footer, load scripts, and close the XHTML document.
 */
function renderPageEnd(
    bool $hideChrome = false,
    array $scripts = ['assets/js/validation.js', 'assets/js/app.js']
): void {
    echo '  </div>' . "\n";

    if (!$hideChrome) {
        $year = date('Y');
        echo '  <!-- Site Footer -->' . "\n";
        echo '  <div class="site-footer">' . "\n";
        echo '    <div class="container footer-grid">' . "\n";
        echo '      <div>' . "\n";
        echo '        <a class="brand" href="index.php" title="Rentora home">' . "\n";
        echo '          <img class="brand-horizontal" src="assets/brand/logo-horizontal-light.svg" alt="Rentora" />' . "\n";
        echo '          <img class="brand-compact" src="assets/brand/logo-mark.svg" alt="Rentora mark" />' . "\n";
        echo '        </a>' . "\n";
        echo '        <p class="small footer-intro">A considered car rental request experience for exploring Egypt at your own pace.</p>' . "\n";
        echo '      </div>' . "\n";
        echo '      <div>' . "\n";
        echo '        <h3>Explore</h3>' . "\n";
        echo '        <ul>' . "\n";
        echo '          <li><a href="cars.php">Browse cars</a></li>' . "\n";
        echo '          <li><a href="about.php">Our story</a></li>' . "\n";
        echo '          <li><a href="contact.php">Contact</a></li>' . "\n";
        echo '        </ul>' . "\n";
        echo '      </div>' . "\n";
        echo '      <div>' . "\n";
        echo '        <h3>Account</h3>' . "\n";
        echo '        <ul>' . "\n";
        echo '          <li><a href="login.php">Log in</a></li>' . "\n";
        echo '          <li><a href="register.php">Create account</a></li>' . "\n";
        echo '          <li><a href="my-bookings.php">My bookings</a></li>' . "\n";
        echo '        </ul>' . "\n";
        echo '      </div>' . "\n";
        echo '      <div>' . "\n";
        echo '        <h3>Coursework note</h3>' . "\n";
        echo '        <p class="small">Rentora is an educational prototype. Requests are not confirmed reservations, and no payment is collected.</p>' . "\n";
        echo '      </div>' . "\n";
        echo '    </div>' . "\n";
        echo '    <div class="container footer-bottom">' . "\n";
        echo '      <span>&#169; ' . escapeHtml($year) . ' Rentora. Student project.</span>' . "\n";
        echo '      <span>Designed for the road ahead &#183; Built with PHP &amp; MySQL</span>' . "\n";
        echo '    </div>' . "\n";
        echo '  </div>' . "\n";
    }

    foreach ($scripts as $scriptPath) {
        echo '  <script type="text/javascript" src="' . escapeHtml($scriptPath) . '"></script>' . "\n";
    }

    echo '</body>' . "\n";
    echo '</html>' . "\n";
}

/**
 * Render a single car card using strict XHTML 1.0 Strict markup.
 */
function renderCarCard(array $car, bool $showXmlButton = false): string
{
    $slug = (string) $car['slug'];
    $detailsUrl = 'car-details.php?slug=' . rawurlencode($slug);
    $bookingUrl = 'booking.php?car=' . rawurlencode($slug);
    $image = !empty($car['image_path']) ? (string) $car['image_path'] : 'assets/cars/placeholder.svg';
    $categoryLabel = !empty($car['category_slug']) ? (string) $car['category_slug'] : (string) ($car['category_name'] ?? '');

    $html = '';
    $html .= '      <div class="car-card">' . "\n";
    $html .= '        <a class="car-card-media" href="' . escapeHtml($detailsUrl) . '" title="View ' . escapeHtml((string) $car['name']) . '">' . "\n";
    $html .= '          <img src="' . escapeHtml($image) . '" alt="' . escapeHtml((string) $car['name']) . '" />' . "\n";
    $html .= '        </a>' . "\n";
    $html .= '        <div class="car-card-body">' . "\n";
    $html .= '          <div class="car-card-kicker">' . "\n";
    $html .= '            <span class="pill">' . escapeHtml($categoryLabel) . '</span>' . "\n";
    $html .= '            <span class="car-year">' . (int) $car['model_year'] . '</span>' . "\n";
    $html .= '          </div>' . "\n";
    $html .= '          <div class="car-card-heading">' . "\n";
    $html .= '            <div>' . "\n";
    $html .= '              <span class="car-brand">' . escapeHtml((string) $car['brand']) . '</span>' . "\n";
    $html .= '              <h3>' . escapeHtml((string) $car['model']) . '</h3>' . "\n";
    $html .= '            </div>' . "\n";
    $html .= '            <div class="price">' . formatCurrency((int) $car['price_per_day'], (string) $car['currency']) . ' <small>per day</small></div>' . "\n";
    $html .= '          </div>' . "\n";
    $html .= '          <div class="spec-row">' . "\n";
    $html .= '            <span>' . (int) $car['seats'] . ' seats</span>' . "\n";
    $html .= '            <span>' . escapeHtml((string) $car['transmission']) . '</span>' . "\n";
    $html .= '            <span>' . (int) $car['luggage'] . ' bags</span>' . "\n";
    $html .= '          </div>' . "\n";
    $html .= '          <div class="card-actions">' . "\n";
    $html .= '            <a class="btn card-primary" href="' . escapeHtml($detailsUrl) . '">View vehicle &#8594;</a>' . "\n";
    $html .= '            <a class="card-request" href="' . escapeHtml($bookingUrl) . '">Start request</a>' . "\n";

    if ($showXmlButton) {
        $html .= '            <button type="button" class="card-preview-btn" value="' . escapeHtml($slug) . '">Quick specs (XML)</button>' . "\n";
    }

    $html .= '          </div>' . "\n";
    $html .= '        </div>' . "\n";
    $html .= '      </div>' . "\n";

    return $html;
}

/**
 * Render the shared sidebar for account.php and my-bookings.php.
 */
function renderAccountSidebar(array $user, string $activeTab, string $csrfToken): string
{
    $name = trim((string) ($user['display_name'] ?? 'Rentora driver'));
    $parts = preg_split('/\s+/', $name) ?: [];
    $initials = '';
    foreach (array_slice($parts, 0, 2) as $part) {
        if ($part !== '') {
            $initials .= strtoupper(substr($part, 0, 1));
        }
    }
    if ($initials === '') {
        $initials = 'R';
    }

    $profileClass = ($activeTab === 'profile') ? ' class="is-active"' : '';
    $bookingsClass = ($activeTab === 'bookings') ? ' class="is-active"' : '';

    $html = '';
    $html .= '      <div class="account-card surface">' . "\n";
    $html .= '        <div class="avatar">' . escapeHtml($initials) . '</div>' . "\n";
    $html .= '        <h2 class="account-name">' . escapeHtml($name) . '</h2>' . "\n";
    $html .= '        <p class="small muted">' . escapeHtml((string) ($user['email'] ?? '')) . '</p>' . "\n";
    $html .= '        <div class="account-nav">' . "\n";
    $html .= '          <a href="account.php"' . $profileClass . '>Profile</a>' . "\n";
    $html .= '          <a href="my-bookings.php"' . $bookingsClass . '>Booking requests</a>' . "\n";
    $html .= '          <form action="logout.php" method="post">' . "\n";
    $html .= '            <div>' . "\n";
    $html .= '              <input type="hidden" name="csrf_token" value="' . escapeHtml($csrfToken) . '" />' . "\n";
    $html .= '              <button id="logout-button" type="submit">Log out</button>' . "\n";
    $html .= '            </div>' . "\n";
    $html .= '          </form>' . "\n";
    $html .= '        </div>' . "\n";
    $html .= '      </div>' . "\n";

    return $html;
}
