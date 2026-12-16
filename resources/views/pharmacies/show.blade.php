@extends('layouts.app')

@section('title', $pharmacy->name)

@section('content')
    <div class="card-head">
        <h1 class="page-title">{{ $pharmacy->name }}</h1>
        <div class="row-actions">
            @can('update', $pharmacy)
                <a href="{{ route('pharmacies.edit', $pharmacy) }}" class="btn btn-ghost">تعديل</a>
            @endcan
            <a href="{{ route('debts.create') }}" class="btn btn-primary">+ دين</a>
        </div>
    </div>

    <div class="cards">
        <div class="card stat">
            <span class="stat-label">المتبقي عليها</span>
            <span class="stat-value neg">{{ \App\Support\Money::format($outstanding) }}</span>
        </div>
        <div class="card stat">
            <span class="stat-label">التليفون</span>
            <span class="stat-value">{{ $pharmacy->phone ?: '—' }}</span>
        </div>
    </div>

    <section class="card">
        <h2>الديون</h2>
        @if($pharmacy->debts->count())
            <div class="table-wrap">
                <table class="table">
                    <thead><tr><th>المبلغ</th><th>المدفوع</th><th>المتبقي</th><th>الاستحقاق</th><th>ملاحظة</th></tr></thead>
                    <tbody>
                    @foreach($pharmacy->debts as $debt)
                        <tr>
                            <td>{{ \App\Support\Money::format($debt->amount_piasters) }}</td>
                            <td>{{ \App\Support\Money::format($debt->paid_piasters) }}</td>
                            <td class="{{ $debt->isSettled() ? 'muted' : 'neg' }}">{{ \App\Support\Money::format($debt->remainingPiasters()) }}</td>
                            <td>{{ $debt->due_on?->format('Y-m-d') ?? '—' }}</td>
                            <td>{{ $debt->note ?: '—' }}</td>
                        </tr>
                    @endforeach
                    </tbody>
                </table>
            </div>
        @else
            <p class="muted">مفيش ديون مسجلة.</p>
        @endif
    </section>
@endsection
