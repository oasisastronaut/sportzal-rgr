# Розрахунково-графічна робота — Спортзал

Славін Богдан, група КІ-251

## Опис

Вебсистема для керування спортивним залом на базі PHP, MySQL та Docker.

## Запуск

```bash
cp .env.example .env
docker compose up -d --build
docker compose ps
```

Сайт: http://localhost:8083

## Облікові записи

| Роль | Логін | Пароль |
|---|---|---|
| Адміністратор | admin | AdminDemo2026! |
| Клієнт | client | ClientDemo2026! |
| Тренер | trainer | TrainerDemo2026! |

## Таблиці БД

clients, trainers, halls, membership_types, memberships, classes, enrollments, visits, payments, web_accounts.

## Реалізовано

- CRUD, пошук, пагінація та JOIN.
- Автентифікація та розмежування ролей.
- Валідація, захист від SQL-ін’єкцій, XSS та CSRF.
- Транзакції та rollback.
- Аналітика та експорт CSV.
- Резервне копіювання та перевірка відновлення БД.

## Перевірка

```bash
python tests/smoke_test.py http://localhost:8083
bash scripts/check_db_permissions.sh
bash scripts/backup.sh
bash scripts/verify_backup.sh
```

Результат: 32 з 32 перевірок успішно пройдено.

## Скриншоти

### Панель адміністратора

![Панель адміністратора](docs/screenshots/admin.png)

### Звіти та аналітика

![Звіти та аналітика](docs/screenshots/analytics.png)

### Кабінет клієнта

![Кабінет клієнта](docs/screenshots/client.png)
