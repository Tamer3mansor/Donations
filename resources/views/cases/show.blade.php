@extends('layouts.app')

@section('title', $case->title)

@section('content')
    <div class="card-head">
        <h1 class="page-title">{{ $case->title }}</h1>
        <div class="row-actions">
            @can('update', $case)
                <a href="{{ route('cases.edit', $case) }}" class="btn btn-ghost">تعديل</a>
            @endcan
            @can('delete', $case)
                <form method="POST" action="{{ route('cases.destroy', $case) }}"
                      onsubmit="return confirm('حذف الحالة هيمسح مرفقاتها كمان. متأكد؟');">
                    @csrf
                    @method('DELETE')
                    <button type="submit" class="btn btn-danger">حذف</button>
                </form>
            @endcan
        </div>
    </div>

    <div class="grid-2">
        <section class="card">
            <h2>البيانات</h2>
            <dl class="details">
                <dt>الحالة</dt><dd>{{ $case->statusLabel() }}</dd>
                <dt>الهدف</dt><dd>{{ $case->target_amount_piasters ? \App\Support\Money::format($case->target_amount_piasters) : '—' }}</dd>
                <dt>دورية</dt>
                <dd>{{ $case->is_recurring ? (\App\Models\DonationCase::recurrences()[$case->recurrence] ?? '—') : 'لا' }}</dd>
                <dt>الاستحقاق القادم</dt><dd>{{ $case->next_due_on?->format('Y-m-d') ?? '—' }}</dd>
                <dt>أنشأها</dt><dd>{{ $case->creator?->name ?? '—' }}</dd>
            </dl>
            <p class="description">{{ $case->description ?: 'مفيش وصف.' }}</p>
        </section>

        <section class="card">
            <h2>الملخص المالي</h2>
            <div class="cards">
                <div class="card stat">
                    <span class="stat-label">داخل للحالة</span>
                    <span class="stat-value pos">{{ \App\Support\Money::format($totals['received']) }}</span>
                </div>
                <div class="card stat">
                    <span class="stat-label">مصروف من الحالة</span>
                    <span class="stat-value neg">{{ \App\Support\Money::format($totals['spent']) }}</span>
                </div>
            </div>
        </section>
    </div>

    <section class="card">
        <h2>المرفقات</h2>
        @if($case->attachments->count())
            <ul class="attachments">
                @foreach($case->attachments as $attachment)
                    <li>
                        <a href="{{ app(\App\Services\AttachmentService::class)->temporaryUrl($attachment) }}" target="_blank" rel="noopener">
                            {{ $attachment->original_name }}
                        </a>
                        <span class="muted">{{ $attachment->humanSize() }} — {{ $attachment->uploader?->name ?? '—' }}</span>
                        @can('delete', $attachment)
                            <form method="POST" action="{{ route('cases.attachments.destroy', [$case, $attachment]) }}">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="btn btn-danger btn-sm">حذف</button>
                            </form>
                        @endcan
                    </li>
                @endforeach
            </ul>
        @else
            <p class="muted">مفيش مرفقات.</p>
        @endif

        @can('update', $case)
            <form method="POST" action="{{ route('cases.attachments.store', $case) }}" enctype="multipart/form-data" class="inline-form">
                @csrf
                <input type="file" name="file" required>
                <button type="submit" class="btn btn-primary btn-sm">رفع مرفق</button>
            </form>
        @endcan
        <p class="hint">الروابط مؤقتة وصالحة ١٠ دقايق، ومحدش يقدر يفتح الملف من غير صلاحية على الجهة.</p>
    </section>

    <section class="card">
        <div class="card-head">
            <h2>حركات الحالة</h2>
            <a href="{{ route('transactions.create', ['type' => 'withdraw_to_case']) }}" class="btn btn-ghost">صرف للحالة</a>
        </div>
        @include('transactions.partials.table', ['transactions' => $transactions, 'showDelete' => false])
    </section>
@endsection
