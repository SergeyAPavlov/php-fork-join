<?php

declare(strict_types=1);

namespace SergeyAPavlov\PhpForkJoin\Examples\Controller;

use SergeyAPavlov\PhpForkJoin\ForkJoin;
use SergeyAPavlov\PhpForkJoin\Repository\InMemoryResultRepository;
use SergeyAPavlov\PhpForkJoin\Result\Results;
use RuntimeException;

/**
 * Demonstrates ForkJoin::all(): segments are processed in order,
 * a failed segment does not stop the run and lands in failures().
 */
final class ForkJoinController
{
    public function index(): string
    {
        $forkJoin = new ForkJoin(new InMemoryResultRepository());

        $segments = [
            'seg-0' => [1, 2, 3, 4],
            'seg-1' => [5, 6],
            'seg-2' => [7, 8, 9],
            'seg-broken' => null,
        ];

        $results = $forkJoin->all($this->tasks($segments));

        return $this->render('fork-join', [
            'title' => 'Fork-Join: segment processing',
            'message' => 'Each segment is a separate fork; a failed segment does not stop the run.',
            'rows' => $this->rows($results),
            'total' => array_sum($results->values()),
            'failures' => $results->failures(),
            'hasFailures' => $results->hasFailures(),
            'repositoryCount' => $forkJoin->repository()->count(),
        ]);
    }

    /**
     * @param array<string, list<int>|null> $segments
     *
     * @return array<string, callable>
     */
    private function tasks(array $segments): array
    {
        $tasks = [];

        foreach ($segments as $key => $values) {
            $tasks[$key] = static function () use ($values): int {
                if ($values === null) {
                    throw new RuntimeException('Segment is empty');
                }

                return array_sum($values);
            };
        }

        return $tasks;
    }

    /**
     * @return list<array{key: string, state: string, value: string, duration: string}>
     */
    private function rows(Results $results): array
    {
        $rows = [];

        foreach ($results as $path => $result) {
            $rows[] = [
                'key' => $path,
                'state' => $result->state->value,
                'value' => $result->isSuccess()
                    ? var_export($result->value, true)
                    : ($result->error?->getMessage() ?? '—'),
                'duration' => $result->duration === null
                    ? '—'
                    : number_format($result->duration * 1000, 3, '.', ' ') . ' ms',
            ];
        }

        return $rows;
    }

    /**
     * @param array<string, mixed> $data
     */
    private function render(string $template, array $data = []): string
    {
        $file = __DIR__ . '/../../templates/' . $template . '.php';

        extract($data, EXTR_SKIP);
        ob_start();
        require $file;

        return (string) ob_get_clean();
    }
}
