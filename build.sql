-- build.sql — Jesters menu
USE i494f25_evjester;

-- Drop tables if they exist (for clean rebuild)
DROP TABLE IF EXISTS ItemAttributes;
DROP TABLE IF EXISTS MenuItems;
DROP TABLE IF EXISTS Attributes;
DROP TABLE IF EXISTS Locations;

-- Create Locations table
CREATE TABLE Locations (
    location_id INT PRIMARY KEY AUTO_INCREMENT,
    location_name VARCHAR(100) NOT NULL,
    location_address VARCHAR(255)
);

-- Create MenuItems table
CREATE TABLE MenuItems (
    item_id INT PRIMARY KEY AUTO_INCREMENT,
    item_name VARCHAR(100) NOT NULL,
    item_price DECIMAL(10, 2) NOT NULL,
    item_description TEXT,
    location_id INT,
    FOREIGN KEY (location_id) REFERENCES Locations(location_id)
);

-- Create Attributes table
CREATE TABLE Attributes (
    attribute_id INT PRIMARY KEY AUTO_INCREMENT,
    attribute_name VARCHAR(50) NOT NULL
);

-- Create ItemAttributes junction table
CREATE TABLE ItemAttributes (
    item_id INT,
    attribute_id INT,
    PRIMARY KEY (item_id, attribute_id),
    FOREIGN KEY (item_id) REFERENCES MenuItems(item_id) ON DELETE CASCADE,
    FOREIGN KEY (attribute_id) REFERENCES Attributes(attribute_id) ON DELETE CASCADE
);

-- Insert sample locations
INSERT INTO Locations (location_name, location_address) VALUES
('Downtown Branch', '123 Main St, Bloomington, IN'),
('Campus Branch', '456 University Ave, Bloomington, IN');

-- Insert sample attributes
INSERT INTO Attributes (attribute_name) VALUES
('Vegetarian'),
('Vegan'),
('Gluten-Free'),
('Spicy'),
('Dairy-Free'),
('Nut-Free');

-- Insert sample menu items
INSERT INTO MenuItems (item_name, item_price, item_description, location_id) VALUES
('Classic Burger', 12.99, 'Juicy beef patty with lettuce, tomato, and special sauce', 1),
('Veggie Wrap', 9.99, 'Fresh vegetables wrapped in a whole wheat tortilla', 1),
('Margherita Pizza', 14.99, 'Traditional pizza with fresh mozzarella and basil', 1),
('Chicken Tikka Masala', 15.99, 'Spicy Indian curry with tender chicken pieces', 1),
('Caesar Salad', 8.99, 'Crisp romaine lettuce with Caesar dressing and croutons', 2),
('Pasta Primavera', 13.99, 'Fresh seasonal vegetables tossed with pasta', 2),
('Fish Tacos', 11.99, 'Grilled fish with cabbage slaw in corn tortillas', 2),
('Chocolate Lava Cake', 7.99, 'Warm chocolate cake with molten center', 2);

-- Link menu items to attributes
INSERT INTO ItemAttributes (item_id, attribute_id) VALUES
(2, 1), -- Veggie Wrap - Vegetarian
(2, 2), -- Veggie Wrap - Vegan
(4, 4), -- Chicken Tikka Masala - Spicy
(5, 1), -- Caesar Salad - Vegetarian
(6, 1), -- Pasta Primavera - Vegetarian
(6, 2), -- Pasta Primavera - Vegan
(7, 3), -- Fish Tacos - Gluten-Free
(8, 1); -- Chocolate Lava Cake - Vegetarian