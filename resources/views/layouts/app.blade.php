<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title', 'منصة التبرعات')</title>
    <link rel="stylesheet" href="{{ asset('css/app.css') }}">
</head>
<body>
<header class="topbar">
    <div class="topbar-brand">
        <span class="logo">تبرعات</span>
        <span class="institution">{{ auth()->user()->institution?->name ?? '' }}</span>
    </div>
    <div class="topbar-user">
        <span>{{ auth()->user()->name }} — {{ auth()->user()->roleLabel() }}</span>
        <form method="POST" action="{{ route('logout') }}">
            @csrf
            <button type="submit" class="btn btn-ghost">خروج</button>
        </form>
    </div>
</header>

<div class="shell">
    <nav class="sidenav">
        <a href="{{ route('dashboard') }}" class="{{ request()->routeIs('dashboard') ? 'active' : '' }}">لوحة التحكم</a>
        <a href="{{ route('cases.index') }}" class="{{ request()->routeIs('cases.*') ? 'active' : '' }}">الحالات</a>
        <a href="{{ route('transactions.index') }}" class="{{ request()->routeIs('transactions.*') ? 'active' : '' }}">الحركات المالية</a>
        <a href="{{ route('transactions.create') }}" class="nav-cta">+ تسجيل تبرع</a>
        <a href="{{ route('pharmacies.index') }}" class="{{ request()->routeIs('pharmacies.*') ? 'active' : '' }}">الصيدليات</a>
        <a href="{{ route('debts.index') }}" class="{{ request()->routeIs('debts.*') ? 'active' : '' }}">ديون الصيدليات</a>
        @if(auth()->user()->isAdmin())
            <a href="{{ route('users.index') }}" class="{{ request()->routeIs('users.*') ? 'active' : '' }}">المستخدمون</a>
            <a href="{{ route('institution.edit') }}" class="{{ request()->routeIs('institution.*') ? 'active' : '' }}">بيانات الجهة</a>
        @endif
    </nav>

    <main class="content">
        @include('partials.flash')
        @include('partials.errors')
        @yield('content')
    </main>
</div>
</body>
</html>
