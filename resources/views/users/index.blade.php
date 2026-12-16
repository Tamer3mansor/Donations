@extends('layouts.app')

@section('title', 'المستخدمون')

@section('content')
    <div class="card-head">
        <h1 class="page-title">المستخدمون</h1>
        <a href="{{ route('users.create') }}" class="btn btn-primary">+ مستخدم</a>
    </div>

    <section class="card">
        <div class="table-wrap">
            <table class="table">
                <thead><tr><th>الاسم</th><th>الإيميل</th><th>الدور</th><th>الحالة</th><th></th></tr></thead>
                <tbody>
                @foreach($users as $user)
                    <tr>
                        <td>{{ $user->name }}</td>
                        <td>{{ $user->email }}</td>
                        <td>{{ $user->roleLabel() }}</td>
                        <td>{{ $user->is_active ? 'نشط' : 'موقوف' }}</td>
                        <td>
                            @can('delete', $user)
                                <form method="POST" action="{{ route('users.destroy', $user) }}"
                                      onsubmit="return confirm('إيقاف الحساب؟');">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="btn btn-danger btn-sm">إيقاف</button>
                                </form>
                            @endcan
                        </td>
                    </tr>
                @endforeach
                </tbody>
            </table>
        </div>
        {{ $users->links() }}
    </section>
@endsection
