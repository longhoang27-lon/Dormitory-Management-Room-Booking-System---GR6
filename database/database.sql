-- =====================================================================
-- Group 6 - Dormitory Management System - shared database (20 tables, 5 per member)
-- INS3064 Final Project
-- Conventions:
--   * One shared database: dormitory_nhom6
--   * Every table: ENGINE=InnoDB, utf8mb4
--   * Money = DECIMAL, dates = DATE/DATETIME, fixed states = ENUM
--   * Columns that point to another table are real FOREIGN KEYs
--   * Module 2 (Vân) keeps her own PK names (building_id, room_id, ...)
-- Import order follows the FK order: a parent table is always created first.
-- =====================================================================

DROP DATABASE IF EXISTS dormitory_nhom6;
CREATE DATABASE dormitory_nhom6
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_general_ci;
USE dormitory_nhom6;

-- Make sure Vietnamese text in this file is read as UTF-8
SET NAMES utf8mb4;

-- =====================================================================
-- MODULE 1 (Long): accounts and student profiles - 5 tables
-- =====================================================================

-- 1. roles: the roles a user can have
CREATE TABLE roles (
    id          INT AUTO_INCREMENT PRIMARY KEY,
    role_name   VARCHAR(30)  NOT NULL UNIQUE,
    description VARCHAR(255) NULL
) ENGINE=InnoDB;

-- 2. users: login accounts; every user has exactly one role
--    RESTRICT: a role that is still used by an account cannot be deleted
CREATE TABLE users (
    id            INT AUTO_INCREMENT PRIMARY KEY,
    role_id       INT          NOT NULL,
    username      VARCHAR(50)  NOT NULL UNIQUE,
    password_hash VARCHAR(255) NOT NULL,
    status        ENUM('active','locked') NOT NULL DEFAULT 'active',
    created_at    DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_users_role FOREIGN KEY (role_id) REFERENCES roles(id)
        ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB;

-- 3. faculties: study programs (used by the room allocation rules)
CREATE TABLE faculties (
    id           INT AUTO_INCREMENT PRIMARY KEY,
    faculty_code VARCHAR(10)  NOT NULL UNIQUE,
    faculty_name VARCHAR(100) NOT NULL,
    created_at   DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- 4. students: student profiles (midterm main table, now with real FKs)
--    user_id is NULL until the student gets a login account
CREATE TABLE students (
    id            INT AUTO_INCREMENT PRIMARY KEY,
    user_id       INT          NULL UNIQUE,
    student_code  VARCHAR(10)  NOT NULL UNIQUE,
    full_name     VARCHAR(100) NOT NULL,
    gender        ENUM('male','female') NOT NULL,
    date_of_birth DATE         NOT NULL,
    email         VARCHAR(100) NOT NULL UNIQUE,
    phone         VARCHAR(15)  NULL,
    faculty_id    INT          NOT NULL,
    intake_year   INT          NOT NULL,
    status        ENUM('active','suspended','graduated') NOT NULL DEFAULT 'active',
    created_at    DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_students_user FOREIGN KEY (user_id) REFERENCES users(id)
        ON DELETE SET NULL ON UPDATE CASCADE,
    CONSTRAINT fk_students_faculty FOREIGN KEY (faculty_id) REFERENCES faculties(id)
        ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB;

-- 5. student_documents: papers a student submits (midterm related table)
CREATE TABLE student_documents (
    id             INT AUTO_INCREMENT PRIMARY KEY,
    student_id     INT          NOT NULL,
    document_type  ENUM('id_card','health_certificate','photo','priority_proof') NOT NULL,
    file_name      VARCHAR(255) NOT NULL,
    submitted_date DATE         NOT NULL,
    status         ENUM('pending','approved','rejected') NOT NULL DEFAULT 'pending',
    note           VARCHAR(255) NULL,
    CONSTRAINT fk_documents_student FOREIGN KEY (student_id) REFERENCES students(id)
        ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB;

-- =====================================================================
-- MODULE 2 (Vân): buildings, rooms, beds, maintenance - 5 tables
-- Based on Vân's final design (her PK names, RESTRICT + ON UPDATE CASCADE).
-- floors and maintenance_categories were removed to keep 5 tables:
--   rooms keeps the floor as a number, a request keeps its category as an ENUM.
-- =====================================================================

-- 6. buildings
CREATE TABLE buildings (
    building_id   INT AUTO_INCREMENT PRIMARY KEY,
    building_code VARCHAR(20)  NOT NULL UNIQUE,
    building_name VARCHAR(100) NOT NULL,
    address       VARCHAR(255) NULL,
    description   TEXT         NULL,
    status        ENUM('ACTIVE','INACTIVE') NOT NULL DEFAULT 'ACTIVE',
    created_at    DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at    DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- 7. room_types
CREATE TABLE room_types (
    room_type_id INT AUTO_INCREMENT PRIMARY KEY,
    type_name    VARCHAR(50)   NOT NULL UNIQUE,
    capacity     INT           NOT NULL,
    monthly_fee  DECIMAL(12,2) NOT NULL DEFAULT 0.00,
    description  TEXT          NULL,
    is_active    TINYINT(1)    NOT NULL DEFAULT 1,
    created_at   DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at   DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    CONSTRAINT chk_room_type_capacity CHECK (capacity > 0)
) ENGINE=InnoDB;

-- 8. rooms
--    gender_type: allocation rule "male rooms / female rooms" (dorm topic #4)
CREATE TABLE rooms (
    room_id      INT AUTO_INCREMENT PRIMARY KEY,
    building_id  INT          NOT NULL,
    room_type_id INT          NOT NULL,
    floor_number INT          NOT NULL,
    room_number  VARCHAR(20)  NOT NULL,
    gender_type  ENUM('MALE','FEMALE') NOT NULL,
    area_m2      DECIMAL(8,2) NULL,
    status       ENUM('AVAILABLE','OCCUPIED','MAINTENANCE','INACTIVE') NOT NULL DEFAULT 'AVAILABLE',
    description  TEXT         NULL,
    created_at   DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at   DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    UNIQUE KEY uq_room (building_id, room_number),
    CONSTRAINT fk_rooms_building FOREIGN KEY (building_id) REFERENCES buildings(building_id)
        ON DELETE RESTRICT ON UPDATE CASCADE,
    CONSTRAINT fk_rooms_type FOREIGN KEY (room_type_id) REFERENCES room_types(room_type_id)
        ON DELETE RESTRICT ON UPDATE CASCADE,
    CONSTRAINT chk_floor CHECK (floor_number >= 1)
) ENGINE=InnoDB;

-- 9. beds
CREATE TABLE beds (
    bed_id     INT AUTO_INCREMENT PRIMARY KEY,
    room_id    INT  NOT NULL,
    bed_number INT  NOT NULL,
    status     ENUM('AVAILABLE','OCCUPIED','MAINTENANCE','INACTIVE') NOT NULL DEFAULT 'AVAILABLE',
    notes      TEXT NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    UNIQUE KEY uq_bed (room_id, bed_number),
    CONSTRAINT fk_beds_room FOREIGN KEY (room_id) REFERENCES rooms(room_id)
        ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB;

-- 10. maintenance_requests
CREATE TABLE maintenance_requests (
    request_id          INT AUTO_INCREMENT PRIMARY KEY,
    room_id             INT          NOT NULL,
    reported_by_user_id INT          NOT NULL,
    assigned_to_user_id INT          NULL,
    category            ENUM('ELECTRICAL','WATER','FURNITURE','OTHER') NOT NULL,
    title               VARCHAR(150) NOT NULL,
    description         TEXT         NOT NULL,
    priority            ENUM('LOW','MEDIUM','HIGH','URGENT') NOT NULL DEFAULT 'MEDIUM',
    status              ENUM('PENDING','APPROVED','IN_PROGRESS','COMPLETED','REJECTED','CANCELLED') NOT NULL DEFAULT 'PENDING',
    request_date        DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    scheduled_date      DATETIME NULL,
    completed_at        DATETIME NULL,
    resolution_notes    TEXT     NULL,
    updated_at          DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    KEY idx_maintenance_status (status),
    CONSTRAINT fk_mr_room FOREIGN KEY (room_id) REFERENCES rooms(room_id)
        ON DELETE RESTRICT ON UPDATE CASCADE,
    CONSTRAINT fk_mr_reporter FOREIGN KEY (reported_by_user_id) REFERENCES users(id)
        ON DELETE RESTRICT ON UPDATE CASCADE,
    CONSTRAINT fk_mr_assignee FOREIGN KEY (assigned_to_user_id) REFERENCES users(id)
        ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB;

-- =====================================================================
-- MODULE 3 (Việt): registration, allocation, contracts - 5 tables
-- Allocation flow: student sends an application -> admin approves it and
-- picks a free bed -> a contract is created (the contract IS the allocation).
-- =====================================================================

-- 11. registration_periods: time windows when students may apply for a room
CREATE TABLE registration_periods (
    id            INT AUTO_INCREMENT PRIMARY KEY,
    period_code   VARCHAR(20)  NOT NULL UNIQUE,
    period_name   VARCHAR(100) NOT NULL,
    academic_year VARCHAR(9)   NOT NULL,
    semester      ENUM('1','2','summer') NOT NULL,
    open_at       DATETIME     NOT NULL,
    close_at      DATETIME     NOT NULL,
    status        ENUM('open','closed') NOT NULL DEFAULT 'closed',
    created_at    DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT chk_period_dates CHECK (close_at > open_at)
) ENGINE=InnoDB;

-- 12. priority_criteria: reasons that give a student priority points
CREATE TABLE priority_criteria (
    id            INT AUTO_INCREMENT PRIMARY KEY,
    criteria_code VARCHAR(20)  NOT NULL UNIQUE,
    criteria_name VARCHAR(150) NOT NULL,
    points        INT          NOT NULL,
    description   TEXT         NULL,
    is_active     TINYINT(1)   NOT NULL DEFAULT 1,
    CONSTRAINT chk_criteria_points CHECK (points > 0)
) ENGINE=InnoDB;

-- 13. room_applications: one student applies once per registration period
--     A student may claim ONE priority criterion, with a proof document.
CREATE TABLE room_applications (
    id                     INT AUTO_INCREMENT PRIMARY KEY,
    application_code       VARCHAR(20)  NOT NULL UNIQUE,
    student_id             INT          NOT NULL,
    period_id              INT          NOT NULL,
    preferred_room_type_id INT          NULL,
    priority_criteria_id   INT          NULL,
    proof_document_id      INT          NULL,
    status                 ENUM('pending','approved','rejected','cancelled') NOT NULL DEFAULT 'pending',
    applied_at             DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    note                   VARCHAR(255) NULL,
    UNIQUE KEY uq_application (student_id, period_id),
    CONSTRAINT fk_app_student FOREIGN KEY (student_id) REFERENCES students(id)
        ON DELETE RESTRICT ON UPDATE CASCADE,
    CONSTRAINT fk_app_period FOREIGN KEY (period_id) REFERENCES registration_periods(id)
        ON DELETE RESTRICT ON UPDATE CASCADE,
    CONSTRAINT fk_app_room_type FOREIGN KEY (preferred_room_type_id) REFERENCES room_types(room_type_id)
        ON DELETE SET NULL ON UPDATE CASCADE,
    CONSTRAINT fk_app_criteria FOREIGN KEY (priority_criteria_id) REFERENCES priority_criteria(id)
        ON DELETE RESTRICT ON UPDATE CASCADE,
    CONSTRAINT fk_app_document FOREIGN KEY (proof_document_id) REFERENCES student_documents(id)
        ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB;

-- 14. contracts (midterm main table of Việt, now with real FKs)
--     monthly_fee is copied at signing time on purpose: a later price change
--     in room_types must not change an old contract.
--     'under_review' = violation points reached the threshold
CREATE TABLE contracts (
    id            INT AUTO_INCREMENT PRIMARY KEY,
    contract_code VARCHAR(50)   NOT NULL UNIQUE,
    student_id    INT           NOT NULL,
    bed_id        INT           NOT NULL,
    start_date    DATE          NOT NULL,
    end_date      DATE          NOT NULL,
    monthly_fee   DECIMAL(12,2) NOT NULL,
    status        ENUM('active','under_review','ended','cancelled') NOT NULL DEFAULT 'active',
    created_at    DATETIME      NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_contracts_student FOREIGN KEY (student_id) REFERENCES students(id)
        ON DELETE RESTRICT ON UPDATE CASCADE,
    CONSTRAINT fk_contracts_bed FOREIGN KEY (bed_id) REFERENCES beds(bed_id)
        ON DELETE RESTRICT ON UPDATE CASCADE,
    CONSTRAINT chk_contract_dates CHECK (end_date > start_date),
    CONSTRAINT chk_contract_fee CHECK (monthly_fee > 0)
) ENGINE=InnoDB;

-- 15. check_records: check-in / check-out history (midterm related table of Việt)
CREATE TABLE check_records (
    id          INT AUTO_INCREMENT PRIMARY KEY,
    contract_id INT      NOT NULL,
    record_type ENUM('check_in','check_out') NOT NULL,
    record_date DATETIME NOT NULL,
    note        TEXT     NULL,
    created_at  DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_check_contract FOREIGN KEY (contract_id) REFERENCES contracts(id)
        ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB;

-- =====================================================================
-- MODULE 4 (My): billing, payments, violations - 5 tables
-- Unit prices for electricity and water live in config/config.php.
-- =====================================================================

-- 16. meter_readings: monthly electricity / water index per room
CREATE TABLE meter_readings (
    id               INT AUTO_INCREMENT PRIMARY KEY,
    room_id          INT           NOT NULL,
    meter_type       ENUM('electricity','water') NOT NULL,
    reading_month    DATE          NOT NULL,
    previous_reading DECIMAL(10,2) NOT NULL,
    current_reading  DECIMAL(10,2) NOT NULL,
    recorded_at      DATETIME      NOT NULL DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY uq_reading (room_id, meter_type, reading_month),
    CONSTRAINT fk_reading_room FOREIGN KEY (room_id) REFERENCES rooms(room_id)
        ON DELETE RESTRICT ON UPDATE CASCADE,
    CONSTRAINT chk_reading CHECK (current_reading >= previous_reading)
) ENGINE=InnoDB;

-- 17. invoices (midterm main table of My, now with a real FK to contracts)
CREATE TABLE invoices (
    id            INT AUTO_INCREMENT PRIMARY KEY,
    invoice_code  VARCHAR(20)   NOT NULL UNIQUE,
    contract_id   INT           NOT NULL,
    billing_month DATE          NOT NULL,
    total_amount  DECIMAL(12,2) NOT NULL,
    due_date      DATE          NOT NULL,
    status        ENUM('unpaid','paid','overdue') NOT NULL DEFAULT 'unpaid',
    created_at    DATETIME      NOT NULL DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY uq_invoice_month (contract_id, billing_month),
    CONSTRAINT fk_invoices_contract FOREIGN KEY (contract_id) REFERENCES contracts(id)
        ON DELETE RESTRICT ON UPDATE CASCADE,
    CONSTRAINT chk_invoice_total CHECK (total_amount > 0)
) ENGINE=InnoDB;

-- 18. payments (midterm related table of My)
CREATE TABLE payments (
    id         INT AUTO_INCREMENT PRIMARY KEY,
    invoice_id INT           NOT NULL,
    amount     DECIMAL(12,2) NOT NULL,
    paid_at    DATETIME      NOT NULL,
    method     ENUM('cash','transfer','e_wallet') NOT NULL,
    CONSTRAINT fk_payments_invoice FOREIGN KEY (invoice_id) REFERENCES invoices(id)
        ON DELETE RESTRICT ON UPDATE CASCADE,
    CONSTRAINT chk_payment_amount CHECK (amount > 0)
) ENGINE=InnoDB;

-- 19. violation_types: each rule break has a number of points
CREATE TABLE violation_types (
    id             INT AUTO_INCREMENT PRIMARY KEY,
    violation_code VARCHAR(20)  NOT NULL UNIQUE,
    violation_name VARCHAR(150) NOT NULL,
    points         INT          NOT NULL,
    description    TEXT         NULL,
    is_active      TINYINT(1)   NOT NULL DEFAULT 1,
    CONSTRAINT chk_violation_points CHECK (points > 0)
) ENGINE=InnoDB;

-- 20. violation_records: a student broke a rule (points come from violation_types)
CREATE TABLE violation_records (
    id                INT AUTO_INCREMENT PRIMARY KEY,
    student_id        INT      NOT NULL,
    violation_type_id INT      NOT NULL,
    recorded_by       INT      NOT NULL,
    violation_date    DATETIME NOT NULL,
    description       TEXT     NULL,
    status            ENUM('recorded','appealed','cancelled') NOT NULL DEFAULT 'recorded',
    created_at        DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_vr_student FOREIGN KEY (student_id) REFERENCES students(id)
        ON DELETE RESTRICT ON UPDATE CASCADE,
    CONSTRAINT fk_vr_type FOREIGN KEY (violation_type_id) REFERENCES violation_types(id)
        ON DELETE RESTRICT ON UPDATE CASCADE,
    CONSTRAINT fk_vr_user FOREIGN KEY (recorded_by) REFERENCES users(id)
        ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB;

-- =====================================================================
-- SAMPLE DATA
-- Login accounts: admin / admin123, 23070601 / student123, 23070602 / student123
-- =====================================================================

INSERT INTO roles (role_name, description) VALUES
    ('admin',   'Dormitory staff, manages all data'),
    ('student', 'Student, uses self-service functions');

INSERT INTO users (role_id, username, password_hash) VALUES
    (1, 'admin',    '$2y$10$INc/.ZbCiocz7HMl8K1nselEqZo7WFW.cEmsKo3NsbCeOSccBUnCC'),
    (2, '23070601', '$2y$10$K8vmhCzhzsJqeRDc7ONUSeyCAxiOM2wEyxSfJlPQll4urINVluRHC'),
    (2, '23070602', '$2y$10$K8vmhCzhzsJqeRDc7ONUSeyCAxiOM2wEyxSfJlPQll4urINVluRHC');

INSERT INTO faculties (faculty_code, faculty_name) VALUES
    ('MIS', 'Management Information Systems'),
    ('BA',  'Business Administration'),
    ('ACF', 'Accounting and Finance');

INSERT INTO students
    (user_id, student_code, full_name, gender, date_of_birth, email, phone, faculty_id, intake_year, status)
VALUES
    (2,    '23070601', 'Nguyễn Văn An',  'male',   '2005-03-12', 'an.nv@vnu.edu.vn',    '0912345601', 1, 2023, 'active'),
    (3,    '23070602', 'Trần Thị Bình',  'female', '2005-07-21', 'binh.tt@vnu.edu.vn',  '0912345602', 1, 2023, 'active'),
    (NULL, '23070603', 'Lê Hoàng Cường', 'male',   '2004-11-02', 'cuong.lh@vnu.edu.vn', '0912345603', 2, 2022, 'active'),
    (NULL, '23070604', 'Phạm Thu Dung',  'female', '2005-01-15', 'dung.pt@vnu.edu.vn',  '0912345604', 2, 2023, 'suspended'),
    (NULL, '23070605', 'Hoàng Minh Đức', 'male',   '2006-05-30', 'duc.hm@vnu.edu.vn',   '0912345605', 3, 2024, 'active'),
    (NULL, '23070606', 'Vũ Thị Hà',      'female', '2006-09-09', 'ha.vt@vnu.edu.vn',    NULL,         3, 2024, 'active'),
    (NULL, '23070607', 'Đặng Quốc Huy',  'male',   '2003-12-25', 'huy.dq@vnu.edu.vn',   '0912345607', 1, 2021, 'graduated'),
    (NULL, '23070608', 'Bùi Ngọc Lan',   'female', '2005-04-18', 'lan.bn@vnu.edu.vn',   '0912345608', 2, 2023, 'active'),
    (NULL, '23070609', 'Ngô Thanh Mai',  'female', '2004-08-08', 'mai.nt@vnu.edu.vn',   '0912345609', 3, 2022, 'active'),
    (NULL, '23070610', 'Đỗ Tuấn Nam',    'male',   '2006-02-14', 'nam.dt@vnu.edu.vn',   '0912345610', 1, 2024, 'active');

INSERT INTO student_documents (student_id, document_type, file_name, submitted_date, status, note) VALUES
    (1, 'id_card',            'cccd_23070601.pdf',   '2026-08-01', 'approved', NULL),
    (1, 'photo',              'anh_23070601.jpg',    '2026-08-01', 'approved', NULL),
    (2, 'id_card',            'cccd_23070602.pdf',   '2026-08-03', 'pending',  NULL),
    (2, 'health_certificate', 'gksk_23070602.pdf',   '2026-08-03', 'pending',  NULL),
    (3, 'id_card',            'cccd_23070603.pdf',   '2026-08-05', 'pending',  NULL),
    (4, 'priority_proof',     'uutien_23070604.pdf', '2026-08-06', 'rejected', 'Blurry photo, please resubmit'),
    (5, 'id_card',            'cccd_23070605.pdf',   '2026-08-07', 'pending',  NULL),
    (6, 'photo',              'anh_23070606.jpg',    '2026-08-08', 'pending',  NULL),
    (8, 'health_certificate', 'gksk_23070608.pdf',   '2026-08-10', 'approved', NULL),
    (9, 'priority_proof',     'uutien_23070609.pdf', '2026-08-12', 'approved', 'Child of a war invalid');

INSERT INTO buildings (building_code, building_name, address) VALUES
    ('A', 'Building A', 'Main campus'),
    ('B', 'Building B', 'Main campus');

INSERT INTO room_types (type_name, capacity, monthly_fee) VALUES
    ('Standard 4 beds', 4, 800000.00),
    ('Premium 2 beds',  2, 1500000.00);

INSERT INTO rooms (building_id, room_type_id, floor_number, room_number, gender_type, area_m2) VALUES
    (1, 1, 1, 'A101', 'MALE',   24.00),
    (1, 2, 1, 'A102', 'MALE',   18.00),
    (1, 1, 2, 'A201', 'FEMALE', 24.00),
    (2, 2, 1, 'B101', 'FEMALE', 18.00);

INSERT INTO beds (room_id, bed_number, status) VALUES
    (1, 1, 'OCCUPIED'), (1, 2, 'AVAILABLE'), (1, 3, 'AVAILABLE'), (1, 4, 'AVAILABLE'),
    (2, 1, 'AVAILABLE'), (2, 2, 'AVAILABLE'),
    (3, 1, 'OCCUPIED'), (3, 2, 'AVAILABLE'), (3, 3, 'AVAILABLE'), (3, 4, 'AVAILABLE'),
    (4, 1, 'AVAILABLE'), (4, 2, 'AVAILABLE');

INSERT INTO maintenance_requests (room_id, reported_by_user_id, assigned_to_user_id, category, title, description, priority, status) VALUES
    (1, 2, 1,    'ELECTRICAL', 'Broken light', 'The ceiling light does not turn on.', 'HIGH',   'IN_PROGRESS'),
    (3, 3, NULL, 'WATER',      'Leaking tap',  'The bathroom tap is leaking.',        'MEDIUM', 'PENDING');

INSERT INTO registration_periods (period_code, period_name, academic_year, semester, open_at, close_at, status) VALUES
    ('2026-S1-R1', 'Round 1 - Semester 1', '2026-2027', '1', '2026-08-01 08:00:00', '2026-08-20 17:00:00', 'closed'),
    ('2026-S2-R1', 'Round 1 - Semester 2', '2026-2027', '2', '2026-12-01 08:00:00', '2027-01-25 17:00:00', 'open');

INSERT INTO priority_criteria (criteria_code, criteria_name, points) VALUES
    ('POLICY',  'Child of a war invalid or martyr', 30),
    ('POOR',    'Poor household certificate',       20),
    ('FAR',     'Home more than 100 km away',        10);

INSERT INTO room_applications (application_code, student_id, period_id, preferred_room_type_id, priority_criteria_id, proof_document_id, status) VALUES
    ('APP-0001', 1, 1, 1,    3,    NULL, 'approved'),
    ('APP-0002', 2, 1, 1,    NULL, NULL, 'approved'),
    ('APP-0003', 3, 1, NULL, NULL, NULL, 'pending'),
    ('APP-0004', 9, 1, 2,    1,    10,   'pending');

INSERT INTO contracts (contract_code, student_id, bed_id, start_date, end_date, monthly_fee, status) VALUES
    ('HD-2026-0001', 1, 1, '2026-09-01', '2027-01-31', 800000.00, 'active'),
    ('HD-2026-0002', 2, 7, '2026-09-01', '2027-01-31', 800000.00, 'active');

INSERT INTO check_records (contract_id, record_type, record_date, note) VALUES
    (1, 'check_in', '2026-09-01 09:30:00', NULL),
    (2, 'check_in', '2026-09-02 14:00:00', 'Late check-in');

-- Invoice = contract monthly_fee + ROUND((kWh used * ELECTRICITY_PRICE + m3 used * WATER_PRICE) / N)
--   N = number of active/under_review contracts in that room in that month (prices in config.php)
--   Room A101 (room 1), N = 1: 800000 + 120*3000 + 6*15000 = 1250000
--   Room A201 (room 3), N = 1: 800000 +  90*3000 + 4*15000 = 1130000
INSERT INTO meter_readings (room_id, meter_type, reading_month, previous_reading, current_reading) VALUES
    (1, 'electricity', '2026-09-01', 100.00, 220.00),
    (1, 'water',       '2026-09-01', 10.00,  16.00),
    (3, 'electricity', '2026-09-01', 50.00,  140.00),
    (3, 'water',       '2026-09-01', 5.00,   9.00);

INSERT INTO invoices (invoice_code, contract_id, billing_month, total_amount, due_date, status) VALUES
    ('INV-2609-0001', 1, '2026-09-01', 1250000.00, '2026-10-10', 'paid'),
    ('INV-2609-0002', 2, '2026-09-01', 1130000.00, '2026-10-10', 'unpaid');

INSERT INTO payments (invoice_id, amount, paid_at, method) VALUES
    (1, 1250000.00, '2026-10-05 10:15:00', 'transfer');

INSERT INTO violation_types (violation_code, violation_name, points) VALUES
    ('LATE',  'Coming back after curfew',      2),
    ('NOISE', 'Making noise after 23:00',      3),
    ('ALCO',  'Bringing alcohol into the dorm', 5);

INSERT INTO violation_records (student_id, violation_type_id, recorded_by, violation_date, description) VALUES
    (1, 1, 1, '2026-10-02 23:40:00', 'Came back at 23:40'),
    (1, 2, 1, '2026-10-15 23:30:00', NULL);
