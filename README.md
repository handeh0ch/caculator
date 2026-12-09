# Unit

Учебный калькулятор экономики бизнеса за месяц. Рассчитывает выручку, расходы, прибыль до налогов, маржу и минимальный объём продаж. Сценарии можно сохранить в PostgreSQL, изменить, удалить и сравнить попарно.

## Публикация на Neon и Vercel

1. Создайте проект PostgreSQL 17 или новее в Neon. В **SQL Editor** нужной базы один раз выполните [schema.sql](schema.sql).
2. Импортируйте репозиторий в Vercel и выберите **Framework Preset → Container**. Vercel соберёт [Dockerfile](Dockerfile) из корня проекта и направит запросы в Apache на порт `80`. [Документация Vercel Container Runtime](https://vercel.com/docs/functions/runtimes/container)
3. В **Settings → Environment Variables** задайте переменные для окружения **Production**. Значения подключения возьмите из окна **Connect** в Neon. Для приложения подходит адрес с пулом подключений (`-pooler`).

   | Переменная | Значение |
   | --- | --- |
   | `UNIT_DB_HOST` | Имя хоста Neon без `https://` |
   | `UNIT_DB_PORT` | `5432` |
   | `UNIT_DB_NAME` | Имя базы, например `neondb` |
   | `UNIT_DB_USER` | Роль PostgreSQL для подключения |
   | `UNIT_DB_PASSWORD` | Пароль роли PostgreSQL |
   | `UNIT_DB_SSLMODE` | `verify-full` |
   | `UNIT_ACCESS_CODE` | Случайный код из 32 видимых ASCII-символов без пробелов, например результат `php -r "echo bin2hex(random_bytes(16));"` |

4. Выполните **Deploy** и откройте HTTPS-адрес `*.vercel.app`. Введите код, сохраните два сценария и откройте сравнение.

Публичный адрес проекта ведёт на форму входа. Приложение рассчитано на одного владельца. Сессии хранятся в PostgreSQL и действуют до 24 часов без активности. Смена `UNIT_ACCESS_CODE` с повторным деплоем завершает прежние сессии на новом деплое. Включите **Standard Protection** в настройках Vercel, чтобы защитить отдельные адреса деплоев, на которых действуют прежние переменные окружения. `UNIT_LOCAL_MODE=1` предназначен для локального запуска. [Vercel Deployment Protection](https://vercel.com/docs/deployment-protection)

Vercel Container Runtime доступен в бета-версии на всех планах. Для некоммерческого использования подходят Vercel Hobby и Neon Free в пределах их лимитов. [Vercel Hobby](https://vercel.com/docs/plans/hobby) · [Neon Free](https://neon.com/pricing)

## Локальный запуск в Docker Compose

Запустите Docker с Linux-контейнерами. Если `.env` ещё нет, скопируйте [.env.example](.env.example) в `.env`. Задайте случайный пароль в `UNIT_DOCKER_PG_PASSWORD`, затем выполните команды в каталоге проекта.

```sh
docker compose up -d --build web
docker compose ps
```

Откройте [http://localhost:8080/](http://localhost:8080/). Compose публикует Apache на `127.0.0.1`. Для доступа из доверенной сети укажите локальный IP сервера в `UNIT_BIND_IP` и при необходимости измените `UNIT_HTTP_PORT`. Чтобы проверить вход локально, задайте `UNIT_ACCESS_CODE` в `.env` и повторите `docker compose up -d web`.

Схема импортируется при создании пустого тома `postgres_data`. `docker compose down` останавливает контейнеры с сохранением данных. Для переноса записей из старого тома `mysql_data` потребуется экспорт из MySQL и импорт сценариев в PostgreSQL. При сохранении старых идентификаторов обновите последовательность `scenarios.id` после импорта.

Автономное демо запускается командой `docker compose up -d demo`. Откройте [http://localhost:8443/](http://localhost:8443/). Демоверсия хранит сценарии в браузере.

## Локальный запуск без Docker

Нужны 64-разрядный PHP 8.2 или новее с расширением `pdo_pgsql`, PostgreSQL 17 или новее и клиент `psql`. Создайте локальную базу `unit` и роль `unit` с паролем. Импортируйте схему под ролью, у которой есть право создавать таблицы. В примере `unit` владеет базой.

```powershell
psql -h 127.0.0.1 -U unit -d unit -v ON_ERROR_STOP=1 -f schema.sql
$env:UNIT_DB_HOST = '127.0.0.1'
$env:UNIT_DB_PORT = '5432'
$env:UNIT_DB_NAME = 'unit'
$env:UNIT_DB_USER = 'unit'
$env:UNIT_DB_PASSWORD = (Get-Credential -UserName unit -Message 'Пароль PostgreSQL').GetNetworkCredential().Password
$env:UNIT_DB_SSLMODE = 'disable'
$env:UNIT_LOCAL_MODE = '1'
php -S localhost:8000 -t public
```

Откройте [http://localhost:8000/](http://localhost:8000/). PHP читает переменные из окружения процесса. При прямом запуске `.env.example` служит справочником переменных. Встроенный сервер PHP предназначен для локальной разработки.

## Проверки

```powershell
php tests/calculator_test.php
php tests/postgresql_test.php
Get-ChildItem -Recurse -Filter *.php | ForEach-Object { php -l $_.FullName }
```

Для `postgresql_test.php` укажите подключение к тестовой базе с загруженной схемой. Тест проверит запись и чтение копеек, обновление времени и удаление. Для сквозной проверки войдите, сохраните две модели, измените одну, сравните их и удалите одну через экран подтверждения. Повторите с выключенным JavaScript.

## Границы модели

Один заказ соответствует одному привлечённому клиенту, поэтому CAC учитывается на каждый заказ. Цена и затраты постоянны в течение месяца. Налоги, возвраты, повторные покупки, изменение затрат с масштабом, движение денежных средств и амортизация за пределами модели.
