DROP DATABASE IF EXISTS sgc_db;
CREATE DATABASE sgc_db CHARACTER SET utf8mb4;
USE sgc_db;
CREATE TABLE farmers(id INT AUTO_INCREMENT PRIMARY KEY,name VARCHAR(100) NOT NULL,address VARCHAR(150) NOT NULL,contact VARCHAR(20) NOT NULL) ENGINE=InnoDB;
CREATE TABLE grain_types(id INT AUTO_INCREMENT PRIMARY KEY,name VARCHAR(60) NOT NULL UNIQUE,opening_stock_kg DECIMAL(12,2) NOT NULL DEFAULT 0,stock_kg DECIMAL(12,2) NOT NULL DEFAULT 0,reorder_kg DECIMAL(12,2) NOT NULL DEFAULT 1000) ENGINE=InnoDB;
CREATE TABLE buyers(id INT AUTO_INCREMENT PRIMARY KEY,name VARCHAR(100) NOT NULL,address VARCHAR(150) NOT NULL,contact VARCHAR(20) NOT NULL) ENGINE=InnoDB;
CREATE TABLE deliveries(id INT AUTO_INCREMENT PRIMARY KEY,farmer_id INT NOT NULL,grain_id INT NOT NULL,qty_kg DECIMAL(10,2) NOT NULL,delivered_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,status ENUM('active','void') NOT NULL DEFAULT 'active',token VARCHAR(40) UNIQUE,
FOREIGN KEY(farmer_id) REFERENCES farmers(id),FOREIGN KEY(grain_id) REFERENCES grain_types(id)) ENGINE=InnoDB;
CREATE TABLE orders(id INT AUTO_INCREMENT PRIMARY KEY,buyer_id INT NOT NULL,grain_id INT NOT NULL,qty_kg DECIMAL(10,2) NOT NULL,ordered_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,status ENUM('confirmed','cancelled') NOT NULL DEFAULT 'confirmed',token VARCHAR(40) UNIQUE,
FOREIGN KEY(buyer_id) REFERENCES buyers(id),FOREIGN KEY(grain_id) REFERENCES grain_types(id)) ENGINE=InnoDB;

-- SAMPLE DATA (fictitious, for demonstration only)
INSERT INTO grain_types(name,opening_stock_kg,reorder_kg) VALUES('Palay (Rice)',2000,1500),('Yellow Corn',1500,1500),('White Corn',800,1000),('Sorghum',200,6000);
INSERT INTO farmers(name,address,contact) VALUES
('Juan Dela Cruz (Sample)','Brgy. San Isidro','09170000001'),('Maria Santos (Sample)','Brgy. Poblacion','09170000002'),('Pedro Reyes (Sample)','Brgy. Malinao','09170000003'),('Ana Garcia (Sample)','Brgy. Bagong Silang','09170000004'),('Jose Ramos (Sample)','Brgy. San Roque','09170000005'),('Liza Mendoza (Sample)','Brgy. Mabini','09170000006'),('Carlo Bautista (Sample)','Brgy. Rizal','09170000007'),('Nena Aquino (Sample)','Brgy. Sta. Cruz','09170000008'),('Ramon Flores (Sample)','Brgy. Del Pilar','09170000009'),('Grace Villanueva (Sample)','Brgy. Luna','09170000010'),('Mario Castillo (Sample)','Brgy. San Jose','09170000011'),('Elena Navarro (Sample)','Brgy. Burgos','09170000012');
INSERT INTO buyers(name,address,contact) VALUES
('Golden Harvest Trading (Sample)','Cabanatuan City','09180000001'),('Northern Feeds Depot (Sample)','Santiago City','09180000002'),('Mabuhay Rice Mill (Sample)','San Jose City','09180000003'),('Lucky Grains Store (Sample)','Tarlac City','09180000004'),('Bayani Poultry Farm (Sample)','Gapan City','09180000005'),('Sunrise Wholesale (Sample)','Urdaneta City','09180000006'),('Valley Agri Supply (Sample)','Ilagan City','09180000007'),('Central Market Dealers (Sample)','Dagupan City','09180000008');
INSERT INTO deliveries(farmer_id,grain_id,qty_kg,delivered_at)
WITH RECURSIVE s(n) AS (SELECT 1 UNION ALL SELECT n+1 FROM s WHERE n<24)
SELECT 1+MOD(n,12),1+MOD(n,4),500+MOD(n*137,900),NOW()-INTERVAL (24-n)*6 DAY FROM s;
INSERT INTO orders(buyer_id,grain_id,qty_kg,ordered_at)
WITH RECURSIVE s(n) AS (SELECT 1 UNION ALL SELECT n+1 FROM s WHERE n<12)
SELECT 1+MOD(n,8),1+MOD(n,4),200+MOD(n*91,400),NOW()-INTERVAL (12-n)*7 DAY FROM s;
UPDATE grain_types g SET stock_kg=opening_stock_kg
+(SELECT COALESCE(SUM(qty_kg),0) FROM deliveries WHERE grain_id=g.id)
-(SELECT COALESCE(SUM(qty_kg),0) FROM orders WHERE grain_id=g.id);
