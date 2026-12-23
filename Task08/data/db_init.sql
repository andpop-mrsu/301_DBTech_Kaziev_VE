PRAGMA foreign_keys = ON;
BEGIN TRANSACTION;

DROP TABLE IF EXISTS performed_works;
DROP TABLE IF EXISTS master_schedule;
DROP TABLE IF EXISTS masters;
DROP TABLE IF EXISTS specializations;

CREATE TABLE specializations (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    name TEXT NOT NULL UNIQUE
);

CREATE TABLE masters (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    surname TEXT NOT NULL,
    first_name TEXT NOT NULL,
    patronymic TEXT,
    phone TEXT NOT NULL UNIQUE,
    specialization_id INTEGER NOT NULL,
    FOREIGN KEY (specialization_id) REFERENCES specializations(id) ON DELETE RESTRICT
);

CREATE TABLE master_schedule (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    master_id INTEGER NOT NULL,
    day_of_week INTEGER NOT NULL CHECK (day_of_week BETWEEN 1 AND 7),
    start_time TEXT NOT NULL,
    end_time TEXT NOT NULL,
    CHECK (start_time < end_time),
    FOREIGN KEY (master_id) REFERENCES masters(id) ON DELETE CASCADE
);

CREATE TABLE performed_works (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    master_id INTEGER NOT NULL,
    work_name TEXT NOT NULL,
    work_date TEXT NOT NULL,
    cost REAL NOT NULL CHECK (cost >= 0),
    notes TEXT,
    FOREIGN KEY (master_id) REFERENCES masters(id) ON DELETE CASCADE
);

CREATE INDEX idx_masters_surname ON masters(surname);
CREATE INDEX idx_schedule_master ON master_schedule(master_id, day_of_week);
CREATE INDEX idx_works_master ON performed_works(master_id, work_date);

INSERT INTO specializations (name) VALUES
('Автомеханик'),
('Автоэлектрик'),
('Кузовщик'),
('Диагност'),
('Шиномонтажник');

INSERT INTO masters (surname, first_name, patronymic, phone, specialization_id) VALUES
('Иванов', 'Петр', 'Сергеевич', '+79001112233', 1),
('Сидоров', 'Алексей', 'Викторович', '+79002223344', 2),
('Кузнецов', 'Дмитрий', 'Андреевич', '+79003334455', 3),
('Смирнов', 'Иван', 'Олегович', '+79004445566', 4);

INSERT INTO master_schedule (master_id, day_of_week, start_time, end_time) VALUES
(1, 1, '09:00', '18:00'),
(1, 2, '09:00', '18:00'),
(2, 1, '10:00', '19:00'),
(3, 3, '09:00', '17:00'),
(4, 5, '08:00', '16:00');

INSERT INTO performed_works (master_id, work_name, work_date, cost, notes) VALUES
(1, 'Замена масла и фильтров', '2026-01-10', 3500.00, 'Синтетическое масло'),
(1, 'Диагностика подвески', '2026-01-12', 1500.00, 'Без замечаний'),
(2, 'Ремонт генератора', '2026-01-11', 8500.00, 'Замена щёток'),
(3, 'Покраска бампера', '2026-01-09', 12000.00, 'Локальная покраска'),
(4, 'Компьютерная диагностика', '2026-01-13', 2000.00, 'Ошибок нет');

COMMIT;
