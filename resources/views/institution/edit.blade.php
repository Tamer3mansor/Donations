@extends('layouts.app')

@section('title', 'بيانات الجهة')

@section('content')
    <h1 class="page-title">بيانات الجهة</h1>

    <form method="POST" action="{{ route('institution.update') }}" class="card form">
        @csrf
        @method('PUT')

        <div class="form-row">
            <label class="grow">اسم الجهة
                <input type="text" name="name" value="{{ old('name', $institution->name) }}" required>
            </label>
            <label>التليفون
                <input type="text" name="phone" value="{{ old('phone', $institution->phone) }}">
            </label>
        </div>

        <label>العنوان
            <input type="text" name="address" value="{{ old('address', $institution->address) }}">
        </label>

        <p class="hint">العملة الحالية: {{ $institution->currency }} — كل المبالغ محفوظة بالقروش (أعداد صحيحة).</p>

        <div class="form-actions">
            <button type="submit" class="btn btn-primary">حفظ</button>
        </div>
    </form>
@endsection
