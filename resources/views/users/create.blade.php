@extends('layouts.app')

@section('title', 'مستخدم جديد')

@section('content')
    <h1 class="page-title">مستخدم جديد</h1>

    <form method="POST" action="{{ route('users.store') }}" class="card form">
        @csrf

        <div class="form-row">
            <label class="grow">الاسم
                <input type="text" name="name" value="{{ old('name') }}" required>
            </label>
            <label>الإيميل
                <input type="email" name="email" value="{{ old('email') }}" required>
            </label>
        </div>

        <div class="form-row">
            <label>كلمة المرور (٨ حروف على الأقل)
                <input type="text" name="password" value="{{ old('password') }}" required>
            </label>
            <label>الدور
                <select name="role" required>
                    @foreach($roles as $value => $label)
                        <option value="{{ $value }}" @selected(old('role') === $value)>{{ $label }}</option>
                    @endforeach
                </select>
            </label>
        </div>

        <p class="hint">المدير يشوف ويعدل كل حاجة في الجهة. مدخل البيانات بيسجل تبرعات وحركات بس.</p>

        <div class="form-actions">
            <button type="submit" class="btn btn-primary">حفظ</button>
            <a href="{{ route('users.index') }}" class="btn btn-ghost">إلغاء</a>
        </div>
    </form>
@endsection
