<?php

namespace App\Http\Controllers;

use App\Models\DonationCase;
use App\Models\Pharmacy;
use App\Models\Transaction;
use App\Repositories\CaseRepository;
use App\Repositories\PharmacyDebtRepository;
use App\Repositories\PharmacyRepository;
use App\Repositories\TransactionRepository;
use App\Services\TransactionService;
use App\Support\Money;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class TransactionController extends Controller
{
    public function __construct(
        private readonly TransactionRepository $transactions,
        private readonly TransactionService $service,
        private readonly CaseRepository $cases,
        private readonly PharmacyRepository $pharmacies,
        private readonly PharmacyDebtRepository $debts,
    ) {}

    public function index(Request $request): View
    {
        $filters = [
            'type' => $request->query('type'),
            'case_id' => $request->query('case_id') ? (int) $request->query('case_id') : null,
            'pharmacy_id' => $request->query('pharmacy_id') ? (int) $request->query('pharmacy_id') : null,
            'from' => $request->query('from'),
            'to' => $request->query('to'),
            'q' => $request->query('q'),
        ];

        return view('transactions.index', [
            'transactions' => $this->transactions->paginate($filters),
            'filters' => $filters,
            'types' => Transaction::types(),
            'cases' => $this->cases->openCases(),
            'pharmacies' => $this->pharmacies->all(),
        ]);
    }

    public function create(Request $request): View
    {
        $this->authorize('create', Transaction::class);

        $type = $request->query('type', Transaction::TYPE_DONATION);

        if (! array_key_exists($type, Transaction::types())) {
            $type = Transaction::TYPE_DONATION;
        }

        return view('transactions.create', [
            'type' => $type,
            'types' => Transaction::types(),
            'methods' => Transaction::methods(),
            'cases' => $this->cases->openCases(),
            'pharmacies' => $this->pharmacies->all(),
            'debts' => $this->debts->paginate(['open' => true], 200),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $this->authorize('create', Transaction::class);

        $data = $this->validated($request);

        $this->service->record($data, $request->user());

        return redirect()
            ->route('transactions.index')
            ->with('status', 'تم تسجيل الحركة وتحديث رصيد الصندوق.');
    }

    /**
     * مفيش صفحة تفاصيل مستقلة للحركة. الراوت موجود عشان أي لينك قديم
     * أو عنوان متخربط يرجّع 404 مفهوم بدل 405 Method Not Allowed.
     */
    public function show(int $transaction): never
    {
        abort(404);
    }

    public function destroy(Request $request, int $transaction): RedirectResponse
    {
        $transaction = $this->transactions->find($transaction);

        $this->authorize('delete', $transaction);

        $this->service->delete($transaction, $request->user());

        return back()->with('status', 'تم حذف الحركة وعكس أثرها على الرصيد.');
    }

    /**
     * @return array<string, mixed>
     */
    private function validated(Request $request): array
    {
        $validated = $request->validate([
            'type' => ['required', Rule::in(array_keys(Transaction::types()))],
            'amount' => ['required', 'string', 'regex:/^[\d,]{1,15}(\.\d{1,2})?$/'],
            'method' => ['nullable', Rule::in(array_keys(Transaction::methods()))],
            'donor_name' => ['nullable', 'string', 'max:150'],
            'donor_phone' => ['nullable', 'string', 'max:30'],
            'recipient' => ['nullable', 'string', 'max:150'],
            'case_id' => ['nullable', 'integer', 'exists:cases,id'],
            'pharmacy_id' => ['nullable', 'integer', 'exists:pharmacies,id'],
            'pharmacy_debt_id' => ['nullable', 'integer', 'exists:pharmacy_debts,id'],
            'note' => ['nullable', 'string', 'max:2000'],
            'occurred_at' => ['nullable', 'date'],
        ]);

        $type = $validated['type'];

        $requiresMethod = in_array($type, [Transaction::TYPE_DONATION, Transaction::TYPE_DEPOSIT], true);

        if ($requiresMethod && empty($validated['method'])) {
            throw ValidationException::withMessages(['method' => 'طريقة الدفع مطلوبة.']);
        }

        if ($type === Transaction::TYPE_WITHDRAW_TO_CASE) {
            if (empty($validated['case_id'])) {
                throw ValidationException::withMessages(['case_id' => 'لازم تحدد الحالة.']);
            }

            if (empty($validated['recipient'])) {
                $validated['recipient'] = DonationCase::query()->find($validated['case_id'])?->title;
            }
        }

        if ($type === Transaction::TYPE_PHARMACY_PAYMENT) {
            if (empty($validated['pharmacy_id'])) {
                throw ValidationException::withMessages(['pharmacy_id' => 'لازم تحدد الصيدلية.']);
            }

            if (empty($validated['recipient'])) {
                $validated['recipient'] = Pharmacy::query()->find($validated['pharmacy_id'])?->name;
            }
        }

        if (empty($validated['recipient'])) {
            throw ValidationException::withMessages(['recipient' => 'المستلم مطلوب.']);
        }

        $validated['amount_piasters'] = Money::toMinor($validated['amount']);
        unset($validated['amount']);

        if ($type !== Transaction::TYPE_DONATION) {
            $validated['donor_name'] = $validated['donor_name'] ?? null;
        }

        return $validated;
    }
}
