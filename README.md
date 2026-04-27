
Клонируем репу и переходим в папку
cd test-api

Настройте окружение:
Скопируйте .env.example в .env и укажите ваш API ключ:
API_KEY=ваш_ключ

Запустите Docker-контейнеры:
docker-compose up -d

Установите зависимости и запустите миграции:
docker-compose exec app composer install

Команды для запуска:
Синхронизация заказрв
php artisan sync-orders {dateFrom?} {dateTo?} {limit=500}

Синхронизация продаж
php artisan sync-sales {dateFrom?} {dateTo?} {limit=500}

Синхронизация поступлений
php artisan sync-incomes {dateFrom?} {dateTo?} {limit=500}

Синхронизация складов (на текущий день)
php artisan sync-stocks {dateFrom?}
# test-api
