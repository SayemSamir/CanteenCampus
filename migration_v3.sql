-- Migration v3: লেখা ঠিক করা — খাবার ও কাস্টমারের নাম বাংলায়, বানান ঠিক করা
USE canteen_db;
SET NAMES utf8mb4;
ALTER TABLE customers MODIFY class_name VARCHAR(100);

UPDATE food_items SET name='খিচুড়ি' WHERE name='Khichuri';
UPDATE food_items SET name='রুটি + সবজি' WHERE name='Ruti + Sobji';
UPDATE food_items SET name='সিঙ্গারা' WHERE name='Singara';
UPDATE food_items SET name='চিকেন বিরিয়ানি' WHERE name='Chicken Biriyani';
UPDATE food_items SET name='তেহারি' WHERE name='Tehari';
UPDATE food_items SET name='ডাল ভাত + ডিম' WHERE name='Dal Bhat + Dim';
UPDATE food_items SET name='চিকেন মোমো' WHERE name='Chicken Momo';
UPDATE food_items SET name='বার্গার' WHERE name='Burger';
UPDATE food_items SET name='ফ্রেঞ্চ ফ্রাই' WHERE name='French Fry';
UPDATE food_items SET name='দুধ চা' WHERE name='Milk Tea';
UPDATE food_items SET name='কোল্ড কফি' WHERE name='Cold Coffee';
UPDATE food_items SET name='সফট ড্রিংক' WHERE name='Soft Drink';

-- বানান ঠিক করা
UPDATE food_items SET benefit='দ্রুত ক্ষুধা মেটায়, মুচমুচে স্বাদ' WHERE name='সিঙ্গারা';
UPDATE food_items SET benefit='মুচমুচে স্বাদে মন ভালো করে' WHERE name='ফ্রেঞ্চ ফ্রাই';

UPDATE customers SET name='রহিম উদ্দিন', class_name='CSE ৫ম সেমিস্টার A' WHERE student_id='CSEC-2101';
UPDATE customers SET name='ফাতেমা আক্তার', class_name='CSE ৫ম সেমিস্টার A' WHERE student_id='CSEC-2105';
UPDATE customers SET name='আরিফ হোসেন', class_name='EEE ৫ম সেমিস্টার B' WHERE student_id='CEEE-2088';
UPDATE customers SET name='নুসরাত জাহান', class_name='BBA ৫ম সেমিস্টার C' WHERE student_id='CBBA-3012';
UPDATE customers SET name='তানভীর হাসান', class_name='CSE ৫ম সেমিস্টার B' WHERE student_id='CSEC-2110';
