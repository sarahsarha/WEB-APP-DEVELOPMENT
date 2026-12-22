-- LEAFORA real menu with product photos (Member 3).
-- LOCAL USE: this wipes the drinks, categories and carts, then loads the 7 real drinks.
-- (Uses DELETE, not TRUNCATE, because TRUNCATE is refused on tables that other tables point to.)
-- Do NOT run it on a shared database that already has orders.
-- Prices are PLACEHOLDERS: confirm them with your group (Member 5 can edit them later in the admin page).
USE leafora;

DELETE FROM cart_item;
DELETE FROM cart;
DELETE FROM beverage_size;
DELETE FROM beverage;
DELETE FROM category;

ALTER TABLE cart_item AUTO_INCREMENT = 1;
ALTER TABLE cart AUTO_INCREMENT = 1;
ALTER TABLE beverage_size AUTO_INCREMENT = 1;
ALTER TABLE beverage AUTO_INCREMENT = 1;
ALTER TABLE category AUTO_INCREMENT = 1;

INSERT INTO category (category_id, category_name, description) VALUES
 (1,'Signature Milk Tea Series','Creamy classics'),
 (2,'Botanical Tea Series','Floral and fragrant teas'),
 (3,'Fresh Fruit Tea Series','Fruit and tea blends'),
 (4,'Special Creation Series','Limited creations');

INSERT INTO beverage (beverage_id, category_id, beverage_name, description, base_price, availability_status, image) VALUES
 (1,1,'Brown Sugar Roasted Milk Tea','Roasted tea and fresh milk with brown sugar syrup.',9.90,'available','brown-sugar-roasted-milk-tea.jpg'),
 (2,1,'Leafora Velvet Oolong Milk Tea','Smooth oolong with a creamy velvet milk cap.',10.90,'available','leafora-velvet-oolong-milk-tea.jpg'),
 (3,2,'Osmanthus Golden Oolong','Oolong tea scented with osmanthus blossoms.',8.50,'available','osmanthus-golden-oolong.jpg'),
 (4,2,'Peach Blossom Jasmine Tea','Jasmine tea with peach slices and blossoms.',9.50,'available','peach-blossom-jasmine-tea.jpg'),
 (5,3,'Calamansi Lychee Green Tea','Green tea with calamansi and juicy lychee.',9.50,'available','calamansi-lychee-green-tea.jpg'),
 (6,3,'Honey Pandan Green Tea','Green tea with honey and fragrant pandan.',8.90,'available','honey-pandan-green-tea.jpg'),
 (7,4,'Strawberry Matcha Cloud','Matcha milk over fresh strawberry puree.',11.90,'available','strawberry-matcha-cloud.jpg');

-- every drink gets Regular (+0.00) and Large (+1.50)
INSERT INTO beverage_size (beverage_id, size_name, additional_price) SELECT beverage_id, 'Regular', 0.00 FROM beverage;
INSERT INTO beverage_size (beverage_id, size_name, additional_price) SELECT beverage_id, 'Large', 1.50 FROM beverage;

-- To show the "Unavailable" badge in your demo, mark one drink unavailable, e.g.:
-- UPDATE beverage SET availability_status='unavailable' WHERE beverage_id=7;
