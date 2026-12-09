-- Set the character set and collation for the database
SET NAMES 'utf8mb4';
SET FOREIGN_KEY_CHECKS = 0;

-- Create the happy_health database
DROP DATABASE IF EXISTS happy_health;
CREATE DATABASE IF NOT EXISTS happy_health
    CHARACTER SET utf8mb4
    COLLATE utf8mb4_unicode_ci;
USE happy_health;

-- Create users table with all required columns
CREATE TABLE users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    full_name VARCHAR(100) NOT NULL,
    email VARCHAR(100) UNIQUE NOT NULL,
    password VARCHAR(255) NOT NULL,
    user_type ENUM('child', 'pregnant', 'adult') NOT NULL,
    date_of_birth DATE DEFAULT NULL,
    gender ENUM('male', 'female') DEFAULT NULL,
    role ENUM('user', 'admin') NOT NULL DEFAULT 'user',
    profile_photo VARCHAR(255) DEFAULT NULL,
    height FLOAT DEFAULT NULL,
    weight FLOAT DEFAULT NULL,
    diet_type VARCHAR(50) DEFAULT NULL,
    allergies TEXT DEFAULT NULL,
    food_preferences TEXT DEFAULT NULL,
    activity_level VARCHAR(50) DEFAULT NULL,
    medical_conditions TEXT DEFAULT NULL,
    medications TEXT DEFAULT NULL,
    profile_complete TINYINT(1) DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_email (email)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Create nutrition_logs table
CREATE TABLE nutrition_logs (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    food_name VARCHAR(100) NOT NULL,
    meal_type ENUM('breakfast', 'lunch', 'dinner', 'snack') NOT NULL,
    calories FLOAT NOT NULL,
    protein FLOAT DEFAULT NULL,
    carbs FLOAT DEFAULT NULL,
    fats FLOAT DEFAULT NULL,
    quantity_grams FLOAT DEFAULT NULL,
    log_date DATE NOT NULL,
    notes TEXT DEFAULT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    INDEX idx_user_date (user_id, log_date)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Create growth_measurements table
CREATE TABLE growth_measurements (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    height_cm FLOAT NOT NULL,
    weight_kg FLOAT NOT NULL,
    bmi FLOAT DEFAULT NULL,
    measurement_date DATE NOT NULL,
    notes TEXT DEFAULT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    INDEX idx_user_date (user_id, measurement_date)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Create recommendations table
CREATE TABLE recommendations (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_type ENUM('child', 'pregnant', 'adult', 'general') NOT NULL,
    condition_type ENUM('nutrition', 'growth', 'general') NOT NULL,
    condition_field VARCHAR(50) NOT NULL,
    condition_operator ENUM('<', '>', '=', '<=', '>=') NOT NULL,
    condition_value FLOAT NOT NULL,
    message TEXT NOT NULL,
    priority INT DEFAULT 1,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_user_type (user_type)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Create user_recommendations table to track read/dismissed status
CREATE TABLE user_recommendations (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    recommendation_id INT NOT NULL,
    status ENUM('unread', 'read', 'dismissed') DEFAULT 'unread',
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (recommendation_id) REFERENCES recommendations(id) ON DELETE CASCADE,
    UNIQUE KEY unique_user_rec (user_id, recommendation_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Create health_logs table
CREATE TABLE health_logs (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    steps INT NOT NULL,
    water_ml FLOAT DEFAULT NULL,
    log_date DATE NOT NULL,
    notes TEXT DEFAULT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    INDEX idx_user_date (user_id, log_date)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Create activity_logs table
CREATE TABLE activity_logs (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    activity VARCHAR(255) NOT NULL,
    details TEXT,
    log_date DATE NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    INDEX idx_user_date (user_id, log_date)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Insert sample data into users
INSERT INTO users (full_name, email, password, user_type, date_of_birth, gender, role, profile_complete) VALUES
('John Doe', 'john@example.com', '$2y$10$1eZ6Z6Z6Z6Z6Z6Z6Z6Z6ZuZ6Z6Z6Z6Z6Z6Z6Z6Z6Z6Z6Z6Z6Z6Z', 'child', '2010-05-15', 'male', 'admin', 0),
('Jane Smith', 'jane@example.com', '$2y$10$2fZ7Z7Z7Z7Z7Z7Z7Z7Z7ZvZ7Z7Z7Z7Z7Z7Z7Z7Z7Z7Z7Z7Z7Z7Z', 'pregnant', '1990-03-22', 'female', 'user', 0),
('Alice Johnson', 'alice@example.com', '$2y$10$3gZ8Z8Z8Z8Z8Z8Z8Z8Z8ZwZ8Z8Z8Z8Z8Z8Z8Z8Z8Z8Z8Z8Z8Z8Z', 'adult', '1985-07-10', 'female', 'user', 0),
('Bob Wilson', 'bob@example.com', '$2y$10$4hZ9Z9Z9Z9Z9Z9Z9Z9Z9ZxZ9Z9Z9Z9Z9Z9Z9Z9Z9Z9Z9Z9Z9Z9Z9Z', 'adult', '1995-11-30', 'male', 'user', 0);

-- Insert sample data into nutrition_logs
INSERT INTO nutrition_logs (user_id, food_name, meal_type, calories, protein, carbs, fats, quantity_grams, log_date, notes) VALUES
(1, 'Oatmeal with fruits and nuts', 'breakfast', 450, 15, 60, 10, 200, CURDATE(), 'Added berries and almonds'),
(1, 'Grilled chicken with rice', 'lunch', 650, 40, 70, 15, 300, CURDATE(), 'Brown rice and steamed veggies'),
(1, 'Apple', 'snack', 95, 0.5, 25, 0.2, 182, CURDATE(), 'Quick snack'),
(2, 'Avocado toast', 'breakfast', 300, 6, 30, 15, 150, CURDATE(), 'Whole grain bread'),
(2, 'Salmon with quinoa', 'dinner', 600, 35, 50, 20, 250, CURDATE(), 'Lemon dressing');

-- Insert sample data into growth_measurements
INSERT INTO growth_measurements (user_id, height_cm, weight_kg, bmi, measurement_date, notes) VALUES
(1, 152, 42.5, 18.4, '2023-06-14', 'Annual checkup'),
(1, 153, 43, 18.4, '2023-09-20', 'Growing steadily'),
(2, 165, 70, 25.7, '2023-07-01', 'Pregnancy weight check'),
(3, 170, 65, 22.5, '2023-08-15', 'Regular checkup');

-- Insert sample data into recommendations
INSERT INTO recommendations (user_type, condition_type, condition_field, condition_operator, condition_value, message, priority) VALUES
('child', 'nutrition', 'total_protein', '<', 50, 'Increase protein intake by 10g daily to support growth.', 2),
('adult', 'nutrition', 'total_calories', '<', 1500, 'Consider eating more calorie-dense foods to meet your energy needs.', 1),
('pregnant', 'nutrition', 'total_fats', '<', 20, 'Include healthy fats like avocados or nuts for fetal development.', 2),
('child', 'growth', 'bmi', '<', 15, 'Consult a pediatrician to ensure healthy weight gain.', 3),
('general', 'general', 'none', '=', 0, 'Drink at least 6 glasses of water today.', 1);

-- Insert sample data into user_recommendations
INSERT INTO user_recommendations (user_id, recommendation_id, status) VALUES
(1, 1, 'unread'), (1, 5, 'unread'),
(2, 3, 'unread'), (2, 5, 'unread'),
(3, 2, 'unread'), (3, 5, 'unread'),
(4, 2, 'unread'), (4, 5, 'unread');

-- Insert sample data into health_logs
INSERT INTO health_logs (user_id, steps, water_ml, log_date, notes) VALUES
(1, 7250, 1500, CURDATE(), 'Morning walk and gym session'),
(1, 8000, 1800, DATE_SUB(CURDATE(), INTERVAL 1 DAY), 'Active day'),
(1, 6000, 1200, DATE_SUB(CURDATE(), INTERVAL 2 DAY), 'Mostly indoors'),
(2, 5000, 2000, CURDATE(), 'Stayed hydrated'),
(3, 10000, 1600, CURDATE(), 'Long hike');

-- Insert sample data into activity_logs
INSERT INTO activity_logs (user_id, activity, details, log_date) VALUES
(1, 'Morning Walk', 'Duration: 30 min | Distance: 2.5 km | Calories: 150 kcal', CURDATE()),
(1, 'Sleep Quality', 'Duration: 8.2 hrs | Deep Sleep: 2.5 hrs | Quality: Good', CURDATE()),
(2, 'Yoga Session', 'Duration: 45 min | Type: Hatha Yoga', CURDATE()),
(3, 'Cycling', 'Duration: 1 hr | Distance: 15 km | Calories: 400 kcal', CURDATE());

-- Re-enable foreign key checks
SET FOREIGN_KEY_CHECKS = 1;