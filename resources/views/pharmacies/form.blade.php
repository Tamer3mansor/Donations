@extends('layouts.app')

@section('title', $pharmacy->exists ? 'تعديل صيدلية' : 'صيدلية جديدة')

@section('content')
    <h1 class="page-title">{{ $pharmacy->exists ? 'تعديل صيدلية' : 'صيدلية جديدة' }}</h1>

    <form method="POST"
          action="{{ $pharmacy->exists ? route('pharmacies.update', $pharmacy) : route('pharmacies.store') }}"
          class="card form">
        @csrf
        @if($pharmacy->exists)
            @method('PUT')
        @endif

        <div class="form-row">
            <label class="grow">الاسم
                <input type="text" name="name" value="{{ old('name', $pharmacy->name) }}" required>
            </label>
            <label>التليفون
                <input type="text" name="phone" value="{{ old('phone', $pharmacy->phone) }}">
            </label>
        </div>

        <label>العنوان
            <input type="text" name="address" value="{{ old('address', $pharmacy->address) }}">
        </label>

        <label>ملاحظات
            <textarea name="note" rows="3">{{ old('note', $pharmacy->note) }}</textarea>
        </label>

        <div class="form-actions">
            <button type="submit" class="btn btn-primary">حفظ</button>
            <a href="{{ route('pharmacies.index') }}" class="btn btn-ghost">إلغاء</a>
        </div>
    </form>
@endsection
