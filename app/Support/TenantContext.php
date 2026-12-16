<?php

namespace App\Support;

use RuntimeException;

/**
 * الجهة الحالية (institution) للطلب الحالي.
 * بيتحدد في Middleware بعد تسجيل الدخول، والـ Global Scope بيقرأ منه.
 */
class TenantContext
{
    private ?int $institutionId = null;

    public function set(?int $institutionId): void
    {
        $this->institutionId = $institutionId;
    }

    public function id(): ?int
    {
        return $this->institutionId;
    }

    public function has(): bool
    {
        return $this->institutionId !== null;
    }

    public function requireId(): int
    {
        if ($this->institutionId === null) {
            throw new RuntimeException('لا توجد جهة محددة في الطلب الحالي.');
        }

        return $this->institutionId;
    }

    /**
     * تنفيذ كود في سياق جهة معينة (مفيد في الاختبارات والـ seeders).
     */
    public function run(?int $institutionId, callable $callback): mixed
    {
        $previous = $this->institutionId;
        $this->institutionId = $institutionId;

        try {
            return $callback();
        } finally {
            $this->institutionId = $previous;
        }
    }
}
