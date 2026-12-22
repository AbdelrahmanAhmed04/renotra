<?php
/**
 * Database repository functions for cars, categories, pickup locations, and bookings.
 * Every query uses PDO prepared statements.
 */

require_once __DIR__ . '/validation.php';

/**
 * Fetch all vehicle categories ordered by id.
 */
function getCategories(PDO $pdo): array
{
    $stmt = $pdo->query('SELECT id, slug, name FROM categories ORDER BY id ASC');
    return $stmt->fetchAll();
}

/**
 * Fetch all Egyptian pickup locations ordered by id.
 */
function getPickupLocations(PDO $pdo): array
{
    $stmt = $pdo->query('SELECT id, name FROM pickup_locations ORDER BY id ASC');
    return $stmt->fetchAll();
}

/**
 * Fetch a single pickup location by primary key ID.
 */
function getPickupLocationById(PDO $pdo, int $id): ?array
{
    $stmt = $pdo->prepare('SELECT id, name FROM pickup_locations WHERE id = :id LIMIT 1');
    $stmt->execute(['id' => $id]);
    $row = $stmt->fetch();
    return $row ?: null;
}

/**
 * Fetch featured published cars for the home page.
 */
function getFeaturedCars(PDO $pdo, int $limit = 3): array
{
    $stmt = $pdo->prepare(
        'SELECT c.*, cat.slug AS category_slug, cat.name AS category_name
         FROM cars c
         INNER JOIN categories cat ON cat.id = c.category_id
         WHERE c.published = 1 AND c.featured = 1
         ORDER BY c.sort_order ASC
         LIMIT :lim'
    );
    $stmt->bindValue(':lim', max(1, $limit), PDO::PARAM_INT);
    $stmt->execute();
    return $stmt->fetchAll();
}

/**
 * Filter and sort published cars using prepared statements and an allowlisted ORDER BY.
 */
function searchPublishedCars(
    PDO $pdo,
    string $search = '',
    string $categorySlug = '',
    int $maxPrice = 0,
    string $sort = 'recommended'
): array {
    $sql = 'SELECT c.*, cat.slug AS category_slug, cat.name AS category_name
            FROM cars c
            INNER JOIN categories cat ON cat.id = c.category_id
            WHERE c.published = 1';
    $params = [];

    $trimmedSearch = trim($search);
    if ($trimmedSearch !== '') {
        $sql .= ' AND (c.name LIKE :search_name OR c.brand LIKE :search_brand OR c.model LIKE :search_model)';
        $like = '%' . $trimmedSearch . '%';
        $params['search_name'] = $like;
        $params['search_brand'] = $like;
        $params['search_model'] = $like;
    }

    $trimmedCategory = trim($categorySlug);
    if ($trimmedCategory !== '') {
        $sql .= ' AND cat.slug = :category_slug';
        $params['category_slug'] = $trimmedCategory;
    }

    if ($maxPrice > 0) {
        $sql .= ' AND c.price_per_day <= :max_price';
        $params['max_price'] = $maxPrice;
    }

    $orderByMap = [
        'recommended' => 'c.sort_order ASC',
        'price-asc' => 'c.price_per_day ASC, c.sort_order ASC',
        'price-desc' => 'c.price_per_day DESC, c.sort_order ASC',
        'name' => 'c.name ASC',
    ];
    $orderBy = $orderByMap[$sort] ?? $orderByMap['recommended'];
    $sql .= ' ORDER BY ' . $orderBy;

    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    return $stmt->fetchAll();
}

/**
 * Fetch a single published car by its URL slug, including its features list.
 */
function getPublishedCarBySlug(PDO $pdo, string $slug): ?array
{
    $trimmed = trim($slug);
    if ($trimmed === '') {
        return null;
    }

    $stmt = $pdo->prepare(
        'SELECT c.*, cat.slug AS category_slug, cat.name AS category_name
         FROM cars c
         INNER JOIN categories cat ON cat.id = c.category_id
         WHERE c.slug = :slug AND c.published = 1
         LIMIT 1'
    );
    $stmt->execute(['slug' => $trimmed]);
    $car = $stmt->fetch();

    if (!$car) {
        return null;
    }

    $featStmt = $pdo->prepare(
        'SELECT feature_name
         FROM car_features
         WHERE car_id = :car_id
         ORDER BY id ASC'
    );
    $featStmt->execute(['car_id' => (int) $car['id']]);
    $car['features'] = $featStmt->fetchAll(PDO::FETCH_COLUMN);

    return $car;
}

/**
 * Generate a readable unique booking reference code (e.g. RNT-20261222-A4F9).
 */
function generateBookingReference(): string
{
    return 'RNT-' . date('Ymd') . '-' . strtoupper(bin2hex(random_bytes(2)));
}

/**
 * Recalculate days and total server-side and insert a new booking request.
 */
function createBookingRequest(PDO $pdo, array $user, array $car, array $location, array $input): array
{
    $days = calculateRentalDays($input['pickup_date'], $input['return_date']);
    $dailyRate = (int) $car['price_per_day'];
    $estimatedTotal = $dailyRate * $days;
    $referenceCode = generateBookingReference();

    $stmt = $pdo->prepare(
        'INSERT INTO bookings (
            reference_code, user_id, car_id, pickup_location_id,
            car_name_snapshot, daily_rate_snapshot, currency,
            pickup_date, return_date, rental_days, estimated_total,
            customer_name, customer_email, customer_phone, status
        ) VALUES (
            :reference_code, :user_id, :car_id, :pickup_location_id,
            :car_name_snapshot, :daily_rate_snapshot, :currency,
            :pickup_date, :return_date, :rental_days, :estimated_total,
            :customer_name, :customer_email, :customer_phone, :status
        )'
    );

    $stmt->execute([
        'reference_code' => $referenceCode,
        'user_id' => (int) $user['id'],
        'car_id' => (int) $car['id'],
        'pickup_location_id' => (int) $location['id'],
        'car_name_snapshot' => (string) $car['name'],
        'daily_rate_snapshot' => $dailyRate,
        'currency' => (string) $car['currency'],
        'pickup_date' => $input['pickup_date'],
        'return_date' => $input['return_date'],
        'rental_days' => $days,
        'estimated_total' => $estimatedTotal,
        'customer_name' => trim($input['customer_name']),
        'customer_email' => strtolower(trim($input['customer_email'])),
        'customer_phone' => trim($input['customer_phone']),
        'status' => 'requested',
    ]);

    return getUserBookingByReference($pdo, (int) $user['id'], $referenceCode) ?? [
        'reference_code' => $referenceCode,
    ];
}

/**
 * Fetch all bookings belonging to the signed-in user, newest first.
 */
function getUserBookings(PDO $pdo, int $userId): array
{
    $stmt = $pdo->prepare(
        'SELECT b.*, pl.name AS pickup_location_name
         FROM bookings b
         INNER JOIN pickup_locations pl ON pl.id = b.pickup_location_id
         WHERE b.user_id = :user_id
         ORDER BY b.created_at DESC, b.id DESC'
    );
    $stmt->execute(['user_id' => $userId]);
    return $stmt->fetchAll();
}

/**
 * Fetch a single booking owned by the signed-in user by its reference code.
 */
function getUserBookingByReference(PDO $pdo, int $userId, string $referenceCode): ?array
{
    $trimmed = trim($referenceCode);
    if ($trimmed === '') {
        return null;
    }

    $stmt = $pdo->prepare(
        'SELECT b.*, pl.name AS pickup_location_name
         FROM bookings b
         INNER JOIN pickup_locations pl ON pl.id = b.pickup_location_id
         WHERE b.user_id = :user_id AND b.reference_code = :reference_code
         LIMIT 1'
    );
    $stmt->execute([
        'user_id' => $userId,
        'reference_code' => $trimmed,
    ]);
    $row = $stmt->fetch();
    return $row ?: null;
}

/**
 * One-way cancellation of a user's own requested booking.
 */
function cancelUserBooking(PDO $pdo, int $userId, string $referenceCode): bool
{
    $stmt = $pdo->prepare(
        'UPDATE bookings
         SET status = :cancelled
         WHERE reference_code = :reference_code
           AND user_id = :user_id
           AND status = :requested'
    );
    $stmt->execute([
        'cancelled' => 'cancelled',
        'reference_code' => trim($referenceCode),
        'user_id' => $userId,
        'requested' => 'requested',
    ]);
    return $stmt->rowCount() > 0;
}
