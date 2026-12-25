<?php

namespace App\Services;

use App\Models\CaseAttachment;
use App\Models\DonationCase;
use App\Models\User;
use App\Support\TenantContext;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;

class CaseService
{
    /**
     * عدد المرفقات اللي فشل رفعها في آخر عملية — عشان الكونترولر يعرض تحذير
     * بدل ما يضيع الحالة كلها بسبب مشكلة في التخزين.
     */
    public int $failedAttachments = 0;

    public function __construct(
        private readonly TenantContext $tenant,
        private readonly AttachmentService $attachments,
    ) {}

    /**
     * @param  array<string, mixed>  $data
     * @param  array<int, UploadedFile>  $files
     */
    public function create(array $data, array $files, User $actor): DonationCase
    {
        return DB::transaction(function () use ($data, $files, $actor): DonationCase {
            $case = DonationCase::create([
                'institution_id' => $this->tenant->requireId(),
                'title' => $data['title'],
                'description' => Arr::get($data, 'description'),
                'target_amount_piasters' => Arr::get($data, 'target_amount_piasters'),
                'status' => Arr::get($data, 'status', DonationCase::STATUS_OPEN),
                'is_recurring' => (bool) Arr::get($data, 'is_recurring', false),
                'recurrence' => Arr::get($data, 'recurrence'),
                'next_due_on' => Arr::get($data, 'next_due_on'),
                'created_by' => $actor->id,
            ]);

            $this->storeFiles($case, $files, $actor);

            return $case;
        });
    }

    /**
     * @param  array<string, mixed>  $data
     * @param  array<int, UploadedFile>  $files
     */
    public function update(DonationCase $case, array $data, array $files, User $actor): DonationCase
    {
        return DB::transaction(function () use ($case, $data, $files, $actor): DonationCase {
            $case->fill([
                'title' => $data['title'],
                'description' => Arr::get($data, 'description'),
                'target_amount_piasters' => Arr::get($data, 'target_amount_piasters'),
                'status' => Arr::get($data, 'status', $case->status),
                'is_recurring' => (bool) Arr::get($data, 'is_recurring', false),
                'recurrence' => Arr::get($data, 'recurrence'),
                'next_due_on' => Arr::get($data, 'next_due_on'),
            ]);

            $case->save();

            $this->storeFiles($case, $files, $actor);

            return $case;
        });
    }

    /**
     * رفع المرفقات واحد واحد. أي ملف بيفشل بيتسجل في اللوج وبيتعدّ،
     * والحالة نفسها بتتحفظ — أحسن من إن المستخدم يخسر كل البيانات.
     *
     * @param  array<int, UploadedFile>  $files
     */
    private function storeFiles(DonationCase $case, array $files, User $actor): void
    {
        foreach ($files as $file) {
            if (! $file instanceof UploadedFile) {
                continue;
            }

            try {
                $this->attachments->store($case, $file, $actor);
            } catch (\Throwable $e) {
                $this->failedAttachments++;
                report($e);
            }
        }
    }

    public function delete(DonationCase $case): void
    {
        DB::transaction(function () use ($case): void {
            foreach ($case->attachments as $attachment) {
                $this->attachments->delete($attachment);
            }

            $case->delete();
        });
    }

    public function attach(DonationCase $case, UploadedFile $file, User $actor): CaseAttachment
    {
        return $this->attachments->store($case, $file, $actor);
    }

    public function detach(CaseAttachment $attachment): void
    {
        $this->attachments->delete($attachment);
    }
}
