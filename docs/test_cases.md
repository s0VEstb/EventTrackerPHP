# Тест-кейсы: EventTracker (Event Management System)

Документ подготовлен **Участником 2** для проверки всех 9 обязательных сценариев из [event_management_system.md](../event_management_system.md) с учётом дизайн-контракта [DESIGN_SPEC.md](../design/DESIGN_SPEC.md).

## Тестовые учётные записи (`database/schema.sql`)

| Роль | Email | Пароль | Назначение |
| :--- | :--- | :--- | :--- |
| `admin` | `admin@events.local` | `Admin123!` | Админ-панель (`admin`), CRUD событий, просмотр участников |
| `user` | `aigerim@events.local` | `User123!` | Запись/отмена записи на события, личный кабинет `my_events` |
| `user` | `daniyar@events.local` | `User123!` | Проверка конкурентных записей и лимита `capacity` |

---

## Обязательные тест-кейсы (TC-01 — TC-09)

| ID | Название | Предусловия | Шаги тестирования | Ожидаемый результат | Статус |
| :--- | :--- | :--- | :--- | :--- | :--- |
| **TC-01** | Навигация и загрузка страниц | База данных `event_management` импортирована, локальный сервер запущен (`php -S localhost:8000`). | 1. Открыть `index.php?page=home`.<br>2. Перейти по ссылкам в `.site-header` (и `.tabbar` на ширине `< 768px`) на `events`, `event_details&id=2`, `login`, `register`.<br>3. Проверить видимость пунктов навигации для гостя, `user` и `admin`.<br>4. Перейти на несуществующий `page=unknown` и `event_details&id=99999`. | Все страницы загружаются без PHP-ошибок; активный пункт отмечен `aria-current="page"`; меню соответствует роли; при неверном маршруте или `id` срабатывает безопасная обработка (404 / `.flash--error`). | Ожидает интеграции |
| **TC-02** | Серверная валидация форм | Открыты страницы регистрации и создания события. | 1. На `index.php?page=register` отправить форму с пустыми полями, некорректным email и несовпадающими паролями.<br>2. Войти как `admin@events.local`, открыть `index.php?page=admin_event_create`.<br>3. Отправить форму с пустым `title`, `capacity = 0` и файлом > 2 МБ (или `.txt` вместо JPG/PNG/WebP). | Сервер отклоняет невалидные данные, запись в БД не создаётся, отображается блок `.form-errors` и `.field-error` у проблемных полей (`.field--invalid`), корректно введённые значения сохраняются. | Ожидает интеграции |
| **TC-03** | Запись данных в БД (события и регистрации) | Авторизован администратор; в `schema.sql` есть событие `#4` («Камерный воркшоп по UX-тестированию») с `capacity = 2` (уже занято `2 / 2`). | 1. Как `admin`, создать новое событие на `admin_event_create` с валидными данными и постером JPG.<br>2. Войти как `aigerim@events.local`, записаться на новое событие на `event_details`.<br>3. Повторно отправить `POST` на `register_event` для того же события.<br>4. Попытаться записаться на событие `#4` (в интерфейсе отображается состояние «Мест нет»). | 1. В `events` добавляется запись, постер сохраняется в `uploads/events/`.<br>2. В `registrations` добавляется строка `(user_id, event_id)`.<br>3. Дубликат блокируется (`uq_user_event` / проверка сервиса).<br>4. При достижении `capacity` запись закрыта, выводится отказ. | Ожидает интеграции |
| **TC-04** | Отображение данных из БД | В БД загружены seed-данные из `database/schema.sql`. | 1. Проверить ближайшие события на `home`.<br>2. Проверить каталог `events` и страницу `event_details&id=2` (заполнено `2 / 50`).<br>3. Как `aigerim@events.local`, открыть `my_events`.<br>4. Как `admin`, открыть `index.php?page=admin` (карточки `.stats-row`, таблица `.data-table`, бейдж `.badge--danger` на событии `#4` `2 / 2`) и `index.php?page=admin_registrations&id=2`. | Данные совпадают с таблицами БД, счётчик `registered_count / capacity` в дашборде соответствует числу строк в `admin_registrations`. | Ожидает интеграции |
| **TC-05** | Обновление и удаление (Update / Delete) | Авторизован администратор; существует тестовое событие с постером и записями в `registrations`. | 1. Открыть `admin_event_edit&id={id}`, убедиться, что отображается блок `.current-poster`, изменить название и `capacity`, не загружать новый файл и сохранить.<br>2. В `admin` нажать «Удалить» (`.btn--destructive-ghost`) у тестового события и подтвердить в `confirm('Удалить событие?')` (`POST index.php?page=admin_event_delete`). | 1. Название и `capacity` обновляются, прежний `image_path` сохраняется.<br>2. Событие удаляется из `events`, связанные строки в `registrations` удаляются каскадно (`ON DELETE CASCADE`), выводится `.flash--success`. | Ожидает интеграции |
| **TC-06** | Поиск, фильтрация и сортировка | Открыта страница `index.php?page=events`. | 1. Ввести в поле `q` запрос `PHP` и отправить форму.<br>2. Выбрать `category=Разработка` (должно найтись 2 события: `#2` и `#6`).<br>3. Проверить сортировку `sort` (`date_asc`, `date_desc`, `title_asc`).<br>4. Ввести запрос `zzzz_not_found`. | Поиск и фильтры возвращают релевантные карточки; сортировка меняет порядок выдачи; при отсутствии совпадений отображается блок `.empty-state` («Мероприятия не найдены»). | Ожидает интеграции |
| **TC-07** | Запрет доступа неавторизованным и контроль ролей | Проверить в двух ролях: гость и обычный пользователь (`aigerim@events.local`). | 1. Гостем открыть `index.php?page=my_events`, `index.php?page=admin`, отправить `POST` на `register_event`.<br>2. Пользователем с ролью `user` открыть `admin`, `admin_event_create`, `admin_event_edit&id=2` и отправить `POST` на `admin_event_delete`. | Гость перенаправляется на `login` с `.flash--error` (`require_auth()`). Обычный пользователь перенаправляется на `home` с `.flash--error` (`require_admin()`), БД не изменяется. | Ожидает интеграции |
| **TC-08** | Спецсимволы, XSS и SQL-инъекции | Авторизованы администратор и обычный пользователь. | 1. В форме создания события (`title`, `location`, `description`) и при регистрации (`full_name`) ввести `<script>alert('XSS')</script>` и символы `' " & < >`.<br>2. В поиске `events?q=` ввести `' OR '1'='1`. | Скрипт не выполняется, HTML-теги выводятся как текст благодаря `e()`, SQL-инъекция не срабатывает благодаря `PDO` prepared statements. | Ожидает интеграции |
| **TC-09** | Вход и выход (Login / Logout) | Пользователь не авторизован. | 1. На `index.php?page=login` ввести `admin@events.local` и неверный пароль `wrongpass`.<br>2. Ввести `admin@events.local` / `Admin123!`.<br>3. Нажать «Выйти» (`POST index.php?page=logout`).<br>4. Повторить вход под `aigerim@events.local` / `User123!`. | При неверном пароле показывается `.form-errors`. При верном пароле `password_verify()` проходит, в шапке появляется `.user-pill` и ссылки роли. После `POST logout` сессия завершается и происходит редирект на `home`. | Ожидает интеграции |

---

## Локальная проверка модуля Участника 2

После подтягивания ветки `feat/backend-core` (`index.php`, `config/database.php`, `src/*.php`) выполнена проверка совместимости файлов Участника 2 с реальным backend-кодом Участника 3 средствами PHP 8.2.20 CLI:

1. **Синтаксическая проверка (`php -l`)**:
   - `views/admin/dashboard.php` — `No syntax errors detected`
   - `views/admin/event_form.php` — `No syntax errors detected`
   - `views/admin/registrations.php` — `No syntax errors detected`
2. **Проверка `database/schema.sql`**:
   - Подтверждены точные имена БД (`event_management`), таблиц (`users`, `events`, `registrations`), колонок и ограничений (`uq_user_event`, `fk_events_user`, `fk_reg_user`, `fk_reg_event`).
   - Все 3 bcrypt-хеша проверены через `password_verify()` против `Admin123!` и `User123!`.
   - Seed-данные: 3 пользователя, 8 мероприятий разных категорий и дат, 7 уникальных записей в `registrations`.
3. **Интеграция с `src/helpers.php`, `src/auth.php`, `src/events_service.php`, `src/registrations_service.php`**:
   - Реальный вызов `validate_event_data()` на невалидных данных и рендер `views/admin/event_form.php` с полученным массивом `$errors` (`.form-errors`, `.field--invalid`, `.field-error` для всех 8 полей).
   - Рендер `dashboard.php` и `registrations.php` с реальной функцией `e()` из `src/helpers.php`: подтверждено экранирование XSS и соответствие маршрутов/параметров роутеру `index.php`.
   - Подтверждено 100% совпадение 44 использованных CSS-классов с `design/style-reference.css`.
4. **Что ещё не проверено**:
   - Импорт `schema.sql` в живую MySQL/MariaDB (в текущем окружении CLI `C:\php\php.exe` отсутствует включённый драйвер `pdo_mysql`).
   - Сквозные браузерные проверки `TC-01`—`TC-09` ожидают слияния ветки Участника 1 (`views/layouts/header.php`, `footer.php`, `views/pages/*.php`, `css/style.css`).
