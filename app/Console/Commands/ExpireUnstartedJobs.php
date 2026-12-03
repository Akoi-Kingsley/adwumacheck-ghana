<?php

namespace App\Console\Commands;

use App\Models\ServiceJob;
use App\Services\EscrowService;
use Illuminate\Console\Command;

class ExpireUnstartedJobs extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'jobs:expire-unstarted';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Auto-cancel and refund funded jobs where the artisan failed to verify the Arrival PIN within 2 hours past scheduled_for.';

    public function handle(EscrowService $escrowService): int
    {
        $graceHours = (int) config('adwuma.no_show_grace_hours', 2);
        $cutoff = now()->subHours($graceHours);

        $candidates = ServiceJob::query()
            ->where('status', ServiceJob::STATUS_FUNDED)
            ->whereNull('arrival_verified_at')
            ->whereNotNull('scheduled_for')
            ->where('scheduled_for', '<=', $cutoff)
            ->get();

        $expiredCount = 0;

        foreach ($candidates as $job) {
            if ($escrowService->expireUnstartedNoShowJob($job)) {
                $expiredCount++;
            }
        }

        $this->info("Auto-refunded {$expiredCount} unstarted no-show job(s).");

        return self::SUCCESS;
    }
}
