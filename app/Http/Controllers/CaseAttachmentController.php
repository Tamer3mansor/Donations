<?php

namespace App\Http\Controllers;

use App\Models\CaseAttachment;
use App\Services\AttachmentService;
use Symfony\Component\HttpFoundation\StreamedResponse;

class CaseAttachmentController extends Controller
{
    public function __construct(private readonly AttachmentService $attachments) {}

    /**
     * الراوت ده محمي بـ middleware('signed') — الرابط صالح ١٠ دقايق بس.
     */
    public function download(int $attachment): StreamedResponse
    {
        $attachment = CaseAttachment::query()->findOrFail($attachment);

        $this->authorize('view', $attachment);

        return $this->attachments->download($attachment);
    }
}
