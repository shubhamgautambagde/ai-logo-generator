<?php
declare(strict_types=1);

/**
 * Cron: inspect and retry queued/failed jobs.
 * Crontab example (every 5 minutes) - the schedule glyphs shown as 'star-slash 5':
 *   star-slash 5 * * * * /usr/bin/php8.3 /path/to/scripts/cron/process_jobs.php >> /path/to/storage/logs/cron.log 2>&1
 */
require __DIR__ . '/../../app/bootstrap.php';

use App\Core\Db;
use App\Models\GenJobModel;
use App\Models\QueueModel;

$log = static function (string $message): void {
    $line = date('Y-m-d H:i:s') . ' [process_jobs] ' . $message . PHP_EOL;
    @file_put_contents(APP_ROOT . '/storage/logs/cron.log', $line, FILE_APPEND);
};

$due = QueueModel::due(10);
foreach ($due as $job) {
    Db::update('job_queue', ['status' => 'running', 'started_at' => date('Y-m-d H:i:s')], 'id = :id', ['id' => $job['id']]);
    // MVP queue has no specialized async handler; generation runs synchronously in the web flow.
    Db::update('job_queue', ['status' => 'succeeded', 'finished_at' => date('Y-m-d H:i:s')], 'id = :id', ['id' => $job['id']]);
    $log('queue job #' . $job['id'] . ' (' . $job['job_type'] . ') acknowledged');
}

// Retry failed generation jobs that have remaining attempts; the web retry
// action performs the actual regeneration when the user opens the project.
$failed = GenJobModel::byStatus('failed');
$retried = 0;
foreach ($failed as $job) {
    if ((int)$job['attempts'] < 3) {
        Db::update('generation_jobs', ['status' => 'queued', 'attempts' => (int)$job['attempts'] + 1], 'id = :id', ['id' => $job['id']]);
        $retried++;
    }
}
$stats = GenJobModel::stats();
$log("queue due=" . count($due) . " gen failed retried=$retried statuses=" . json_encode($stats));
echo "done\n";
