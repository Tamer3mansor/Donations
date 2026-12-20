<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use PDO;

/**
 * نسخة احتياطية للداتابيز على نفس قرص المرفقات (S3/Supabase أو local).
 * مش محتاج mysqldump: بيعمل الـ dump بـ PDO (SHOW CREATE TABLE + INSERTs) ويضغطه gzip.
 *
 * التشغيل:  php artisan donations:backup [--keep=14]
 * على Render Free: بيتشغل من الـ scheduler (03:15) عن طريق نفس ping بتاع cron-job.org،
 * أو يدويًا: GET /internal/run-scheduler?token=...&task=backup
 */
class BackupDatabase extends Command
{
    protected $signature = 'donations:backup {--keep=14 : عدد الأيام اللي تتحفظ}';

    protected $description = 'نسخة احتياطية مضغوطة من الداتابيز على قرص المرفقات';

    public function handle(): int
    {
        $disk = (string) config('donations.attachments_disk', config('filesystems.default'));
        $keepDays = max(1, (int) $this->option('keep'));

        try {
            $sql = $this->dump();
        } catch (\Throwable $e) {
            $this->error('فشل إنشاء النسخة: '.$e->getMessage());

            return self::FAILURE;
        }

        $path = 'backups/donations-'.now()->format('Y-m-d_His').'.sql.gz';

        try {
            Storage::disk($disk)->put($path, gzencode($sql, 9));
        } catch (\Throwable $e) {
            $this->error('فشل رفع النسخة على القرص: '.$e->getMessage());

            return self::FAILURE;
        }

        $deleted = $this->prune($disk, $keepDays);

        $this->info(sprintf(
            'تم: %s (%s KB) على القرص %s — اتمسح %d نسخة قديمة',
            $path,
            number_format(strlen($sql) / 1024, 1),
            $disk,
            $deleted
        ));

        return self::SUCCESS;
    }

    private function dump(): string
    {
        /** @var PDO $pdo */
        $pdo = DB::connection()->getPdo();

        $sql = "-- donations backup\n-- ".now()->toDateTimeString()."\n";
        $sql .= "SET NAMES utf8mb4;\nSET FOREIGN_KEY_CHECKS=0;\n";

        $tables = $pdo->query('SHOW TABLES')->fetchAll(PDO::FETCH_COLUMN);

        foreach ($tables as $table) {
            $create = $pdo->query("SHOW CREATE TABLE `{$table}`")->fetch(PDO::FETCH_NUM);

            $sql .= "\nDROP TABLE IF EXISTS `{$table}`;\n".$create[1].";\n";

            $stmt = $pdo->query("SELECT * FROM `{$table}`");

            // FETCH_ASSOC صريح: الافتراضي ممكن يرجّع أسماء وأرقام الأعمدة مع بعض
            while (($row = $stmt->fetch(PDO::FETCH_ASSOC)) !== false) {
                $columns = array_map(fn ($c) => "`{$c}`", array_keys($row));
                $values = array_map(
                    fn ($v) => $v === null ? 'NULL' : $pdo->quote((string) $v),
                    array_values($row)
                );

                $sql .= "INSERT INTO `{$table}` (".implode(',', $columns).') VALUES ('.implode(',', $values).");\n";
            }
        }

        return $sql."\nSET FOREIGN_KEY_CHECKS=1;\n";
    }

    private function prune(string $disk, int $keepDays): int
    {
        $storage = Storage::disk($disk);
        $deleted = 0;

        foreach ($storage->files('backups') as $file) {
            if (! preg_match('/donations-(\d{4}-\d{2}-\d{2})_\d{6}\.sql\.gz$/', $file, $m)) {
                continue;
            }

            if (now()->startOfDay()->diffInDays(\Illuminate\Support\Carbon::parse($m[1])->startOfDay(), false) >= $keepDays) {
                $storage->delete($file);
                $deleted++;
            }
        }

        return $deleted;
    }
}
