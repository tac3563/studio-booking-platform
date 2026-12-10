<?php

namespace App\Console\Commands;

use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

/**
 * Failed jobs sit quietly in a table. Logging them as errors puts them in front of
 * whoever watches the host's logs or alerts, such as a refund that never happened.
 */
#[Signature('queue:report-failed {--minutes=60 : How far back to look}')]
#[Description('Log jobs that failed recently, so they show up in the error logs')]
class ReportFailedJobs extends Command
{
    public function handle(): int
    {
        $failed = DB::table('failed_jobs')
            ->where('failed_at', '>=', now()->subMinutes((int) $this->option('minutes')))
            ->orderBy('failed_at')
            ->get(['uuid', 'queue', 'payload', 'exception', 'failed_at']);

        if ($failed->isEmpty()) {
            $this->info('No jobs failed.');

            return self::SUCCESS;
        }

        foreach ($failed as $job) {
            /** @var array{displayName?: string} $payload */
            $payload = json_decode($job->payload, true) ?: [];

            Log::error('A queued job failed.', [
                'uuid' => $job->uuid,
                'job' => $payload['displayName'] ?? 'unknown',
                'queue' => $job->queue,
                'failed_at' => $job->failed_at,
                'exception' => Str::before($job->exception, "\n"),
                'retry' => "php artisan queue:retry {$job->uuid}",
            ]);
        }

        $this->warn("{$failed->count()} job(s) failed. See the error log.");

        return self::SUCCESS;
    }
}
