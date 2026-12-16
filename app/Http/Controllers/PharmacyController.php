<?php

namespace App\Http\Controllers;

use App\Models\Pharmacy;
use App\Repositories\PharmacyDebtRepository;
use App\Repositories\PharmacyRepository;
use App\Support\Money;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class PharmacyController extends Controller
{
    public function __construct(
        private readonly PharmacyRepository $pharmacies,
        private readonly PharmacyDebtRepository $debts,
    ) {}

    public function index(Request $request): View
    {
        return view('pharmacies.index', [
            'pharmacies' => $this->pharmacies->paginate($request->query('q')),
            'search' => $request->query('q'),
        ]);
    }

    public function create(): View
    {
        $this->authorize('create', Pharmacy::class);

        return view('pharmacies.form', ['pharmacy' => new Pharmacy]);
    }

    public function store(Request $request): RedirectResponse
    {
        $this->authorize('create', Pharmacy::class);

        $pharmacy = Pharmacy::create($this->validated($request));

        return redirect()->route('pharmacies.index')->with('status', 'تم إضافة الصيدلية: '.$pharmacy->name);
    }

    public function show(int $pharmacy): View
    {
        $pharmacy = $this->pharmacies->find($pharmacy);

        $this->authorize('view', $pharmacy);

        return view('pharmacies.show', [
            'pharmacy' => $pharmacy->load(['debts' => fn ($q) => $q->orderBy('due_on')]),
            'debts' => $this->debts->paginate(['pharmacy_id' => $pharmacy->id]),
            'outstanding' => $pharmacy->outstandingPiasters(),
        ]);
    }

    public function edit(int $pharmacy): View
    {
        $pharmacy = $this->pharmacies->find($pharmacy);

        $this->authorize('update', $pharmacy);

        return view('pharmacies.form', ['pharmacy' => $pharmacy]);
    }

    public function update(Request $request, int $pharmacy): RedirectResponse
    {
        $pharmacy = $this->pharmacies->find($pharmacy);

        $this->authorize('update', $pharmacy);

        $pharmacy->update($this->validated($request));

        return redirect()->route('pharmacies.index')->with('status', 'تم تحديث الصيدلية.');
    }

    public function destroy(int $pharmacy): RedirectResponse
    {
        $pharmacy = $this->pharmacies->find($pharmacy);

        $this->authorize('delete', $pharmacy);

        if ($pharmacy->debts()->exists()) {
            return back()->withErrors(['pharmacy' => 'الصيدلية عليها ديون مسجلة، احذفها الأول.']);
        }

        $pharmacy->delete();

        return redirect()->route('pharmacies.index')->with('status', 'تم حذف الصيدلية.');
    }

    /**
     * @return array<string, mixed>
     */
    private function validated(Request $request): array
    {
        return $request->validate([
            'name' => ['required', 'string', 'max:150'],
            'phone' => ['nullable', 'string', 'max:30'],
            'address' => ['nullable', 'string', 'max:190'],
            'note' => ['nullable', 'string', 'max:1000'],
        ]);
    }
}
