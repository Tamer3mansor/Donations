@if($transactions->count())
    <div class="table-wrap">
        <table class="table">
            <thead>
            <tr>
                <th>التاريخ</th>
                <th>النوع</th>
                <th>المبلغ</th>
                <th>المتبرع</th>
                <th>المستلم</th>
                <th>الحالة / الصيدلية</th>
                <th>طريقة الدفع</th>
                <th>سجّلها</th>
                @if($showDelete ?? false)
                    <th></th>
                @endif
            </tr>
            </thead>
            <tbody>
            @foreach($transactions as $transaction)
                <tr>
                    <td>{{ $transaction->occurred_at?->format('Y-m-d') }}</td>
                    <td>
                        <span class="pill {{ $transaction->isIncoming() ? 'pill-in' : 'pill-out' }}">
                            {{ $transaction->typeLabel() }}
                        </span>
                    </td>
                    <td class="{{ $transaction->isIncoming() ? 'pos' : 'neg' }}">
                        {{ $transaction->isIncoming() ? '+' : '−' }}{{ \App\Support\Money::format($transaction->amount_piasters) }}
                    </td>
                    <td>{{ $transaction->donor_name ?: '—' }}</td>
                    <td>{{ $transaction->recipient ?: '—' }}</td>
                    <td>
                        @if($transaction->case)
                            <a href="{{ route('cases.show', $transaction->case) }}">{{ $transaction->case->title }}</a>
                        @elseif($transaction->pharmacy)
                            <a href="{{ route('pharmacies.show', $transaction->pharmacy) }}">{{ $transaction->pharmacy->name }}</a>
                        @else
                            —
                        @endif
                    </td>
                    <td>{{ $transaction->method ? $transaction->methodLabel() : '—' }}</td>
                    <td>{{ $transaction->creator?->name ?? '—' }}</td>
                    @if($showDelete ?? false)
                        <td>
                            @can('delete', $transaction)
                                <form method="POST" action="{{ route('transactions.destroy', $transaction) }}"
                                      onsubmit="return confirm('حذف الحركة هيعكس أثرها على الرصيد. متأكد؟');">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="btn btn-danger btn-sm">حذف</button>
                                </form>
                            @endcan
                        </td>
                    @endif
                </tr>
            @endforeach
            </tbody>
        </table>
    </div>
@else
    <p class="muted">مفيش حركات مسجلة.</p>
@endif
