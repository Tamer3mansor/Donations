<?php

namespace App\Http\Controllers;

use App\Models\CaseAttachment;
use App\Models\DonationCase;
use App\Repositories\CaseRepository;
use App\Repositories\TransactionRepository;
use App\Services\CaseService;
use App\Support\Money;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class CaseController extends Controller
{
    public function __construct(
        private readonly CaseRepository $cases,
        private readonly CaseService $service,
        private readonly TransactionRepository $transactions,
    ) {}

    public function index(Request $request): View
    {
        $filters = [
            'status' => $request->query('status'),
            'q' => $request->query('q'),
        ];

        return view('cases.index', [
            'cases' => $this->cases->paginate($filters),
            'filters' => $filters,
        ]);
    }

    public function create(): View
    {
        $this->authorize('create', DonationCase::class);

        return view('cases.form', ['case' => new DonationCase]);
    }

    public function store(Request $request): RedirectResponse
    {
        $this->authorize('create', DonationCase::class);

        $data = $this->validated($request);
        $files = $request->file('attachments', []);

        $case = $this->service->create($data, is_array($files) ? $files : [$files], $request->user());

        return $this->redirectToCase($case, 'تم حفظ الحالة.');
    }

    public function show(int $case): View
    {
        $case = $this->cases->find($case);

        $this->authorize('view', $case);

        return view('cases.show', [
            'case' => $case->load(['attachments.uploader:id,name', 'creator:id,name']),
            'totals' => $this->transactions->sumForCase($case->id),
            'transactions' => $case->transactions()
                ->with('creator:id,name')
                ->orderByDesc('occurred_at')
                ->limit(20)
                ->get(),
        ]);
    }

    public function edit(int $case): View
    {
        $case = $this->cases->find($case);

        $this->authorize('update', $case);

        return view('cases.form', ['case' => $case]);
    }

    public function update(Request $request, int $case): RedirectResponse
    {
        $case = $this->cases->find($case);

        $this->authorize('update', $case);

        $data = $this->validated($request);
        $files = $request->file('attachments', []);

        $this->service->update($case, $data, is_array($files) ? $files : [$files], $request->user());

        return $this->redirectToCase($case, 'تم تحديث الحالة.');
    }

    /**
     * لو مرفق فشل، الحالة بتتحفظ برضه وبيظهر تحذير بدل ما كل الإدخال يضيع.
     */
    private function redirectToCase(DonationCase $case, string $status): RedirectResponse
    {
        $redirect = redirect()->route('cases.show', $case)->with('status', $status);

        if ($this->service->failedAttachments > 0) {
            $redirect->with('warning', 'الحالة اتحفظت، بس '.$this->service->failedAttachments
                .' مرفق مش اترفع — فيه مشكلة في إعدادات التخزين. راجع اللوج أو كلّم مدير النظام.');
        }

        return $redirect;
    }

    public function destroy(int $case): RedirectResponse
    {
        $case = $this->cases->find($case);

        $this->authorize('delete', $case);

        $this->service->delete($case);

        return redirect()->route('cases.index')->with('status', 'تم حذف الحالة.');
    }

    public function storeAttachment(Request $request, int $case): RedirectResponse
    {
        $case = $this->cases->find($case);

        $this->authorize('update', $case);

        $request->validate([
            'file' => ['required', 'file', 'max:'.config('donations.max_attachment_kb')],
        ]);

        $this->service->attach($case, $request->file('file'), $request->user());

        return back()->with('status', 'تم رفع المرفق.');
    }

    public function destroyAttachment(int $case, int $attachment): RedirectResponse
    {
        $attachment = CaseAttachment::query()
            ->where('case_id', $case)
            ->findOrFail($attachment);

        $this->authorize('delete', $attachment);

        $this->service->detach($attachment);

        return back()->with('status', 'تم حذف المرفق.');
    }

    /**
     * @return array<string, mixed>
     */
    private function validated(Request $request): array
    {
        $validated = $request->validate([
            'title' => ['required', 'string', 'max:180'],
            'description' => ['nullable', 'string', 'max:5000'],
            'target_amount' => ['nullable', 'string', 'regex:/^[\d,]{1,15}(\.\d{1,2})?$/'],
            'status' => ['required', Rule::in(array_keys(DonationCase::statuses()))],
            'is_recurring' => ['nullable', 'boolean'],
            'recurrence' => ['nullable', Rule::in(array_keys(DonationCase::recurrences()))],
            'next_due_on' => ['nullable', 'date'],
            'attachments' => ['nullable', 'array'],
            'attachments.*' => ['file', 'max:'.config('donations.max_attachment_kb')],
        ]);

        $validated['is_recurring'] = $request->boolean('is_recurring');
        $validated['target_amount_piasters'] = Arr::get($validated, 'target_amount')
            ? Money::toMinor($validated['target_amount'])
            : null;

        if (! $validated['is_recurring']) {
            $validated['recurrence'] = null;
            $validated['next_due_on'] = null;
        }

        unset($validated['target_amount']);

        return $validated;
    }
}
