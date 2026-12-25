@extends('layouts.app')

@section('title', 'الحالات')

@section('content')
    <div class="card-head">
        <h1 class="page-title">الحالات</h1>
        @can('create', \App\Models\DonationCase::class)
            <a href="{{ route('cases.create') }}" class="btn btn-primary">+ حالة جديدة</a>
        @endcan
    </div>

    <form method="GET" action="{{ route('cases.index') }}" class="filters card">
        <label>بحث
            <input type="text" name="q" value="{{ $filters['q'] }}" placeholder="عنوان أو وصف">
        </label>
        <label>الحالة
            <select name="status">
                <option value="">الكل</option>
                @foreach(\App\Models\DonationCase::statuses() as $value => $label)
                    <option value="{{ $value }}" @selected($filters['status'] === $value)>{{ $label }}</option>
                @endforeach
            </select>
        </label>
        <button type="submit" class="btn btn-primary">تصفية</button>
    </form>

    <section class="card">
        @if($cases->count())
            <div class="table-wrap">
                <table class="table">
                    <thead>
                    <tr>
                        <th>العنوان</th>
                        <th>الحالة</th>
                        <th>الهدف</th>
                        <th>دورية</th>
                        <th>مرفقات</th>
                        <th>الاستحقاق القادم</th>
                    </tr>
                    </thead>
                    <tbody>
                    @foreach($cases as $case)
                        <tr>
                            <td><a href="{{ route('cases.show', $case) }}">{{ $case->title }}</a></td>
                            <td><span class="pill {{ $case->isOpen() ? 'pill-in' : 'pill-out' }}">{{ $case->statusLabel() }}</span></td>
                            <td>{{ $case->target_amount_piasters ? \App\Support\Money::format($case->target_amount_piasters) : '—' }}</td>
                            <td>{{ $case->is_recurring ? (\App\Models\DonationCase::recurrences()[$case->recurrence] ?? '—') : 'لا' }}</td>
                            <td>{{ $case->attachments_count }}</td>
                            <td>
                                {{ $case->next_due_on?->format('Y-m-d') ?? '—' }}
                                @if($case->is_recurring && $case->isOpen() && $case->next_due_on && $case->next_due_on->isPast())
                                    <span class="pill pill-out">مستحقة</span>
                                @endif
                            </td>
                        </tr>
                    @endforeach
                    </tbody>
                </table>
            </div>
            {{ $cases->links() }}
        @else
            <p class="muted">مفيش حالات لسه.</p>
        @endif
    </section>
@endsection
