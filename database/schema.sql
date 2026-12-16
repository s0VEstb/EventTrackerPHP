-- Схема БД и тестовые данные (seed) для EventTracker (PHP + MySQL)
-- Кодировка: utf8mb4 (utf8mb4_unicode_ci)
--
-- Тестовые учётные записи (пароли для входа):
--   admin@events.local   | Admin123! | role = admin
--   aigerim@events.local | User123!  | role = user
--   daniyar@events.local | User123!  | role = user

CREATE DATABASE IF NOT EXISTS event_management CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE event_management;

SET NAMES utf8mb4;

DROP TABLE IF EXISTS registrations;
DROP TABLE IF EXISTS events;
DROP TABLE IF EXISTS users;

CREATE TABLE users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    full_name VARCHAR(120) NOT NULL,
    email VARCHAR(150) NOT NULL UNIQUE,
    password_hash VARCHAR(255) NOT NULL,
    role ENUM('user', 'admin') NOT NULL DEFAULT 'user',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE events (
    id INT AUTO_INCREMENT PRIMARY KEY,
    title VARCHAR(180) NOT NULL,
    category VARCHAR(80) NOT NULL,
    event_date DATETIME NOT NULL,
    location VARCHAR(255) NOT NULL,
    organizer_name VARCHAR(150) NOT NULL,
    capacity INT NOT NULL DEFAULT 50,
    description TEXT NOT NULL,
    title_ky VARCHAR(180) DEFAULT NULL,
    location_ky VARCHAR(255) DEFAULT NULL,
    organizer_name_ky VARCHAR(150) DEFAULT NULL,
    description_ky TEXT DEFAULT NULL,
    title_tr VARCHAR(180) DEFAULT NULL,
    location_tr VARCHAR(255) DEFAULT NULL,
    organizer_name_tr VARCHAR(150) DEFAULT NULL,
    description_tr TEXT DEFAULT NULL,
    image_path VARCHAR(255) DEFAULT NULL,
    created_by INT NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_events_user FOREIGN KEY (created_by) REFERENCES users(id) ON DELETE CASCADE
);

CREATE TABLE registrations (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    event_id INT NOT NULL,
    registered_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY uq_user_event (user_id, event_id),
    CONSTRAINT fk_reg_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    CONSTRAINT fk_reg_event FOREIGN KEY (event_id) REFERENCES events(id) ON DELETE CASCADE
);

-- Пользователи (bcrypt-хеши сгенерированы через password_hash(..., PASSWORD_BCRYPT))
INSERT INTO users (id, full_name, email, password_hash, role) VALUES
(1, 'Администратор Системы', 'admin@events.local', '$2y$10$MwPVxCVsy7IR4SlNRz7LbuA.SrQU1JRpxpBQvqy8GkYUhderMBz96', 'admin'),
(2, 'Айгерим Нурланова', 'aigerim@events.local', '$2y$10$CwX.TScg7Ec7x1HJPuxzsuArzqexBBL91DLKB1.MDQW2LtlnlOa8q', 'user'),
(3, 'Данияр Касымов', 'daniyar@events.local', '$2y$10$wl5Vt57Z58pJ0HD8fS5TyeQbUltFiBxZEWyqRzNS9RwFDvOL.J6N.', 'user');

-- Мероприятия (8 событий разных категорий и дат; событие #4 с capacity = 2 для проверки лимита мест)
INSERT INTO events (id, title, category, event_date, location, organizer_name, capacity, description, image_path, created_by) VALUES
(1, 'Осенний PHP-митап: Безопасность веб-приложений', 'Митап', '2026-11-15 18:30:00', 'Аудитория 304, Главный корпус', 'Кафедра ПИ', 50, 'Прошедший технический митап по защите PHP-приложений от SQL-инъекций, XSS и ошибок авторизации с разбором реальных кейсов.', 'assets/posters/event-1.svg', 1),
(2, 'Архитектура веб-приложений на PHP 8', 'Разработка', '2026-12-18 18:30:00', 'Аудитория 304, Главный корпус', 'Кафедра ПИ', 50, 'Разберём паттерны маршрутизации, работу с PDO без ORM, изоляцию сервисного слоя и защиту приложений от XSS и SQL-инъекций.', 'assets/posters/event-2.svg', 1),
(3, 'Минимализм в интерфейсах: разбор HIG', 'Дизайн', '2026-12-20 16:00:00', 'Дизайн-студия B2', 'Клуб продуктового дизайна', 30, 'Как выстраивать визуальную иерархию через отступы, типографику, табличные цифры и монохромный контраст без лишнего шума.', 'assets/posters/event-3.svg', 1),
(4, 'Камерный воркшоп по UX-тестированию', 'Воркшоп', '2026-12-22 15:00:00', 'Лаборатория UX 204', 'UX Guild Campus', 2, 'Практический разбор пользовательских сценариев и интерфейсов админ-панелей в мини-группе на 2 участника.', 'assets/posters/event-4.svg', 1),
(5, 'Хакатон OpenCampus 2026', 'Хакатон', '2026-12-24 10:00:00', 'Актовый зал', 'Студенческий IT-клуб', 80, '48-часовой командный марафон по созданию цифровых сервисов для кампуса. Команды до 3 человек.', 'assets/posters/event-5.svg', 1),
(6, 'Воркшоп по SQL и индексам MySQL', 'Разработка', '2026-12-28 17:00:00', 'Лаборатория БД 210', 'DataCraft Lab', 40, 'Практика оптимизации запросов, проектирования внешних ключей, составных индексов и анализа EXPLAIN на реальных таблицах.', 'assets/posters/event-6.svg', 1),
(7, 'Вечер продуктового дизайна и портфолио', 'Дизайн', '2027-01-12 19:00:00', 'Коворкинг «Точка»', 'Студенческая студия', 60, 'Открытый разбор студенческих портфолио, адаптивных сеток и дизайн-систем вместе с практикующими дизайнерами.', 'assets/posters/event-7.svg', 1),
(8, 'Карьерный форум разработчиков 2027', 'Карьера', '2027-02-20 14:00:00', 'Конференц-холл А', 'Центр карьеры', 120, 'Встреча с тимлидами локальных IT-компаний, мок-собеседования, разбор резюме и открытые стажировки для студентов.', 'assets/posters/event-8.svg', 1);

-- Тестовые записи на мероприятия (включая заполнение события #4 до capacity = 2)
INSERT INTO registrations (user_id, event_id, registered_at) VALUES
(2, 1, '2026-11-10 12:15:00'),
(2, 2, '2026-12-01 09:40:00'),
(2, 4, '2026-12-02 15:20:00'),
(3, 2, '2026-12-03 11:05:00'),
(3, 3, '2026-12-04 16:45:00'),
(3, 4, '2026-12-05 10:30:00'),
(2, 5, '2026-12-06 18:00:00');
