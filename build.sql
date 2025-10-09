-- build.sql — Jesters menu
USE i494f25_evjester;

SET FOREIGN_KEY_CHECKS=0;
DROP TABLE IF EXISTS menu_item_attribute;
DROP TABLE IF EXISTS attributes;
DROP TABLE IF EXISTS menu_items;
DROP TABLE IF EXISTS locations;
SET FOREIGN_KEY_CHECKS=1;

-- Locations (≥2)
CREATE TABLE locations (
  id INT AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(120) NOT NULL,
  address VARCHAR(200),
  city VARCHAR(100),
  state CHAR(2),
  zip VARCHAR(10),
  phone VARCHAR(20)
) ENGINE=InnoDB;

-- Menu items (≥8)
CREATE TABLE menu_items (
  id INT AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(120) NOT NULL,
  description TEXT,
  price DECIMAL(7,2) NOT NULL CHECK (price >= 0),
  is_active TINYINT(1) NOT NULL DEFAULT 1
) ENGINE=InnoDB;

-- Attributes (tags)
CREATE TABLE attributes (
  id INT AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(60) NOT NULL UNIQUE
) ENGINE=InnoDB;

-- Many-to-many: items ↔ attributes
CREATE TABLE menu_item_attribute (
  menu_item_id INT NOT NULL,
  attribute_id INT NOT NULL,
  PRIMARY KEY (menu_item_id, attribute_id),
  CONSTRAINT fk_mia_item FOREIGN KEY (menu_item_id) REFERENCES menu_items(id) ON DELETE CASCADE,
  CONSTRAINT fk_mia_attr FOREIGN KEY (attribute_id) REFERENCES attributes(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- ===== Seed =====
-- 2 locations
INSERT INTO locations (name, address, city, state, zip, phone) VALUES
('Jesters — Downtown', '12345 Cute Avenue', 'Bloomington', 'IN', '47401', '(812) 555-5555'),
('Jesters — East',     '67890 Goat Boulevard', 'Bloomington', 'IN', '47408', '(812) 555-5556');

-- Attributes (match the menu style)
INSERT INTO attributes (name) VALUES
('Vegan'), ('Vegetarian'), ('Pescatarian');

-- 8 menu items (first 4 mirror the PDF vibe)
INSERT INTO menu_items (name, description, price) VALUES
('Fried Mozzarella Sticks', 'Eight mozzarella sticks with marinara.', 8.99),
('Caesar Salad',            'Romaine, parmesan, croutons, anchovy dressing.', 12.99),
('Chicken Strips',          'Four crispy chicken strips with house dip.', 11.99),
('Pumpkin Panna Cotta',     'Creamy pumpkin custard with fall spices.', 11.99),
('Veggie Burger',           'Grilled veggie patty, lettuce, tomato, toasted bun.', 12.49),
('Chili-Lime Tofu Bowl',    'Tofu, rice, roasted veggies, chili-lime sauce.', 10.99),
('Tomato Basil Soup',       'Slow-simmered tomatoes, basil, cream.', 6.99),
('Grilled Salmon Plate',    'Herbed salmon with lemon and greens.', 16.99);

-- Map items to attributes
-- (Note: keeping tags consistent with earlier example)
INSERT INTO menu_item_attribute
SELECT mi.id, a.id FROM menu_items mi JOIN attributes a
ON (mi.name='Fried Mozzarella Sticks' AND a.name IN ('Vegan','Vegetarian'))
   OR (mi.name='Caesar Salad' AND a.name IN ('Pescatarian'))
   OR (mi.name='Pumpkin Panna Cotta' AND a.name IN ('Vegetarian'))
   OR (mi.name='Veggie Burger' AND a.name IN ('Vegetarian'))
   OR (mi.name='Chili-Lime Tofu Bowl' AND a.name IN ('Vegan'))
   OR (mi.name='Tomato Basil Soup' AND a.name IN ('Vegetarian'))
   OR (mi.name='Grilled Salmon Plate' AND a.name IN ('Pescatarian'));
