CREATE DATABASE IF NOT EXISTS workspace_booking
    CHARACTER SET utf8mb4
    COLLATE utf8mb4_unicode_ci;

USE workspace_booking;

DROP TABLE IF EXISTS bookings;
DROP TABLE IF EXISTS rooms;
DROP TABLE IF EXISTS cities;

CREATE TABLE cities (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    postal_code VARCHAR(10) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE rooms (
    id INT AUTO_INCREMENT PRIMARY KEY,
    city_id INT NOT NULL,
    name VARCHAR(100) NOT NULL,
    capacity INT NOT NULL,
    type VARCHAR(50) NOT NULL,
    hourly_rate DECIMAL(8,2) NOT NULL,
    video_conference_system VARCHAR(100) NULL,
    workstations_count INT NULL,
    CONSTRAINT fk_rooms_city FOREIGN KEY (city_id) REFERENCES cities(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE bookings (
    id INT AUTO_INCREMENT PRIMARY KEY,
    room_id INT NOT NULL,
    booker_name VARCHAR(100) NOT NULL,
    booking_date DATE NOT NULL,
    hours_count INT NOT NULL,
    CONSTRAINT fk_bookings_room FOREIGN KEY (room_id) REFERENCES rooms(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO cities (id, name, postal_code) VALUES
    (1, 'Lyon', '69002'),
    (2, 'Paris', '75008'),
    (3, 'Nantes', '44000');

INSERT INTO rooms (id, city_id, name, capacity, type, hourly_rate, video_conference_system, workstations_count) VALUES
    (1, 1, 'Confluence', 8, 'meeting', 45.00, 'Logitech Rally Bar', NULL),
    (2, 1, 'Bellecour', 16, 'training', 65.00, NULL, 16),
    (3, 1, 'Part-Dieu', 12, 'meeting', 55.00, 'Poly Studio X50', NULL),
    (4, 1, 'Croix-Rousse', 10, 'training', 50.00, NULL, 10),
    (5, 2, 'Haussmann', 14, 'meeting', 85.00, 'Cisco Webex Room Kit', NULL),
    (6, 2, 'Bastille', 20, 'training', 95.00, NULL, 20),
    (7, 2, 'Montmartre', 6, 'meeting', 60.00, 'Jabra PanaCast 50', NULL),
    (8, 3, 'Erdre', 10, 'meeting', 40.00, 'Logitech MeetUp', NULL),
    (9, 3, 'Graslin', 14, 'training', 55.00, NULL, 14),
    (10, 3, 'Talensac', 6, 'meeting', 35.00, 'Neat Bar', NULL);

INSERT INTO bookings (room_id, booker_name, booking_date, hours_count) VALUES
    (1, 'Camille Laurent', CURDATE(), 3),
    (4, 'Thomas Moreau', CURDATE(), 6),
    (5, 'Sophie Bernard', CURDATE(), 5),
    (9, 'Julien Lefevre', CURDATE(), 4),
    (2, 'Claire Petit', DATE_SUB(CURDATE(), INTERVAL 2 DAY), 7),
    (8, 'Nicolas Mercier', DATE_ADD(CURDATE(), INTERVAL 3 DAY), 2);
