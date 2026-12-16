@extends('layouts.app')

@section('title', 'ديون الصيدليات')

@section('content')
    <div class="card-head">
        <h1 class="page-title">ديون الصيدليات</h1>
        @can('create', \App\Models\PharmacyDebt::class)
            <a href="{{ route('debts.create') }}" class="btn btn-primary">+ دين</a>
        @endcan
    </div>

    <form method="GET" action="{{ route('debts.index') }}" class="filters card">
        <label>الصيدلية
            <select name="pharmacy_id">
                <option value="">الكل</option>
                @foreach($pharmacies as $pharmacy)
                    <option value="{{ $pharmacy->id }}" @selected($filters['pharmacy_id'] === $pharmacy->id)>{{ $pharmacy->name }}</option>
                @endforeach
            </select>
        </label>
        <label class="checkbox">
            <input type="checkbox" name="open" value="1" @checked($filters['open'])> المتبقي فقط
        </label>
        <button type="submit" class="btn btn-primary">تصفية</button>
    </form>

    <section class="card">
        @if($debts->count())
            <div class="table-wrap">
                <table class="table">
                    <thead><tr><th>الصيدلية</th><th>المبلغ</th><th>المدفوع</th><th>المتبقي</th><th>الاستحقاق</th><th></th></tr></thead>
                    <tbody>
                    @foreach($debts as $debt)
                        <tr>
                            <td><a href="{{ route('pharmacies.show', $debt->pharmacy_id) }}">{{ $debt->pharmacy?->name }}</a></td>
                            <td>{{ \App\Support\Money::format($debt->amount_piasters) }}</td>
                            <td>{{ \App\Support\Money::format($debt->paid_piasters) }}</td>
                            <td class="{{ $debt->isSettled() ? 'muted' : 'neg' }}">{{ \App\Support\Money::format($debt->remainingPiasters()) }}</td>
                            <td>
                                {{ $debt->due_on?->format('Y-m-d') ?? '—' }}
                                @if($debt->isOverdue())
                                    <span class="pill pill-out">متأخر</span>
                                @endif
                            </td>
                            <td>
                                @can('delete', $debt)
                                    <form method="POST" action="{{ route('debts.destroy', $debt) }}"
                                          onsubmit="return confirm('حذف الدين؟');">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="btn btn-danger btn-sm">حذف</button>
                                    </form>
                                @endcan
                            </td>
                        </tr>
                    @endforeach
                    </tbody>
                </table>
            </div>
            {{ $debts->links() }}
        @else
            <p class="muted">مفيش ديون مسجلة.</p>
        @endif
    </section>
@endsection
