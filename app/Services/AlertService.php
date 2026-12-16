<?php

namespace App\Services;

use App\Repositories\CaseRepository;
use App\Repositories\PharmacyDebtRepository;
use App\Support\Money;

/**
 * التنبيهات بتتحسب وقت فتح الصفحة (on read) — من غير scheduler ومن غير workers،
 * لأن استضافة Render المجانية مش مضمونة فيها cron.
 */
class AlertService
{
    public function __construct(
        private readonly CaseRepository $cases,
        private readonly PharmacyDebtRepository $debts,
    ) {}

    /**
     * @return array<int, array{level:string, title:string, body:string, url:string}>
     */
    public function all(): array
    {
        $alerts = [];

        foreach ($this->cases->dueRecurring() as $case) {
            $alerts[] = [
                'level' => 'warn',
                'title' => 'حالة دورية مستحقة: '.$case->title,
                'body' => 'الموعد كان '.$case->next_due_on?->translatedFormat('j F Y').'. سجّل التبرع أو قدّم الموعد.',
                'url' => route('cases.show', $case),
            ];
        }

        foreach ($this->debts->overdue() as $debt) {
            $alerts[] = [
                'level' => 'danger',
                'title' => 'دين متأخر: '.($debt->pharmacy?->name ?? 'صيدلية'),
                'body' => 'المتبقي '.Money::format($debt->remainingPiasters()).' — كان مستحق '.$debt->due_on?->translatedFormat('j F Y').'.',
                'url' => route('debts.index', ['pharmacy_id' => $debt->pharmacy_id]),
            ];
        }

        foreach ($this->debts->dueSoon(7) as $debt) {
            $alerts[] = [
                'level' => 'info',
                'title' => 'دين مستحق قريبًا: '.($debt->pharmacy?->name ?? 'صيدلية'),
                'body' => 'المتبقي '.Money::format($debt->remainingPiasters()).' — مستحق '.$debt->due_on?->translatedFormat('j F Y').'.',
                'url' => route('debts.index', ['pharmacy_id' => $debt->pharmacy_id]),
            ];
        }

        return $alerts;
    }

    public function count(): int
    {
        return count($this->all());
    }
}
