#!/bin/sh
# نقطة تشغيل الحاوية على Render: تجهيز nginx على البورت بتاع Render،
# التأكد من وجود S3 adapter، تشغيل الـ migrations، ثم تشغيل php-fpm و nginx.
set -e

: "${PORT:=10000}"
export APP_URL="${APP_URL:-${RENDER_EXTERNAL_URL:-http://localhost:${PORT}}}"

# لو المرفقات على S3 (Supabase) لازم حزمة league/flysystem-aws-s3-v3 تكون متسطبة
if [ "${ATTACHMENTS_DISK:-local}" = "s3" ]; then
    if ! php -r 'require "vendor/autoload.php"; exit(class_exists("League\\Flysystem\\AwsS3V3\\AwsS3V3Adapter") ? 0 : 1);'; then
        echo "خطأ: ATTACHMENTS_DISK=s3 بس league/flysystem-aws-s3-v3 مش متسطبة في vendor."
        echo "الحل: composer require league/flysystem-aws-s3-v3:^3.0 ثم commit و push."
        exit 1
    fi
fi

sed "s/__PORT__/${PORT}/g" /etc/nginx/nginx.conf.tpl > /etc/nginx/nginx.conf

php artisan config:cache

# قاعدة البيانات على TiDB Cloud خارجية — بنستنى الشبكة ثانية أو اتنين قبل الـ migrate
tries=0
until php artisan migrate --force --no-interaction; do
    tries=$((tries + 1))
    if [ "$tries" -ge 5 ]; then
        echo "migrate فشل 5 مرات — الحاوية هتطلع بخطأ عشان يبان في اللوجز"
        exit 1
    fi
    echo "migrate فشل (محاولة $tries) — إعادة بعد 5 ثواني"
    sleep 5
done

# حساب المدير الأول (مرة واحدة بس — لو فيه مستخدمين بالفعل مبيعملش حاجة)
php docker/bootstrap-admin.php || echo "تحذير: bootstrap-admin فشل (كمّل عادي)"

php artisan view:cache || true
chown -R www-data:www-data storage bootstrap/cache

php-fpm -D
exec nginx -g "daemon off;"
