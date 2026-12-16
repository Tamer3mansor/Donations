@extends('layouts.app')

@section('title', $case->exists ? 'تعديل حالة' : 'حالة جديدة')

@section('content')
    <h1 class="page-title">{{ $case->exists ? 'تعديل حالة' : 'حالة جديدة' }}</h1>

    <form method="POST"
          action="{{ $case->exists ? route('cases.update', $case) : route('cases.store') }}"
          enctype="multipart/form-data"
          class="card form">
        @csrf
        @if($case->exists)
            @method('PUT')
        @endif

        <div class="form-row">
            <label class="grow">عنوان الحالة
                <input type="text" name="title" value="{{ old('title', $case->title) }}" required>
            </label>
            <label>الحالة
                <select name="status" required>
                    @foreach(\App\Models\DonationCase::statuses() as $value => $label)
                        <option value="{{ $value }}" @selected(old('status', $case->status ?? 'open') === $value)>{{ $label }}</option>
                    @endforeach
                </select>
            </label>
            <label>المبلغ المستهدف (اختياري)
                <input type="text" name="target_amount"
                       value="{{ old('target_amount', $case->target_amount_piasters ? \App\Support\Money::toInput($case->target_amount_piasters) : '') }}"
                       placeholder="5000.00">
            </label>
        </div>

        <label>الوصف
            <textarea name="description" rows="5">{{ old('description', $case->description) }}</textarea>
        </label>

        <div class="form-row">
            <label class="checkbox">
                <input type="checkbox" name="is_recurring" value="1" @checked(old('is_recurring', $case->is_recurring))>
                حالة دورية
            </label>
            <label>التكرار
                <select name="recurrence">
                    <option value="">—</option>
                    @foreach(\App\Models\DonationCase::recurrences() as $value => $label)
                        <option value="{{ $value }}" @selected(old('recurrence', $case->recurrence) === $value)>{{ $label }}</option>
                    @endforeach
                </select>
            </label>
            <label>الاستحقاق القادم
                <input type="date" name="next_due_on"
                       value="{{ old('next_due_on', $case->next_due_on?->toDateString()) }}">
            </label>
        </div>

        <label>مرفقات (اختياري — تقدر تختار أكتر من ملف)
            <input type="file" name="attachments[]" multiple>
        </label>

        <div class="form-actions">
            <button type="submit" class="btn btn-primary">حفظ</button>
            <a href="{{ route('cases.index') }}" class="btn btn-ghost">إلغاء</a>
        </div>
    </form>
@endsection
