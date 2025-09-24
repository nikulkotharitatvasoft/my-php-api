-- 1. create database (drop old one if exists)
DROP DATABASE IF EXISTS event_booking;
CREATE DATABASE event_booking CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE event_booking;

-- 2. users (auth)
CREATE TABLE users (
    id         INT AUTO_INCREMENT PRIMARY KEY,
    name       VARCHAR(255) NOT NULL,
    email      VARCHAR(255) NOT NULL UNIQUE,
    password   VARCHAR(255) NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- 3. events
CREATE TABLE events (
    id            INT AUTO_INCREMENT PRIMARY KEY,
    name          VARCHAR(255) NOT NULL,
    date          DATETIME     NOT NULL,
    location      VARCHAR(255) NOT NULL,
    description   TEXT,
    total_seats   INT          NOT NULL,
    booked_seats  INT          NOT NULL DEFAULT 0,
    created_at    TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- 4. bookings (owned by user)
CREATE TABLE bookings (
    id          INT AUTO_INCREMENT PRIMARY KEY,
    user_id     INT NOT NULL,
    event_id    INT NOT NULL,
    user_name   VARCHAR(255) NOT NULL,
    tickets     INT NOT NULL,
    status      ENUM('Confirmed','Cancelled') DEFAULT 'Confirmed',
    created_at  TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at  TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    CONSTRAINT fk_b_user  FOREIGN KEY (user_id)  REFERENCES users(id)   ON DELETE CASCADE,
    CONSTRAINT fk_b_event FOREIGN KEY (event_id) REFERENCES events(id) ON DELETE CASCADE
);

-- 5. demo user  (password = "pass")
INSERT INTO users (name, email, password)
VALUES ('Demo User', 'demo@mail.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi');

-- 6. sample events
INSERT INTO events (name, date, location, description, total_seats)
VALUES
('Laravel Meetup',  '2025-10-15 18:00:00', 'Paris',  'A deep-dive into Laravel features.', 100),
('React Conference','2025-11-02 09:00:00', 'Berlin', 'Two-day React conference with workshops.', 250);

-- 7. sample booking (belongs to demo user)
INSERT INTO bookings (user_id, event_id, user_name, tickets)
VALUES (1, 1, 'Demo User', 2);