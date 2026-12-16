<?php

namespace App\Http\Controllers;

use App\Models\PharmacyDebt;
use App\Repositories\PharmacyDebtRepository;
use App\Repositories\PharmacyRepository;
use App\Support\Money;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class PharmacyDebtController extends Controller
{
    public function __construct(
        private readonly PharmacyDebtRepository $debts,
        private readonly PharmacyRepository $pharmacies,
    ) {}

    public function index(Request $request): View
    {
        $filters = [
            'pharmacy_id' => $request->query('pharmacy_id') ? (int) $request->query('pharmacy_id') : null,
            'open' => $request->boolean('open'),
        ];

        return view('debts.index', [
            'debts' => $this->debts->paginate($filters),
            'filters' => $filters,
            'pharmacies' => $this->pharmacies->all(),
        ]);
    }

    public function create(): View
    {
        $this->authorize('create', PharmacyDebt::class);

        return view('debts.create', [
            'pharmacies' => $this->pharmacies->all(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $this->authorize('create', PharmacyDebt::class);

        $validated = $request->validate([
            'pharmacy_id' => ['required', 'integer', 'exists:pharmacies,id'],
            'amount' => ['required', 'string', 'regex:/^[\d,]{1,15}(\.\d{1,2})?$/'],
            'paid' => ['nullable', 'string', 'regex:/^[\d,]{1,15}(\.\d{1,2})?$/'],
            'due_on' => ['nullable', 'date'],
            'note' => ['nullable', 'string', 'max:1000'],
        ]);

        $amount = Money::toMinor($validated['amount']) ?? 0;
        $paid = Money::toMinor($validated['paid'] ?? null) ?? 0;

        if ($paid > $amount) {
            return back()->withInput()->withErrors(['paid' => 'المدفوع أكبر من إجمالي الدين.']);
        }

        PharmacyDebt::create([
            'pharmacy_id' => $validated['pharmacy_id'],
            'amount_piasters' => $amount,
            'paid_piasters' => $paid,
            'due_on' => $validated['due_on'] ?? null,
            'note' => $validated['note'] ?? null,
        ]);

        return redirect()->route('debts.index')->with('status', 'تم تسجيل الدين.');
    }

    public function destroy(int $debt): RedirectResponse
    {
        $debt = $this->debts->find($debt);

        $this->authorize('delete', $debt);

        $debt->delete();

        return redirect()->route('debts.index')->with('status', 'تم حذف الدين.');
    }
}
