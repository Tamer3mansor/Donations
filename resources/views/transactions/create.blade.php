@extends('layouts.app')

@section('title', 'تسجيل حركة')

@section('content')
    <h1 class="page-title">تسجيل حركة مالية</h1>

    <form method="POST" action="{{ route('transactions.store') }}" class="card form">
        @csrf

        <div class="form-row">
            <label>نوع الحركة
                <select name="type" required>
                    @foreach($types as $value => $label)
                        <option value="{{ $value }}" @selected(old('type', $type) === $value)>{{ $label }}</option>
                    @endforeach
                </select>
            </label>

            <label>المبلغ ({{ config('donations.currency') }})
                <input type="text" name="amount" value="{{ old('amount') }}" placeholder="250.00" inputmode="decimal">
                @error('amount')<span class="field-error">{{ $message }}</span>@enderror
            </label>

            <label>طريقة الدفع
                <select name="method">
                    <option value="">—</option>
                    @foreach($methods as $value => $label)
                        <option value="{{ $value }}" @selected(old('method') === $value)>{{ $label }}</option>
                    @endforeach
                </select>
                @error('method')<span class="field-error">{{ $message }}</span>@enderror
            </label>
        </div>

        <p class="hint">
            طريقة الدفع مطلوبة في التبرع والإيداع. في "صرف لحالة" لازم تختار الحالة، وفي "سداد لصيدلية" لازم تختار الصيدلية.
        </p>

        <div class="form-row">
            <label>اسم المتبرع (اختياري)
                <input type="text" name="donor_name" value="{{ old('donor_name') }}">
            </label>
            <label>تليفون المتبرع (اختياري)
                <input type="text" name="donor_phone" value="{{ old('donor_phone') }}">
            </label>
            <label>المستلم
                <input type="text" name="recipient" value="{{ old('recipient') }}" placeholder="خزنة الجمعية">
                @error('recipient')<span class="field-error">{{ $message }}</span>@enderror
            </label>
        </div>

        <div class="form-row">
            <label>الحالة (لو الحركة على حالة)
                <select name="case_id">
                    <option value="">—</option>
                    @foreach($cases as $case)
                        <option value="{{ $case->id }}" @selected((int) old('case_id') === $case->id)>{{ $case->title }}</option>
                    @endforeach
                </select>
                @error('case_id')<span class="field-error">{{ $message }}</span>@enderror
            </label>

            <label>الصيدلية (لو سداد)
                <select name="pharmacy_id">
                    <option value="">—</option>
                    @foreach($pharmacies as $pharmacy)
                        <option value="{{ $pharmacy->id }}" @selected((int) old('pharmacy_id') === $pharmacy->id)>{{ $pharmacy->name }}</option>
                    @endforeach
                </select>
                @error('pharmacy_id')<span class="field-error">{{ $message }}</span>@enderror
            </label>

            <label>دين الصيدلية (اختياري)
                <select name="pharmacy_debt_id">
                    <option value="">—</option>
                    @foreach($debts as $debt)
                        <option value="{{ $debt->id }}" @selected((int) old('pharmacy_debt_id') === $debt->id)>
                            {{ $debt->pharmacy?->name }} — متبقي {{ \App\Support\Money::format($debt->remainingPiasters()) }}
                        </option>
                    @endforeach
                </select>
            </label>
        </div>

        <div class="form-row">
            <label>تاريخ الحركة
                <input type="date" name="occurred_at" value="{{ old('occurred_at', now()->toDateString()) }}">
            </label>
            <label class="grow">ملاحظات
                <input type="text" name="note" value="{{ old('note') }}">
            </label>
        </div>

        <div class="form-actions">
            <button type="submit" class="btn btn-primary">حفظ الحركة</button>
            <a href="{{ route('transactions.index') }}" class="btn btn-ghost">إلغاء</a>
        </div>
    </form>
@endsection
