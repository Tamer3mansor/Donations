<?php

use Illuminate\Support\Facades\Schedule;

/*
 * على Render المجانية مفيش cron ولا workers، فالجدولة دي بتتنفذ بس
 * لو ضربت GET /internal/run-scheduler?token=... من خدمة زي cron-job.org.
 */
Schedule::command('donations:daily')->dailyAt('08:00');
