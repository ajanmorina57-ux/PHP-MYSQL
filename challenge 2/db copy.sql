SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


CREATE TABLE `vehicles`(
    `id` int(11) NOT NULL  AUTO_INCREMENT PRIMARY KEY;
    `brand` varchar(50) NOT NULL,
    `model` varchar(50) NOT NULL,
    `price` int(50) NOT NULL,
    `status` varchar(50) NOT NULL
);

CREATE TABLE `customers`(
    `id` int(11) NOT NULL AUTO_INCREMENT  PRIMARY KEY;
    `name` varchar(50) NOT NULL,
    `phone` int(50) NOT NULL,
    `email` varchar(50) NOT NULL,
    `address` varchar(50) NOT NULL
);



CREATE TABLE `sales`(
    `id` int(11) NOT NULL AUTO_INCREMENT  PRIMARY KEY;
    `vehichle_id` INT  NOT NULL UNIQUE,
    `customer_id` INT NOT NULL,
     sale_price DECIMAL(10,2) NOT NULL,
    sale_date DATE NOT NULL DEFAULT (CURRENT_DATE),

    FOREIGN KEY (vehicle_id) REFERENCES vehicles(id),
    FOREIGN KEY (customer_id) REFERENCES customers(id)
);
