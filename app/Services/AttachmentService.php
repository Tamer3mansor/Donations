<?php

namespace App\Services;

use App\Models\CaseAttachment;
use App\Models\DonationCase;
use App\Models\User;
use App\Support\TenantContext;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Str;
use RuntimeException;

/**
 * المرفقات بتتخزن على disk متغير من الـ env (local افتراضي، أو S3/R2).
 * الروابط دائمًا مؤقتة: رابط موقّع صالح ١٠ دقايق، مش رابط عام دائم.
 */
class AttachmentService
{
    public function __construct(private readonly TenantContext $tenant) {}

    public function disk(): string
    {
        return (string) config('donations.attachments_disk', config('filesystems.default'));
    }

    public function store(DonationCase $case, UploadedFile $file, User $actor): CaseAttachment
    {
        $institutionId = $this->tenant->requireId();

        $extension = $file->getClientOriginalExtension() ?: $file->extension() ?: 'bin';
        $path = sprintf(
            'institutions/%d/cases/%d/%s.%s',
            $institutionId,
            $case->id,
            Str::uuid()->toString(),
            strtolower($extension)
        );

        Storage::disk($this->disk())->putFileAs('', $file, $path);

        return CaseAttachment::create([
            'institution_id' => $institutionId,
            'case_id' => $case->id,
            'disk' => $this->disk(),
            'path' => $path,
            'original_name' => $file->getClientOriginalName(),
            'mime_type' => $file->getClientMimeType(),
            'size' => (int) $file->getSize(),
            'uploaded_by' => $actor->id,
        ]);
    }

    public function delete(CaseAttachment $attachment): void
    {
        $disk = Storage::disk($attachment->disk);

        if ($disk->exists($attachment->path)) {
            $disk->delete($attachment->path);
        }

        $attachment->delete();
    }

    /**
     * رابط تحميل صالح ١٠ دقايق. على S3/R2 بنستخدم temporaryUrl بتاعة الـ disk،
     * وعلى الـ local disk بنستخدم route موقّع بـ APP_KEY.
     */
    public function temporaryUrl(CaseAttachment $attachment, int $minutes = 10): string
    {
        $disk = Storage::disk($attachment->disk);
        $driver = (string) config('filesystems.disks.'.$attachment->disk.'.driver', 'local');

        if ($driver !== 'local') {
            try {
                return $disk->temporaryUrl($attachment->path, now()->addMinutes($minutes));
            } catch (\Throwable) {
                // لو الـ disk مش بيدعم الروابط المؤقتة نرجع للرابط الموقّع بتاعنا.
            }
        }

        return URL::temporarySignedRoute(
            'attachments.download',
            now()->addMinutes($minutes),
            ['attachment' => $attachment->id]
        );
    }

    public function download(CaseAttachment $attachment): \Symfony\Component\HttpFoundation\StreamedResponse
    {
        $disk = Storage::disk($attachment->disk);

        if (! $disk->exists($attachment->path)) {
            throw new RuntimeException('الملف غير موجود على التخزين.');
        }

        return $disk->download($attachment->path, $attachment->original_name);
    }
}
