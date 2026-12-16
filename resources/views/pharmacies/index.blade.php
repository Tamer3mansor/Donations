@extends('layouts.app')

@section('title', 'الصيدليات')

@section('content')
    <div class="card-head">
        <h1 class="page-title">الصيدليات</h1>
        @can('create', \App\Models\Pharmacy::class)
            <a href="{{ route('pharmacies.create') }}" class="btn btn-primary">+ صيدلية</a>
        @endcan
    </div>

    <form method="GET" action="{{ route('pharmacies.index') }}" class="filters card">
        <label>بحث
            <input type="text" name="q" value="{{ $search }}" placeholder="اسم أو تليفون">
        </label>
        <button type="submit" class="btn btn-primary">بحث</button>
    </form>

    <section class="card">
        @if($pharmacies->count())
            <div class="table-wrap">
                <table class="table">
                    <thead><tr><th>الاسم</th><th>التليفون</th><th>العنوان</th><th>المتبقي عليها</th></tr></thead>
                    <tbody>
                    @foreach($pharmacies as $pharmacy)
                        <tr>
                            <td><a href="{{ route('pharmacies.show', $pharmacy) }}">{{ $pharmacy->name }}</a></td>
                            <td>{{ $pharmacy->phone ?: '—' }}</td>
                            <td>{{ $pharmacy->address ?: '—' }}</td>
                            <td>{{ \App\Support\Money::format($pharmacy->outstandingPiasters()) }}</td>
                        </tr>
                    @endforeach
                    </tbody>
                </table>
            </div>
            {{ $pharmacies->links() }}
        @else
            <p class="muted">مفيش صيدليات مسجلة.</p>
        @endif
    </section>
@endsection
