# EcoCity

Laravel 12 SSR-приложение с Blade, MySQL 8.0 и ручной системой ролей.

## Запуск

1. Скопировать `ecocity/.env.example` в `ecocity/.env`.
2. Указать MySQL 8.0 и базу `ecocity`.
3. Выполнить `composer install`, `php artisan key:generate`, `php artisan migrate:fresh --seed`.
4. Запустить `php artisan serve`.

Тестовая база задаётся через `DB_TEST_DATABASE=ecocity_test`. Пароли демонстрационных записей находятся в задании. В репозитории нет `.env` и `vendor/`.

## Архитектура

Form Request содержит валидацию, Gate проверяет доступ, сервисы обрабатывают бизнес-операции. Публичные страницы рендерятся Blade на сервере и работают без JavaScript.

## Git

Подключить хуки командой `git config core.hooksPath .githooks`. Коммиты используют Conventional Commits с русским описанием.
