-- ============================================================================
-- Rentora Car Rental Request System - MySQL Schema & Seed Data
-- Compatible with XAMPP / MariaDB / MySQL 8+ (utf8mb4)
-- Import this file in phpMyAdmin or via the MySQL CLI.
-- ============================================================================

CREATE DATABASE IF NOT EXISTS rentora
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;

USE rentora;

-- Drop tables in reverse foreign-key order so the script can be re-imported cleanly
DROP TABLE IF EXISTS bookings;
DROP TABLE IF EXISTS car_features;
DROP TABLE IF EXISTS cars;
DROP TABLE IF EXISTS pickup_locations;
DROP TABLE IF EXISTS categories;
DROP TABLE IF EXISTS users;

-- ----------------------------------------------------------------------------
-- 1. Vehicle Categories
-- ----------------------------------------------------------------------------
CREATE TABLE categories (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  slug VARCHAR(40) NOT NULL,
  name VARCHAR(60) NOT NULL,
  PRIMARY KEY (id),
  UNIQUE KEY uq_categories_slug (slug)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- 2. Egyptian Pickup Locations
-- ----------------------------------------------------------------------------
CREATE TABLE pickup_locations (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  name VARCHAR(100) NOT NULL,
  PRIMARY KEY (id),
  UNIQUE KEY uq_pickup_locations_name (name)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- 3. Cars Catalogue
-- ----------------------------------------------------------------------------
CREATE TABLE cars (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  slug VARCHAR(80) NOT NULL,
  category_id INT UNSIGNED NOT NULL,
  brand VARCHAR(60) NOT NULL,
  model VARCHAR(60) NOT NULL,
  name VARCHAR(120) NOT NULL,
  model_year SMALLINT UNSIGNED NOT NULL,
  transmission VARCHAR(30) NOT NULL DEFAULT 'automatic',
  seats TINYINT UNSIGNED NOT NULL,
  fuel_type VARCHAR(30) NOT NULL DEFAULT 'petrol',
  luggage TINYINT UNSIGNED NOT NULL,
  price_per_day INT UNSIGNED NOT NULL,
  currency CHAR(3) NOT NULL DEFAULT 'EGP',
  sort_order INT UNSIGNED NOT NULL DEFAULT 1,
  featured TINYINT(1) NOT NULL DEFAULT 0,
  published TINYINT(1) NOT NULL DEFAULT 1,
  description TEXT NOT NULL,
  image_path VARCHAR(255) NOT NULL,
  location_label VARCHAR(100) NOT NULL,
  PRIMARY KEY (id),
  UNIQUE KEY uq_cars_slug (slug),
  KEY idx_cars_category (category_id),
  KEY idx_cars_published_sort (published, sort_order),
  CONSTRAINT fk_cars_category
    FOREIGN KEY (category_id) REFERENCES categories (id)
    ON DELETE RESTRICT
    ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- 4. Car Features (one-to-many with cars)
-- ----------------------------------------------------------------------------
CREATE TABLE car_features (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  car_id INT UNSIGNED NOT NULL,
  feature_name VARCHAR(100) NOT NULL,
  PRIMARY KEY (id),
  KEY idx_car_features_car (car_id),
  CONSTRAINT fk_car_features_car
    FOREIGN KEY (car_id) REFERENCES cars (id)
    ON DELETE CASCADE
    ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- 5. Registered Users (passwords stored as bcrypt/argon2 hashes only)
-- ----------------------------------------------------------------------------
CREATE TABLE users (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  display_name VARCHAR(80) NOT NULL,
  email VARCHAR(254) NOT NULL,
  phone VARCHAR(24) NOT NULL,
  password_hash VARCHAR(255) NOT NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uq_users_email (email)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- 6. Booking Requests (related to users, cars, and pickup_locations)
-- ----------------------------------------------------------------------------
CREATE TABLE bookings (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  reference_code VARCHAR(24) NOT NULL,
  user_id INT UNSIGNED NOT NULL,
  car_id INT UNSIGNED NOT NULL,
  pickup_location_id INT UNSIGNED NOT NULL,
  car_name_snapshot VARCHAR(120) NOT NULL,
  daily_rate_snapshot INT UNSIGNED NOT NULL,
  currency CHAR(3) NOT NULL DEFAULT 'EGP',
  pickup_date DATE NOT NULL,
  return_date DATE NOT NULL,
  rental_days TINYINT UNSIGNED NOT NULL,
  estimated_total INT UNSIGNED NOT NULL,
  customer_name VARCHAR(80) NOT NULL,
  customer_email VARCHAR(254) NOT NULL,
  customer_phone VARCHAR(24) NOT NULL,
  status ENUM('requested', 'cancelled') NOT NULL DEFAULT 'requested',
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uq_bookings_reference (reference_code),
  KEY idx_bookings_user (user_id, created_at),
  KEY idx_bookings_car (car_id),
  KEY idx_bookings_location (pickup_location_id),
  CONSTRAINT fk_bookings_user
    FOREIGN KEY (user_id) REFERENCES users (id)
    ON DELETE RESTRICT
    ON UPDATE CASCADE,
  CONSTRAINT fk_bookings_car
    FOREIGN KEY (car_id) REFERENCES cars (id)
    ON DELETE RESTRICT
    ON UPDATE CASCADE,
  CONSTRAINT fk_bookings_location
    FOREIGN KEY (pickup_location_id) REFERENCES pickup_locations (id)
    ON DELETE RESTRICT
    ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================================
-- Seed Data: Categories, Pickup Locations, 14 Cars, and Car Features
-- ============================================================================

INSERT INTO categories (id, slug, name) VALUES
  (1, 'economy', 'Economy'),
  (2, 'sedan', 'Sedan'),
  (3, 'suv', 'SUV'),
  (4, 'family', 'Family'),
  (5, 'premium', 'Premium');

INSERT INTO pickup_locations (id, name) VALUES
  (1, 'Cairo International Airport'),
  (2, 'New Cairo'),
  (3, 'Downtown Cairo'),
  (4, 'Giza'),
  (5, 'Sheikh Zayed City'),
  (6, 'Alexandria City Centre');

INSERT INTO cars (
  id, slug, category_id, brand, model, name, model_year,
  transmission, seats, fuel_type, luggage, price_per_day,
  currency, sort_order, featured, published, description, image_path, location_label
) VALUES
  (1, 'nissan-sunny-2024', 1, 'Nissan', 'Sunny', 'Nissan Sunny', 2024, 'automatic', 5, 'petrol', 2, 1450, 'EGP', 1, 1, 1,
   'A familiar, easy-going sedan made for Cairo errands and relaxed day trips. The Sunny pairs a roomy cabin with simple controls and sensible running comfort.',
   'assets/cars/nissan-sunny.jpg', 'Cairo & Giza'),

  (2, 'renault-logan-2023', 1, 'Renault', 'Logan', 'Renault Logan', 2023, 'automatic', 5, 'petrol', 3, 1375, 'EGP', 2, 0, 1,
   'Practical space without fuss. The Logan is a dependable choice for longer stays, with a useful boot and comfortable seating for five.',
   'assets/cars/renault-logan.jpg', 'Cairo'),

  (3, 'mg5-2024', 2, 'MG', '5', 'MG 5', 2024, 'automatic', 5, 'petrol', 3, 1750, 'EGP', 3, 1, 1,
   'A polished modern sedan with a quiet cabin and everyday technology. Well suited to business visits, airport runs, and weekend escapes.',
   'assets/cars/mg5.jpg', 'Cairo & New Cairo'),

  (4, 'toyota-corolla-2024', 2, 'Toyota', 'Corolla', 'Toyota Corolla', 2024, 'automatic', 5, 'petrol', 3, 2200, 'EGP', 4, 1, 1,
   'Composed, refined, and instantly familiar. The Corolla is an excellent all-rounder for city driving and intercity journeys alike.',
   'assets/cars/toyota-corolla.jpg', 'Cairo & Alexandria'),

  (5, 'hyundai-elantra-cn7-2024', 2, 'Hyundai', 'Elantra CN7', 'Hyundai Elantra CN7', 2024, 'automatic', 5, 'petrol', 3, 2350, 'EGP', 5, 0, 1,
   'Sharp styling meets a spacious, technology-led interior. A confident choice when you want a little extra presence without moving to an SUV.',
   'assets/cars/hyundai-elantra.jpg', 'Cairo'),

  (6, 'kia-sportage-2024', 3, 'Kia', 'Sportage', 'Kia Sportage', 2024, 'automatic', 5, 'petrol', 4, 3300, 'EGP', 6, 1, 1,
   'A confident family SUV with generous cabin space, elevated visibility, and a refined ride for busy city streets or the open road.',
   'assets/cars/kia-sportage.jpg', 'Cairo & Giza'),

  (7, 'hyundai-tucson-2024', 3, 'Hyundai', 'Tucson', 'Hyundai Tucson', 2024, 'automatic', 5, 'petrol', 4, 3500, 'EGP', 7, 0, 1,
   'A roomy crossover with contemporary design and reassuring road manners. Ideal for families carrying luggage or planning a longer Egyptian road trip.',
   'assets/cars/hyundai-tucson.jpg', 'Cairo & Alexandria'),

  (8, 'peugeot-5008-2023', 4, 'Peugeot', '5008', 'Peugeot 5008', 2023, 'automatic', 7, 'petrol', 4, 3900, 'EGP', 8, 1, 1,
   'Seven-seat flexibility in a handsome European SUV. Foldable rear seating makes room for people, luggage, or a practical mix of both.',
   'assets/cars/peugeot-5008.jpg', 'Cairo'),

  (9, 'toyota-fortuner-2024', 4, 'Toyota', 'Fortuner', 'Toyota Fortuner', 2024, 'automatic', 7, 'petrol', 4, 4800, 'EGP', 9, 0, 1,
   'A substantial seven-seat SUV for larger groups and long-distance travel. Strong road presence and a flexible cabin make it a capable tourer.',
   'assets/cars/toyota-fortuner.jpg', 'Cairo & Giza'),

  (10, 'skoda-kodiaq-2024', 4, 'Škoda', 'Kodiaq', 'Škoda Kodiaq', 2024, 'automatic', 7, 'petrol', 4, 4250, 'EGP', 10, 0, 1,
   'Cleverly packaged and calm on the move, the Kodiaq offers seven-seat practicality with a premium-feeling cabin and useful storage throughout.',
   'assets/cars/skoda-kodiaq.jpg', 'New Cairo'),

  (11, 'mercedes-c180-2023', 5, 'Mercedes-Benz', 'C 180', 'Mercedes-Benz C 180', 2023, 'automatic', 5, 'petrol', 3, 5500, 'EGP', 11, 1, 1,
   'Elegant, quiet, and beautifully finished. The C-Class brings a sense of occasion to business travel and special weekends.',
   'assets/cars/mercedes-c180.jpg', 'Cairo'),

  (12, 'bmw-320i-2023', 5, 'BMW', '320i', 'BMW 320i', 2023, 'automatic', 5, 'petrol', 3, 5750, 'EGP', 12, 0, 1,
   'A focused sports sedan that remains comfortable every day. The 3 Series combines precise handling with a considered, driver-led cabin.',
   'assets/cars/bmw-320i.jpg', 'Cairo & New Cairo'),

  (13, 'audi-q3-2023', 5, 'Audi', 'Q3', 'Audi Q3', 2023, 'automatic', 5, 'petrol', 3, 5200, 'EGP', 13, 0, 1,
   'Compact enough for the city and sophisticated enough for an occasion, the Q3 offers premium comfort in a versatile crossover shape.',
   'assets/cars/audi-q3.jpg', 'Cairo'),

  (14, 'mitsubishi-xpander-2024', 4, 'Mitsubishi', 'Xpander', 'Mitsubishi Xpander', 2024, 'automatic', 7, 'petrol', 3, 2850, 'EGP', 14, 0, 1,
   'A friendly seven-seater designed around real family needs. Easy access, flexible rows, and sensible dimensions make group travel straightforward.',
   'assets/cars/mitsubishi-xpander.jpg', 'Cairo & Giza');

INSERT INTO car_features (car_id, feature_name) VALUES
  (1, 'Air conditioning'), (1, 'Bluetooth audio'), (1, 'Rear parking sensors'), (1, 'USB charging'), (1, 'ABS brakes'), (1, 'Dual airbags'),
  (2, 'Air conditioning'), (2, 'Bluetooth'), (2, 'Large boot'), (2, 'Front airbags'), (2, 'Cruise control'), (2, 'USB port'),
  (3, 'Touchscreen display'), (3, 'Apple CarPlay'), (3, 'Rear camera'), (3, 'Keyless entry'), (3, 'Cruise control'), (3, 'LED running lights'),
  (4, 'Climate control'), (4, 'Apple CarPlay'), (4, 'Android Auto'), (4, 'Rear camera'), (4, 'Adaptive cruise control'), (4, 'Lane assist'),
  (5, 'Digital instruments'), (5, 'Touchscreen'), (5, 'Wireless charging'), (5, 'Rear camera'), (5, 'Smart key'), (5, 'Drive modes'),
  (6, 'Dual-zone climate'), (6, 'Panoramic roof'), (6, 'Apple CarPlay'), (6, 'Rear camera'), (6, 'Parking sensors'), (6, 'Multiple airbags'),
  (7, 'Climate control'), (7, 'Touchscreen'), (7, 'Apple CarPlay'), (7, 'Blind-spot monitor'), (7, 'Rear camera'), (7, 'Smart key'),
  (8, 'Seven seats'), (8, 'Digital cockpit'), (8, 'Panoramic roof'), (8, 'Rear camera'), (8, 'Apple CarPlay'), (8, 'Parking sensors'),
  (9, 'Seven seats'), (9, 'Three-zone climate'), (9, 'Rear camera'), (9, 'Cruise control'), (9, 'Keyless start'), (9, 'Hill assist'),
  (10, 'Seven seats'), (10, 'Virtual cockpit'), (10, 'Tri-zone climate'), (10, 'Power tailgate'), (10, 'Rear camera'), (10, 'Apple CarPlay'),
  (11, 'MBUX display'), (11, 'Leather interior'), (11, 'Ambient lighting'), (11, 'Rear camera'), (11, 'Cruise control'), (11, 'Dual-zone climate'),
  (12, 'Leather interior'), (12, 'Navigation'), (12, 'Apple CarPlay'), (12, 'Parking camera'), (12, 'Drive modes'), (12, 'LED headlights'),
  (13, 'Virtual cockpit'), (13, 'Leather interior'), (13, 'Parking camera'), (13, 'Apple CarPlay'), (13, 'Dual-zone climate'), (13, 'LED headlights'),
  (14, 'Seven seats'), (14, 'Rear air vents'), (14, 'Touchscreen'), (14, 'Rear camera'), (14, 'Keyless entry'), (14, 'Fold-flat seats');
