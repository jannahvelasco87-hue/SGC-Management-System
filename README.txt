SGC MANAGEMENT SYSTEM - XAMPP SETUP
1. Extract the ZIP and copy the "sgc" folder to C:\xampp\htdocs\
2. In the XAMPP Control Panel, start Apache and MySQL.
3. Open http://localhost/phpmyadmin > Import > choose sgc/database/sgc.sql > Import.
   WARNING: importing again deletes sgc_db and restores the sample data.
4. Open http://localhost/sgc/

Database login is in includes/db.php (XAMPP default: root, no password).
Needs PHP 8.1+ (current XAMPP). No internet needed. No user login is included.

DESIGN SUMMARY
Entities: farmers, grain_types, deliveries, buyers, orders (60 sample records, fictitious).
Relationships: farmer 1-M deliveries, grain 1-M deliveries, buyer 1-M orders, grain 1-M orders.
Rules: a delivery adds stock; a confirmed order deducts stock; orders over stock are blocked;
voiding/cancelling reverses stock (records are kept); stock can never go negative.
Monthly report: beginning stock + deliveries - confirmed orders = ending stock.
