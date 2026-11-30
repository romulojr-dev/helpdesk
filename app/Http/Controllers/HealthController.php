<?php

namespace App\Http\Controllers;

use Illuminate\Contracts\Queue\Queue as QueueContract;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Queue;
use Throwable;

/**
 * For uptime monitors: 200 while the database answers and queued jobs are being
 * picked up, 503 otherwise. The response never says why; the error is reported.
 */
class HealthController extends Controller
{
    public function __invoke(): JsonResponse
    {
        $checks = [
            'database' => $this->passes(fn (): bool => DB::connection()->select('select 1') !== []),
            'queue' => $this->passes(fn (): bool => $this->isBeingWorked(Queue::connection())),
        ];

        $healthy = ! in_array(false, $checks, true);

        return response()->json([
            'status' => $healthy ? 'ok' : 'fail',
            'checks' => array_map(fn (bool $passed): string => $passed ? 'ok' : 'fail', $checks),
        ], $healthy ? 200 : 503);
    }

    /**
     * No job that is ready to run has been left waiting too long for a worker.
     */
    private function isBeingWorked(QueueContract $queue): bool
    {
        $oldest = $queue->creationTimeOfOldestPendingJob();

        return $oldest === null || now()->getTimestamp() - $oldest <= config()->integer('helpdesk.health.queue_max_wait_seconds');
    }

    /**
     * @param  callable(): bool  $check
     */
    private function passes(callable $check): bool
    {
        try {
            return $check();
        } catch (Throwable $exception) {
            report($exception);

            return false;
        }
    }
}
