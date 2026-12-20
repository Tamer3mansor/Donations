<?php
/**
 * إنشاء الجهة الأولى + حساب المدير الأول — بيشتغل مرة واحدة بس:
 * لو جدول users فيه أي صف، السكربت بيخرج من غير ما يعمل حاجة.
 * بيتشغل من start.sh لما ADMIN_EMAIL و ADMIN_PASSWORD يكونوا متظبطين في البيئة.
 */
require __DIR__.'/../vendor/autoload.php';

$app = require_once __DIR__.'/../bootstrap/app.php';
$app->make(\Illuminate\Contracts\Console\Kernel::class)->bootstrap();

$email = (string) getenv('ADMIN_EMAIL');
$password = (string) getenv('ADMIN_PASSWORD');

if ($email === '' || $password === '') {
    exit(0);
}

if (\App\Models\User::query()->exists()) {
    echo "فيه مستخدمين بالفعل — مش هيتعمل حساب جديد.\n";
    exit(0);
}

$institution = \App\Models\Institution::create([
    'name' => getenv('INSTITUTION_NAME') ?: 'جمعية القرية',
    'phone' => getenv('INSTITUTION_PHONE') ?: null,
    'address' => getenv('INSTITUTION_ADDRESS') ?: null,
    'currency' => 'EGP',
]);

\App\Models\Fund::create([
    'institution_id' => $institution->id,
    'current_balance' => 0,
]);

$user = \App\Models\User::create([
    'institution_id' => $institution->id,
    'name' => getenv('ADMIN_NAME') ?: 'مدير الجهة',
    'email' => $email,
    'password' => $password,
    'role' => \App\Models\User::ROLE_ADMIN,
    'is_active' => true,
    'email_verified_at' => now(),
]);

echo "تم إنشاء الجهة #{$institution->id} والمستخدم #{$user->id}\n";
