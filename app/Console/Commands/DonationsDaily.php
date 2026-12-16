<?php

namespace App\Console\Commands;

use App\Models\Institution;
use App\Services\AlertService;
use App\Support\TenantContext;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Log;

/**
 * مهمة يومية بسيطة: بتلف على كل الجهات وتسجل التنبيهات المستحقة في الـ log.
 * مش بتعتمد على queue ولا worker — لو الـ scheduler اشتغل (cron خارجي) بتتنفذ،
 * ولو ما اشتغلتش، التنبيهات نفسها بتظهر في الداشبورد وقت الفتح.
 */
class DonationsDaily extends Command
{
    protected $signature = 'donations:daily';

    protected $description = 'تسجيل التنبيهات اليومية (حالات دورية وديون صيدليات) في اللوج';

    public function handle(TenantContext $tenant, AlertService $alerts): int
    {
        $total = 0;

        Institution::query()->orderBy('id')->each(function (Institution $institution) use ($tenant, $alerts, &$total): void {
            $tenant->run($institution->id, function () use ($institution, $alerts, &$total): void {
                $items = $alerts->all();
                $total += count($items);

                foreach ($items as $item) {
                    Log::info('[donations] '.$institution->name.' — '.$item['title'], ['body' => $item['body']]);
                }
            });
        });

        $this->info("تم فحص التنبيهات: {$total}");

        return self::SUCCESS;
    }
}
