CREATE DATABASE IF NOT EXISTS kasyno;
USE kasyno;

CREATE TABLE users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    username VARCHAR(50) NOT NULL UNIQUE,
    email VARCHAR(100) NOT NULL UNIQUE,
    password VARCHAR(255) NOT NULL,
    balance DECIMAL(10, 2) DEFAULT 1000,
    role ENUM('user', 'admin') DEFAULT 'user',
    xp_total INT DEFAULT 0,
    level INT DEFAULT 0,
    selected_currency VARCHAR(10) DEFAULT 'USD',
    missions_data LONGTEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE game_history (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    game_name VARCHAR(50),
    bet_amount DECIMAL(10, 2),
    win_amount DECIMAL(10, 2),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
);

-- Insert test admin user (password: admin)
INSERT INTO users (username, email, password, balance, role) VALUES 
('admin', 'admin@casino.com', '$2y$10$pC/QUJ5nqquMbSfhfaTJiOSbJEI1Fr6giMSQEVUB0yLyA3lVOVlH6', 5000, 'admin');

-- Insert test user (password: user123)  
INSERT INTO users (username, email, password, balance, role) VALUES 
('user', 'user@casino.com', '$2y$10$gpYc4K7tSp6a0Ivp6g/q0.ht2PR73wUtjWlBkUj0UJ8j4Y3AEHpiW', 1000, 'user');
