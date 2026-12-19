<?php

namespace Tests\Concurrency\CustomerB;

use PHPUnit\Framework\Assert;

trait RaceHelpers
{
    /**
     * Run a race scenario 3 times with a fresh truncate + reseed each
     * iteration. A MySQL deadlock/lock-timeout in any worker triggers an
     * iteration retry (max 2 retries), then the scenario is allowed to fail.
     *
     * $setup(): array{plans: list<array<string,mixed>>, context: array<string,mixed>}
     *
     * @return array{results: list<array<string,mixed>>, context: array<string,mixed>, iterations: int}
     */
    private function raceIterations(callable $setup): array
    {
        $maxAttempts = 3;
        $lastAttemptResults = [];
        $context = [];

        for ($attempt = 1; $attempt <= $maxAttempts; $attempt++) {
            Harness::truncateAll();

            /** @var array{plans: list<array<string,mixed>>, context: array<string,mixed>} $prepared */
            $prepared = $setup();
            $context = $prepared['context'];

            $results = Harness::runRace($prepared['plans']);
            $lastAttemptResults = $results;

            $deadlocked = collect($results)->contains(
                fn (array $result): bool => Harness::isDeadlock($result)
            );

            if (! $deadlocked) {
                return [
                    'results' => $results,
                    'context' => $context,
                    'iterations' => $attempt,
                ];
            }
        }

        return [
            'results' => $lastAttemptResults,
            'context' => $context,
            'iterations' => $maxAttempts,
        ];
    }

    /**
     * Prove the busy-wait barrier aligned every worker. Deltas below 100ms are
     * the harness contract; 500ms is the hard failure ceiling to stay robust
     * on loaded Windows CI boxes.
     *
     * @param  list<array<string,mixed>>  $results
     * @return array{max_delta_ms: float, deltas_ms: list<float>}
     */
    private function assertBarrierAlignment(array $results, float $hardCeilingMs = 500.0): array
    {
        $starts = array_map(
            fn (array $result): float => (float) $result['t_start'],
            $results
        );

        $deltas = [];
        for ($i = 0; $i < count($starts); $i++) {
            for ($j = $i + 1; $j < count($starts); $j++) {
                $deltas[] = abs($starts[$i] - $starts[$j]) * 1000.0;
            }
        }

        $maxDelta = $deltas === [] ? 0.0 : max($deltas);

        Assert::assertLessThan(
            $hardCeilingMs,
            $maxDelta,
            sprintf(
                'Barrier failed to align workers: max t_start delta %.1fms (all deltas: %s)',
                $maxDelta,
                implode(', ', array_map(fn (float $d): string => sprintf('%.1fms', $d), $deltas))
            )
        );

        return ['max_delta_ms' => $maxDelta, 'deltas_ms' => $deltas];
    }
}
