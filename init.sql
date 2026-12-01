SET NAMES utf8mb4;
USE appDB;

CREATE TABLE categories (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    description TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE TABLE models_3d (
    id INT AUTO_INCREMENT PRIMARY KEY,
    category_id INT NOT NULL,
    title VARCHAR(200) NOT NULL,
    format VARCHAR(20) NOT NULL,
    polygon_count INT DEFAULT 0,
    texture_resolution VARCHAR(20),
    file_size_mb DECIMAL(10,2),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (category_id) REFERENCES categories(id) ON DELETE CASCADE
) ENGINE=InnoDB;

INSERT INTO categories (name, description) VALUES
('Персонажи', '3D-модели персонажей'),
('Окружение', 'Модели зданий, ландшафтов и реквизита'),
('Текстуры', 'Наборы текстур');

INSERT INTO models_3d (category_id, title, format, polygon_count, texture_resolution, file_size_mb) VALUES
(1, 'Knight_Character', 'FBX', 45000, '4096x4096', 125.50),
(1, 'Moth_God', 'BLEND', 12000, '2048x2048', 45.20),
(2, 'Egg_Temple', 'OBJ', 8500, '2048x2048', 32.00),
(2, 'Tree_Pack', 'FBX', 22000, '1024x1024', 78.90),
(3, 'Metal_Set', 'PNG', 0, '2048x2048', 12.30);





-- Существующие таблицы categories, models_3d оставляем

CREATE TABLE users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    login VARCHAR(64) NOT NULL UNIQUE,
    password_hash VARCHAR(255) NOT NULL,
    theme ENUM('dark','light','colorblind') DEFAULT 'light',
    lang ENUM('ru','en') DEFAULT 'ru',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- Хранение сессий в БД (совместимо с session_set_save_handler)
CREATE TABLE sessions (
    id VARCHAR(128) NOT NULL PRIMARY KEY,
    user_id INT NULL,
    data MEDIUMTEXT NOT NULL,
    last_activity INT UNSIGNED NOT NULL,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE SET NULL,
    INDEX idx_last_activity (last_activity)
) ENGINE=InnoDB;

-- PDF-файлы: метаданные в БД, бинарник — в файловой системе
CREATE TABLE user_files (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    original_name VARCHAR(255) NOT NULL,
    stored_path VARCHAR(512) NOT NULL,   -- путь на диске
    size_bytes BIGINT NOT NULL,
    uploaded_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- тестовый пользователь: login=demo, password=demo123
INSERT INTO users (login, password_hash, theme, lang) VALUES
('demo', '$2y$10$e0MYzXyjpJS7Pd0RVvHwHe1HlCS4bZJ18JuywdB4Yf9XlO0aQh1nO', 'light', 'ru');
