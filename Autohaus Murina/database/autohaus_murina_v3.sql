CREATE DATABASE IF NOT EXISTS autohaus_murina_v3
CHARACTER SET utf8mb4
COLLATE utf8mb4_unicode_ci;

USE autohaus_murina_v3;

CREATE TABLE users (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    first_name VARCHAR(50) NOT NULL,
    last_name VARCHAR(50) NOT NULL,
    email VARCHAR(150) NOT NULL UNIQUE,
    password_hash VARCHAR(255) NOT NULL,
    role ENUM('user', 'admin') NOT NULL DEFAULT 'user',
    is_active BOOLEAN NOT NULL DEFAULT TRUE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE TABLE brands (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL UNIQUE
) ENGINE=InnoDB;

CREATE TABLE vehicle_categories (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(50) NOT NULL UNIQUE
) ENGINE=InnoDB;

CREATE TABLE car_models (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    brand_id INT UNSIGNED NOT NULL,
    name VARCHAR(100) NOT NULL,
    default_category_id INT UNSIGNED NULL,

    UNIQUE KEY uq_car_model_name (brand_id, name),
    UNIQUE KEY uq_model_brand (brand_id, id),

    FOREIGN KEY (brand_id)
        REFERENCES brands(id)
        ON DELETE RESTRICT,

    FOREIGN KEY (default_category_id)
        REFERENCES vehicle_categories(id)
        ON DELETE SET NULL
) ENGINE=InnoDB;

CREATE TABLE vehicles (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    brand_id INT UNSIGNED NOT NULL,
    model_id INT UNSIGNED NOT NULL,
    category_id INT UNSIGNED NOT NULL,
    trim_level VARCHAR(100),
    production_year SMALLINT UNSIGNED NOT NULL,
    price DECIMAL(10,2) UNSIGNED NOT NULL,
    mileage INT UNSIGNED NOT NULL,
    horsepower SMALLINT UNSIGNED NOT NULL,
    fuel_type ENUM(
        'Petrol',
        'Diesel',
        'Hybrid',
        'Electric',
        'LPG'
    ) NOT NULL,
    transmission ENUM(
        'Manual',
        'Automatic'
    ) NOT NULL,
    color VARCHAR(50),
    description TEXT,
    status ENUM(
        'Available',
        'Reserved',
        'Sold'
    ) NOT NULL DEFAULT 'Available',
    is_demo BOOLEAN NOT NULL DEFAULT FALSE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
        ON UPDATE CURRENT_TIMESTAMP,

    FOREIGN KEY (brand_id, model_id)
        REFERENCES car_models(brand_id, id)
        ON DELETE RESTRICT,

    FOREIGN KEY (category_id)
        REFERENCES vehicle_categories(id)
        ON DELETE RESTRICT
) ENGINE=InnoDB;

CREATE TABLE vehicle_images (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    vehicle_id INT UNSIGNED NOT NULL,
    image_path VARCHAR(500) NOT NULL,
    sort_order INT UNSIGNED NOT NULL DEFAULT 0,
    source_type ENUM('upload', 'licensed_import')
        NOT NULL DEFAULT 'upload',
    source_url VARCHAR(1500),
    source_page_url VARCHAR(1500),
    license_name VARCHAR(150),
    license_url VARCHAR(1500),
    attribution VARCHAR(500),
    sha256 CHAR(64),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,

    UNIQUE KEY uq_vehicle_image_hash (vehicle_id, sha256),

    FOREIGN KEY (vehicle_id)
        REFERENCES vehicles(id)
        ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE favorites (
    user_id INT UNSIGNED NOT NULL,
    vehicle_id INT UNSIGNED NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,

    PRIMARY KEY (user_id, vehicle_id),

    FOREIGN KEY (user_id)
        REFERENCES users(id)
        ON DELETE CASCADE,

    FOREIGN KEY (vehicle_id)
        REFERENCES vehicles(id)
        ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE inquiries (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    user_id INT UNSIGNED NOT NULL,
    vehicle_id INT UNSIGNED,
    subject VARCHAR(150) NOT NULL,
    message TEXT NULL,
    admin_reply TEXT,
    status ENUM(
        'New',
        'Read',
        'Replied',
        'Closed'
    ) NOT NULL DEFAULT 'New',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
        ON UPDATE CURRENT_TIMESTAMP,

    FOREIGN KEY (user_id)
        REFERENCES users(id)
        ON DELETE CASCADE,

    FOREIGN KEY (vehicle_id)
        REFERENCES vehicles(id)
        ON DELETE SET NULL
) ENGINE=InnoDB;

CREATE TABLE messages (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    inquiry_id INT UNSIGNED NOT NULL,
    sender_id INT UNSIGNED NULL,
    sender_role ENUM('user', 'admin') NOT NULL,
    message TEXT NOT NULL,
    is_read BOOLEAN NOT NULL DEFAULT FALSE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    read_at TIMESTAMP NULL DEFAULT NULL,
    legacy_origin ENUM('initial', 'reply') NULL DEFAULT NULL,

    UNIQUE KEY uq_message_legacy (inquiry_id, legacy_origin),
    KEY idx_message_conversation (inquiry_id, id),
    KEY idx_message_unread (inquiry_id, is_read, sender_role),

    FOREIGN KEY (inquiry_id)
        REFERENCES inquiries(id)
        ON DELETE CASCADE,

    FOREIGN KEY (sender_id)
        REFERENCES users(id)
        ON DELETE SET NULL
) ENGINE=InnoDB;

CREATE TABLE image_import_jobs (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    vehicle_id INT UNSIGNED NOT NULL,
    search_query VARCHAR(255) NOT NULL,
    status ENUM(
        'Pending',
        'Processing',
        'Completed',
        'Failed'
    ) NOT NULL DEFAULT 'Pending',
    attempts SMALLINT UNSIGNED NOT NULL DEFAULT 0,
    last_error TEXT,
    completed_at DATETIME NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
        ON UPDATE CURRENT_TIMESTAMP,

    UNIQUE KEY uq_image_import_job (vehicle_id, search_query),

    FOREIGN KEY (vehicle_id)
        REFERENCES vehicles(id)
        ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE INDEX idx_vehicle_status_price ON vehicles (status, price);
CREATE INDEX idx_vehicle_category ON vehicles (category_id);
CREATE INDEX idx_image_sha256 ON vehicle_images (sha256);
CREATE INDEX idx_image_import_status ON image_import_jobs (status, id);

CREATE VIEW vehicle_catalog AS
SELECT
    v.*,
    b.name AS brand,
    m.name AS model,
    c.name AS body_type
FROM vehicles AS v
JOIN brands AS b ON v.brand_id = b.id
JOIN car_models AS m
    ON v.brand_id = m.brand_id AND v.model_id = m.id
JOIN vehicle_categories AS c ON v.category_id = c.id;

INSERT INTO brands (name) VALUES
('Mercedes-Benz'),
('BMW'),
('Audi'),
('Volkswagen'),
('Porsche'),
('Ford'),
('Toyota'),
('Skoda'),
('Opel'),
('Hyundai'),
('Kia'),
('Seat'),
('Volvo'),
('Renault'),
('Peugeot'),
('Tesla'),
('Honda'),
('Nissan'),
('Mazda'),
('Fiat');

INSERT INTO vehicle_categories (name) VALUES
('Sedan'),
('SUV'),
('Coupe'),
('Hatchback'),
('Station Wagon'),
('Convertible'),
('Van'),
('Pickup');

INSERT INTO car_models (brand_id, name, default_category_id) VALUES
((SELECT id FROM brands WHERE name = 'Mercedes-Benz'), 'A-Class', (SELECT id FROM vehicle_categories WHERE name = 'Hatchback')),
((SELECT id FROM brands WHERE name = 'Mercedes-Benz'), 'C-Class', (SELECT id FROM vehicle_categories WHERE name = 'Sedan')),
((SELECT id FROM brands WHERE name = 'Mercedes-Benz'), 'E-Class', (SELECT id FROM vehicle_categories WHERE name = 'Sedan')),
((SELECT id FROM brands WHERE name = 'Mercedes-Benz'), 'S-Class', (SELECT id FROM vehicle_categories WHERE name = 'Sedan')),
((SELECT id FROM brands WHERE name = 'Mercedes-Benz'), 'GLC', (SELECT id FROM vehicle_categories WHERE name = 'SUV')),
((SELECT id FROM brands WHERE name = 'Mercedes-Benz'), 'GLE', (SELECT id FROM vehicle_categories WHERE name = 'SUV')),
((SELECT id FROM brands WHERE name = 'Mercedes-Benz'), 'V-Class', (SELECT id FROM vehicle_categories WHERE name = 'Van')),
((SELECT id FROM brands WHERE name = 'BMW'), '1 Series', (SELECT id FROM vehicle_categories WHERE name = 'Hatchback')),
((SELECT id FROM brands WHERE name = 'BMW'), '3 Series', (SELECT id FROM vehicle_categories WHERE name = 'Sedan')),
((SELECT id FROM brands WHERE name = 'BMW'), '5 Series', (SELECT id FROM vehicle_categories WHERE name = 'Sedan')),
((SELECT id FROM brands WHERE name = 'BMW'), 'M3', (SELECT id FROM vehicle_categories WHERE name = 'Sedan')),
((SELECT id FROM brands WHERE name = 'BMW'), 'M4', (SELECT id FROM vehicle_categories WHERE name = 'Coupe')),
((SELECT id FROM brands WHERE name = 'BMW'), 'M5', (SELECT id FROM vehicle_categories WHERE name = 'Sedan')),
((SELECT id FROM brands WHERE name = 'BMW'), 'X3', (SELECT id FROM vehicle_categories WHERE name = 'SUV')),
((SELECT id FROM brands WHERE name = 'BMW'), 'X5', (SELECT id FROM vehicle_categories WHERE name = 'SUV')),
((SELECT id FROM brands WHERE name = 'Audi'), 'A3', (SELECT id FROM vehicle_categories WHERE name = 'Hatchback')),
((SELECT id FROM brands WHERE name = 'Audi'), 'A4', (SELECT id FROM vehicle_categories WHERE name = 'Sedan')),
((SELECT id FROM brands WHERE name = 'Audi'), 'A6', (SELECT id FROM vehicle_categories WHERE name = 'Sedan')),
((SELECT id FROM brands WHERE name = 'Audi'), 'A8', (SELECT id FROM vehicle_categories WHERE name = 'Sedan')),
((SELECT id FROM brands WHERE name = 'Audi'), 'RS6', (SELECT id FROM vehicle_categories WHERE name = 'Station Wagon')),
((SELECT id FROM brands WHERE name = 'Audi'), 'Q5', (SELECT id FROM vehicle_categories WHERE name = 'SUV')),
((SELECT id FROM brands WHERE name = 'Audi'), 'Q7', (SELECT id FROM vehicle_categories WHERE name = 'SUV')),
((SELECT id FROM brands WHERE name = 'Audi'), 'TT', (SELECT id FROM vehicle_categories WHERE name = 'Coupe')),
((SELECT id FROM brands WHERE name = 'Volkswagen'), 'Polo', (SELECT id FROM vehicle_categories WHERE name = 'Hatchback')),
((SELECT id FROM brands WHERE name = 'Volkswagen'), 'Golf', (SELECT id FROM vehicle_categories WHERE name = 'Hatchback')),
((SELECT id FROM brands WHERE name = 'Volkswagen'), 'Passat', (SELECT id FROM vehicle_categories WHERE name = 'Station Wagon')),
((SELECT id FROM brands WHERE name = 'Volkswagen'), 'Tiguan', (SELECT id FROM vehicle_categories WHERE name = 'SUV')),
((SELECT id FROM brands WHERE name = 'Volkswagen'), 'Touareg', (SELECT id FROM vehicle_categories WHERE name = 'SUV')),
((SELECT id FROM brands WHERE name = 'Volkswagen'), 'Touran', (SELECT id FROM vehicle_categories WHERE name = 'Van')),
((SELECT id FROM brands WHERE name = 'Volkswagen'), 'Amarok', (SELECT id FROM vehicle_categories WHERE name = 'Pickup')),
((SELECT id FROM brands WHERE name = 'Porsche'), '911', (SELECT id FROM vehicle_categories WHERE name = 'Coupe')),
((SELECT id FROM brands WHERE name = 'Porsche'), '718 Cayman', (SELECT id FROM vehicle_categories WHERE name = 'Coupe')),
((SELECT id FROM brands WHERE name = 'Porsche'), '718 Boxster', (SELECT id FROM vehicle_categories WHERE name = 'Convertible')),
((SELECT id FROM brands WHERE name = 'Porsche'), 'Panamera', (SELECT id FROM vehicle_categories WHERE name = 'Sedan')),
((SELECT id FROM brands WHERE name = 'Porsche'), 'Taycan', (SELECT id FROM vehicle_categories WHERE name = 'Sedan')),
((SELECT id FROM brands WHERE name = 'Porsche'), 'Cayenne', (SELECT id FROM vehicle_categories WHERE name = 'SUV')),
((SELECT id FROM brands WHERE name = 'Porsche'), 'Macan', (SELECT id FROM vehicle_categories WHERE name = 'SUV')),
((SELECT id FROM brands WHERE name = 'Ford'), 'Fiesta', (SELECT id FROM vehicle_categories WHERE name = 'Hatchback')),
((SELECT id FROM brands WHERE name = 'Ford'), 'Focus', (SELECT id FROM vehicle_categories WHERE name = 'Hatchback')),
((SELECT id FROM brands WHERE name = 'Ford'), 'Mondeo', (SELECT id FROM vehicle_categories WHERE name = 'Sedan')),
((SELECT id FROM brands WHERE name = 'Ford'), 'Kuga', (SELECT id FROM vehicle_categories WHERE name = 'SUV')),
((SELECT id FROM brands WHERE name = 'Ford'), 'Mustang', (SELECT id FROM vehicle_categories WHERE name = 'Coupe')),
((SELECT id FROM brands WHERE name = 'Ford'), 'Ranger', (SELECT id FROM vehicle_categories WHERE name = 'Pickup')),
((SELECT id FROM brands WHERE name = 'Ford'), 'Tourneo Custom', (SELECT id FROM vehicle_categories WHERE name = 'Van')),
((SELECT id FROM brands WHERE name = 'Toyota'), 'Yaris', (SELECT id FROM vehicle_categories WHERE name = 'Hatchback')),
((SELECT id FROM brands WHERE name = 'Toyota'), 'Corolla', (SELECT id FROM vehicle_categories WHERE name = 'Hatchback')),
((SELECT id FROM brands WHERE name = 'Toyota'), 'Camry', (SELECT id FROM vehicle_categories WHERE name = 'Sedan')),
((SELECT id FROM brands WHERE name = 'Toyota'), 'RAV4', (SELECT id FROM vehicle_categories WHERE name = 'SUV')),
((SELECT id FROM brands WHERE name = 'Toyota'), 'C-HR', (SELECT id FROM vehicle_categories WHERE name = 'SUV')),
((SELECT id FROM brands WHERE name = 'Toyota'), 'GR Supra', (SELECT id FROM vehicle_categories WHERE name = 'Coupe')),
((SELECT id FROM brands WHERE name = 'Toyota'), 'Hilux', (SELECT id FROM vehicle_categories WHERE name = 'Pickup')),
((SELECT id FROM brands WHERE name = 'Skoda'), 'Fabia', (SELECT id FROM vehicle_categories WHERE name = 'Hatchback')),
((SELECT id FROM brands WHERE name = 'Skoda'), 'Scala', (SELECT id FROM vehicle_categories WHERE name = 'Hatchback')),
((SELECT id FROM brands WHERE name = 'Skoda'), 'Octavia', (SELECT id FROM vehicle_categories WHERE name = 'Station Wagon')),
((SELECT id FROM brands WHERE name = 'Skoda'), 'Superb', (SELECT id FROM vehicle_categories WHERE name = 'Station Wagon')),
((SELECT id FROM brands WHERE name = 'Skoda'), 'Kamiq', (SELECT id FROM vehicle_categories WHERE name = 'SUV')),
((SELECT id FROM brands WHERE name = 'Skoda'), 'Karoq', (SELECT id FROM vehicle_categories WHERE name = 'SUV')),
((SELECT id FROM brands WHERE name = 'Skoda'), 'Kodiaq', (SELECT id FROM vehicle_categories WHERE name = 'SUV')),
((SELECT id FROM brands WHERE name = 'Opel'), 'Corsa', (SELECT id FROM vehicle_categories WHERE name = 'Hatchback')),
((SELECT id FROM brands WHERE name = 'Opel'), 'Astra', (SELECT id FROM vehicle_categories WHERE name = 'Hatchback')),
((SELECT id FROM brands WHERE name = 'Opel'), 'Insignia', (SELECT id FROM vehicle_categories WHERE name = 'Sedan')),
((SELECT id FROM brands WHERE name = 'Opel'), 'Mokka', (SELECT id FROM vehicle_categories WHERE name = 'SUV')),
((SELECT id FROM brands WHERE name = 'Opel'), 'Grandland', (SELECT id FROM vehicle_categories WHERE name = 'SUV')),
((SELECT id FROM brands WHERE name = 'Opel'), 'Combo', (SELECT id FROM vehicle_categories WHERE name = 'Van')),
((SELECT id FROM brands WHERE name = 'Hyundai'), 'i10', (SELECT id FROM vehicle_categories WHERE name = 'Hatchback')),
((SELECT id FROM brands WHERE name = 'Hyundai'), 'i20', (SELECT id FROM vehicle_categories WHERE name = 'Hatchback')),
((SELECT id FROM brands WHERE name = 'Hyundai'), 'i30', (SELECT id FROM vehicle_categories WHERE name = 'Hatchback')),
((SELECT id FROM brands WHERE name = 'Hyundai'), 'Tucson', (SELECT id FROM vehicle_categories WHERE name = 'SUV')),
((SELECT id FROM brands WHERE name = 'Hyundai'), 'Santa Fe', (SELECT id FROM vehicle_categories WHERE name = 'SUV')),
((SELECT id FROM brands WHERE name = 'Hyundai'), 'IONIQ 5', (SELECT id FROM vehicle_categories WHERE name = 'SUV')),
((SELECT id FROM brands WHERE name = 'Hyundai'), 'IONIQ 6', (SELECT id FROM vehicle_categories WHERE name = 'Sedan')),
((SELECT id FROM brands WHERE name = 'Kia'), 'Picanto', (SELECT id FROM vehicle_categories WHERE name = 'Hatchback')),
((SELECT id FROM brands WHERE name = 'Kia'), 'Rio', (SELECT id FROM vehicle_categories WHERE name = 'Hatchback')),
((SELECT id FROM brands WHERE name = 'Kia'), 'Ceed', (SELECT id FROM vehicle_categories WHERE name = 'Hatchback')),
((SELECT id FROM brands WHERE name = 'Kia'), 'ProCeed', (SELECT id FROM vehicle_categories WHERE name = 'Station Wagon')),
((SELECT id FROM brands WHERE name = 'Kia'), 'Sportage', (SELECT id FROM vehicle_categories WHERE name = 'SUV')),
((SELECT id FROM brands WHERE name = 'Kia'), 'Sorento', (SELECT id FROM vehicle_categories WHERE name = 'SUV')),
((SELECT id FROM brands WHERE name = 'Kia'), 'EV6', (SELECT id FROM vehicle_categories WHERE name = 'SUV')),
((SELECT id FROM brands WHERE name = 'Seat'), 'Ibiza', (SELECT id FROM vehicle_categories WHERE name = 'Hatchback')),
((SELECT id FROM brands WHERE name = 'Seat'), 'Leon', (SELECT id FROM vehicle_categories WHERE name = 'Hatchback')),
((SELECT id FROM brands WHERE name = 'Seat'), 'Arona', (SELECT id FROM vehicle_categories WHERE name = 'SUV')),
((SELECT id FROM brands WHERE name = 'Seat'), 'Ateca', (SELECT id FROM vehicle_categories WHERE name = 'SUV')),
((SELECT id FROM brands WHERE name = 'Seat'), 'Tarraco', (SELECT id FROM vehicle_categories WHERE name = 'SUV')),
((SELECT id FROM brands WHERE name = 'Seat'), 'Alhambra', (SELECT id FROM vehicle_categories WHERE name = 'Van')),
((SELECT id FROM brands WHERE name = 'Volvo'), 'S60', (SELECT id FROM vehicle_categories WHERE name = 'Sedan')),
((SELECT id FROM brands WHERE name = 'Volvo'), 'S90', (SELECT id FROM vehicle_categories WHERE name = 'Sedan')),
((SELECT id FROM brands WHERE name = 'Volvo'), 'V60', (SELECT id FROM vehicle_categories WHERE name = 'Station Wagon')),
((SELECT id FROM brands WHERE name = 'Volvo'), 'V90', (SELECT id FROM vehicle_categories WHERE name = 'Station Wagon')),
((SELECT id FROM brands WHERE name = 'Volvo'), 'XC40', (SELECT id FROM vehicle_categories WHERE name = 'SUV')),
((SELECT id FROM brands WHERE name = 'Volvo'), 'XC60', (SELECT id FROM vehicle_categories WHERE name = 'SUV')),
((SELECT id FROM brands WHERE name = 'Volvo'), 'XC90', (SELECT id FROM vehicle_categories WHERE name = 'SUV')),
((SELECT id FROM brands WHERE name = 'Renault'), 'Clio', (SELECT id FROM vehicle_categories WHERE name = 'Hatchback')),
((SELECT id FROM brands WHERE name = 'Renault'), 'Megane', (SELECT id FROM vehicle_categories WHERE name = 'Hatchback')),
((SELECT id FROM brands WHERE name = 'Renault'), 'Captur', (SELECT id FROM vehicle_categories WHERE name = 'SUV')),
((SELECT id FROM brands WHERE name = 'Renault'), 'Austral', (SELECT id FROM vehicle_categories WHERE name = 'SUV')),
((SELECT id FROM brands WHERE name = 'Renault'), 'Scenic', (SELECT id FROM vehicle_categories WHERE name = 'Van')),
((SELECT id FROM brands WHERE name = 'Renault'), 'Kangoo', (SELECT id FROM vehicle_categories WHERE name = 'Van')),
((SELECT id FROM brands WHERE name = 'Peugeot'), '208', (SELECT id FROM vehicle_categories WHERE name = 'Hatchback')),
((SELECT id FROM brands WHERE name = 'Peugeot'), '308', (SELECT id FROM vehicle_categories WHERE name = 'Hatchback')),
((SELECT id FROM brands WHERE name = 'Peugeot'), '508', (SELECT id FROM vehicle_categories WHERE name = 'Sedan')),
((SELECT id FROM brands WHERE name = 'Peugeot'), '2008', (SELECT id FROM vehicle_categories WHERE name = 'SUV')),
((SELECT id FROM brands WHERE name = 'Peugeot'), '3008', (SELECT id FROM vehicle_categories WHERE name = 'SUV')),
((SELECT id FROM brands WHERE name = 'Peugeot'), '5008', (SELECT id FROM vehicle_categories WHERE name = 'SUV')),
((SELECT id FROM brands WHERE name = 'Peugeot'), 'Rifter', (SELECT id FROM vehicle_categories WHERE name = 'Van')),
((SELECT id FROM brands WHERE name = 'Tesla'), 'Model 3', (SELECT id FROM vehicle_categories WHERE name = 'Sedan')),
((SELECT id FROM brands WHERE name = 'Tesla'), 'Model S', (SELECT id FROM vehicle_categories WHERE name = 'Sedan')),
((SELECT id FROM brands WHERE name = 'Tesla'), 'Model Y', (SELECT id FROM vehicle_categories WHERE name = 'SUV')),
((SELECT id FROM brands WHERE name = 'Tesla'), 'Model X', (SELECT id FROM vehicle_categories WHERE name = 'SUV')),
((SELECT id FROM brands WHERE name = 'Honda'), 'Jazz', (SELECT id FROM vehicle_categories WHERE name = 'Hatchback')),
((SELECT id FROM brands WHERE name = 'Honda'), 'Civic', (SELECT id FROM vehicle_categories WHERE name = 'Hatchback')),
((SELECT id FROM brands WHERE name = 'Honda'), 'Accord', (SELECT id FROM vehicle_categories WHERE name = 'Sedan')),
((SELECT id FROM brands WHERE name = 'Honda'), 'HR-V', (SELECT id FROM vehicle_categories WHERE name = 'SUV')),
((SELECT id FROM brands WHERE name = 'Honda'), 'CR-V', (SELECT id FROM vehicle_categories WHERE name = 'SUV')),
((SELECT id FROM brands WHERE name = 'Honda'), 'ZR-V', (SELECT id FROM vehicle_categories WHERE name = 'SUV')),
((SELECT id FROM brands WHERE name = 'Nissan'), 'Micra', (SELECT id FROM vehicle_categories WHERE name = 'Hatchback')),
((SELECT id FROM brands WHERE name = 'Nissan'), 'Juke', (SELECT id FROM vehicle_categories WHERE name = 'SUV')),
((SELECT id FROM brands WHERE name = 'Nissan'), 'Qashqai', (SELECT id FROM vehicle_categories WHERE name = 'SUV')),
((SELECT id FROM brands WHERE name = 'Nissan'), 'X-Trail', (SELECT id FROM vehicle_categories WHERE name = 'SUV')),
((SELECT id FROM brands WHERE name = 'Nissan'), 'Leaf', (SELECT id FROM vehicle_categories WHERE name = 'Hatchback')),
((SELECT id FROM brands WHERE name = 'Nissan'), 'Navara', (SELECT id FROM vehicle_categories WHERE name = 'Pickup')),
((SELECT id FROM brands WHERE name = 'Nissan'), 'GT-R', (SELECT id FROM vehicle_categories WHERE name = 'Coupe')),
((SELECT id FROM brands WHERE name = 'Mazda'), 'Mazda2', (SELECT id FROM vehicle_categories WHERE name = 'Hatchback')),
((SELECT id FROM brands WHERE name = 'Mazda'), 'Mazda3', (SELECT id FROM vehicle_categories WHERE name = 'Hatchback')),
((SELECT id FROM brands WHERE name = 'Mazda'), 'Mazda6', (SELECT id FROM vehicle_categories WHERE name = 'Sedan')),
((SELECT id FROM brands WHERE name = 'Mazda'), 'CX-30', (SELECT id FROM vehicle_categories WHERE name = 'SUV')),
((SELECT id FROM brands WHERE name = 'Mazda'), 'CX-5', (SELECT id FROM vehicle_categories WHERE name = 'SUV')),
((SELECT id FROM brands WHERE name = 'Mazda'), 'MX-5', (SELECT id FROM vehicle_categories WHERE name = 'Convertible')),
((SELECT id FROM brands WHERE name = 'Fiat'), '500', (SELECT id FROM vehicle_categories WHERE name = 'Hatchback')),
((SELECT id FROM brands WHERE name = 'Fiat'), 'Panda', (SELECT id FROM vehicle_categories WHERE name = 'Hatchback')),
((SELECT id FROM brands WHERE name = 'Fiat'), 'Tipo', (SELECT id FROM vehicle_categories WHERE name = 'Hatchback')),
((SELECT id FROM brands WHERE name = 'Fiat'), '500X', (SELECT id FROM vehicle_categories WHERE name = 'SUV')),
((SELECT id FROM brands WHERE name = 'Fiat'), '600', (SELECT id FROM vehicle_categories WHERE name = 'SUV')),
((SELECT id FROM brands WHERE name = 'Fiat'), 'Doblo', (SELECT id FROM vehicle_categories WHERE name = 'Van'));

INSERT INTO vehicles (
    brand_id, model_id, category_id, trim_level,
    production_year, price, mileage, horsepower,
    fuel_type, transmission, color, description, is_demo
)
SELECT b.id, m.id, c.id, 'E 220 d',
    2023, 35990.00, 42000, 197,
    'Diesel', 'Automatic', 'Silver',
    'Demo listing with fictional details. Not an actual vehicle offer.', TRUE
FROM car_models AS m
JOIN brands AS b ON b.id = m.brand_id
JOIN vehicle_categories AS c ON c.name = 'Sedan'
WHERE b.name = 'Mercedes-Benz' AND m.name = 'E-Class';

INSERT INTO vehicles (
    brand_id, model_id, category_id, trim_level,
    production_year, price, mileage, horsepower,
    fuel_type, transmission, color, description, is_demo
)
SELECT b.id, m.id, c.id, 'xDrive30d',
    2022, 54990.00, 55000, 286,
    'Diesel', 'Automatic', 'Black',
    'Demo listing with fictional details. Not an actual vehicle offer.', TRUE
FROM car_models AS m
JOIN brands AS b ON b.id = m.brand_id
JOIN vehicle_categories AS c ON c.name = 'SUV'
WHERE b.name = 'BMW' AND m.name = 'X5';

INSERT INTO vehicles (
    brand_id, model_id, category_id, trim_level,
    production_year, price, mileage, horsepower,
    fuel_type, transmission, color, description, is_demo
)
SELECT b.id, m.id, c.id, 'Competition',
    2023, 74990.00, 25000, 510,
    'Petrol', 'Automatic', 'Blue',
    'Demo listing with fictional details. Not an actual vehicle offer.', TRUE
FROM car_models AS m
JOIN brands AS b ON b.id = m.brand_id
JOIN vehicle_categories AS c ON c.name = 'Coupe'
WHERE b.name = 'BMW' AND m.name = 'M4';

INSERT INTO vehicles (
    brand_id, model_id, category_id, trim_level,
    production_year, price, mileage, horsepower,
    fuel_type, transmission, color, description, is_demo
)
SELECT b.id, m.id, c.id, 'GTI',
    2022, 25990.00, 38000, 245,
    'Petrol', 'Automatic', 'White',
    'Demo listing with fictional details. Not an actual vehicle offer.', TRUE
FROM car_models AS m
JOIN brands AS b ON b.id = m.brand_id
JOIN vehicle_categories AS c ON c.name = 'Hatchback'
WHERE b.name = 'Volkswagen' AND m.name = 'Golf';

INSERT INTO vehicles (
    brand_id, model_id, category_id, trim_level,
    production_year, price, mileage, horsepower,
    fuel_type, transmission, color, description, is_demo
)
SELECT b.id, m.id, c.id, 'Avant',
    2022, 82990.00, 44000, 600,
    'Petrol', 'Automatic', 'Grey',
    'Demo listing with fictional details. Not an actual vehicle offer.', TRUE
FROM car_models AS m
JOIN brands AS b ON b.id = m.brand_id
JOIN vehicle_categories AS c ON c.name = 'Station Wagon'
WHERE b.name = 'Audi' AND m.name = 'RS6';

INSERT INTO vehicles (
    brand_id, model_id, category_id, trim_level,
    production_year, price, mileage, horsepower,
    fuel_type, transmission, color, description, is_demo
)
SELECT b.id, m.id, c.id, 'Base',
    2021, 58990.00, 29000, 300,
    'Petrol', 'Automatic', 'Red',
    'Demo listing with fictional details. Not an actual vehicle offer.', TRUE
FROM car_models AS m
JOIN brands AS b ON b.id = m.brand_id
JOIN vehicle_categories AS c ON c.name = 'Convertible'
WHERE b.name = 'Porsche' AND m.name = '718 Boxster';

INSERT INTO vehicles (
    brand_id, model_id, category_id, trim_level,
    production_year, price, mileage, horsepower,
    fuel_type, transmission, color, description, is_demo
)
SELECT b.id, m.id, c.id, 'V 220 d',
    2021, 44990.00, 63000, 163,
    'Diesel', 'Automatic', 'Black',
    'Demo listing with fictional details. Not an actual vehicle offer.', TRUE
FROM car_models AS m
JOIN brands AS b ON b.id = m.brand_id
JOIN vehicle_categories AS c ON c.name = 'Van'
WHERE b.name = 'Mercedes-Benz' AND m.name = 'V-Class';

INSERT INTO vehicles (
    brand_id, model_id, category_id, trim_level,
    production_year, price, mileage, horsepower,
    fuel_type, transmission, color, description, is_demo
)
SELECT b.id, m.id, c.id, 'Wildtrak',
    2023, 41990.00, 31000, 205,
    'Diesel', 'Automatic', 'Grey',
    'Demo listing with fictional details. Not an actual vehicle offer.', TRUE
FROM car_models AS m
JOIN brands AS b ON b.id = m.brand_id
JOIN vehicle_categories AS c ON c.name = 'Pickup'
WHERE b.name = 'Ford' AND m.name = 'Ranger';

INSERT INTO image_import_jobs (vehicle_id, search_query)
SELECT id, CONCAT(brand, ' ', model, ' ', COALESCE(trim_level, ''), ' exterior')
FROM vehicle_catalog
WHERE is_demo = TRUE;
