<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>تسجيل الدخول — منصة التبرعات</title>
    <link rel="stylesheet" href="{{ asset('css/app.css') }}">
</head>
<body class="login-page">
<div class="login-card">
    <h1>منصة التبرعات</h1>
    <p class="muted">سجّل دخول بحساب الجهة.</p>

    @include('partials.errors')

    <form method="POST" action="{{ route('login.store') }}">
        @csrf
        <label>الإيميل
            <input type="email" name="email" value="{{ old('email') }}" required autofocus>
        </label>
        <label>كلمة المرور
            <input type="password" name="password" required>
        </label>
        <label class="checkbox">
            <input type="checkbox" name="remember" value="1"> فاكرني
        </label>
        <button type="submit" class="btn btn-primary btn-block">دخول</button>
    </form>

    <p class="muted small">الحساب التجريبي: admin@example.com / password</p>
</div>
</body>
</html>
