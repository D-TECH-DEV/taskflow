<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreTaskRequest;
use App\Services\TaskService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class TaskController extends Controller
{
    public function __construct(
        protected TaskService $taskService
    ) {}

    /**
     * Display the task list with optional filtering and statistics.
     */
    public function index(Request $request): View
    {
        $allowedFilters = ['all', 'pending', 'completed'];
        $filter = $request->query('filter', 'all');

        if (! in_array($filter, $allowedFilters, true)) {
            $filter = 'all';
        }

        $tasks = $this->taskService->getTasks($filter);
        $stats = $this->taskService->getStats();

        return view('tasks.index', [
            'tasks' => $tasks,
            'stats' => $stats,
            'activeFilter' => $filter,
        ]);
    }

    /**
     * Store a newly created task.
     */
    public function store(StoreTaskRequest $request): RedirectResponse
    {
        $this->taskService->addTask($request->validated('title'));

        return redirect()->route('tasks.index', $this->preserveFilter($request))
            ->with('success', 'Tâche ajoutée avec succès !');
    }

    /**
     * Toggle the completion status of a task.
     */
    public function toggle(Request $request, string $id): RedirectResponse
    {
        $task = $this->taskService->toggleTask($id);

        if (! $task) {
            return redirect()->route('tasks.index', $this->preserveFilter($request))
                ->with('error', 'Tâche introuvable ou déjà supprimée.');
        }

        $statusMessage = $task['completed']
            ? 'Tâche marquée comme terminée !'
            : 'Tâche réactivée (à faire) !';

        return redirect()->route('tasks.index', $this->preserveFilter($request))
            ->with('success', $statusMessage);
    }

    /**
     * Remove the specified task.
     */
    public function destroy(Request $request, string $id): RedirectResponse
    {
        $deleted = $this->taskService->deleteTask($id);

        if (! $deleted) {
            return redirect()->route('tasks.index', $this->preserveFilter($request))
                ->with('error', 'Tâche introuvable ou déjà supprimée.');
        }

        return redirect()->route('tasks.index', $this->preserveFilter($request))
            ->with('success', 'Tâche supprimée avec succès.');
    }

    /**
     * Reset tasks to default demo set.
     */
    public function reset(): RedirectResponse
    {
        $this->taskService->resetTasks();

        return redirect()->route('tasks.index')
            ->with('success', 'Démonstration réinitialisée avec les tâches initiales.');
    }

    /**
     * Preserve active filter across redirects if present.
     *
     * @return array<string, string>
     */
    protected function preserveFilter(Request $request): array
    {
        $filter = $request->input('filter') ?? $request->query('filter');

        return in_array($filter, ['all', 'pending', 'completed'], true) && $filter !== 'all'
            ? ['filter' => $filter]
            : [];
    }
}
