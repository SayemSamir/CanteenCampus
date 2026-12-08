-- বাংলা লেখা ঠিক করার স্ক্রিপ্ট (ভুল অক্ষর Óª... দেখালে phpMyAdmin > Import দিয়ে চালান)
-- SET NAMES utf8mb4 থাকায় বাংলা সঠিকভাবে ঢুকবে।
SET NAMES utf8mb4;
USE canteen_db;

UPDATE food_items SET name='খিচুড়ি', description='ডিম ভাজিসহ', benefit='সহজে হজম হয়, অনেকক্ষণ পেট ভরিয়ে রাখে', best_for='সকালের নাস্তা' WHERE id=1;
UPDATE food_items SET name='রুটি + সবজি', description='২টি রুটি + আলু সবজি', benefit='হালকা খাবার, তেল কম থাকে', best_for='হালকা খাবারের জন্য' WHERE id=2;
UPDATE food_items SET name='সিঙ্গারা', description='আলুর সিঙ্গারা', benefit='দ্রুত ক্ষুধা মেটায়, মুচমুচে স্বাদ', best_for='বিকেলের নাস্তা' WHERE id=3;
UPDATE food_items SET name='চিকেন বিরিয়ানি', description='মুরগি + সালাদ + বোরহানি', benefit='মুরগি থেকে প্রোটিন ও শক্তি পাওয়া যায়', best_for='ভারী দুপুরের খাবার' WHERE id=4;
UPDATE food_items SET name='তেহারি', description='গরুর তেহারি', benefit='প্রোটিন ও আয়রনসমৃদ্ধ, শরীরে শক্তি বাড়ায়', best_for='দুপুরের খাবার' WHERE id=5;
UPDATE food_items SET name='ডাল ভাত + ডিম', description='সাধারণ দুপুরের খাবার', benefit='ডাল ও ডিম থেকে প্রোটিন পাওয়া যায়', best_for='সাধারণ দুপুরের খাবার' WHERE id=6;
UPDATE food_items SET name='চিকেন মোমো', description='৮ পিস, ঝাল সসসহ', benefit='মুরগির প্রোটিন, হালকা ও মজাদার', best_for='সব সময়ের জন্য' WHERE id=7;
UPDATE food_items SET name='বার্গার', description='চিকেন বার্গার', benefit='পেট ভরে, প্রোটিন ও শক্তি দেয়', best_for='হালকা খাবার' WHERE id=8;
UPDATE food_items SET name='ফ্রেঞ্চ ফ্রাই', description='মুচমুচে ফ্রেঞ্চ ফ্রাই', benefit='মুচমুচে স্বাদে মন ভালো করে', best_for='স্ন্যাকস হিসেবে' WHERE id=9;
UPDATE food_items SET name='দুধ চা', description='দুধ চা', benefit='ক্লান্তি দূর করে, ঘুম ভাঙায়', best_for='সকাল ও পড়াশোনার বিরতিতে' WHERE id=10;
UPDATE food_items SET name='কোল্ড কফি', description='ঠান্ডা কফি', benefit='ঠান্ডা করে সতেজ রাখে, মনোযোগ বাড়ায়', best_for='গরমের দিনে' WHERE id=11;
UPDATE food_items SET name='সফট ড্রিংক', description='২৫০ মিলি', benefit='তৃষ্ণা মেটায়, তাৎক্ষণিক সতেজতা দেয়', best_for='মাঝে মাঝে' WHERE id=12;
