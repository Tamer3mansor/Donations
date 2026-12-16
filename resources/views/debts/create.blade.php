@extends('layouts.app')

@section('title', 'دين جديد')

@section('content')
    <h1 class="page-title">دين جديد لصيدلية</h1>

    @if($pharmacies->isEmpty())
        <div class="alert alert-danger">
            لازم تضيف صيدلية الأول. <a href="{{ route('pharmacies.create') }}">إضافة صيدلية</a>
        </div>
    @endif

    <form method="POST" action="{{ route('debts.store') }}" class="card form">
        @csrf

        <div class="form-row">
            <label class="grow">الصيدلية
                <select name="pharmacy_id" required>
                    <option value="">—</option>
                    @foreach($pharmacies as $pharmacy)
                        <option value="{{ $pharmacy->id }}" @selected((int) old('pharmacy_id') === $pharmacy->id)>{{ $pharmacy->name }}</option>
                    @endforeach
                </select>
            </label>
            <label>المبلغ
                <input type="text" name="amount" value="{{ old('amount') }}" placeholder="1200.00" required>
            </label>
            <label>المدفوع (اختياري)
                <input type="text" name="paid" value="{{ old('paid') }}" placeholder="0.00">
            </label>
            <label>الاستحقاق
                <input type="date" name="due_on" value="{{ old('due_on') }}">
            </label>
        </div>

        <label>ملاحظات
            <textarea name="note" rows="3">{{ old('note') }}</textarea>
        </label>

        <div class="form-actions">
            <button type="submit" class="btn btn-primary" @disabled($pharmacies->isEmpty())>حفظ</button>
            <a href="{{ route('debts.index') }}" class="btn btn-ghost">إلغاء</a>
        </div>
    </form>
@endsection
