# ***Спортзал — розрахунково-графічна робота***

Славін Богдан, група КІ-251

Вебсистема для керування спортивним залом на основі всих лр: облік клієнтів, тренерів, залів, абонементів, занять, записів, відвідувань і платежів.

## **Запуск (Git Bash / WSL)**

Потрібен Docker Desktop з Docker Compose.

```bash
cp .env.example .env
docker compose up -d --build
docker compose ps
```

Сайт: http://localhost:8083/. MySQL доступний лише в мережі Compose. Схема й тестові дані завантажуються автоматично в новий том. Порт можна змінити через WEB\_PORT у .env.

Демонстраційні облікові записи:

|Логін|Пароль|Роль|
|-|-|-|
|admin|AdminDemo2026!|Адміністратор|
|client|ClientDemo2026!|Клієнт|
|trainer|TrainerDemo2026!|Тренер|

Гість переглядає розклад і діючі типи абонементів. Клієнт реєструється, записується на заняття, скасовує власний запис і бачить власну історію. Тренер переглядає свої заняття й відмічає присутність. Адміністратор керує всіма 9 бізнес-таблицями, переглядає аналітику та CSV.

Для запуску з нуля потрібен новий том. Для скидання лише цього навчального проєкту: `docker compose down -v`видаляє його дані, потім повторно запустити. Для реальної експлуатації змінити демонстраційні паролі, увімкнути HTTPS та налаштувати окреме керування обліковими записами.

## **Схема БД**

```mermaid
erDiagram
    CLIENTS || MEMBERSHIPS : має
    MEMBERSHIP\\\_TYPES || MEMBERSHIPS : визначає
    TRAINERS || CLASSES : проводить
    HALLS  CLASSES : містить
    CLIENTS  ENROLLMENTS : записується
    CLASSES  ENROLLMENTS : має
    CLIENTS  VISITS : здійснює
    CLASSES VISITS : повязане
    CLIENTS PAYMENTS : здійснює
    MEMBERSHIPS PAYMENTS : оплачується
    CLIENTS  WEB\\\_ACCOUNTS : обліковка
    TRAINERS WEB\\\_ACCOUNTS : обліковка
```

Таблиці: clients, trainers, halls, membership\_types, memberships, classes, enrollments, visits, payments; web\_accounts — облікові записи. Схема: db/init/01\_schema.sql, db/init/04\_accounts.sql. Дані з ЛР № 2–3: db/init/02\_data.sql, db/init/03\_data.sql.

## **Реалізовано**

\-CRUD, JOIN, пошук і пагінація (10 записів), списки зовнішніх ключів.

\-PDO з нативними підготовленими запитами, UTF-8, серверна валідація, обробка дублювання та FK.

\-HTML-екранування, CSRF-токени, Post/Redirect/Get, HttpOnly + SameSite, заголовки захисту, ротація сесії.

\-Транзакції: видалення залежних записів із rollback, реєстрація і запис на заняття.

\-Користувач app має SELECT / INSERT / UPDATE / DELETE лише на demo; окремий backup з правом читати БД.

Покращення РГР: автентифікація та ролі, аналітика з фільтрацією за періодом, експорт платежів у CSV, резервне копіювання та перевірка відновлення.

## **Перевірка**

```bash
# PHP-синтаксис у контейнері
MSYS\\\_NO\\\_PATHCONV=1 docker compose exec -T web sh -c 'find /var/www/html /var/www/src -name "\\\*.php" -exec php -l {} \\\\;'
# Локальні функціональні та безпекові перевірки
python tests/smoke\\\_test.py http://localhost:8083
# Мінімальні привілеї: перевірка DROP лише на тимчасовій тестовій таблиці
bash scripts/check\\\_db\\\_permissions.sh
# Резервна копія та відновлення у тимчасову БД
bash scripts/backup.sh
bash scripts/verify\\\_backup.sh
```

Перевірка копії порівнює кількість рядків зі станом поточної БД; між створенням копії та перевіркою не змінюйте дані. Архіви backups/ і результати reports/ не комітяться, .env також виключено.

## 

