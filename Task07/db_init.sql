PRAGMA foreign_keys = ON;

BEGIN TRANSACTION;

-- 1. Категории автомобилей (справочник)
CREATE TABLE car_categories (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    name TEXT NOT NULL UNIQUE
);

-- 2. Сотрудники (Мастера). 
-- Уволенные не удаляются, а получают дату в fire_date.
CREATE TABLE employees (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    last_name TEXT NOT NULL,
    first_name TEXT NOT NULL,
    phone TEXT,
    hire_date DATE NOT NULL DEFAULT (date('now')),
    fire_date DATE DEFAULT NULL, -- Если NULL, значит работает
    revenue_percentage REAL NOT NULL CHECK (revenue_percentage > 0 AND revenue_percentage <= 100)
);

-- 3. Услуги (работы)
CREATE TABLE services (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    category_id INTEGER NOT NULL,
    name TEXT NOT NULL,
    duration_minutes INTEGER NOT NULL CHECK (duration_minutes > 0),
    price REAL NOT NULL CHECK (price >= 0),
    FOREIGN KEY (category_id) REFERENCES car_categories(id) ON DELETE RESTRICT
);

-- 4. Специализация мастеров (многие-ко-многим)
CREATE TABLE employee_services (
    employee_id INTEGER NOT NULL,
    service_id INTEGER NOT NULL,
    PRIMARY KEY (employee_id, service_id),
    FOREIGN KEY (employee_id) REFERENCES employees(id) ON DELETE CASCADE,
    FOREIGN KEY (service_id) REFERENCES services(id) ON DELETE CASCADE
);

-- 5. График работы мастеров
CREATE TABLE schedules (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    employee_id INTEGER NOT NULL,
    work_date DATE NOT NULL,
    start_time TIME NOT NULL,
    end_time TIME NOT NULL,
    FOREIGN KEY (employee_id) REFERENCES employees(id) ON DELETE CASCADE,
    CHECK (start_time < end_time)
);

-- 6. Записи на обслуживание (и фактически выполненные работы)
CREATE TABLE appointments (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    employee_id INTEGER NOT NULL,
    service_id INTEGER NOT NULL,
    client_name TEXT NOT NULL,
    client_phone TEXT,
    appointment_datetime DATETIME NOT NULL,
    status TEXT NOT NULL DEFAULT 'Запланировано' CHECK (status IN ('Запланировано', 'Выполнено', 'Отменено')),
    final_price REAL CHECK (final_price >= 0),
    FOREIGN KEY (employee_id) REFERENCES employees(id) ON DELETE RESTRICT,
    FOREIGN KEY (service_id) REFERENCES services(id) ON DELETE RESTRICT
);

-- ---------- ЗАПОЛНЕНИЕ ТЕСТОВЫМИ ДАННЫМИ ----------

-- Категории авто
INSERT INTO car_categories(name) VALUES ('Легковая'), ('Внедорожник'), ('Грузовая');

-- Сотрудники (один уволен)
INSERT INTO employees(last_name, first_name, phone, hire_date, fire_date, revenue_percentage) VALUES 
('Иванов', 'Иван', '+79991112233', '2020-01-15', NULL, 30.0),
('Петров', 'Пётр', '+79994445566', '2021-05-20', NULL, 25.0),
('Сидоров', 'Сидор', '+79997778899', '2019-11-01', '2023-12-31', 20.0);

-- Услуги
INSERT INTO services(category_id, name, duration_minutes, price) VALUES 
(1, 'Замена масла', 30, 1500.0),
(1, 'Шиномонтаж', 45, 2500.0),
(2, 'Диагностика подвески', 60, 3000.0);

-- Специализация (Иванов делает масло и шины, Петров — диагностику, Сидоров делал всё)
INSERT INTO employee_services(employee_id, service_id) VALUES 
(1, 1), (1, 2), (2, 3), (3, 1), (3, 2), (3, 3);

-- График
INSERT INTO schedules(employee_id, work_date, start_time, end_time) VALUES 
(1, '2024-05-20', '09:00', '18:00'),
(2, '2024-05-20', '12:00', '21:00');

-- Записи
INSERT INTO appointments(employee_id, service_id, client_name, client_phone, appointment_datetime, status, final_price) VALUES 
(1, 1, 'Клиент А', '+79001112233', '2024-05-20 10:00:00', 'Выполнено', 1500.0),
(2, 3, 'Клиент Б', '+79004445566', '2024-05-20 13:00:00', 'Запланировано', NULL),
(3, 2, 'Клиент В', '+79007778899', '2023-10-15 15:00:00', 'Выполнено', 2500.0);

COMMIT;

