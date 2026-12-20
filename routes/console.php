<?php

use Illuminate\Support\Facades\Schedule;

/*
 * على Render المجانية مفيش cron ولا workers، فالتنفيذ بيجي من:
 *   GET /internal/run-scheduler?token=...   (cron-job.org كل 5 دقايق)
 * أو من cron السيرفر لو المشروع اتنقل على VPS.
 */
Schedule::command('donations:daily')->dailyAt('08:00');

// نسخة احتياطية يومية للداتابيز على نفس قرص المرفقات (S3/Supabase)
Schedule::command('donations:backup')->dailyAt('03:15');
