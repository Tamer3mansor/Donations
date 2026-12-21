# syntax=docker/dockerfile:1
# صورة Laravel للتشغيل على Render (Docker) — PHP 8.4 + Nginx + PHP-FPM في حاوية واحدة
FROM php:8.4-fpm-alpine

# حزم النظام + إضافات PHP اللي composer.lock بيطلبها
# (pdo_mysql للاتصال بـ MySQL/TiDB، وca-certificates عشان TLS مع TiDB Cloud)
RUN apk add --no-cache \
        nginx curl ca-certificates unzip \
        icu-dev libzip-dev libxml2-dev oniguruma-dev \
    && docker-php-ext-install -j"$(nproc)" pdo_mysql mbstring bcmath intl zip opcache dom \
    && rm -rf /var/cache/apk/*

COPY --from=composer:2 /usr/bin/composer /usr/bin/composer

WORKDIR /var/www/html

# طبقة الاعتماديات لوحدها عشان الـ build cache
COPY composer.json composer.lock ./
# الحزمة league/flysystem-aws-s3-v3 موجودة في الـ lock الحالي، فالـ build بيعمل install عادي.
# المطابقة على اسم الحزمة نفسه في قائمة packages — مش أي ذكر ليها جوه suggest بتاع laravel/framework
# (الذكر ده كان بيخلي الشرط يتحقق غلط والـ build يروح على install بحزمة ناقصة).
RUN if grep -q '"name": "league/flysystem-aws-s3-v3"' composer.lock; then \
        composer install --no-dev --no-interaction --prefer-dist --no-scripts --no-autoloader; \
    else \
        composer update league/flysystem-aws-s3-v3 --with-all-dependencies --no-interaction --no-scripts --no-autoloader; \
    fi

COPY . .

RUN composer dump-autoload --optimize --no-dev --no-scripts \
    && mkdir -p storage/framework/cache/data storage/framework/sessions storage/framework/views storage/logs bootstrap/cache \
    && chown -R www-data:www-data storage bootstrap/cache

COPY docker/php.ini /usr/local/etc/php/conf.d/99-app.ini
COPY docker/nginx.conf /etc/nginx/nginx.conf.tpl
COPY docker/start.sh /usr/local/bin/start.sh
COPY docker/bootstrap-admin.php /var/www/html/docker/bootstrap-admin.php
RUN chmod +x /usr/local/bin/start.sh

EXPOSE 10000

CMD ["/usr/local/bin/start.sh"]
