<?php

namespace App\Http\Controllers\Internal;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Artisan;
use Symfony\Component\HttpFoundation\Response;

/**
 * بديل الـ cron على استضافة مفيهاش scheduler.
 * cron-job.org (أو أي خدمة) تضرب:
 *   GET /internal/run-scheduler?token=...              → schedule:run
 *   GET /internal/run-scheduler?token=...&task=backup  → نسخة احتياطية فورية
 * والـ token متخزن في SCHEDULER_TOKEN. لو مش متظبط، الراوت بيقفل.
 */
class SchedulerController extends Controller
{
    public function run(Request $request): Response
    {
        $expected = (string) config('donations.scheduler_token');

        if ($expected === '') {
            abort(404);
        }

        $given = (string) $request->query('token', '');

        if (! hash_equals($expected, $given)) {
            abort(403);
        }

        if ($request->query('task') === 'backup') {
            Artisan::call('donations:backup');

            return response(trim(Artisan::output()) ?: 'backup ran', 200)
                ->header('Content-Type', 'text/plain');
        }

        Artisan::call('schedule:run');

        return response(trim(Artisan::output()) ?: 'scheduler ran', 200)
            ->header('Content-Type', 'text/plain');
    }
}
