-- ============================================================
-- EduCore SMS — School Management System
-- Database schema + seed data
-- Charset: utf8mb4 | Engine: InnoDB
-- ============================================================

CREATE DATABASE IF NOT EXISTS educore_sms CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE educore_sms;

SET FOREIGN_KEY_CHECKS = 0;

-- ------------------------------------------------------------
-- 1. departments (created before teachers; HOD link added after)
-- ------------------------------------------------------------
DROP TABLE IF EXISTS departments;
CREATE TABLE departments (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    code VARCHAR(20) NOT NULL UNIQUE,
    hod_teacher_id INT NULL,
    description VARCHAR(255),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- ------------------------------------------------------------
-- 2. teachers
-- ------------------------------------------------------------
DROP TABLE IF EXISTS teachers;
CREATE TABLE teachers (
    id INT AUTO_INCREMENT PRIMARY KEY,
    teacher_code VARCHAR(20) NOT NULL UNIQUE,
    full_name VARCHAR(100) NOT NULL,
    gender ENUM('Male','Female','Other') NOT NULL DEFAULT 'Other',
    dob DATE NULL,
    department_id INT NULL,
    specialization VARCHAR(100),
    phone VARCHAR(20),
    email VARCHAR(100),
    address VARCHAR(255),
    hire_date DATE NOT NULL,
    status ENUM('active','inactive') NOT NULL DEFAULT 'active',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_teacher_department FOREIGN KEY (department_id) REFERENCES departments(id) ON DELETE SET NULL
) ENGINE=InnoDB;

ALTER TABLE departments
    ADD CONSTRAINT fk_department_hod FOREIGN KEY (hod_teacher_id) REFERENCES teachers(id) ON DELETE SET NULL;

-- ------------------------------------------------------------
-- 3. classes (grade + section; analogous to wards)
-- ------------------------------------------------------------
DROP TABLE IF EXISTS classes;
CREATE TABLE classes (
    id INT AUTO_INCREMENT PRIMARY KEY,
    class_name VARCHAR(50) NOT NULL,
    section VARCHAR(10) NOT NULL,
    academic_year VARCHAR(20) NOT NULL,
    class_teacher_id INT NULL,
    room_number VARCHAR(20),
    capacity INT NOT NULL DEFAULT 40,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_class_teacher FOREIGN KEY (class_teacher_id) REFERENCES teachers(id) ON DELETE SET NULL,
    UNIQUE KEY uniq_class (class_name, section, academic_year)
) ENGINE=InnoDB;

-- ------------------------------------------------------------
-- 4. students
-- ------------------------------------------------------------
DROP TABLE IF EXISTS students;
CREATE TABLE students (
    id INT AUTO_INCREMENT PRIMARY KEY,
    student_code VARCHAR(20) NOT NULL UNIQUE,
    full_name VARCHAR(100) NOT NULL,
    gender ENUM('Male','Female','Other') NOT NULL DEFAULT 'Other',
    dob DATE NULL,
    guardian_name VARCHAR(100),
    guardian_phone VARCHAR(20),
    address VARCHAR(255),
    class_id INT NULL,
    admission_date DATE NOT NULL,
    status ENUM('active','withdrawn','graduated') NOT NULL DEFAULT 'active',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_student_class FOREIGN KEY (class_id) REFERENCES classes(id) ON DELETE SET NULL
) ENGINE=InnoDB;

-- ------------------------------------------------------------
-- 5. users (authentication; optionally linked to a teacher profile)
-- ------------------------------------------------------------
DROP TABLE IF EXISTS users;
CREATE TABLE users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    username VARCHAR(50) NOT NULL UNIQUE,
    password VARCHAR(255) NOT NULL,
    full_name VARCHAR(100) NOT NULL,
    role ENUM('admin','teacher','registrar') NOT NULL DEFAULT 'registrar',
    email VARCHAR(100),
    teacher_id INT NULL,
    status ENUM('active','inactive') NOT NULL DEFAULT 'active',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_user_teacher FOREIGN KEY (teacher_id) REFERENCES teachers(id) ON DELETE SET NULL
) ENGINE=InnoDB;

-- ------------------------------------------------------------
-- 6. timetable (analogous to appointments: scheduled slots)
-- ------------------------------------------------------------
DROP TABLE IF EXISTS timetable;
CREATE TABLE timetable (
    id INT AUTO_INCREMENT PRIMARY KEY,
    class_id INT NOT NULL,
    teacher_id INT NOT NULL,
    subject VARCHAR(100) NOT NULL,
    day_of_week ENUM('Sunday','Monday','Tuesday','Wednesday','Thursday','Friday','Saturday') NOT NULL,
    start_time TIME NOT NULL,
    end_time TIME NOT NULL,
    room_number VARCHAR(20),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_timetable_class FOREIGN KEY (class_id) REFERENCES classes(id) ON DELETE CASCADE,
    CONSTRAINT fk_timetable_teacher FOREIGN KEY (teacher_id) REFERENCES teachers(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- ------------------------------------------------------------
-- 7. enrollments (analogous to admissions/IPD)
-- ------------------------------------------------------------
DROP TABLE IF EXISTS enrollments;
CREATE TABLE enrollments (
    id INT AUTO_INCREMENT PRIMARY KEY,
    student_id INT NOT NULL,
    class_id INT NOT NULL,
    enrollment_date DATE NOT NULL,
    status ENUM('active','withdrawn','completed') NOT NULL DEFAULT 'active',
    withdrawal_date DATE NULL,
    remarks VARCHAR(255),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_enrollment_student FOREIGN KEY (student_id) REFERENCES students(id) ON DELETE CASCADE,
    CONSTRAINT fk_enrollment_class FOREIGN KEY (class_id) REFERENCES classes(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- ------------------------------------------------------------
-- 8. fees (analogous to billing)
-- ------------------------------------------------------------
DROP TABLE IF EXISTS fees;
CREATE TABLE fees (
    id INT AUTO_INCREMENT PRIMARY KEY,
    invoice_number VARCHAR(30) NOT NULL UNIQUE,
    student_id INT NOT NULL,
    term VARCHAR(50) NOT NULL,
    fee_type VARCHAR(50) NOT NULL DEFAULT 'Tuition',
    amount_due DECIMAL(10,2) NOT NULL,
    amount_paid DECIMAL(10,2) NOT NULL DEFAULT 0,
    due_date DATE NOT NULL,
    status ENUM('pending','partial','paid') NOT NULL DEFAULT 'pending',
    payment_date DATE NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_fee_student FOREIGN KEY (student_id) REFERENCES students(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- ------------------------------------------------------------
-- 9. library_books (analogous to pharmacy inventory)
-- ------------------------------------------------------------
DROP TABLE IF EXISTS library_books;
CREATE TABLE library_books (
    id INT AUTO_INCREMENT PRIMARY KEY,
    book_code VARCHAR(20) NOT NULL UNIQUE,
    title VARCHAR(200) NOT NULL,
    author VARCHAR(150),
    isbn VARCHAR(30),
    category VARCHAR(50),
    total_copies INT NOT NULL DEFAULT 1,
    available_copies INT NOT NULL DEFAULT 1,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- ------------------------------------------------------------
-- 10. book_issues (issue / return workflow)
-- ------------------------------------------------------------
DROP TABLE IF EXISTS book_issues;
CREATE TABLE book_issues (
    id INT AUTO_INCREMENT PRIMARY KEY,
    book_id INT NOT NULL,
    student_id INT NOT NULL,
    issue_date DATE NOT NULL,
    due_date DATE NOT NULL,
    return_date DATE NULL,
    status ENUM('issued','returned','overdue') NOT NULL DEFAULT 'issued',
    fine_amount DECIMAL(8,2) NOT NULL DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_issue_book FOREIGN KEY (book_id) REFERENCES library_books(id) ON DELETE CASCADE,
    CONSTRAINT fk_issue_student FOREIGN KEY (student_id) REFERENCES students(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- ------------------------------------------------------------
-- 11. exam_results (analogous to medical records)
-- ------------------------------------------------------------
DROP TABLE IF EXISTS exam_results;
CREATE TABLE exam_results (
    id INT AUTO_INCREMENT PRIMARY KEY,
    student_id INT NOT NULL,
    class_id INT NOT NULL,
    subject VARCHAR(100) NOT NULL,
    exam_type VARCHAR(50) NOT NULL DEFAULT 'Midterm',
    marks_obtained DECIMAL(5,2) NOT NULL,
    max_marks DECIMAL(5,2) NOT NULL DEFAULT 100,
    grade VARCHAR(5),
    exam_date DATE NOT NULL,
    remarks VARCHAR(255),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_result_student FOREIGN KEY (student_id) REFERENCES students(id) ON DELETE CASCADE,
    CONSTRAINT fk_result_class FOREIGN KEY (class_id) REFERENCES classes(id) ON DELETE CASCADE
) ENGINE=InnoDB;

SET FOREIGN_KEY_CHECKS = 1;

-- ============================================================
-- SEED DATA
-- ============================================================

-- Departments
INSERT INTO departments (name, code, description) VALUES
('Science', 'SCI', 'Physics, Chemistry, Biology and general science studies'),
('Commerce', 'COM', 'Accounting, business studies and economics'),
('Humanities', 'HUM', 'English, Bangla, history and social sciences'),
('Computer Studies', 'CS', 'ICT and computer science');

-- Teachers
INSERT INTO teachers (teacher_code, full_name, gender, dob, department_id, specialization, phone, email, address, hire_date, status) VALUES
('TCH-0001', 'Karim Uddin', 'Male', '1985-03-12', 1, 'Mathematics & Physics', '01711-000111', 'karim.uddin@educore.edu.bd', 'Mirpur, Dhaka', '2016-01-10', 'active'),
('TCH-0002', 'Nadia Islam', 'Female', '1988-07-22', 3, 'English Literature', '01711-000222', 'nadia.islam@educore.edu.bd', 'Dhanmondi, Dhaka', '2017-06-01', 'active'),
('TCH-0003', 'Farhan Ahmed', 'Male', '1990-11-05', 4, 'Programming & ICT', '01711-000333', 'farhan.ahmed@educore.edu.bd', 'Uttara, Dhaka', '2019-02-15', 'active'),
('TCH-0004', 'Sultana Begum', 'Female', '1983-01-30', 2, 'Accounting & Finance', '01711-000444', 'sultana.begum@educore.edu.bd', 'Banani, Dhaka', '2015-08-20', 'active');

-- Assign heads of department
UPDATE departments SET hod_teacher_id = 1 WHERE code = 'SCI';
UPDATE departments SET hod_teacher_id = 4 WHERE code = 'COM';
UPDATE departments SET hod_teacher_id = 2 WHERE code = 'HUM';
UPDATE departments SET hod_teacher_id = 3 WHERE code = 'CS';

-- Classes (2025-2026 academic year)
INSERT INTO classes (class_name, section, academic_year, class_teacher_id, room_number, capacity) VALUES
('Grade 9', 'A', '2025-2026', 1, 'Room 101', 40),
('Grade 9', 'B', '2025-2026', 2, 'Room 102', 40),
('Grade 10', 'A', '2025-2026', 3, 'Room 201', 35),
('Grade 11', 'Science', '2025-2026', 1, 'Room 301', 35),
('Grade 11', 'Commerce', '2025-2026', 4, 'Room 302', 35),
('Grade 12', 'Science', '2025-2026', 3, 'Room 401', 30);

-- Students
INSERT INTO students (student_code, full_name, gender, dob, guardian_name, guardian_phone, address, class_id, admission_date, status) VALUES
('STU-00001', 'Tanvir Rahman', 'Male', '2011-02-14', 'Mizanur Rahman', '01811-100001', 'Mohammadpur, Dhaka', 1, '2025-01-05', 'active'),
('STU-00002', 'Fatima Khan', 'Female', '2011-05-19', 'Aminul Khan', '01811-100002', 'Mirpur, Dhaka', 1, '2025-01-05', 'active'),
('STU-00003', 'Ariful Islam', 'Male', '2011-09-02', 'Habibur Islam', '01811-100003', 'Badda, Dhaka', 2, '2025-01-06', 'active'),
('STU-00004', 'Nusrat Jahan', 'Female', '2011-12-11', 'Kamal Hossain', '01811-100004', 'Gulshan, Dhaka', 2, '2025-01-06', 'active'),
('STU-00005', 'Rakib Hasan', 'Male', '2010-04-23', 'Selim Hasan', '01811-100005', 'Wari, Dhaka', 3, '2025-01-07', 'active'),
('STU-00006', 'Shirin Akter', 'Female', '2010-08-17', 'Jalal Akter', '01811-100006', 'Tejgaon, Dhaka', 3, '2025-01-07', 'active'),
('STU-00007', 'Imran Kabir', 'Male', '2009-06-30', 'Nurul Kabir', '01811-100007', 'Lalbagh, Dhaka', 4, '2025-01-08', 'active'),
('STU-00008', 'Taslima Begum', 'Female', '2009-10-08', 'Abdur Rahim', '01811-100008', 'Khilgaon, Dhaka', 5, '2025-01-08', 'active'),
('STU-00009', 'Shahriar Kabir', 'Male', '2008-03-25', 'Mostafa Kabir', '01811-100009', 'Bashundhara, Dhaka', 6, '2025-01-09', 'active'),
('STU-00010', 'Mim Akhter', 'Female', '2008-07-14', 'Rafiqul Akhter', '01811-100010', 'Rampura, Dhaka', 6, '2025-01-09', 'active'),
('STU-00011', 'Sabbir Ahmed', 'Male', '2011-01-20', 'Nasir Ahmed', '01811-100011', 'Mohakhali, Dhaka', 1, '2025-01-10', 'active'),
('STU-00012', 'Rima Sultana', 'Female', '2010-11-03', 'Alamgir Sultan', '01811-100012', 'Farmgate, Dhaka', 4, '2025-01-10', 'active');

-- Enrollments (one active enrollment per student)
INSERT INTO enrollments (student_id, class_id, enrollment_date, status, remarks)
SELECT id, class_id, admission_date, 'active', 'Initial enrollment for 2025-2026 academic year' FROM students;

-- Users (admin / teacher / registrar). All demo passwords hashed with password_hash() bcrypt.
-- admin123 / teacher123 / teacher123 / registrar123
INSERT INTO users (username, password, full_name, role, email, teacher_id, status) VALUES
('admin', '$2y$10$3woDx29P3HKwOsdHUUAbpOy9ruSYE3WE7NwruHk2hwsFpSI6agP0m', 'System Administrator', 'admin', 'admin@educore.edu.bd', NULL, 'active'),
('mr.karim', '$2y$10$yHqDixfzL7NTSUQUNfM4pOTITpWyxL1mMmI5watsvuYSvOvxdhV.W', 'Karim Uddin', 'teacher', 'karim.uddin@educore.edu.bd', 1, 'active'),
('ms.nadia', '$2y$10$yHqDixfzL7NTSUQUNfM4pOTITpWyxL1mMmI5watsvuYSvOvxdhV.W', 'Nadia Islam', 'teacher', 'nadia.islam@educore.edu.bd', 2, 'active'),
('registrar', '$2y$10$oB2iKBtCskBmHWyBKvYBQuh4EnplZ.bi14Z8Ma/HF0AW.FO.eXCDu', 'Front Office Registrar', 'registrar', 'registrar@educore.edu.bd', NULL, 'active');

-- Timetable (Bangladesh school week: Sunday - Thursday)
INSERT INTO timetable (class_id, teacher_id, subject, day_of_week, start_time, end_time, room_number) VALUES
(1, 1, 'Mathematics', 'Sunday', '09:00:00', '09:45:00', 'Room 101'),
(1, 2, 'English', 'Sunday', '09:45:00', '10:30:00', 'Room 101'),
(1, 1, 'Physics', 'Monday', '09:00:00', '09:45:00', 'Room 101'),
(1, 3, 'ICT', 'Monday', '10:30:00', '11:15:00', 'Computer Lab'),
(1, 2, 'English', 'Tuesday', '09:00:00', '09:45:00', 'Room 101'),
(1, 1, 'Mathematics', 'Wednesday', '09:00:00', '09:45:00', 'Room 101'),
(1, 3, 'ICT', 'Thursday', '10:30:00', '11:15:00', 'Computer Lab'),
(3, 3, 'Programming', 'Sunday', '11:15:00', '12:00:00', 'Computer Lab'),
(3, 4, 'Accounting', 'Monday', '09:00:00', '09:45:00', 'Room 201'),
(3, 2, 'English', 'Tuesday', '10:30:00', '11:15:00', 'Room 201'),
(4, 1, 'Physics', 'Sunday', '09:00:00', '09:45:00', 'Room 301'),
(5, 4, 'Accounting', 'Sunday', '09:45:00', '10:30:00', 'Room 302'),
(6, 1, 'Physics', 'Monday', '11:15:00', '12:00:00', 'Room 401');

-- Fees (mixed statuses for demo)
INSERT INTO fees (invoice_number, student_id, term, fee_type, amount_due, amount_paid, due_date, status, payment_date) VALUES
('INV-2026-00001', 1, 'Term 1 - 2026', 'Tuition', 5000.00, 5000.00, '2026-01-15', 'paid', '2026-01-10'),
('INV-2026-00002', 2, 'Term 1 - 2026', 'Tuition', 5000.00, 5000.00, '2026-01-15', 'paid', '2026-01-12'),
('INV-2026-00003', 3, 'Term 1 - 2026', 'Tuition', 5000.00, 2000.00, '2026-01-15', 'partial', '2026-01-14'),
('INV-2026-00004', 4, 'Term 1 - 2026', 'Tuition', 5000.00, 0.00, '2026-02-15', 'pending', NULL),
('INV-2026-00005', 5, 'Term 1 - 2026', 'Tuition', 5500.00, 5500.00, '2026-01-15', 'paid', '2026-01-09'),
('INV-2026-00006', 7, 'Term 1 - 2026', 'Tuition', 6000.00, 3000.00, '2026-01-20', 'partial', '2026-01-18'),
('INV-2026-00007', 9, 'Term 1 - 2026', 'Tuition', 6500.00, 6500.00, '2026-01-20', 'paid', '2026-01-15'),
('INV-2026-00008', 1, 'Term 1 - 2026', 'Transport', 1200.00, 1200.00, '2026-01-15', 'paid', '2026-01-10'),
('INV-2026-00009', 6, 'Term 1 - 2026', 'Tuition', 5500.00, 0.00, '2026-07-25', 'pending', NULL),
('INV-2026-00010', 10, 'Term 1 - 2026', 'Exam Fee', 800.00, 0.00, '2026-07-30', 'pending', NULL);

-- Library books
INSERT INTO library_books (book_code, title, author, isbn, category, total_copies, available_copies) VALUES
('BK-0001', 'A Brief History of Bangladesh', 'Willem van Schendel', '978-0521861748', 'History', 4, 3),
('BK-0002', 'Higher Secondary Physics', 'Dr. Gias Uddin Ahmed', '978-9845061234', 'Science', 6, 5),
('BK-0003', 'English Grammar in Use', 'Raymond Murphy', '978-1108457651', 'Language', 5, 5),
('BK-0004', 'Introduction to Algorithms', 'Cormen, Leiserson, Rivest', '978-0262033848', 'Computer Science', 3, 2),
('BK-0005', 'Principles of Accounting', 'Belverd Needles', '978-1133626985', 'Commerce', 4, 4),
('BK-0006', 'Bangla Sahitya Parichay', 'Humayun Ahmed', '978-9840494321', 'Literature', 5, 5),
('BK-0007', 'General Science for Grade 9-10', 'NCTB', '978-9843301122', 'Science', 8, 7),
('BK-0008', 'World Atlas & Geography', 'National Geographic', '978-1426217888', 'Geography', 3, 3);

-- Book issues
INSERT INTO book_issues (book_id, student_id, issue_date, due_date, return_date, status, fine_amount) VALUES
(1, 1, '2026-06-20', '2026-07-04', '2026-07-02', 'returned', 0.00),
(2, 5, '2026-06-25', '2026-07-09', NULL, 'issued', 0.00),
(4, 3, '2026-06-15', '2026-06-29', NULL, 'overdue', 0.00),
(7, 9, '2026-07-01', '2026-07-15', NULL, 'issued', 0.00);

-- Exam results (Midterm 2026)
INSERT INTO exam_results (student_id, class_id, subject, exam_type, marks_obtained, max_marks, grade, exam_date, remarks) VALUES
(1, 1, 'Mathematics', 'Midterm', 88.00, 100, 'A+', '2026-04-10', 'Excellent performance'),
(1, 1, 'English', 'Midterm', 74.00, 100, 'A', '2026-04-11', NULL),
(2, 1, 'Mathematics', 'Midterm', 65.00, 100, 'A-', '2026-04-10', NULL),
(2, 1, 'English', 'Midterm', 82.00, 100, 'A+', '2026-04-11', 'Strong writing skills'),
(5, 3, 'Programming', 'Midterm', 91.00, 100, 'A+', '2026-04-12', 'Top of class'),
(6, 3, 'Programming', 'Midterm', 58.00, 100, 'B', '2026-04-12', 'Needs more practice'),
(7, 4, 'Physics', 'Midterm', 70.00, 100, 'A', '2026-04-13', NULL),
(9, 6, 'Physics', 'Midterm', 95.00, 100, 'A+', '2026-04-13', 'Outstanding');
