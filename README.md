# Кинопортал

Практическая работа «Разработка REST API на Laravel с использованием Eloquent ORM», вариант № 3. API хранит отзывы о фильмах, их авторов и жанры. Пользователи регистрируются и получают Bearer-токен Laravel Sanctum.

## Локальный запуск

Требуются PHP, Composer и расширение PDO SQLite. В PowerShell из каталога проекта выполните:

```powershell
composer install
if (!(Test-Path .env)) {
    Copy-Item .env.example .env
    php artisan key:generate
}
if (!(Test-Path database/database.sqlite)) {
    New-Item -ItemType File -Path database/database.sqlite | Out-Null
}
php artisan migrate --seed
php artisan serve
```

На пустой SQLite сидеры создают 5 авторов, 6 жанров и 25 отзывов. Повторный запуск сохраняет уже загруженные демонстрационные записи и их изменения. При первом запуске сидеров после обновления старой базы отзывы сопоставляются по автору и исходному названию фильма. После сопоставления переименование фильма не влияет на повторный запуск. Перед обновлением имеющейся базы сделайте резервную копию.

## ER-схема

```mermaid
erDiagram
    USERS |o--o{ REVIEWERS : "user_id"
    REVIEWERS ||--o{ REVIEWS : "reviewer_id"
    GENRES ||--o{ REVIEWS : "genre_id"
    USERS ||--o{ PERSONAL_ACCESS_TOKENS : "Sanctum"
    USERS {
        int id PK
        string email UK
    }
    REVIEWERS {
        int id PK
        int user_id FK
        string name
    }
    GENRES {
        int id PK
        string name UK
        string slug UK
    }
    REVIEWS {
        int id PK
        int reviewer_id FK
        int genre_id FK
        string movie_title
        text body
        int rating
        int seed_key UK
        datetime created_at
    }
```

Рейтинг в API и SQLite принимает целые значения от 1 до 10. Удаление автора каскадно удаляет его отзывы, а жанр со связанными отзывами удалить нельзя. Ключ `seed_key` используется только для повторного заполнения базы.

## Маршруты

| Метод | Путь | Поведение |
|---|---|---|
| GET | `/api/reviews` | 10 отзывов на страницу, фильтры и поиск |
| GET | `/api/reviews/{id}` | Отзыв с автором и жанром |
| POST | `/api/reviews` | Создание отзыва от имени владельца токена |
| PATCH | `/api/reviews/{id}` | Изменение отзыва владельцем |
| DELETE | `/api/reviews/{id}` | Удаление отзыва владельцем |
| GET | `/api/genres` | Список жанров с поиском и количеством отзывов |
| GET | `/api/genres/{slug}` | Жанр по неизменяемому `slug` |
| POST | `/api/genres` | Создание жанра с автоматически сгенерированным `slug` |
| PATCH | `/api/genres/{slug}` | Изменение жанра при неизменном `slug` |
| DELETE | `/api/genres/{slug}` | Удаление жанра без отзывов |
| GET | `/api/users` | Публичные поля пользователей, 10 на страницу |
| GET | `/api/users/{id}` | Публичный профиль |
| POST | `/api/register` | Регистрация пользователя и выдача токена |
| POST | `/api/login` | Вход и выдача токена |

Для записи отзывов и жанров передайте `Authorization: Bearer <token>`. В списке отзывов `min_rating=8` запускает локальный scope рейтинга, `search` ищет по названию фильма и тексту, `genre` принимает slug, а `date_from` задаёт включительную нижнюю границу по дате создания (например, `2031-02-20`). Связи загружаются заранее через `with()`, счётчик жанра вычисляется через `withCount()`.

Ошибки авторизации возвращают `401`, чужие отзывы защищены ответом `403` с кодом `FORBIDDEN`, а отсутствующая запись возвращает `404` с кодом `NOT_FOUND`. Ошибки валидации имеют статус `422` и поля `message`, `errors`.

## Проверки

```powershell
php artisan test
php vendor/bin/pint --test
```

Регрессионные тесты используют отдельную SQLite в памяти. Для ручной проверки импортируйте коллекцию Postman варианта № 3 и задайте `base_url` локального сервера.
