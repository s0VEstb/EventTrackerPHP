# EventTracker — Event Management System (PHP + MySQL)

Учебное веб-приложение для публикации мероприятий, поиска по каталогу, регистрации участников и администрирования событий с минималистичным дизайном в стиле Apple HIG (чёрный по белому).

---

## 1. Стек и ключевые возможности

- **Backend:** PHP 8.x (процедурный стиль, строгая типизация, сессии, `PDO`)
- **База данных:** MySQL / MariaDB (`utf8mb4`, 3 связанные таблицы: `users`, `events`, `registrations`)
- **Frontend:** семантический HTML5 (`header`, `nav`, `main`, `section`, `footer`) + адаптивный CSS3 (`css/style.css`, без сторонних фреймворков)
- **Реализованные функции:**
  - Публичный каталог с поиском (`q`), фильтром по категориям и сортировкой (`date_asc`, `date_desc`, `title_asc`); на главной отображаются только предстоящие события.
  - Авторизация и роли (`user` / `admin`) с хешированием паролей (`password_hash`/`password_verify`).
  - Запись и отмена записи с транзакционной блокировкой (`FOR UPDATE`), проверкой лимита `capacity` и запретом действий для прошедших событий.
  - Админ-панель: CRUD событий с загрузкой постеров (JPG/PNG/WebP до 2 МБ), фильтрацией по статусу (`upcoming`/`past`), заполненности (`available`/`full`), категории, поиском (включая организатора) и сортировкой (`popular_desc`), а также поиском/сортировкой участников на конкретном событии.
  - Строгая серверная и HTML-валидация вместимости: `capacity` от `20` до `100 000` (`0` и значения `< 20` отклоняются).
  - Мультиязычность интерфейса **RU / KY / TR** (`src/i18n.php`, переключение через `?lang=ru|ky|tr` с сохранением в сессию и cookie `eventtracker_lang`).
  - Векторные монохромные постеры (`assets/posters/event-1..8.svg`).

---

## 2. Структура проекта

```text
EventTrackerPHP/
├── index.php                       # Единая точка входа и роутер (?page=...)
├── README.md                       # Инструкция запуска и описание архитектуры
├── Dockerfile                      # Образ PHP 8.3 + pdo_mysql для локального запуска
├── docker-compose.yml              # Связка PHP 8.3 + MariaDB 11
├── config/
│   └── database.php                # Подключение к MySQL/MariaDB через PDO
├── database/
│   └── schema.sql                  # DDL таблиц + тестовые данные (seed)
├── src/
│   ├── helpers.php                 # e(), redirect(), flash, загрузка постеров, render_view()
│   ├── auth.php                    # Сессии, регистрация, вход, выход, проверки ролей
│   ├── events_service.php          # CRUD, фильтры каталога/админки и валидация событий
│   ├── registrations_service.php   # Транзакционная запись, отмена и списки участников
│   └── i18n.php                    # Словари RU/KY/TR, локализация дат и демо-событий
├── views/
│   ├── layouts/                    # header.php, footer.php
│   ├── pages/                      # home, events, event_details, login, register, my_events
│   └── admin/                      # dashboard, event_form, registrations
├── css/
│   └── style.css                   # Адаптивные стили (ПК + мобильный tabbar)
├── assets/
│   └── posters/                    # Монохромные SVG-постеры event-1..8.svg
├── uploads/
│   └── events/                     # Каталог для загружаемых постеров (.gitkeep)
├── design/                         # Исходный макет дизайна и дизайн-спецификация
└── docs/
    ├── test_cases.md               # 9 тест-кейсов и результаты проверки
    ├── report.md                   # Краткий отчёт по архитектуре, БД и HTTP
    └── screenshots/                # Скриншоты работающего приложения
```

---

## 3. Тестовые учётные записи (`database/schema.sql`)

| Роль | Email | Пароль | Возможности |
| :--- | :--- | :--- | :--- |
| `admin` | `admin@events.local` | `Admin123!` | Админ-панель (`?page=admin`), CRUD событий, просмотр и поиск участников |
| `user` | `aigerim@events.local` | `User123!` | Запись/отмена записи на события, личный кабинет (`?page=my_events`) |
| `user` | `daniyar@events.local` | `User123!` | Проверка конкурентных записей и лимита мест |

---

## 4. Локальный запуск

### Вариант A. Через Docker Compose (рекомендуется)
```bash
docker compose up -d --build
```
База `event_management` с таблицами и тестовыми данными из `database/schema.sql` импортируется автоматически. Сайт будет доступен по адресу `http://localhost:8000/index.php?page=home`. Остановка: `docker compose down`.

### Вариант B. Через XAMPP / Laragon / локальный PHP
1. Запустите MySQL / MariaDB и импортируйте `database/schema.sql` через phpMyAdmin или консоль `mysql`.
2. При необходимости задайте переменные окружения (`DB_HOST`, `DB_PORT`, `DB_NAME`, `DB_USER`, `DB_PASS`). По умолчанию `config/database.php` использует `127.0.0.1:3306`, БД `event_management`, пользователь `root`, пароль `""`.
3. Запустите встроенный сервер PHP из корня проекта:
   ```bash
   php -S localhost:8000
   ```
   Или откройте проект через папку `htdocs/` (XAMPP) / `www/` (Laragon) по адресу `http://localhost:8000/index.php?page=home`.

---

## 5. Архитектура и веб-технологии

### Взаимодействие компонентов
1. **Браузер (Client):** отправляет HTTP-запросы (`GET` для чтения страниц и фильтров, `POST` для отправки форм), хранит идентификатор сессии в cookie `PHPSESSID` (`HttpOnly`, `SameSite=Lax`) и язык в cookie `eventtracker_lang`.
2. **Веб-сервер:** принимает HTTP-запросы, напрямую отдаёт статические ресурсы (`css/style.css`, `assets/posters/*.svg`, `uploads/events/*`) и маршрутизирует обращения к `index.php`.
3. **Интерпретатор PHP (`index.php` + `src/*.php`):** разбирает параметр `?page=...`, проверяет права (`require_auth()`, `require_admin()`), валидирует данные на сервере, обращается к сервисным функциям, рендерит HTML-шаблон через `render_view()` и экранирует вывод через `e()`.
4. **База данных (MySQL / MariaDB через PDO):** хранит пользователей, события и регистрации. Все пользовательские параметры передаются через `prepared statements` (`PDO::ATTR_EMULATE_PREPARES => false`), а запись на событие выполняется в транзакции с блокировкой `SELECT ... FOR UPDATE`.

### Разница между HTTP GET и HTTP POST в проекте
- **`GET`** используется для безопасного получения страниц, поиска, фильтрации и сортировки без изменения состояния БД (параметры передаются в URL):
  - `index.php?page=events&q=PHP&category=Разработка&sort=date_asc`
  - `index.php?page=admin&status=upcoming&availability=available&sort=popular_desc`
  - `index.php?page=event_details&id=2`
- **`POST`** используется для операций, изменяющих данные в БД или состояние сессии (данные передаются в теле запроса, далее применяется паттерн **PRG — Post / Redirect / Get** с flash-сообщением):
  - `POST index.php?page=login`, `register`, `logout`
  - `POST index.php?page=register_event`, `cancel_registration`
  - `POST index.php?page=admin_event_create`, `admin_event_edit`, `admin_event_delete`

---

## 6. Карта маршрутов

| Маршрут | Метод | Доступ | Описание |
| :--- | :--- | :--- | :--- |
| `index.php?page=home` | GET | Все | Главная страница и ближайшие 6 предстоящих событий |
| `index.php?page=events` | GET | Все | Каталог с поиском (`q`), фильтром (`category`) и сортировкой (`sort`) |
| `index.php?page=event_details&id={id}` | GET | Все | Детали события, статус мест и форма записи/отмены |
| `index.php?page=login` | GET / POST | Гости | Вход в аккаунт |
| `index.php?page=register` | GET / POST | Гости | Регистрация нового пользователя |
| `index.php?page=logout` | POST | Авториз. | Завершение сессии и редирект на главную |
| `index.php?page=my_events` | GET | Авториз. | Личный кабинет со списком записей пользователя |
| `index.php?page=register_event` | POST | Авториз. | Запись текущего пользователя на событие |
| `index.php?page=cancel_registration` | POST | Авториз. | Отмена записи текущего пользователя (до даты события) |
| `index.php?page=admin` | GET | Admin | Панель управления с фильтрами и статистикой |
| `index.php?page=admin_event_create` | GET / POST | Admin | Создание нового события (`capacity` от 20 до 100 000) |
| `index.php?page=admin_event_edit&id={id}` | GET / POST | Admin | Редактирование события |
| `index.php?page=admin_event_delete` | POST | Admin | Удаление события |
| `index.php?page=admin_registrations&id={id}` | GET | Admin | Список записавшихся участников с поиском и сортировкой |
