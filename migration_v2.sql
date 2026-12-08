-- Migration v2: পেমেন্ট + খাবারের বিস্তারিত + ছবি
-- আগের ডেটাবেজে থাকলে এটি একবার চালালেই নতুন সুবিধা যোগ হবে।
USE canteen_db;
SET NAMES utf8mb4;

ALTER TABLE food_items ADD COLUMN IF NOT EXISTS calories INT DEFAULT NULL;
ALTER TABLE food_items ADD COLUMN IF NOT EXISTS benefit VARCHAR(255);
ALTER TABLE food_items ADD COLUMN IF NOT EXISTS best_for VARCHAR(100);
ALTER TABLE food_items ADD COLUMN IF NOT EXISTS image VARCHAR(255);

CREATE TABLE IF NOT EXISTS payments (
    id         INT AUTO_INCREMENT PRIMARY KEY,
    order_id   INT NOT NULL,
    amount     DECIMAL(10,2) NOT NULL,
    method     ENUM('Cash','bKash','Nagad','Card') DEFAULT 'Cash',
    note       VARCHAR(100),
    paid_at    DATETIME DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (order_id) REFERENCES orders(id)
        ON UPDATE CASCADE ON DELETE CASCADE
);

UPDATE food_items SET calories=350, benefit='সহজে হজম হয়, অনেকক্ষণ পেট ভরিয়ে রাখে', best_for='সকালের নাস্তা' WHERE name='Khichuri';
UPDATE food_items SET calories=280, benefit='হালকা খাবার, তেল কম থাকে', best_for='হালকা খাবারের জন্য' WHERE name='Ruti + Sobji';
UPDATE food_items SET calories=180, benefit='দ্রুত ক্ষুধা মেটায়, মুড়মুড়ে স্বাদ', best_for='বিকেলের নাস্তা' WHERE name='Singara';
UPDATE food_items SET calories=650, benefit='মুরগি থেকে প্রোটিন ও শক্তি পাওয়া যায়', best_for='ভারী দুপুরের খাবার' WHERE name='Chicken Biriyani';
UPDATE food_items SET calories=600, benefit='প্রোটিন ও আয়রনসমৃদ্ধ, শরীরে শক্তি বাড়ায়', best_for='দুপুরের খাবার' WHERE name='Tehari';
UPDATE food_items SET calories=450, benefit='ডাল ও ডিম থেকে প্রোটিন পাওয়া যায়', best_for='সাধারণ দুপুরের খাবার' WHERE name='Dal Bhat + Dim';
UPDATE food_items SET calories=320, benefit='মুরগির প্রোটিন, হালকা ও মজাদার', best_for='সব সময়ের জন্য' WHERE name='Chicken Momo';
UPDATE food_items SET calories=550, benefit='পেট ভরে, প্রোটিন ও শক্তি দেয়', best_for='হালকা খাবার' WHERE name='Burger';
UPDATE food_items SET calories=380, benefit='মুড়মুড়ে স্বাদে মন ভালো করে', best_for='স্ন্যাকস হিসেবে' WHERE name='French Fry';
UPDATE food_items SET calories=90, benefit='ক্লান্তি দূর করে, ঘুম ভাঙায়', best_for='সকাল ও পড়াশোনার বিরতিতে' WHERE name='Milk Tea';
UPDATE food_items SET calories=150, benefit='ঠান্ডা করে সতেজ রাখে, মনোযোগ বাড়ায়', best_for='গরমের দিনে' WHERE name='Cold Coffee';
UPDATE food_items SET calories=140, benefit='তৃষ্ণা মেটায়, তাৎক্ষণিক সতেজতা দেয়', best_for='মাঝে মাঝে' WHERE name='Soft Drink';
