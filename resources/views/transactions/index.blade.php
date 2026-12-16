@extends('layouts.app')

@section('title', 'الحركات المالية')

@section('content')
    <div class="card-head">
        <h1 class="page-title">الحركات المالية</h1>
        <a href="{{ route('transactions.create') }}" class="btn btn-primary">+ تسجيل حركة</a>
    </div>

    <form method="GET" action="{{ route('transactions.index') }}" class="filters card">
        <label>النوع
            <select name="type">
                <option value="">كل الأنواع</option>
                @foreach($types as $value => $label)
                    <option value="{{ $value }}" @selected($filters['type'] === $value)>{{ $label }}</option>
                @endforeach
            </select>
        </label>
        <label>الحالة
            <select name="case_id">
                <option value="">كل الحالات</option>
                @foreach($cases as $case)
                    <option value="{{ $case->id }}" @selected($filters['case_id'] === $case->id)>{{ $case->title }}</option>
                @endforeach
            </select>
        </label>
        <label>من تاريخ
            <input type="date" name="from" value="{{ $filters['from'] }}">
        </label>
        <label>إلى تاريخ
            <input type="date" name="to" value="{{ $filters['to'] }}">
        </label>
        <label>بحث
            <input type="text" name="q" value="{{ $filters['q'] }}" placeholder="متبرع، مستلم، ملاحظة">
        </label>
        <button type="submit" class="btn btn-primary">تصفية</button>
    </form>

    <section class="card">
        @include('transactions.partials.table', ['transactions' => $transactions, 'showDelete' => true])
        {{ $transactions->links() }}
    </section>
@endsection
