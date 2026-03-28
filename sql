-- Create database
CREATE DATABASE voting_system;
USE voting_system;

-- Categories table
CREATE TABLE categories (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(255) NOT NULL,
    description TEXT,
    image longtext,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Singers table
CREATE TABLE singers (
    id INT AUTO_INCREMENT PRIMARY KEY,
    category_id INT NOT NULL,
    name VARCHAR(255) NOT NULL,
    photo VARCHAR(500),
    votes INT DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (category_id) REFERENCES categories(id) ON DELETE CASCADE
);

-- Update the singers table to handle base64 images
ALTER TABLE singers MODIFY photo TEXT;

-- About content table
CREATE TABLE about_content (
    id INT AUTO_INCREMENT PRIMARY KEY,
    content TEXT,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
);

-- Admin credentials table
CREATE TABLE admin_credentials (
    id INT AUTO_INCREMENT PRIMARY KEY,
    username VARCHAR(255) NOT NULL,
    password VARCHAR(255) NOT NULL
);

-- Insert User Token (To track votes)
CREATE TABLE user_votes (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_token VARCHAR(255) NOT NULL,
    category_id INT NOT NULL,
    vote_date DATE NOT NULL,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY unique_vote (user_token, category_id, vote_date)
);


-- Insert default admin credentials (password: admin123)
INSERT INTO admin_credentials (username, password) 
VALUES ('admin', 'admin123');

-- Insert default categories
INSERT INTO categories (name, description, image) VALUES
('Best Male Artist', 'Outstanding male vocalists of the year', 'assets/category1.jpg'),
('Best Female Artist', 'Exceptional female vocalists of the year', 'assets/category2.jpg'),
('Best New Artist', 'Promising newcomers in the music industry', 'assets/category3.jpg'),
('Song of the Year', 'Most impactful songs of the year', 'assets/category4.jpg'),
('Album of the Year', 'Best complete musical works', 'assets/category5.jpg'),
('Best Group/Duo', 'Outstanding musical collaborations', 'assets/category6.jpg'),
('Best Music Video', 'Most creative visual representations', 'assets/category7.jpg'),
('Best Live Performance', 'Most memorable stage performances', 'assets/category8.jpg'),
('Lifetime Achievement', 'Honoring long-term contributions', 'assets/category9.jpg'),
('Fan Favorite', 'Audience choice awards', 'assets/category10.jpg');

-- Update the singers table to handle base64 images (if needed)
ALTER TABLE singers MODIFY photo TEXT;