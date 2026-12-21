
PRAGMA foreign_keys = ON;

DROP TABLE IF EXISTS completed_procedures;
DROP TABLE IF EXISTS appointments;
DROP TABLE IF EXISTS specialization_services;
DROP TABLE IF EXISTS doctor_schedules;
DROP TABLE IF EXISTS services;
DROP TABLE IF EXISTS doctors;
DROP TABLE IF EXISTS patients;
DROP TABLE IF EXISTS service_categories;
DROP TABLE IF EXISTS specializations;

CREATE TABLE specializations (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    name TEXT NOT NULL UNIQUE
);

CREATE TABLE service_categories (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    name TEXT NOT NULL UNIQUE
);

CREATE TABLE doctors (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    specialization_id INTEGER NOT NULL,
    full_name TEXT NOT NULL,
    phone TEXT NOT NULL UNIQUE,
    salary_percent REAL NOT NULL
        CHECK (salary_percent > 0 AND salary_percent <= 100),
    hire_date TEXT NOT NULL,
    dismissal_date TEXT DEFAULT NULL,
    status TEXT NOT NULL DEFAULT 'active'
        CHECK (status IN ('active', 'dismissed')),
    CHECK (dismissal_date IS NULL OR dismissal_date >= hire_date),
    CHECK (
        (status = 'active' AND dismissal_date IS NULL) OR
        (status = 'dismissed' AND dismissal_date IS NOT NULL)
    ),
    FOREIGN KEY (specialization_id) REFERENCES specializations(id)
        ON DELETE RESTRICT ON UPDATE CASCADE
);

CREATE TABLE patients (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    full_name TEXT NOT NULL,
    phone TEXT NOT NULL UNIQUE,
    birth_date TEXT
);

CREATE TABLE services (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    category_id INTEGER NOT NULL,
    title TEXT NOT NULL UNIQUE,
    price REAL NOT NULL CHECK (price > 0),
    duration_minutes INTEGER NOT NULL
        CHECK (duration_minutes > 0),
    FOREIGN KEY (category_id) REFERENCES service_categories(id)
        ON DELETE RESTRICT ON UPDATE CASCADE
);

CREATE TABLE specialization_services (
    specialization_id INTEGER NOT NULL,
    service_id INTEGER NOT NULL,
    PRIMARY KEY (specialization_id, service_id),
    FOREIGN KEY (specialization_id) REFERENCES specializations(id)
        ON DELETE RESTRICT ON UPDATE CASCADE,
    FOREIGN KEY (service_id) REFERENCES services(id)
        ON DELETE RESTRICT ON UPDATE CASCADE
);

CREATE TABLE doctor_schedules (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    doctor_id INTEGER NOT NULL,
    weekday INTEGER NOT NULL CHECK (weekday BETWEEN 1 AND 7),
    start_time TEXT NOT NULL,
    end_time TEXT NOT NULL,
    CHECK (end_time > start_time),
    UNIQUE (doctor_id, weekday, start_time, end_time),
    FOREIGN KEY (doctor_id) REFERENCES doctors(id)
        ON DELETE CASCADE ON UPDATE CASCADE
);

CREATE TABLE appointments (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    doctor_id INTEGER NOT NULL,
    patient_id INTEGER NOT NULL,
    service_id INTEGER NOT NULL,
    start_time TEXT NOT NULL,
    end_time TEXT NOT NULL,
    status TEXT NOT NULL DEFAULT 'scheduled'
        CHECK (status IN ('scheduled', 'completed', 'cancelled', 'no_show')),
    CHECK (end_time > start_time),
    FOREIGN KEY (doctor_id) REFERENCES doctors(id)
        ON DELETE RESTRICT ON UPDATE CASCADE,
    FOREIGN KEY (patient_id) REFERENCES patients(id)
        ON DELETE RESTRICT ON UPDATE CASCADE,
    FOREIGN KEY (service_id) REFERENCES services(id)
        ON DELETE RESTRICT ON UPDATE CASCADE
);

CREATE TABLE completed_procedures (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    appointment_id INTEGER DEFAULT NULL,
    doctor_id INTEGER NOT NULL,
    patient_id INTEGER NOT NULL,
    service_id INTEGER NOT NULL,
    performed_at TEXT NOT NULL,
    actual_price REAL NOT NULL CHECK (actual_price > 0),
    doctor_percent REAL NOT NULL
        CHECK (doctor_percent > 0 AND doctor_percent <= 100),
    FOREIGN KEY (appointment_id) REFERENCES appointments(id)
        ON DELETE SET NULL ON UPDATE CASCADE,
    FOREIGN KEY (doctor_id) REFERENCES doctors(id)
        ON DELETE RESTRICT ON UPDATE CASCADE,
    FOREIGN KEY (patient_id) REFERENCES patients(id)
        ON DELETE RESTRICT ON UPDATE CASCADE,
    FOREIGN KEY (service_id) REFERENCES services(id)
        ON DELETE RESTRICT ON UPDATE CASCADE
);

BEGIN TRANSACTION;

INSERT INTO specializations (id, name) VALUES
    (1, 'Терапевт'),
    (2, 'Хирург'),
    (3, 'Ортодонт'),
    (4, 'Ортопед'),
    (5, 'Пародонтолог');

INSERT INTO service_categories (id, name) VALUES
    (1, 'Терапевтическая стоматология'),
    (2, 'Хирургическая стоматология'),
    (3, 'Ортодонтия'),
    (4, 'Ортопедическая стоматология'),
    (5, 'Профилактика и гигиена');

INSERT INTO doctors
(id, specialization_id, full_name, phone, salary_percent,
 hire_date, dismissal_date, status)
VALUES
    (1, 1, 'Иванов Алексей Сергеевич', '+79001112233', 35.0, '2022-03-01', NULL, 'active'),
    (2, 2, 'Петрова Мария Ивановна', '+79002223344', 40.0, '2023-01-15', NULL, 'active'),
    (3, 3, 'Сидоров Дмитрий Олегович', '+79003334455', 30.0, '2021-05-10', '2024-12-20', 'dismissed'),
    (4, 4, 'Белова Екатерина Андреевна', '+79004445566', 38.0, '2022-06-10', NULL, 'active'),
    (5, 1, 'Васильев Михаил Павлович', '+79005556677', 32.0, '2023-04-20', NULL, 'active'),
    (6, 5, 'Громов Андрей Николаевич', '+79006667788', 37.0, '2020-09-01', NULL, 'active'),
    (7, 2, 'Дмитриева Ольга Викторовна', '+79007778899', 42.0, '2021-02-15', '2025-03-01', 'dismissed'),
    (8, 3, 'Кузнецов Артем Игоревич', '+79008889900', 35.0, '2024-01-10', NULL, 'active'),
    (9, 4, 'Орлова Наталья Сергеевна', '+79009990011', 39.0, '2022-11-05', NULL, 'active'),
    (10, 1, 'Смирнов Павел Александрович', '+79001001122', 33.0, '2023-08-01', NULL, 'active');

INSERT INTO patients (id, full_name, phone, birth_date) VALUES
    (1, 'Смирнов Павел Андреевич', '+79111111111', '1990-07-14'),
    (2, 'Козлова Анна Викторовна', '+79112222222', '1985-11-03'),
    (3, 'Морозов Иван Дмитриевич', '+79113333333', '1998-02-21'),
    (4, 'Соколова Мария Петровна', '+79114444444', '1979-06-17'),
    (5, 'Новиков Дмитрий Сергеевич', '+79115555555', '2001-09-12'),
    (6, 'Федорова Елена Алексеевна', '+79116666666', '1993-04-08'),
    (7, 'Волков Артем Максимович', '+79117777777', '1988-12-30'),
    (8, 'Попова Ольга Николаевна', '+79118888888', '1975-03-25');

INSERT INTO services (id, category_id, title, price, duration_minutes) VALUES
    (1, 1, 'Лечение кариеса', 4500.0, 60),
    (2, 2, 'Удаление зуба', 3500.0, 30),
    (3, 2, 'Удаление зуба мудрости', 7000.0, 60),
    (4, 3, 'Установка брекетов', 45000.0, 120),
    (5, 3, 'Коррекция брекет-системы', 5000.0, 40),
    (6, 4, 'Установка коронки', 18000.0, 90),
    (7, 4, 'Установка виниров', 25000.0, 90),
    (8, 5, 'Профессиональная чистка', 5000.0, 60),
    (9, 5, 'Отбеливание зубов', 12000.0, 90),
    (10, 1, 'Лечение пульпита', 8500.0, 90),
    (11, 1, 'Пломбирование канала', 6000.0, 60),
    (12, 2, 'Имплантация зуба', 35000.0, 120),
    (13, 4, 'Снятие слепков', 2500.0, 30),
    (14, 5, 'Лечение десен', 6500.0, 60),
    (15, 1, 'Реставрация зуба', 7500.0, 60);

INSERT INTO specialization_services (specialization_id, service_id) VALUES
    (1, 1),
    (1, 10),
    (1, 11),
    (1, 15),

    (2, 2),
    (2, 3),
    (2, 12),

    (3, 4),
    (3, 5),

    (4, 6),
    (4, 7),
    (4, 13),

    (5, 8),
    (5, 9),
    (5, 14);

INSERT INTO doctor_schedules
(doctor_id, weekday, start_time, end_time)
VALUES
    (1, 1, '09:00', '18:00'),
    (1, 2, '09:00', '18:00'),
    (1, 3, '09:00', '18:00'),
    (1, 4, '09:00', '18:00'),
    (1, 5, '09:00', '18:00'),

    (2, 1, '09:00', '18:00'),
    (2, 2, '09:00', '18:00'),
    (2, 3, '09:00', '18:00'),
    (2, 4, '09:00', '18:00'),
    (2, 5, '09:00', '18:00'),

    (4, 1, '10:00', '19:00'),
    (4, 2, '10:00', '19:00'),
    (4, 3, '10:00', '19:00'),
    (4, 4, '10:00', '19:00'),
    (4, 5, '10:00', '19:00'),

    (5, 1, '09:00', '17:00'),
    (5, 2, '09:00', '17:00'),
    (5, 3, '09:00', '17:00'),
    (5, 4, '09:00', '17:00'),
    (5, 5, '09:00', '17:00'),

    (6, 1, '09:00', '18:00'),
    (6, 2, '09:00', '18:00'),
    (6, 3, '09:00', '18:00'),
    (6, 4, '09:00', '18:00'),
    (6, 5, '09:00', '18:00'),

    (8, 1, '10:00', '19:00'),
    (8, 2, '10:00', '19:00'),
    (8, 3, '10:00', '19:00'),
    (8, 4, '10:00', '19:00'),
    (8, 5, '10:00', '19:00'),

    (9, 1, '09:00', '18:00'),
    (9, 2, '09:00', '18:00'),
    (9, 3, '09:00', '18:00'),
    (9, 4, '09:00', '18:00'),
    (9, 5, '09:00', '18:00'),

    (10, 1, '09:00', '18:00'),
    (10, 2, '09:00', '18:00'),
    (10, 3, '09:00', '18:00'),
    (10, 4, '09:00', '18:00'),
    (10, 5, '09:00', '18:00');

INSERT INTO appointments
(id, doctor_id, patient_id, service_id, start_time, end_time, status)
VALUES
    (1, 1, 1, 1, '2025-02-10 10:00', '2025-02-10 11:00', 'completed'),
    (2, 2, 2, 2, '2025-02-11 12:00', '2025-02-11 12:30', 'completed'),
    (3, 4, 3, 6, '2025-02-12 09:00', '2025-02-12 10:30', 'completed'),
    (4, 5, 4, 10, '2025-02-13 11:00', '2025-02-13 12:30', 'completed'),
    (5, 6, 5, 14, '2025-02-14 14:00', '2025-02-14 15:00', 'completed');

INSERT INTO completed_procedures
(appointment_id, doctor_id, patient_id, service_id,
 performed_at, actual_price, doctor_percent)
VALUES
    (NULL, 1, 2, 10, '2025-02-15 12:00', 8500.0, 35.0),
    (1, 1, 1, 1, '2025-02-10 10:55', 4500.0, 35.0),
    (NULL, 1, 3, 15, '2025-01-20 09:30', 7500.0, 35.0),
    (NULL, 1, 4, 8, '2025-03-05 14:00', 5000.0, 35.0),

    (2, 2, 2, 2, '2025-02-11 12:25', 3500.0, 40.0),
    (NULL, 2, 5, 3, '2025-01-18 10:00', 7000.0, 40.0),
    (NULL, 2, 6, 12, '2025-03-10 11:30', 35000.0, 40.0),

    (NULL, 3, 2, 1, '2024-11-15 11:00', 4000.0, 30.0),
    (NULL, 3, 7, 5, '2024-12-05 13:00', 5000.0, 30.0),

    (3, 4, 3, 6, '2025-02-12 10:20', 18000.0, 38.0),
    (NULL, 4, 8, 7, '2025-01-12 09:00', 25000.0, 38.0),
    (NULL, 4, 1, 13, '2025-03-15 15:00', 2500.0, 38.0),

    (4, 5, 4, 10, '2025-02-13 12:15', 8500.0, 32.0),
    (NULL, 5, 5, 1, '2025-01-08 10:30', 4500.0, 32.0),
    (NULL, 5, 6, 11, '2025-03-20 14:30', 6000.0, 32.0),

    (5, 6, 5, 14, '2025-02-14 14:50', 6500.0, 37.0),
    (NULL, 6, 7, 8, '2025-01-17 11:00', 5000.0, 37.0),
    (NULL, 6, 8, 9, '2025-03-18 12:00', 12000.0, 37.0),

    (NULL, 7, 1, 2, '2024-10-10 09:00', 3500.0, 42.0),
    (NULL, 7, 2, 3, '2025-01-15 10:00', 7000.0, 42.0),

    (NULL, 8, 3, 4, '2025-02-20 10:00', 45000.0, 35.0),
    (NULL, 8, 4, 5, '2025-01-22 13:30', 5000.0, 35.0),
    (NULL, 8, 5, 4, '2025-03-25 09:30', 45000.0, 35.0),

    (NULL, 9, 6, 6, '2025-02-08 11:00', 18000.0, 39.0),
    (NULL, 9, 7, 7, '2025-01-09 12:00', 25000.0, 39.0),
    (NULL, 9, 8, 13, '2025-03-12 15:30', 2500.0, 39.0),

    (NULL, 10, 1, 1, '2025-02-18 09:00', 4500.0, 33.0),
    (NULL, 10, 2, 10, '2025-01-11 10:00', 8500.0, 33.0),
    (NULL, 10, 3, 15, '2025-03-22 14:00', 7500.0, 33.0);

COMMIT;
