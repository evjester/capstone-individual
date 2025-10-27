-- build.sql

USE i494f25_evjester;

SET FOREIGN_KEY_CHECKS=0;
DROP TABLE IF EXISTS dish_attributes;
DROP TABLE IF EXISTS dishes;
DROP TABLE IF EXISTS attributes;
DROP TABLE IF EXISTS menu_item_attribute;
DROP TABLE IF EXISTS menu_items;
SET FOREIGN_KEY_CHECKS=1;

CREATE TABLE attributes (
  id INT AUTO_INCREMENT PRIMARY KEY,
  attribute_name VARCHAR(100) NOT NULL UNIQUE
) ENGINE=InnoDB;

CREATE TABLE dishes (
  id INT AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(100) NOT NULL,
  price DECIMAL(8,2) NOT NULL,
  description TEXT NOT NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE TABLE dish_attributes (
  dish_id INT NOT NULL,
  attribute_id INT NOT NULL,
  PRIMARY KEY (dish_id, attribute_id),
  CONSTRAINT fk_da_dish FOREIGN KEY (dish_id) REFERENCES dishes(id) ON DELETE CASCADE,
  CONSTRAINT fk_da_attr FOREIGN KEY (attribute_id) REFERENCES attributes(id) ON DELETE CASCADE
) ENGINE=InnoDB;

INSERT INTO attributes (attribute_name)
VALUES ('Vegan'), ('Vegetarian'), ('Pescatarian'), ('Gluten-Free'), ('Spicy'), ('Low-Carb');
