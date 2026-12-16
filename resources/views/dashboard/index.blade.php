@extends('layouts.app')

@section('title', 'لوحة التحكم')

@section('content')
    <h1 class="page-title">لوحة التحكم</h1>

    <div class="cards">
        <div class="card stat">
            <span class="stat-label">رصيد الصندوق</span>
            <span class="stat-value">{{ \App\Support\Money::format($summary['balance']) }}</span>
        </div>
        <div class="card stat">
            <span class="stat-label">إجمالي الداخل</span>
            <span class="stat-value pos">{{ \App\Support\Money::format($summary['total_in']) }}</span>
        </div>
        <div class="card stat">
            <span class="stat-label">إجمالي الخارج</span>
            <span class="stat-value neg">{{ \App\Support\Money::format($summary['total_out']) }}</span>
        </div>
        <div class="card stat">
            <span class="stat-label">تبرعات الشهر</span>
            <span class="stat-value">{{ \App\Support\Money::format($summary['month_in']) }}</span>
        </div>
        <div class="card stat">
            <span class="stat-label">عدد التبرعات</span>
            <span class="stat-value">{{ $summary['donations_count'] }}</span>
        </div>
        <div class="card stat">
            <span class="stat-label">عدد المتبرعين</span>
            <span class="stat-value">{{ $summary['donors_count'] }}</span>
        </div>
        <div class="card stat">
            <span class="stat-label">حالات مفتوحة</span>
            <span class="stat-value">{{ $summary['open_cases'] }}</span>
        </div>
    </div>

    @if(count($alerts))
        <section class="card">
            <h2>تنبيهات</h2>
            <ul class="alerts">
                @foreach($alerts as $alert)
                    <li class="alert-item alert-{{ $alert['level'] }}">
                        <a href="{{ $alert['url'] }}"><strong>{{ $alert['title'] }}</strong></a>
                        <span>{{ $alert['body'] }}</span>
                    </li>
                @endforeach
            </ul>
        </section>
    @endif

    <section class="card">
        <h2>آخر ٦ شهور</h2>
        @php $max = max(1, collect($series)->max('incoming'), collect($series)->max('outgoing')); @endphp
        <table class="table">
            <thead>
            <tr><th>الشهر</th><th>داخل</th><th></th><th>خارج</th><th></th></tr>
            </thead>
            <tbody>
            @foreach($series as $row)
                <tr>
                    <td>{{ $row['label'] }}</td>
                    <td class="pos">{{ \App\Support\Money::format($row['incoming']) }}</td>
                    <td class="bar-cell"><span class="bar bar-in" style="width: {{ round($row['incoming'] / $max * 100) }}%"></span></td>
                    <td class="neg">{{ \App\Support\Money::format($row['outgoing']) }}</td>
                    <td class="bar-cell"><span class="bar bar-out" style="width: {{ round($row['outgoing'] / $max * 100) }}%"></span></td>
                </tr>
            @endforeach
            </tbody>
        </table>
    </section>

    <div class="grid-2">
        <section class="card">
            <h2>حسب النوع</h2>
            <table class="table">
                <thead><tr><th>النوع</th><th>عدد</th><th>المبلغ</th></tr></thead>
                <tbody>
                @foreach($byType as $row)
                    <tr>
                        <td>{{ $row['label'] }}</td>
                        <td>{{ $row['count'] }}</td>
                        <td>{{ \App\Support\Money::format($row['amount']) }}</td>
                    </tr>
                @endforeach
                </tbody>
            </table>
        </section>

        <section class="card">
            <h2>أكتر حالات اتحرك عليها مال</h2>
            @if(count($topCases))
                <table class="table">
                    <thead><tr><th>الحالة</th><th>عدد الحركات</th><th>المبلغ</th></tr></thead>
                    <tbody>
                    @foreach($topCases as $row)
                        <tr>
                            <td><a href="{{ route('cases.show', $row['case_id']) }}">{{ $row['title'] }}</a></td>
                            <td>{{ $row['count'] }}</td>
                            <td>{{ \App\Support\Money::format($row['amount']) }}</td>
                        </tr>
                    @endforeach
                    </tbody>
                </table>
            @else
                <p class="muted">مفيش حركات مرتبطة بحالات لسه.</p>
            @endif
        </section>
    </div>

    <section class="card">
        <div class="card-head">
            <h2>آخر الحركات</h2>
            <a href="{{ route('transactions.index') }}" class="btn btn-ghost">كل الحركات</a>
        </div>
        @include('transactions.partials.table', ['transactions' => $recent, 'showDelete' => false])
    </section>
@endsection
