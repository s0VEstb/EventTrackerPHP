<?php

declare(strict_types=1);

const SUPPORTED_LANGS = ['ru', 'ky', 'tr'];

/**
 * Resolves and persists the active UI language (?lang=, session, or cookie).
 */
function init_lang(): string
{
    $requested = $_GET['lang'] ?? null;
    if (is_string($requested) && in_array($requested, SUPPORTED_LANGS, true)) {
        $_SESSION['lang'] = $requested;
        if (!headers_sent()) {
            setcookie('eventtracker_lang', $requested, [
                'expires' => time() + 60 * 60 * 24 * 30,
                'path' => '/',
                'httponly' => false,
                'samesite' => 'Lax',
            ]);
        }
        return $requested;
    }

    $fromSession = $_SESSION['lang'] ?? null;
    if (is_string($fromSession) && in_array($fromSession, SUPPORTED_LANGS, true)) {
        return $fromSession;
    }

    $fromCookie = $_COOKIE['eventtracker_lang'] ?? null;
    if (is_string($fromCookie) && in_array($fromCookie, SUPPORTED_LANGS, true)) {
        $_SESSION['lang'] = $fromCookie;
        return $fromCookie;
    }

    $_SESSION['lang'] = 'ru';
    return 'ru';
}

function current_lang(): string
{
    $lang = $_SESSION['lang'] ?? 'ru';
    return is_string($lang) && in_array($lang, SUPPORTED_LANGS, true) ? $lang : 'ru';
}

/**
 * Builds an index.php URL preserving current query params while switching language.
 */
function lang_url(string $lang): string
{
    $params = $_GET;
    if (!isset($params['page']) || trim((string) $params['page']) === '') {
        $params['page'] = 'home';
    }
    $params['lang'] = in_array($lang, SUPPORTED_LANGS, true) ? $lang : 'ru';
    return 'index.php?' . http_build_query($params);
}

/**
 * Returns the full translation dictionary for RU, KY, and TR.
 *
 * @return array<string, array<string, string>>
 */
function i18n_catalog(): array
{
    static $catalog = null;
    if ($catalog !== null) {
        return $catalog;
    }

    $catalog = [
        'ru' => [
            // Navigation & layout
            'nav.aria_main' => 'Основная навигация',
            'nav.aria_quick' => 'Быстрая навигация',
            'nav.lang_label' => 'Выбор языка',
            'nav.home' => 'Главная',
            'nav.events' => 'Мероприятия',
            'nav.catalog' => 'Каталог',
            'nav.my_events' => 'Мои записи',
            'nav.records_short' => 'Записи',
            'nav.admin' => 'Админ-панель',
            'nav.admin_short' => 'Админ',
            'nav.login' => 'Войти',
            'nav.register' => 'Регистрация',
            'nav.logout' => 'Выйти',
            'footer.copyright' => '© {year} EventTracker · Учебный проект (PHP 8 + MySQL)',

            // Page titles
            'title.home' => 'Главная — EventTracker',
            'title.events' => 'Каталог мероприятий — EventTracker',
            'title.event' => '{title} — EventTracker',
            'title.login' => 'Вход — EventTracker',
            'title.register' => 'Регистрация — EventTracker',
            'title.my_events' => 'Мои записи — EventTracker',
            'title.admin' => 'Админ-панель — EventTracker',
            'title.admin_create' => 'Создать событие — EventTracker',
            'title.admin_edit' => 'Редактировать событие — EventTracker',
            'title.admin_regs' => 'Участники: {title} — EventTracker',

            // Home
            'home.eyebrow' => 'Университетская афиша',
            'home.hero_title' => 'Мероприятия, лекции и воркшопы в одном месте.',
            'home.hero_subtitle' => 'Находите открытые события кампуса, бронируйте место в пару кликов и управляйте своими записями без лишних шагов.',
            'home.cta_catalog' => 'Смотреть каталог',
            'home.cta_register' => 'Создать аккаунт',
            'home.upcoming_eyebrow' => 'Ближайшие даты',
            'home.upcoming_title' => 'Скоро состоятся',
            'home.all_events' => 'Все мероприятия →',
            'home.empty_title' => 'Мероприятий пока нет',
            'home.empty_text' => 'Скоро здесь появятся ближайшие события. Загляните в общий каталог немного позже.',
            'home.empty_cta' => 'Открыть каталог',

            // Common event labels
            'event.participants_count' => '{registered} / {capacity} участников',
            'event.seats_none' => 'Мест нет',
            'event.status_past' => 'Завершено',
            'event.details_btn' => 'Подробнее',

            // Events catalog
            'events.eyebrow' => 'Афиша',
            'events.title' => 'Каталог мероприятий',
            'events.found' => 'Найдено: {count}',
            'events.search_aria' => 'Поиск и фильтрация мероприятий',
            'events.search_label' => 'Поиск',
            'events.search_placeholder' => 'Название, описание или место...',
            'events.category_label' => 'Категория',
            'events.category_all' => 'Все категории',
            'events.sort_label' => 'Сортировка',
            'events.sort_date_asc' => 'Сначала ближайшие',
            'events.sort_date_desc' => 'Сначала поздние',
            'events.sort_title_asc' => 'По названию (А–Я)',
            'events.apply' => 'Применить',
            'events.reset' => 'Сбросить',
            'events.empty_title' => 'Мероприятия не найдены',
            'events.empty_query' => 'По вашему запросу «{q}» ничего не нашлось. Попробуйте изменить фильтры или сбросить поиск.',
            'events.empty_default' => 'По выбранным параметрам событий нет. Попробуйте изменить фильтры или сбросить поиск.',
            'events.reset_filters' => 'Сбросить фильтры',

            // Event details
            'details.back' => 'Назад к каталогу',
            'details.sidebar_aria' => 'Детали и запись',
            'details.date_time' => 'Дата и время',
            'details.location' => 'Место',
            'details.organizer' => 'Организатор',
            'details.participants' => 'Участники',
            'details.closed_badge' => 'Свободных мест нет',
            'details.closed_text' => 'Достигнут лимит в {capacity} участников.',
            'details.closed_btn' => 'Запись закрыта',
            'details.guest_title' => 'Запись на событие',
            'details.guest_text_limited' => 'Войдите в аккаунт, чтобы забронировать место. {seats}.',
            'details.guest_btn' => 'Войти для записи',
            'details.registered_badge' => 'Вы записаны на это событие',
            'details.registered_text' => 'Событие добавлено в ваш личный кабинет «Мои записи».',
            'details.cancel_btn' => 'Отменить запись',
            'details.open_title' => 'Участие открыто',
            'details.open_text_limited' => '{seats}. Место закрепляется за вашим профилем мгновенно.',
            'details.register_btn' => 'Записаться на событие',
            'details.past_registered_badge' => 'Вы участвовали в этом событии',
            'details.past_registered_text' => 'Мероприятие уже прошло, изменение записи недоступно.',
            'details.past_badge' => 'Мероприятие завершено',
            'details.past_title' => 'Регистрация закрыта',
            'details.past_text' => 'Это событие уже прошло, запись на него недоступна.',
            'details.past_btn' => 'Мероприятие завершено',

            // Auth
            'login.eyebrow' => 'Авторизация',
            'login.title' => 'Вход в аккаунт',
            'login.subtitle' => 'Используйте email и пароль, указанные при регистрации.',
            'login.err_title' => 'Не удалось войти',
            'login.email' => 'Email',
            'login.password' => 'Пароль',
            'login.password_placeholder' => 'Введите пароль',
            'login.submit' => 'Войти',
            'login.no_account' => 'Ещё нет аккаунта?',
            'login.register_link' => 'Зарегистрироваться',

            'reg.eyebrow' => 'Новый профиль',
            'reg.title' => 'Регистрация',
            'reg.subtitle' => 'Создайте аккаунт участника, чтобы записываться на мероприятия.',
            'reg.err_title' => 'Проверьте заполнение формы',
            'reg.full_name' => 'Имя и фамилия',
            'reg.full_name_placeholder' => 'Алина Садыкова',
            'reg.email' => 'Email',
            'reg.password' => 'Пароль',
            'reg.password_placeholder' => 'Минимум 6 символов',
            'reg.password_confirm' => 'Повторите пароль',
            'reg.submit' => 'Создать аккаунт',
            'reg.has_account' => 'Уже есть аккаунт?',
            'reg.login_link' => 'Войти',

            // My events
            'my.eyebrow' => 'Личный кабинет',
            'my.title' => 'Мои записи',
            'my.find_more' => 'Найти ещё',
            'my.empty_title' => 'У вас пока нет записей',
            'my.empty_text' => 'Откройте каталог и выберите ближайшее мероприятие, которое хотите посетить.',
            'my.empty_cta' => 'Перейти в каталог',
            'my.details_btn' => 'Детали',
            'my.cancel_btn' => 'Отменить запись',
            'my.status_past' => 'Прошло',

            // Admin
            'admin.eyebrow' => 'Админ-панель',
            'admin.title' => 'Управление событиями',
            'admin.create_btn' => 'Создать событие',
            'admin.stat_total' => 'Всего мероприятий',
            'admin.stat_regs' => 'Активных записей',
            'admin.stat_cap' => 'Суммарная вместимость',
            'admin.filter_aria' => 'Фильтрация и поиск событий в админ-панели',
            'admin.filter_q_ph' => 'Название, место или организатор...',
            'admin.filter_status_label' => 'Статус',
            'admin.filter_status_all' => 'Все события',
            'admin.filter_status_upcoming' => 'Предстоящие',
            'admin.filter_status_past' => 'Прошедшие',
            'admin.filter_avail_label' => 'Места',
            'admin.filter_avail_all' => 'Любая заполненность',
            'admin.filter_avail_open' => 'Есть свободные',
            'admin.filter_avail_full' => 'Мест нет (заполнены)',
            'admin.sort_popular' => 'Больше участников',
            'admin.empty_title' => 'Мероприятий пока нет',
            'admin.empty_text' => 'Создайте первое событие, чтобы оно появилось в каталоге и стало доступно для записи.',
            'admin.empty_filtered_title' => 'События не найдены',
            'admin.empty_filtered_text' => 'По выбранным фильтрам мероприятий нет. Попробуйте изменить условия поиска или сбросить их.',
            'admin.col_event' => 'Событие',
            'admin.col_category' => 'Категория',
            'admin.col_date' => 'Дата',
            'admin.col_regs' => 'Записи',
            'admin.col_actions' => 'Действия',
            'admin.btn_participants' => 'Участники',
            'admin.btn_edit' => 'Редактировать',
            'admin.btn_delete' => 'Удалить',
            'admin.confirm_delete' => 'Удалить событие?',

            'form.back' => 'Назад в админ-панель',
            'form.eyebrow_create' => 'Новое мероприятие',
            'form.eyebrow_edit' => 'Редактирование',
            'form.title_create' => 'Создать событие',
            'form.title_edit' => 'Редактировать событие',
            'form.err_title' => 'Проверьте заполнение формы',
            'form.name' => 'Название мероприятия',
            'form.name_ph' => 'Например: Воркшоп по PHP 8 и PDO',
            'form.category' => 'Категория',
            'form.category_ph' => 'Разработка, Дизайн, Хакатон...',
            'form.date' => 'Дата и время',
            'form.date_hint' => 'Только предстоящая дата (минимум через 1 час от текущего времени).',
            'form.location' => 'Место проведения',
            'form.location_ph' => 'Аудитория 304, Главный корпус',
            'form.organizer' => 'Организатор',
            'form.organizer_ph' => 'Кафедра ПИ / Студклуб',
            'form.capacity' => 'Лимит участников',
            'form.capacity_hint' => 'Минимум 20 участников (максимум 100 000).',
            'form.description' => 'Описание',
            'form.description_ph' => 'Программа, спикеры и что взять с собой...',
            'form.poster' => 'Постер мероприятия (необязательно)',
            'form.translations_toggle' => 'Переводы (KY / TR)',
            'form.translations_badge' => 'Необязательно',
            'form.translations_filled' => 'Заполнено',
            'form.translations_hint' => 'Пустые поля используют основной текст',
            'form.translations_ky_heading' => 'Кыргызча',
            'form.translations_tr_heading' => 'Türkçe',
            'form.translations_tabs_aria' => 'Язык перевода',
            'form.poster_loaded' => 'Текущий постер загружен',
            'form.poster_keep' => 'Оставьте поле ниже пустым, чтобы сохранить его.',
            'form.poster_alt' => 'Текущий постер мероприятия',
            'form.poster_hint' => 'Форматы: JPG, PNG, WebP · до 2 МБ',
            'form.submit_create' => 'Опубликовать событие',
            'form.submit_edit' => 'Сохранить изменения',
            'form.cancel' => 'Отмена',

            'regs.eyebrow' => 'Список участников',
            'regs.count_line' => 'Записалось:',
            'regs.found' => 'Найдено:',
            'regs.open_event' => 'Открыть страницу события',
            'regs.filter_aria' => 'Поиск участников',
            'regs.filter_q_label' => 'Поиск участника',
            'regs.filter_q_ph' => 'Имя или email...',
            'regs.sort_newest' => 'Сначала новые',
            'regs.sort_oldest' => 'Сначала ранние',
            'regs.sort_name_asc' => 'По имени (А–Я)',
            'regs.search_btn' => 'Найти',
            'regs.empty_title' => 'Пока никто не записался',
            'regs.empty_text' => 'Как только пользователи зарегистрируются на мероприятие, их список появится здесь.',
            'regs.empty_filtered_title' => 'Участники не найдены',
            'regs.empty_filtered_text' => 'По вашему запросу совпадений нет. Попробуйте изменить поиск или сбросить фильтр.',
            'regs.reset_filter' => 'Сбросить фильтр',
            'regs.col_user' => 'Участник',
            'regs.col_email' => 'Email',
            'regs.col_date' => 'Дата записи',

            // Errors & flash messages
            'err.404_title' => 'Страница не найдена (404)',
            'err.404_msg' => 'Запрошенный маршрут не существует.',
            'err.500_title' => 'Внутренняя ошибка сервера',
            'err.500_msg' => 'Не удалось обработать запрос. Проверьте подключение к базе данных.',
            'flash.login_ok' => 'Вы успешно вошли в аккаунт.',
            'flash.register_ok' => 'Регистрация завершена. Добро пожаловать!',
            'flash.event_not_found' => 'Мероприятие не найдено.',
            'flash.event_created' => 'Мероприятие успешно создано.',
            'flash.event_updated' => 'Изменения сохранены.',
            'flash.event_deleted' => 'Мероприятие удалено.',
            'flash.invalid_method' => 'Недопустимый метод запроса.',
            'flash.logout_ok' => 'Вы вышли из аккаунта.',
            'flash.reg_canceled' => 'Запись отменена.',
            'flash.reg_not_found' => 'Запись не найдена.',
            'flash.require_auth' => 'Войдите в аккаунт для продолжения.',
            'flash.require_admin' => 'Доступ разрешён только администраторам.',

            'val.full_name' => 'Имя должно содержать от 2 до 120 символов.',
            'val.email' => 'Введите корректный email (до 150 символов).',
            'val.email_taken' => 'Пользователь с таким email уже зарегистрирован.',
            'val.password_min' => 'Пароль должен содержать минимум 6 символов.',
            'val.password_confirm' => 'Пароли не совпадают.',
            'val.login_empty' => 'Введите email и пароль.',
            'val.login_invalid' => 'Неверный email или пароль.',
            'val.event_title' => 'Название должно содержать от 3 до 180 символов.',
            'val.event_category' => 'Категория должна содержать от 2 до 80 символов.',
            'val.event_date' => 'Укажите корректную дату и время проведения.',
            'val.event_date_future' => 'Дата события должна быть в будущем (минимум через 1 час от текущего времени).',
            'val.event_location' => 'Место проведения должно содержать от 2 до 255 символов.',
            'val.event_organizer' => 'Организатор должен содержать от 2 до 150 символов.',
            'val.event_capacity' => 'Укажите вместимость от 20 до 100 000 участников.',
            'val.event_desc' => 'Описание должно содержать минимум 10 символов.',
            'val.upload_failed' => 'Не удалось загрузить файл изображения.',
            'val.upload_size' => 'Размер изображения не должен превышать 2 МБ.',
            'val.upload_invalid' => 'Некорректный загруженный файл.',
            'val.upload_mime' => 'Допустимы только изображения JPG, PNG или WebP.',
            'val.upload_dir' => 'Не удалось подготовить каталог для загрузки.',
            'val.upload_save' => 'Ошибка при сохранении файла на сервере.',
            'reg_srv.invalid' => 'Некорректные данные для записи.',
            'reg_srv.not_found' => 'Мероприятие не найдено.',
            'reg_srv.past' => 'Нельзя записаться на прошедшее мероприятие.',
            'reg_srv.duplicate' => 'Вы уже записаны на это мероприятие.',
            'reg_srv.full' => 'Свободных мест на мероприятие больше нет.',
            'reg_srv.ok' => 'Вы успешно записались на мероприятие.',
        ],

        'ky' => [
            // Navigation & layout
            'nav.aria_main' => 'Негизги навигация',
            'nav.aria_quick' => 'Тез навигация',
            'nav.lang_label' => 'Тилди тандоо',
            'nav.home' => 'Башкы бет',
            'nav.events' => 'Иш-чаралар',
            'nav.catalog' => 'Каталог',
            'nav.my_events' => 'Менин каттоолорум',
            'nav.records_short' => 'Каттоолор',
            'nav.admin' => 'Админ-панель',
            'nav.admin_short' => 'Админ',
            'nav.login' => 'Кирүү',
            'nav.register' => 'Катталуу',
            'nav.logout' => 'Чыгуу',
            'footer.copyright' => '© {year} EventTracker · Окуу долбоору (PHP 8 + MySQL)',

            // Page titles
            'title.home' => 'Башкы бет — EventTracker',
            'title.events' => 'Иш-чаралар каталогу — EventTracker',
            'title.event' => '{title} — EventTracker',
            'title.login' => 'Кирүү — EventTracker',
            'title.register' => 'Катталуу — EventTracker',
            'title.my_events' => 'Менин каттоолорум — EventTracker',
            'title.admin' => 'Админ-панель — EventTracker',
            'title.admin_create' => 'Иш-чара түзүү — EventTracker',
            'title.admin_edit' => 'Иш-чараны оңдоо — EventTracker',
            'title.admin_regs' => 'Катышуучулар: {title} — EventTracker',

            // Home
            'home.eyebrow' => 'Университет афишасы',
            'home.hero_title' => 'Иш-чаралар, лекциялар жана воркшоптор бир жерде.',
            'home.hero_subtitle' => 'Кампустагы ачык иш-чараларды табыңыз, эки басууда орун ээлеп, каттоолоруңузду оңой башкарыңыз.',
            'home.cta_catalog' => 'Каталогду көрүү',
            'home.cta_register' => 'Аккаунт түзүү',
            'home.upcoming_eyebrow' => 'Жакынкы даталар',
            'home.upcoming_title' => 'Жакында өтөт',
            'home.all_events' => 'Бардык иш-чаралар →',
            'home.empty_title' => 'Азырынча иш-чаралар жок',
            'home.empty_text' => 'Жакында бул жерде жаңы иш-чаралар пайда болот. Кийинчерээк жалпы каталогду карап көрүңүз.',
            'home.empty_cta' => 'Каталогду ачуу',

            // Common event labels
            'event.participants_count' => '{registered} / {capacity} катышуучу',
            'event.seats_none' => 'Орун жок',
            'event.status_past' => 'Аяктады',
            'event.details_btn' => 'Кененирээк',

            // Events catalog
            'events.eyebrow' => 'Афиша',
            'events.title' => 'Иш-чаралар каталогу',
            'events.found' => 'Табылды: {count}',
            'events.search_aria' => 'Иш-чараларды издөө жана чыпкалоо',
            'events.search_label' => 'Издөө',
            'events.search_placeholder' => 'Аталышы, сүрөттөмөсү же орду...',
            'events.category_label' => 'Категория',
            'events.category_all' => 'Бардык категориялар',
            'events.sort_label' => 'Иреттөө',
            'events.sort_date_asc' => 'Адегенде жакынкылары',
            'events.sort_date_desc' => 'Адегенде кийинкилери',
            'events.sort_title_asc' => 'Аталышы боюнча (А–Я)',
            'events.apply' => 'Колдонуу',
            'events.reset' => 'Тазалоо',
            'events.empty_title' => 'Иш-чаралар табылган жок',
            'events.empty_query' => '«{q}» суроосу боюнча эч нерсе табылган жок. Чыпкаларды өзгөртүп же издөөнү тазалап көрүңүз.',
            'events.empty_default' => 'Тандалган параметрлер боюнча иш-чаралар жок. Чыпкаларды өзгөртүп көрүңүз.',
            'events.reset_filters' => 'Чыпкаларды тазалоо',

            // Event details
            'details.back' => 'Каталогго кайтуу',
            'details.sidebar_aria' => 'Маалымат жана катталуу',
            'details.date_time' => 'Күнү жана убактысы',
            'details.location' => 'Орду',
            'details.organizer' => 'Уюштуруучу',
            'details.participants' => 'Катышуучулар',
            'details.closed_badge' => 'Бош орундар жок',
            'details.closed_text' => '{capacity} катышуучу чегине жетти.',
            'details.closed_btn' => 'Каттоо жабык',
            'details.guest_title' => 'Иш-чарага катталуу',
            'details.guest_text_limited' => 'Орун ээлөө үчүн аккаунтка кириңиз. {seats}.',
            'details.guest_btn' => 'Катталуу үчүн кирүү',
            'details.registered_badge' => 'Сиз бул иш-чарага катталдыңыз',
            'details.registered_text' => 'Иш-чара «Менин каттоолорум» бөлүмүнө кошулду.',
            'details.cancel_btn' => 'Каттоону жокко чыгаруу',
            'details.open_title' => 'Каттоо ачык',
            'details.open_text_limited' => '{seats}. Орун дароо сиздин профилге бекитилет.',
            'details.register_btn' => 'Иш-чарага катталуу',
            'details.past_registered_badge' => 'Сиз бул иш-чарага катыштыңыз',
            'details.past_registered_text' => 'Иш-чара өтүп кетти, каттоону өзгөртүү мүмкүн эмес.',
            'details.past_badge' => 'Иш-чара аяктады',
            'details.past_title' => 'Каттоо жабык',
            'details.past_text' => 'Бул иш-чара өтүп кеткендиктен, ага катталуу мүмкүн эмес.',
            'details.past_btn' => 'Иш-чара аяктады',

            // Auth
            'login.eyebrow' => 'Авторизация',
            'login.title' => 'Аккаунтка кирүү',
            'login.subtitle' => 'Катталууда көрсөткөн email жана сыр сөздү колдонуңуз.',
            'login.err_title' => 'Кирүү мүмкүн болгон жок',
            'login.email' => 'Email',
            'login.password' => 'Сыр сөз',
            'login.password_placeholder' => 'Сыр сөздү жазыңыз',
            'login.submit' => 'Кирүү',
            'login.no_account' => 'Аккаунтуңуз жокпу?',
            'login.register_link' => 'Катталуу',

            'reg.eyebrow' => 'Жаңы профиль',
            'reg.title' => 'Катталуу',
            'reg.subtitle' => 'Иш-чараларга жазылуу үчүн катышуучу аккаунтун түзүңүз.',
            'reg.err_title' => 'Форманын толтурулушун текшериңиз',
            'reg.full_name' => 'Аты-жөнү',
            'reg.full_name_placeholder' => 'Айгерим Нурланова',
            'reg.email' => 'Email',
            'reg.password' => 'Сыр сөз',
            'reg.password_placeholder' => 'Кеминде 6 белги',
            'reg.password_confirm' => 'Сыр сөздү кайталаңыз',
            'reg.submit' => 'Аккаунт түзүү',
            'reg.has_account' => 'Аккаунтуңуз барбы?',
            'reg.login_link' => 'Кирүү',

            // My events
            'my.eyebrow' => 'Жеке кабинет',
            'my.title' => 'Менин каттоолорум',
            'my.find_more' => 'Дагы табуу',
            'my.empty_title' => 'Азырынча каттоолоруңуз жок',
            'my.empty_text' => 'Каталогду ачып, катышкыңыз келген жакынкы иш-чараны тандаңыз.',
            'my.empty_cta' => 'Каталогго өтүү',
            'my.details_btn' => 'Кененирээк',
            'my.cancel_btn' => 'Жокко чыгаруу',
            'my.status_past' => 'Өттү',

            // Admin
            'admin.eyebrow' => 'Админ-панель',
            'admin.title' => 'Иш-чараларды башкаруу',
            'admin.create_btn' => 'Иш-чара түзүү',
            'admin.stat_total' => 'Бардык иш-чаралар',
            'admin.stat_regs' => 'Активдүү каттоолор',
            'admin.stat_cap' => 'Жалпы сыйымдуулук',
            'admin.filter_aria' => 'Админ-панелде иш-чараларды чыпкалоо жана издөө',
            'admin.filter_q_ph' => 'Аталышы, орду же уюштуруучу...',
            'admin.filter_status_label' => 'Абалы',
            'admin.filter_status_all' => 'Бардык иш-чаралар',
            'admin.filter_status_upcoming' => 'Алдыдагы',
            'admin.filter_status_past' => 'Өткөндөр',
            'admin.filter_avail_label' => 'Орундар',
            'admin.filter_avail_all' => 'Баары',
            'admin.filter_avail_open' => 'Бош орун бар',
            'admin.filter_avail_full' => 'Орун жок (толгон)',
            'admin.sort_popular' => 'Катышуучусу көптөр',
            'admin.empty_title' => 'Азырынча иш-чаралар жок',
            'admin.empty_text' => 'Каталогдо көрүнүп, каттоого ачык болушу үчүн биринчи иш-чараны түзүңүз.',
            'admin.empty_filtered_title' => 'Иш-чаралар табылган жок',
            'admin.empty_filtered_text' => 'Тандалган чыпкалар боюнча иш-чаралар жок. Издөө шарттарын өзгөртүп же тазалап көрүңүз.',
            'admin.col_event' => 'Иш-чара',
            'admin.col_category' => 'Категория',
            'admin.col_date' => 'Дата',
            'admin.col_regs' => 'Каттоолор',
            'admin.col_actions' => 'Аракеттер',
            'admin.btn_participants' => 'Катышуучулар',
            'admin.btn_edit' => 'Оңдоо',
            'admin.btn_delete' => 'Өчүрүү',
            'admin.confirm_delete' => 'Иш-чараны өчүрөсүзбү?',

            'form.back' => 'Админ-панелге кайтуу',
            'form.eyebrow_create' => 'Жаңы иш-чара',
            'form.eyebrow_edit' => 'Оңдоо',
            'form.title_create' => 'Иш-чара түзүү',
            'form.title_edit' => 'Иш-чараны оңдоо',
            'form.err_title' => 'Форманын толтурулушун текшериңиз',
            'form.name' => 'Иш-чаранын аталышы',
            'form.name_ph' => 'Мисалы: PHP 8 жана PDO боюнча воркшоп',
            'form.category' => 'Категория',
            'form.category_ph' => 'Иштеп чыгуу, Дизайн, Хакатон...',
            'form.date' => 'Күнү жана убактысы',
            'form.date_hint' => 'Алдыдагы күн гана (учурдагы убакыттан кеминде 1 саат кийин).',
            'form.location' => 'Өткөрүү орду',
            'form.location_ph' => '304-аудитория, Башкы корпус',
            'form.organizer' => 'Уюштуруучу',
            'form.organizer_ph' => 'Кафедра / Студклуб',
            'form.capacity' => 'Катышуучулардын чеги',
            'form.capacity_hint' => 'Минимум 20 катышуучу (максимум 100 000).',
            'form.description' => 'Сүрөттөмө',
            'form.description_ph' => 'Программа, спикерлер жана кошумча маалымат...',
            'form.poster' => 'Иш-чаранын постери (милдеттүү эмес)',
            'form.translations_toggle' => 'Котормолор (KY / TR)',
            'form.translations_badge' => 'Милдеттүү эмес',
            'form.translations_filled' => 'Толтурулган',
            'form.translations_hint' => 'Бош талаалар негизги текстти колдонот',
            'form.translations_ky_heading' => 'Кыргызча',
            'form.translations_tr_heading' => 'Türkçe',
            'form.translations_tabs_aria' => 'Котормо тили',
            'form.poster_loaded' => 'Учурдагы постер жүктөлгөн',
            'form.poster_keep' => 'Эски постерди сактоо үчүн төмөнкү талааны бош калтырыңыз.',
            'form.poster_alt' => 'Иш-чаранын учурдагы постери',
            'form.poster_hint' => 'Форматтар: JPG, PNG, WebP · 2 МБ чейин',
            'form.submit_create' => 'Жарыялоо',
            'form.submit_edit' => 'Өзгөртүүлөрдү сактоо',
            'form.cancel' => 'Жокко чыгаруу',

            'regs.eyebrow' => 'Катышуучулардын тизмеси',
            'regs.count_line' => 'Катталды:',
            'regs.found' => 'Табылды:',
            'regs.open_event' => 'Иш-чара барагын ачуу',
            'regs.filter_aria' => 'Катышуучуларды издөө',
            'regs.filter_q_label' => 'Катышуучуну издөө',
            'regs.filter_q_ph' => 'Аты-жөнү же email...',
            'regs.sort_newest' => 'Адегенде жаңылары',
            'regs.sort_oldest' => 'Адегенде мурункулары',
            'regs.sort_name_asc' => 'Аты боюнча (А–Я)',
            'regs.search_btn' => 'Табуу',
            'regs.empty_title' => 'Азырынча эч ким каттала элек',
            'regs.empty_text' => 'Колдонуучулар иш-чарага катталганда, алардын тизмеси ушул жерде чыгат.',
            'regs.empty_filtered_title' => 'Катышуучулар табылган жок',
            'regs.empty_filtered_text' => 'Сурооңуз боюнча дал келүүлөр жок. Издөөнү өзгөртүп же чыпканы тазалап көрүңүз.',
            'regs.reset_filter' => 'Чыпканы тазалоо',
            'regs.col_user' => 'Катышуучу',
            'regs.col_email' => 'Email',
            'regs.col_date' => 'Катталган күнү',

            // Errors & flash messages
            'err.404_title' => 'Барак табылган жок (404)',
            'err.404_msg' => 'Суралган багыт жок.',
            'err.500_title' => 'Сервердин ички катасы',
            'err.500_msg' => 'Сурамды иштетүү мүмкүн болгон жок. Маалымат базасына туташууну текшериңиз.',
            'flash.login_ok' => 'Аккаунтка ийгиликтүү кирдиңиз.',
            'flash.register_ok' => 'Каттоо аяктады. Кош келиңиз!',
            'flash.event_not_found' => 'Иш-чара табылган жок.',
            'flash.event_created' => 'Иш-чара ийгиликтүү түзүлдү.',
            'flash.event_updated' => 'Өзгөртүүлөр сакталды.',
            'flash.event_deleted' => 'Иш-чара өчүрүлдү.',
            'flash.invalid_method' => 'Уруксат берилбеген сурам ыкмасы.',
            'flash.logout_ok' => 'Аккаунттан чыктыңыз.',
            'flash.reg_canceled' => 'Каттоо жокко чыгарылды.',
            'flash.reg_not_found' => 'Каттоо табылган жок.',
            'flash.require_auth' => 'Улантуу үчүн аккаунтка кириңиз.',
            'flash.require_admin' => 'Кирүү уруксаты администраторлорго гана берилет.',

            'val.full_name' => 'Аты-жөнү 2ден 120 белгиге чейин болушу керек.',
            'val.email' => 'Туура email жазыңыз (150 белгиге чейин).',
            'val.email_taken' => 'Мындай email менен колдонуучу мурун катталган.',
            'val.password_min' => 'Сыр сөз кеминде 6 белгиден турушу керек.',
            'val.password_confirm' => 'Сыр сөздөр дал келбейт.',
            'val.login_empty' => 'Email жана сыр сөздү жазыңыз.',
            'val.login_invalid' => 'Email же сыр сөз туура эмес.',
            'val.event_title' => 'Аталышы 3төн 180 белгиге чейин болушу керек.',
            'val.event_category' => 'Категория 2ден 80 белгиге чейин болушу керек.',
            'val.event_date' => 'Өткөрүү күнүн жана убактысын туура көрсөтүңүз.',
            'val.event_date_future' => 'Иш-чаранын күнү келечекте болушу керек (учурдагы убакыттан кеминде 1 саат кийин).',
            'val.event_location' => 'Өткөрүү орду 2ден 255 белгиге чейин болушу керек.',
            'val.event_organizer' => 'Уюштуруучу 2ден 150 белгиге чейин болушу керек.',
            'val.event_capacity' => 'Сыйымдуулукту 20дан 100 000ге чейин көрсөтүңүз.',
            'val.event_desc' => 'Сүрөттөмө кеминде 10 белгиден турушу керек.',
            'val.upload_failed' => 'Сүрөт файлын жүктөө мүмкүн болгон жок.',
            'val.upload_size' => 'Сүрөттүн көлөмү 2 МБдан ашпашы керек.',
            'val.upload_invalid' => 'Жүктөлгөн файл туура эмес.',
            'val.upload_mime' => 'JPG, PNG же WebP сүрөттөрү гана кабыл алынат.',
            'val.upload_dir' => 'Жүктөө папкасын даярдоо мүмкүн болгон жок.',
            'val.upload_save' => 'Файлды серверге сактоодо ката кетти.',
            'reg_srv.invalid' => 'Каттоо маалыматтары туура эмес.',
            'reg_srv.not_found' => 'Иш-чара табылган жок.',
            'reg_srv.past' => 'Өтүп кеткен иш-чарага катталууга болбойт.',
            'reg_srv.duplicate' => 'Сиз бул иш-чарага мурун эле катталгансыз.',
            'reg_srv.full' => 'Иш-чарага бош орундар калган жок.',
            'reg_srv.ok' => 'Иш-чарага ийгиликтүү катталдыңыз.',
        ],

        'tr' => [
            // Navigation & layout
            'nav.aria_main' => 'Ana gezinme',
            'nav.aria_quick' => 'Hızlı gezinme',
            'nav.lang_label' => 'Dil seçimi',
            'nav.home' => 'Ana Sayfa',
            'nav.events' => 'Etkinlikler',
            'nav.catalog' => 'Katalog',
            'nav.my_events' => 'Kayıtlarım',
            'nav.records_short' => 'Kayıtlar',
            'nav.admin' => 'Yönetici Paneli',
            'nav.admin_short' => 'Yönetim',
            'nav.login' => 'Giriş Yap',
            'nav.register' => 'Kayıt Ol',
            'nav.logout' => 'Çıkış Yap',
            'footer.copyright' => '© {year} EventTracker · Eğitim Projesi (PHP 8 + MySQL)',

            // Page titles
            'title.home' => 'Ana Sayfa — EventTracker',
            'title.events' => 'Etkinlik Kataloğu — EventTracker',
            'title.event' => '{title} — EventTracker',
            'title.login' => 'Giriş Yap — EventTracker',
            'title.register' => 'Kayıt Ol — EventTracker',
            'title.my_events' => 'Kayıtlarım — EventTracker',
            'title.admin' => 'Yönetici Paneli — EventTracker',
            'title.admin_create' => 'Etkinlik Oluştur — EventTracker',
            'title.admin_edit' => 'Etkinliği Düzenle — EventTracker',
            'title.admin_regs' => 'Katılımcılar: {title} — EventTracker',

            // Home
            'home.eyebrow' => 'Üniversite Takvimi',
            'home.hero_title' => 'Etkinlikler, seminerler ve atölyeler tek bir yerde.',
            'home.hero_subtitle' => 'Kampüsteki açık etkinlikleri keşfedin, birkaç tıklamayla yerinizi ayırtın ve kayıtlarınızı kolayca yönetin.',
            'home.cta_catalog' => 'Kataloğa Bak',
            'home.cta_register' => 'Hesap Oluştur',
            'home.upcoming_eyebrow' => 'Yaklaşan Tarihler',
            'home.upcoming_title' => 'Yakında Başlıyor',
            'home.all_events' => 'Tüm etkinlikler →',
            'home.empty_title' => 'Henüz etkinlik yok',
            'home.empty_text' => 'Yakında yaklaşan etkinlikler burada görünecek. Daha sonra genel kataloğa göz atabilirsiniz.',
            'home.empty_cta' => 'Kataloğu Aç',

            // Common event labels
            'event.participants_count' => '{registered} / {capacity} katılımcı',
            'event.seats_none' => 'Yer kalmadı',
            'event.status_past' => 'Tamamlandı',
            'event.details_btn' => 'Detaylar',

            // Events catalog
            'events.eyebrow' => 'Program',
            'events.title' => 'Etkinlik Kataloğu',
            'events.found' => 'Bulunan: {count}',
            'events.search_aria' => 'Etkinlik arama ve filtreleme',
            'events.search_label' => 'Ara',
            'events.search_placeholder' => 'Başlık, açıklama veya konum...',
            'events.category_label' => 'Kategori',
            'events.category_all' => 'Tüm kategoriler',
            'events.sort_label' => 'Sıralama',
            'events.sort_date_asc' => 'Önce en yakınlar',
            'events.sort_date_desc' => 'Önce en geçler',
            'events.sort_title_asc' => 'Ada göre (A–Z)',
            'events.apply' => 'Uygula',
            'events.reset' => 'Sıfırla',
            'events.empty_title' => 'Etkinlik bulunamadı',
            'events.empty_query' => '«{q}» araması için sonuç bulunamadı. Filtreleri değiştirmeyi veya aramayı sıfırlamayı deneyin.',
            'events.empty_default' => 'Seçilen kriterlere uygun etkinlik yok. Filtreleri değiştirmeyi deneyin.',
            'events.reset_filters' => 'Filtreleri Sıfırla',

            // Event details
            'details.back' => 'Kataloğa dön',
            'details.sidebar_aria' => 'Detaylar ve kayıt',
            'details.date_time' => 'Tarih ve saat',
            'details.location' => 'Konum',
            'details.organizer' => 'Düzenleyen',
            'details.participants' => 'Katılımcılar',
            'details.closed_badge' => 'Boş yer kalmadı',
            'details.closed_text' => '{capacity} katılımcı sınırına ulaşıldı.',
            'details.closed_btn' => 'Kayıt kapalı',
            'details.guest_title' => 'Etkinliğe Katılım',
            'details.guest_text_limited' => 'Yer ayırtmak için hesabınıza giriş yapın. {seats}.',
            'details.guest_btn' => 'Kayıt için giriş yap',
            'details.registered_badge' => 'Bu etkinliğe kayıtlısınız',
            'details.registered_text' => 'Etkinlik «Kayıtlarım» sayfanıza eklendi.',
            'details.cancel_btn' => 'Kaydı İptal Et',
            'details.open_title' => 'Katılım Açık',
            'details.open_text_limited' => '{seats}. Yeriniz profilinize anında tanımlanır.',
            'details.register_btn' => 'Etkinliğe Kayıt Ol',
            'details.past_registered_badge' => 'Bu etkinliğe katıldınız',
            'details.past_registered_text' => 'Etkinlik sona erdi, kayıt değişikliği yapılamaz.',
            'details.past_badge' => 'Etkinlik tamamlandı',
            'details.past_title' => 'Kayıt kapalı',
            'details.past_text' => 'Bu etkinlik geçmişte kaldığı için kayıt alınmamaktadır.',
            'details.past_btn' => 'Etkinlik tamamlandı',

            // Auth
            'login.eyebrow' => 'Yetkilendirme',
            'login.title' => 'Hesaba Giriş',
            'login.subtitle' => 'Kayıt olurken belirlediğiniz e-posta ve şifreyi kullanın.',
            'login.err_title' => 'Giriş yapılamadı',
            'login.email' => 'E-posta',
            'login.password' => 'Şifre',
            'login.password_placeholder' => 'Şifrenizi girin',
            'login.submit' => 'Giriş Yap',
            'login.no_account' => 'Henüz hesabınız yok mu?',
            'login.register_link' => 'Kayıt Ol',

            'reg.eyebrow' => 'Yeni Profil',
            'reg.title' => 'Kayıt Ol',
            'reg.subtitle' => 'Etkinliklere katılmak için bir katılımcı hesabı oluşturun.',
            'reg.err_title' => 'Form alanlarını kontrol edin',
            'reg.full_name' => 'Ad ve Soyad',
            'reg.full_name_placeholder' => 'Alina Sadıkova',
            'reg.email' => 'E-posta',
            'reg.password' => 'Şifre',
            'reg.password_placeholder' => 'En az 6 karakter',
            'reg.password_confirm' => 'Şifreyi tekrarlayın',
            'reg.submit' => 'Hesap Oluştur',
            'reg.has_account' => 'Zaten hesabınız var mı?',
            'reg.login_link' => 'Giriş Yap',

            // My events
            'my.eyebrow' => 'Kişisel Alan',
            'my.title' => 'Kayıtlarım',
            'my.find_more' => 'Daha fazla bul',
            'my.empty_title' => 'Henüz kaydınız yok',
            'my.empty_text' => 'Kataloğu açın ve katılmak istediğiniz yaklaşan bir etkinliği seçin.',
            'my.empty_cta' => 'Kataloğa Git',
            'my.details_btn' => 'Detaylar',
            'my.cancel_btn' => 'Kaydı İptal Et',
            'my.status_past' => 'Geçti',

            // Admin
            'admin.eyebrow' => 'Yönetici Paneli',
            'admin.title' => 'Etkinlik Yönetimi',
            'admin.create_btn' => 'Etkinlik Oluştur',
            'admin.stat_total' => 'Toplam etkinlik',
            'admin.stat_regs' => 'Aktif kayıt',
            'admin.stat_cap' => 'Toplam kontenjan',
            'admin.filter_aria' => 'Yönetici panelinde etkinlik arama ve filtreleme',
            'admin.filter_q_ph' => 'Başlık, konum veya düzenleyen...',
            'admin.filter_status_label' => 'Durum',
            'admin.filter_status_all' => 'Tüm etkinlikler',
            'admin.filter_status_upcoming' => 'Yaklaşan',
            'admin.filter_status_past' => 'Geçmiş',
            'admin.filter_avail_label' => 'Kontenjan',
            'admin.filter_avail_all' => 'Tümü',
            'admin.filter_avail_open' => 'Boş yer var',
            'admin.filter_avail_full' => 'Dolu',
            'admin.sort_popular' => 'En çok katılımcı',
            'admin.empty_title' => 'Henüz etkinlik yok',
            'admin.empty_text' => 'Katalogda görünmesi ve kayıtlara açılması için ilk etkinliği oluşturun.',
            'admin.empty_filtered_title' => 'Etkinlik bulunamadı',
            'admin.empty_filtered_text' => 'Seçilen filtrelere uygun etkinlik yok. Arama koşullarını değiştirin veya sıfırlayın.',
            'admin.col_event' => 'Etkinlik',
            'admin.col_category' => 'Kategori',
            'admin.col_date' => 'Tarih',
            'admin.col_regs' => 'Kayıtlar',
            'admin.col_actions' => 'İşlemler',
            'admin.btn_participants' => 'Katılımcılar',
            'admin.btn_edit' => 'Düzenle',
            'admin.btn_delete' => 'Sil',
            'admin.confirm_delete' => 'Etkinlik silinsin mi?',

            'form.back' => 'Yönetici paneline dön',
            'form.eyebrow_create' => 'Yeni Etkinlik',
            'form.eyebrow_edit' => 'Düzenleme',
            'form.title_create' => 'Etkinlik Oluştur',
            'form.title_edit' => 'Etkinliği Düzenle',
            'form.err_title' => 'Form alanlarını kontrol edin',
            'form.name' => 'Etkinlik adı',
            'form.name_ph' => 'Örn: PHP 8 ve PDO Atölyesi',
            'form.category' => 'Kategori',
            'form.category_ph' => 'Geliştirme, Tasarım, Hackathon...',
            'form.date' => 'Tarih ve saat',
            'form.date_hint' => 'Yalnızca gelecek tarih (şu andan en az 1 saat sonra).',
            'form.location' => 'Konum',
            'form.location_ph' => 'Derslik 304, Ana Bina',
            'form.organizer' => 'Düzenleyen',
            'form.organizer_ph' => 'Bölüm / Öğrenci Kulübü',
            'form.capacity' => 'Katılımcı sınırı',
            'form.capacity_hint' => 'En az 20 katılımcı (en fazla 100 000).',
            'form.description' => 'Açıklama',
            'form.description_ph' => 'Program, konuşmacılar ve katılım detayları...',
            'form.poster' => 'Etkinlik afişi (isteğe bağlı)',
            'form.translations_toggle' => 'Çeviriler (KY / TR)',
            'form.translations_badge' => 'İsteğe bağlı',
            'form.translations_filled' => 'Dolduruldu',
            'form.translations_hint' => 'Boş alanlar ana metni kullanır',
            'form.translations_ky_heading' => 'Кыргызча',
            'form.translations_tr_heading' => 'Türkçe',
            'form.translations_tabs_aria' => 'Çeviri dili',
            'form.poster_loaded' => 'Mevcut afiş yüklü',
            'form.poster_keep' => 'Mevcut afişi korumak için aşağıdaki alanı boş bırakın.',
            'form.poster_alt' => 'Mevcut etkinlik afişi',
            'form.poster_hint' => 'Biçimler: JPG, PNG, WebP · maks. 2 MB',
            'form.submit_create' => 'Etkinliği Yayınla',
            'form.submit_edit' => 'Değişiklikleri Kaydet',
            'form.cancel' => 'İptal',

            'regs.eyebrow' => 'Katılımcı Listesi',
            'regs.count_line' => 'Kayıtlı:',
            'regs.found' => 'Bulunan:',
            'regs.open_event' => 'Etkinlik sayfasını aç',
            'regs.filter_aria' => 'Katılımcı arama',
            'regs.filter_q_label' => 'Katılımcı ara',
            'regs.filter_q_ph' => 'Ad veya e-posta...',
            'regs.sort_newest' => 'Önce yeniler',
            'regs.sort_oldest' => 'Önce eskiler',
            'regs.sort_name_asc' => 'Ada göre (A–Z)',
            'regs.search_btn' => 'Ara',
            'regs.empty_title' => 'Henüz kimse kayıt olmadı',
            'regs.empty_text' => 'Kullanıcılar etkinliğe kayıt olduğunda listeleri burada görünecektir.',
            'regs.empty_filtered_title' => 'Katılımcı bulunamadı',
            'regs.empty_filtered_text' => 'Aramanızla eşleşen kayıt yok. Aramayı değiştirin veya filtreyi sıfırlayın.',
            'regs.reset_filter' => 'Filtreyi Sıfırla',
            'regs.col_user' => 'Katılımcı',
            'regs.col_email' => 'E-posta',
            'regs.col_date' => 'Kayıt tarihi',

            // Errors & flash messages
            'err.404_title' => 'Sayfa bulunamadı (404)',
            'err.404_msg' => 'İstenen rota mevcut değil.',
            'err.500_title' => 'Sunucu iç hatası',
            'err.500_msg' => 'İstek işlenemedi. Veritabanı bağlantısını kontrol edin.',
            'flash.login_ok' => 'Hesaba başarıyla giriş yaptınız.',
            'flash.register_ok' => 'Kayıt tamamlandı. Hoş geldiniz!',
            'flash.event_not_found' => 'Etkinlik bulunamadı.',
            'flash.event_created' => 'Etkinlik başarıyla oluşturuldu.',
            'flash.event_updated' => 'Değişiklikler kaydedildi.',
            'flash.event_deleted' => 'Etkinlik silindi.',
            'flash.invalid_method' => 'Geçersiz istek yöntemi.',
            'flash.logout_ok' => 'Hesaptan çıkış yaptınız.',
            'flash.reg_canceled' => 'Kayıt iptal edildi.',
            'flash.reg_not_found' => 'Kayıt bulunamadı.',
            'flash.require_auth' => 'Devam etmek için hesabınıza giriş yapın.',
            'flash.require_admin' => 'Erişim yalnızca yöneticilere açıktır.',

            'val.full_name' => 'Ad ve soyad 2 ile 120 karakter arasında olmalıdır.',
            'val.email' => 'Geçerli bir e-posta adresi girin (en fazla 150 karakter).',
            'val.email_taken' => 'Bu e-posta adresiyle kayıtlı bir kullanıcı zaten var.',
            'val.password_min' => 'Şifre en az 6 karakter olmalıdır.',
            'val.password_confirm' => 'Şifreler eşleşmiyor.',
            'val.login_empty' => 'E-posta ve şifre girin.',
            'val.login_invalid' => 'E-posta veya şifre hatalı.',
            'val.event_title' => 'Başlık 3 ile 180 karakter arasında olmalıdır.',
            'val.event_category' => 'Kategori 2 ile 80 karakter arasında olmalıdır.',
            'val.event_date' => 'Geçerli bir tarih ve saat belirtin.',
            'val.event_date_future' => 'Etkinlik tarihi gelecekte olmalıdır (şu andan en az 1 saat sonra).',
            'val.event_location' => 'Konum 2 ile 255 karakter arasında olmalıdır.',
            'val.event_organizer' => 'Düzenleyen 2 ile 150 karakter arasında olmalıdır.',
            'val.event_capacity' => 'Kontenjan 20 ile 100 000 arasında olmalıdır.',
            'val.event_desc' => 'Açıklama en az 10 karakter olmalıdır.',
            'val.upload_failed' => 'Görsel dosyası yüklenemedi.',
            'val.upload_size' => 'Görsel boyutu 2 MB’ı aşmamalıdır.',
            'val.upload_invalid' => 'Geçersiz yüklenen dosya.',
            'val.upload_mime' => 'Yalnızca JPG, PNG veya WebP görselleri kabul edilir.',
            'val.upload_dir' => 'Yükleme klasörü hazırlanamadı.',
            'val.upload_save' => 'Dosya sunucuya kaydedilirken hata oluştu.',
            'reg_srv.invalid' => 'Kayıt için geçersiz veriler.',
            'reg_srv.not_found' => 'Etkinlik bulunamadı.',
            'reg_srv.past' => 'Geçmiş bir etkinliğe kayıt olunamaz.',
            'reg_srv.duplicate' => 'Bu etkinliğe zaten kayıtlısınız.',
            'reg_srv.full' => 'Etkinlikte boş yer kalmadı.',
            'reg_srv.ok' => 'Etkinliğe başarıyla kayıt oldunuz.',
        ],
    ];

    return $catalog;
}

/**
 * Translates a UI key for the current language with {placeholder} interpolation.
 */
function t(string $key, array $params = []): string
{
    $catalog = i18n_catalog();
    $lang = current_lang();
    $text = $catalog[$lang][$key] ?? $catalog['ru'][$key] ?? $key;

    foreach ($params as $name => $value) {
        $text = str_replace('{' . $name . '}', (string) $value, $text);
    }

    return $text;
}

/**
 * Maps standard Russian seed categories to localized display labels while keeping DB values unchanged.
 */
function translate_category(string $category): string
{
    $map = [
        'Разработка' => ['ky' => 'Иштеп чыгуу', 'tr' => 'Geliştirme'],
        'Дизайн' => ['ky' => 'Дизайн', 'tr' => 'Tasarım'],
        'Хакатон' => ['ky' => 'Хакатон', 'tr' => 'Hackathon'],
        'Карьера' => ['ky' => 'Карьера', 'tr' => 'Kariyer'],
        'Воркшоп' => ['ky' => 'Воркшоп', 'tr' => 'Atölye'],
        'Митап' => ['ky' => 'Митап', 'tr' => 'Buluşma'],
    ];

    $lang = current_lang();
    if ($lang === 'ru') {
        return $category;
    }

    return $map[$category][$lang] ?? $category;
}

/**
 * Formats MySQL datetime into localized readable date ('18 дек, 18:30' / '18 Ara 2026, 18:30').
 */
function format_event_date(?string $rawDate, bool $withYear = false): string
{
    if ($rawDate === null || trim($rawDate) === '') {
        return '';
    }
    $timestamp = strtotime($rawDate);
    if ($timestamp === false) {
        return $rawDate;
    }

    $monthsByLang = [
        'ru' => [1 => 'янв', 'фев', 'мар', 'апр', 'май', 'июн', 'июл', 'авг', 'сен', 'окт', 'ноя', 'дек'],
        'ky' => [1 => 'үчт', 'бир', 'жал', 'чын', 'буг', 'кул', 'тек', 'баш', 'аяк', 'тог', 'жет', 'беш'],
        'tr' => [1 => 'Oca', 'Şub', 'Mar', 'Nis', 'May', 'Haz', 'Tem', 'Ağu', 'Eyl', 'Eki', 'Kas', 'Ara'],
    ];
    $lang = current_lang();
    $months = $monthsByLang[$lang] ?? $monthsByLang['ru'];

    $day = date('d', $timestamp);
    $month = $months[(int) date('n', $timestamp)] ?? date('m', $timestamp);
    $time = date('H:i', $timestamp);

    if ($withYear) {
        return $day . ' ' . $month . ' ' . date('Y', $timestamp) . ', ' . $time;
    }

    return $day . ' ' . $month . ', ' . $time;
}

function format_event_short_date(?string $rawDate): string
{
    if ($rawDate === null || trim($rawDate) === '') {
        return '';
    }
    $timestamp = strtotime($rawDate);
    if ($timestamp === false) {
        return $rawDate;
    }

    $monthsByLang = [
        'ru' => [1 => 'янв', 'фев', 'мар', 'апр', 'май', 'июн', 'июл', 'авг', 'сен', 'окт', 'ноя', 'дек'],
        'ky' => [1 => 'үчт', 'бир', 'жал', 'чын', 'буг', 'кул', 'тек', 'баш', 'аяк', 'тог', 'жет', 'беш'],
        'tr' => [1 => 'Oca', 'Şub', 'Mar', 'Nis', 'May', 'Haz', 'Tem', 'Ağu', 'Eyl', 'Eki', 'Kas', 'Ara'],
    ];
    $lang = current_lang();
    $months = $monthsByLang[$lang] ?? $monthsByLang['ru'];

    return date('d', $timestamp) . ' ' . ($months[(int) date('n', $timestamp)] ?? date('m', $timestamp));
}

/**
 * @return array{day: string, month: string}
 */
function format_event_day_month(?string $rawDate): array
{
    if ($rawDate === null || trim($rawDate) === '') {
        return ['day' => '--', 'month' => '---'];
    }
    $timestamp = strtotime($rawDate);
    if ($timestamp === false) {
        return ['day' => '--', 'month' => '---'];
    }

    $monthsUpperByLang = [
        'ru' => [1 => 'ЯНВ', 'ФЕВ', 'МАР', 'АПР', 'МАЙ', 'ИЮН', 'ИЮЛ', 'АВГ', 'СЕН', 'ОКТ', 'НОЯ', 'ДЕК'],
        'ky' => [1 => 'ҮЧТ', 'БИР', 'ЖАЛ', 'ЧЫН', 'БУГ', 'КУЛ', 'ТЕК', 'БАШ', 'АЯК', 'ТОГ', 'ЖЕТ', 'БЕШ'],
        'tr' => [1 => 'OCA', 'ŞUB', 'MAR', 'NİS', 'MAY', 'HAZ', 'TEM', 'AĞU', 'EYL', 'EKİ', 'KAS', 'ARA'],
    ];
    $lang = current_lang();
    $months = $monthsUpperByLang[$lang] ?? $monthsUpperByLang['ru'];

    return [
        'day' => date('d', $timestamp),
        'month' => $months[(int) date('n', $timestamp)] ?? date('m', $timestamp),
    ];
}

function format_seats_left_i18n(int $left): string
{
    if ($left <= 0) {
        return t('event.seats_none');
    }

    $lang = current_lang();
    if ($lang === 'ky') {
        return $left . ' орун калды';
    }
    if ($lang === 'tr') {
        return $left . ' yer kaldı';
    }

    $mod10 = $left % 10;
    $mod100 = $left % 100;
    if ($mod10 === 1 && $mod100 !== 11) {
        return 'Осталось ' . $left . ' место';
    }
    if ($mod10 >= 2 && $mod10 <= 4 && ($mod100 < 12 || $mod100 > 14)) {
        return 'Осталось ' . $left . ' места';
    }
    return 'Осталось ' . $left . ' мест';
}

/**
 * Translates seeded event fields (title, location, organizer_name, description) for KY/TR display.
 * Custom admin-created events and 'ru' mode return the original row unchanged.
 */
function localize_event(array $event): array
{
    $lang = current_lang();
    if ($lang === 'ru') {
        return $event;
    }

    static $translations = [
        'Осенний PHP-митап: Безопасность веб-приложений' => [
            'ky' => [
                'title' => 'Күзгү PHP-митап: Веб-тиркемелердин коопсуздугу',
                'location' => '304-аудитория, Башкы корпус',
                'organizer_name' => 'ПИ кафедрасы',
                'description' => 'SQL-инъекциялардан, XSS чабуулдарынан жана авторизация каталарынан PHP тиркемелерин коргоо боюнча практикалык митап.',
            ],
            'tr' => [
                'title' => 'Sonbahar PHP Buluşması: Web Uygulama Güvenliği',
                'location' => 'Derslik 304, Ana Bina',
                'organizer_name' => 'Yazılım Mühendisliği Bölümü',
                'description' => 'PHP uygulamalarını SQL enjeksiyonu, XSS ve yetkilendirme açıklarından koruma üzerine gerçek örneklerle pratik buluşma.',
            ],
        ],
        'Архитектура веб-приложений на PHP 8' => [
            'ky' => [
                'title' => 'PHP 8 веб-тиркемелеринин архитектурасы',
                'location' => '304-аудитория, Башкы корпус',
                'organizer_name' => 'ПИ кафедрасы',
                'description' => 'Маршрутташтыруу ыкмаларын, ORM жок PDO менен иштөөнү, сервис катмарын бөлүүнү жана XSS менен SQL-инъекциялардан коргоону талдайбыз.',
            ],
            'tr' => [
                'title' => 'PHP 8 Web Uygulama Mimarisi',
                'location' => 'Derslik 304, Ana Bina',
                'organizer_name' => 'Yazılım Mühendisliği Bölümü',
                'description' => 'Yönlendirme kalıplarını, ORM olmadan PDO kullanımını, servis katmanı izolasyonunu ve XSS ile SQL enjeksiyonuna karşı korumayı inceleyeceğiz.',
            ],
        ],
        'Минимализм в интерфейсах: разбор HIG' => [
            'ky' => [
                'title' => 'Интерфейстеги минимализм: HIG талдоосу',
                'location' => 'B2 дизайн-студиясы',
                'organizer_name' => 'Продуктук дизайн клубу',
                'description' => 'Ашыкча элементтерсиз боштуктар, типографика, таблицалык сандар жана монохромдук контраст аркылуу визуалдык иерархия куруу.',
            ],
            'tr' => [
                'title' => 'Arayüzlerde Minimalizm: HIG İncelemesi',
                'location' => 'Tasarım Stüdyosu B2',
                'organizer_name' => 'Ürün Tasarımı Kulübü',
                'description' => 'Görsel gürültü olmadan boşluklar, tipografi, hizalı sayılar ve monokrom kontrast ile görsel hiyerarşi kurma yöntemleri.',
            ],
        ],
        'Камерный воркшоп по UX-тестированию' => [
            'ky' => [
                'title' => 'UX-тестирлөө боюнча чакан воркшоп',
                'location' => 'UX лабораториясы 204',
                'organizer_name' => 'UX Guild Campus',
                'description' => '2 катышуучудан турган чакан топто колдонуучу сценарийлерин жана админ-панель интерфейстерин практикалык талдоо.',
            ],
            'tr' => [
                'title' => 'UX Testleri Üzerine Butik Atölye',
                'location' => 'UX Laboratuvarı 204',
                'organizer_name' => 'UX Guild Campus',
                'description' => '2 kişilik küçük grupta kullanıcı senaryoları ve yönetici paneli arayüzlerinin uygulamalı olarak incelenmesi.',
            ],
        ],
        'Хакатон OpenCampus 2026' => [
            'ky' => [
                'title' => 'OpenCampus 2026 хакатону',
                'location' => 'Жыйындар залы',
                'organizer_name' => 'Студенттик IT-клуб',
                'description' => 'Кампус үчүн санарип сервистерди түзүү боюнча 48 сааттык командалык марафон. Командада 3 адамга чейин.',
            ],
            'tr' => [
                'title' => 'OpenCampus 2026 Hackathonu',
                'location' => 'Konferans Salonu',
                'organizer_name' => 'Öğrenci BT Kulübü',
                'description' => 'Kampüs için dijital servisler geliştirmeye yönelik 48 saatlik takım maratonu. En fazla 3 kişilik takımlar.',
            ],
        ],
        'Воркшоп по SQL и индексам MySQL' => [
            'ky' => [
                'title' => 'SQL жана MySQL индекстери боюнча воркшоп',
                'location' => 'МБ лабораториясы 210',
                'organizer_name' => 'DataCraft Lab',
                'description' => 'Чыныгы таблицаларда сурамдарды тездетүү, тышкы ачкычтарды долбоорлоо, курама индекстер жана EXPLAIN талдоосу боюнча практика.',
            ],
            'tr' => [
                'title' => 'SQL ve MySQL İndeksleri Atölyesi',
                'location' => 'Veritabanı Lab 210',
                'organizer_name' => 'DataCraft Lab',
                'description' => 'Gerçek tablolar üzerinde sorgu optimizasyonu, yabancı anahtar tasarımı, bileşik indeksler ve EXPLAIN analizi uygulaması.',
            ],
        ],
        'Вечер продуктового дизайна и портфолио' => [
            'ky' => [
                'title' => 'Продуктук дизайн жана портфолио кечеси',
                'location' => '«Точка» коворкинги',
                'organizer_name' => 'Студенттик студия',
                'description' => 'Тажрыйбалуу дизайнерлер менен бирге студенттик портфолиолорду, адаптивдик торчолорду жана дизайн-системаларды ачык талдоо.',
            ],
            'tr' => [
                'title' => 'Ürün Tasarımı ve Portfolyo Akşamı',
                'location' => 'Toçka Ortak Çalışma Alanı',
                'organizer_name' => 'Öğrenci Tasarım Stüdyosu',
                'description' => 'Deneyimli tasarımcılarla birlikte öğrenci portfolyolarının, duyarlı ızgaraların ve tasarım sistemlerinin açık incelemesi.',
            ],
        ],
        'Карьерный форум разработчиков 2027' => [
            'ky' => [
                'title' => 'Иштеп чыгуучулардын карьера форуму 2027',
                'location' => 'Конференц-холл А',
                'organizer_name' => 'Карьера борбору',
                'description' => 'Жергиликтүү IT-компаниялардын тимлиддери менен жолугушуу, мок-маектешүүлөр, резюме талдоо жана студенттер үчүн стажировкалар.',
            ],
            'tr' => [
                'title' => 'Geliştirici Kariyer Forumu 2027',
                'location' => 'Konferans Salonu A',
                'organizer_name' => 'Kariyer Merkezi',
                'description' => 'Yerel BT şirketlerinin takım liderleriyle buluşma, deneme mülakatları, özgeçmiş incelemesi ve öğrenciler için açık staj imkanları.',
            ],
        ],
    ];

    $key = (string) ($event['title'] ?? '');
    $seedMap = $translations[$key][$lang] ?? [];
    foreach (['title', 'location', 'organizer_name', 'description'] as $field) {
        $dbTranslation = trim((string) ($event[$field . '_' . $lang] ?? ''));
        if ($dbTranslation !== '') {
            $event[$field] = $dbTranslation;
        } elseif (isset($seedMap[$field])) {
            $event[$field] = $seedMap[$field];
        }
    }

    return $event;
}
