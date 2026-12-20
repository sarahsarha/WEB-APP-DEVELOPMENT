-- Sample catalogue data (from the SRS mock-ups). Placeholder names/prices only.
USE leafora;

INSERT INTO category (category_id, category_name, description) VALUES
 (1,'Signature Milk Tea Series','Creamy classics'),
 (2,'Botanical Tea Series','Light, floral teas'),
 (3,'Fresh Fruit Tea Series','Fruit and tea blends'),
 (4,'Special Creation Series','Seasonal specials');

INSERT INTO beverage (beverage_id, category_id, beverage_name, description, base_price, availability_status, image) VALUES
 (1,1,'Classic Milk Tea','Rich black tea with creamy milk.',8.90,'available',NULL),
 (2,1,'Brown Sugar Milk Tea','Roasted brown sugar and fresh milk.',9.90,'available',NULL),
 (3,2,'Jasmine Green Tea','Light, floral and refreshing.',7.50,'available',NULL),
 (4,2,'Osmanthus Oolong','Fragrant oolong with osmanthus.',8.50,'available',NULL),
 (5,3,'Peach Fruit Tea','Fresh peach with green tea.',10.50,'available',NULL),
 (6,3,'Passionfruit Tea','Tangy passionfruit and tea.',10.50,'available',NULL),
 (7,3,'Lemon Honey Tea','Zesty lemon with honey.',9.50,'available',NULL),
 (8,4,'Hari Gawai Special','Seasonal festival special.',11.90,'unavailable',NULL);

-- every drink gets Regular (+0.00) and Large (+1.50)
INSERT INTO beverage_size (beverage_id, size_name, additional_price)
SELECT beverage_id, 'Regular', 0.00 FROM beverage;
INSERT INTO beverage_size (beverage_id, size_name, additional_price)
SELECT beverage_id, 'Large', 1.50 FROM beverage;
