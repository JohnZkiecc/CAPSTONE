CREATE DATABASE IF NOT EXISTS cantilan_hospital CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE cantilan_hospital;

CREATE TABLE users (
  id INT AUTO_INCREMENT PRIMARY KEY,
  username VARCHAR(50) NOT NULL UNIQUE,
  full_name VARCHAR(100) NOT NULL,
  password_hash VARCHAR(255) NOT NULL,
  role ENUM('admin','clerk','doctor','nurse') NOT NULL DEFAULT 'clerk',
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

INSERT INTO users (username, full_name, password_hash, role)
VALUES (
  'admin',
  'System Administrator',
  '$2y$10$QFpcGQno8MfFw1WlbV0dccfNOw7qIxubZ0tomjR6Ta0LVRN1Bhipm', -- password: admin123
  'admin'
);

CREATE TABLE patients (
  id INT AUTO_INCREMENT PRIMARY KEY,
  hospital_no VARCHAR(20) NOT NULL UNIQUE,
  last_name VARCHAR(100) NOT NULL,
  first_name VARCHAR(100) NOT NULL,
  middle_name VARCHAR(100),
  sex ENUM('M','F') NOT NULL,
  birth_date DATE,
  address VARCHAR(255),
  contact_no VARCHAR(30),
  emergency_contact_name VARCHAR(150),
  emergency_contact_no VARCHAR(30),
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE rooms (
  id INT AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(50) NOT NULL,
  type ENUM('ward','private','semi-private','icu') NOT NULL DEFAULT 'ward',
  daily_rate DECIMAL(10,2) NOT NULL DEFAULT 0,
  capacity INT NOT NULL DEFAULT 1
);

CREATE TABLE beds (
  id INT AUTO_INCREMENT PRIMARY KEY,
  room_id INT NOT NULL,
  bed_label VARCHAR(20) NOT NULL,
  status ENUM('available','occupied','maintenance') NOT NULL DEFAULT 'available',
  CONSTRAINT fk_beds_room FOREIGN KEY (room_id) REFERENCES rooms(id)
);

CREATE TABLE admissions (
  id INT AUTO_INCREMENT PRIMARY KEY,
  patient_id INT NOT NULL,
  bed_id INT NOT NULL,
  admission_datetime DATETIME NOT NULL,
  chief_complaint VARCHAR(255),
  initial_diagnosis VARCHAR(255),
  attending_physician VARCHAR(150),
  status ENUM('admitted','discharged') NOT NULL DEFAULT 'admitted',
  discharge_datetime DATETIME NULL,
  discharge_diagnosis VARCHAR(255),
  discharge_summary TEXT,
  total_bill DECIMAL(10,2) DEFAULT 0,
  payment_status ENUM('unpaid','partial','paid') NOT NULL DEFAULT 'unpaid',
  payment_method ENUM('cash','gcash','paymaya') DEFAULT NULL,
  payment_reference VARCHAR(100),
  CONSTRAINT fk_admissions_patient FOREIGN KEY (patient_id) REFERENCES patients(id),
  CONSTRAINT fk_admissions_bed FOREIGN KEY (bed_id) REFERENCES beds(id)
);

CREATE TABLE vitals (
  id INT AUTO_INCREMENT PRIMARY KEY,
  admission_id INT NOT NULL,
  recorded_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  temperature DECIMAL(4,1),
  blood_pressure VARCHAR(20),
  pulse INT,
  respiration INT,
  notes TEXT,
  CONSTRAINT fk_vitals_admission FOREIGN KEY (admission_id) REFERENCES admissions(id)
);

CREATE TABLE charges (
  id INT AUTO_INCREMENT PRIMARY KEY,
  admission_id INT NOT NULL,
  description VARCHAR(255) NOT NULL,
  amount DECIMAL(10,2) NOT NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_charges_admission FOREIGN KEY (admission_id) REFERENCES admissions(id)
);

CREATE TABLE medicines (
  id INT AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(100) NOT NULL,
  category VARCHAR(100) NOT NULL,
  unit_price DECIMAL(10,2) NOT NULL DEFAULT 0
);

INSERT INTO medicines (name, category, unit_price) VALUES
('Paracetamol (Acetaminophen)', 'Pain Relief / Analgesics', 5.00),
('Ibuprofen', 'Pain Relief / Analgesics', 8.00),
('Morphine', 'Pain Relief / Analgesics', 50.00),
('Fentanyl', 'Pain Relief / Analgesics', 80.00),
('Tramadol', 'Pain Relief / Analgesics', 25.00),

('Amoxicillin', 'Antibiotics', 12.00),
('Ampicillin', 'Antibiotics', 10.00),
('Ceftriaxone', 'Antibiotics', 60.00),
('Ciprofloxacin', 'Antibiotics', 18.00),
('Metronidazole', 'Antibiotics', 15.00),
('Vancomycin', 'Antibiotics', 120.00),
('Clindamycin', 'Antibiotics', 20.00),
('Azithromycin', 'Antibiotics', 25.00),
('Gentamicin', 'Antibiotics', 22.00),
('Piperacillin/Tazobactam', 'Antibiotics', 150.00),

('Acyclovir', 'Antiviral / Antifungal', 18.00),
('Oseltamivir', 'Antiviral / Antifungal', 80.00),
('Fluconazole', 'Antiviral / Antifungal', 30.00),
('Amphotericin B', 'Antiviral / Antifungal', 200.00),
('Nystatin', 'Antiviral / Antifungal', 12.00),

('Aspirin (low-dose)', 'Cardiovascular Medicines', 5.00),
('Atorvastatin', 'Cardiovascular Medicines', 18.00),
('Metoprolol', 'Cardiovascular Medicines', 15.00),
('Lisinopril', 'Cardiovascular Medicines', 14.00),
('Furosemide', 'Cardiovascular Medicines', 10.00),
('Nitroglycerin', 'Cardiovascular Medicines', 20.00),
('Clopidogrel', 'Cardiovascular Medicines', 25.00),
('Enalapril', 'Cardiovascular Medicines', 14.00),
('Digoxin', 'Cardiovascular Medicines', 18.00),
('Amiodarone', 'Cardiovascular Medicines', 40.00),

('Omeprazole', 'Gastrointestinal / Antacids', 12.00),
('Ranitidine (or Famotidine)', 'Gastrointestinal / Antacids', 10.00),
('Pantoprazole', 'Gastrointestinal / Antacids', 15.00),
('Lactulose', 'Gastrointestinal / Antacids', 18.00),
('Ondansetron', 'Gastrointestinal / Antacids', 22.00),
('Metoclopramide', 'Gastrointestinal / Antacids', 10.00),
('Sucralfate', 'Gastrointestinal / Antacids', 20.00),

('Salbutamol (Albuterol)', 'Respiratory / Allergy', 12.00),
('Budesonide', 'Respiratory / Allergy', 30.00),
('Prednisone', 'Respiratory / Allergy', 8.00),
('Montelukast', 'Respiratory / Allergy', 18.00),
('Diphenhydramine', 'Respiratory / Allergy', 6.00),

('Insulin (Regular, NPH)', 'Endocrine / Diabetes', 80.00),
('Metformin', 'Endocrine / Diabetes', 10.00),
('Glibenclamide (Glyburide)', 'Endocrine / Diabetes', 10.00),

('Epinephrine', 'Miscellaneous / Emergency', 25.00),
('Dextrose 5% / 10%', 'Miscellaneous / Emergency', 15.00),
('Sodium bicarbonate', 'Miscellaneous / Emergency', 12.00),
('Calcium gluconate', 'Miscellaneous / Emergency', 18.00),
('Magnesium sulfate', 'Miscellaneous / Emergency', 14.00);

INSERT INTO rooms (name, type, daily_rate, capacity) VALUES
('Ward 1', 'ward', 500.00, 10),
('Private Room 1', 'private', 1500.00, 1),
('Semi-Private 1', 'semi-private', 1000.00, 2);

INSERT INTO beds (room_id, bed_label, status) VALUES
(1, 'W1-01', 'available'),
(1, 'W1-02', 'available'),
(2, 'PR1-01', 'available'),
(3, 'SP1-01', 'available'),
(3, 'SP1-02', 'available');
