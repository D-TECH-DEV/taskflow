<?php

namespace App\Services;

use Illuminate\Support\Collection;
use Illuminate\Support\Str;

class TaskService
{
    public const SESSION_KEY = 'taskflow_tasks';

    /**
     * Get all tasks filtered by status.
     *
     * @param  string  $filter  'all' | 'pending' | 'completed'
     * @return Collection<int, array>
     */
    public function getTasks(string $filter = 'all'): Collection
    {
        $this->ensureInitialized();

        /** @var array<int, array> $tasks */
        $tasks = session()->get(self::SESSION_KEY, []);
        $collection = collect($tasks);

        return match ($filter) {
            'pending', 'todo' => $collection->filter(fn (array $task) => ! ($task['completed'] ?? false))->values(),
            'completed', 'done' => $collection->filter(fn (array $task) => (bool) ($task['completed'] ?? false))->values(),
            default => $collection->values(),
        };
    }

    /**
     * Compute statistics for the tasks.
     *
     * @return array{total: int, pending: int, completed: int, percentage: int}
     */
    public function getStats(): array
    {
        $this->ensureInitialized();

        /** @var array<int, array> $tasks */
        $tasks = session()->get(self::SESSION_KEY, []);
        $collection = collect($tasks);

        $total = $collection->count();
        $completed = $collection->filter(fn (array $task) => (bool) ($task['completed'] ?? false))->count();
        $pending = $total - $completed;
        $percentage = $total > 0 ? (int) round(($completed / $total) * 100) : 0;

        return [
            'total' => $total,
            'pending' => $pending,
            'completed' => $completed,
            'percentage' => $percentage,
        ];
    }

    /**
     * Add a new task.
     */
    public function addTask(string $title): array
    {
        $this->ensureInitialized();

        $newTask = [
            'id' => (string) Str::uuid(),
            'title' => trim($title),
            'completed' => false,
            'created_at' => now()->toIso8601String(),
            'completed_at' => null,
        ];

        /** @var array<int, array> $tasks */
        $tasks = session()->get(self::SESSION_KEY, []);

        // Prepend new tasks to appear at top of list
        array_unshift($tasks, $newTask);

        session()->put(self::SESSION_KEY, $tasks);

        return $newTask;
    }

    /**
     * Toggle the completion status of a task.
     *
     * @return array|null Returns updated task, or null if not found
     */
    public function toggleTask(string $id): ?array
    {
        $this->ensureInitialized();

        /** @var array<int, array> $tasks */
        $tasks = session()->get(self::SESSION_KEY, []);
        $updatedTask = null;

        foreach ($tasks as &$task) {
            if (($task['id'] ?? '') === $id) {
                $task['completed'] = ! ($task['completed'] ?? false);
                $task['completed_at'] = $task['completed'] ? now()->toIso8601String() : null;
                $updatedTask = $task;
                break;
            }
        }
        unset($task);

        if ($updatedTask !== null) {
            session()->put(self::SESSION_KEY, $tasks);
        }

        return $updatedTask;
    }

    /**
     * Delete a task by ID.
     *
     * @return bool True if deleted, false if not found
     */
    public function deleteTask(string $id): bool
    {
        $this->ensureInitialized();

        /** @var array<int, array> $tasks */
        $tasks = session()->get(self::SESSION_KEY, []);
        $initialCount = count($tasks);

        $filtered = array_values(array_filter(
            $tasks,
            fn (array $task) => ($task['id'] ?? '') !== $id
        ));

        if (count($filtered) !== $initialCount) {
            session()->put(self::SESSION_KEY, $filtered);

            return true;
        }

        return false;
    }

    /**
     * Reset tasks to the default demonstration seed list.
     */
    public function resetTasks(): void
    {
        session()->put(self::SESSION_KEY, $this->getDefaultTasks());
    }

    /**
     * Ensure session is populated with initial tasks if not yet set.
     */
    protected function ensureInitialized(): void
    {
        if (! session()->has(self::SESSION_KEY)) {
            session()->put(self::SESSION_KEY, $this->getDefaultTasks());
        }
    }

    /**
     * Realistic initial tasks for DevFest DevOps & AI demonstration.
     *
     * @return array<int, array>
     */
    public function getDefaultTasks(): array
    {
        return [
            [
                'id' => 'devfest-task-1',
                'title' => 'Initialiser le pipeline CI/CD GitHub Actions',
                'completed' => true,
                'created_at' => now()->subHours(4)->toIso8601String(),
                'completed_at' => now()->subHours(3)->toIso8601String(),
            ],
            [
                'id' => 'devfest-task-2',
                'title' => 'Configurer la suite de tests automatisés (Pest)',
                'completed' => true,
                'created_at' => now()->subHours(3)->toIso8601String(),
                'completed_at' => now()->subHours(2)->toIso8601String(),
            ],
            [
                'id' => 'devfest-task-3',
                'title' => 'Intégrer le modèle IA pour l\'analyse prédictive des builds',
                'completed' => false,
                'created_at' => now()->subHours(2)->toIso8601String(),
                'completed_at' => null,
            ],
            [
                'id' => 'devfest-task-4',
                'title' => 'Optimiser le temps de cache des dépendances du workflow',
                'completed' => false,
                'created_at' => now()->subHour()->toIso8601String(),
                'completed_at' => null,
            ],
            [
                'id' => 'devfest-task-5',
                'title' => 'Valider la démo en direct pour la conférence DevFest',
                'completed' => false,
                'created_at' => now()->subMinutes(30)->toIso8601String(),
                'completed_at' => null,
            ],
        ];
    }
}
