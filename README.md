# **Спортзал CRUD-система, лабораторна робота № 4**

# **Славін Богдан, група КІ-251**



## Опис застосунку

Веб-застосунок для керування базою даних спортивного залу: клієнти, тренери, зали, типи абонементів,

абонементи, заняття, записи на заняття, відвідування та платежі.



## Запуск

```bash
cp .env.example .env
docker compose up -d --build
```

Сайт лаби: http://localhost:8080/

Перестворити бд з 0: `docker compose down -v`, потім знову `docker compose up -d --build`.



## Таблиці БД

clients, trainers, halls, membership\_types, memberships, classes, enrollments, visits, payments

схема й дані — у db/init/.



## Реалізовано

CRUD для всіх 9 таблиць.

Випадаючі списки для зовнішніх ключів; форма запису на заняття.

Захист: підготовлені запити (SQL-ін'єкції), `h()` / htmlspecialchars (XSS), CSRF-токени,

серверна валідація, обробка помилок БД, Post/Redirect/Get + flash-повідомлення.

Транзакції: каскадне видалення клієнта й заняття; сторінка demo\\\_transaction.php показує rollback.

