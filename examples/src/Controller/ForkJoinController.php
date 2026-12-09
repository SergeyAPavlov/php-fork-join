<?php

declare(strict_types=1);

namespace Acme\Fj\Examples\Controller;

use Acme\Fj\ForkJoin;
use Acme\Fj\Repository\InMemoryResultRepository;
use Acme\Fj\Result\Results;
use RuntimeException;

/**
 * Демонстрация ForkJoin::all(): сегменты обрабатываются по порядку,
 * упавший сегмент не прерывает шаг и попадает в failures().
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
            'title' => 'Fork-Join: обработка сегментов',
            'message' => 'Каждый сегмент — отдельный форк; упавший сегмент не прерывает шаг.',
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
                    throw new RuntimeException('Сегмент пуст');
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
                    : number_format($result->duration * 1000, 3, '.', ' ') . ' мс',
            ];
        }

        return $rows;
    }

    private function render(string $template, array $data = []): string
    {
        $file = __DIR__ . '/../../templates/' . $template . '.php';

        extract($data, EXTR_SKIP);
        ob_start();
        require $file;

        return (string) ob_get_clean();
    }
}
