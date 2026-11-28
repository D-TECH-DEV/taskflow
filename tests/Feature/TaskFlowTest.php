<?php

use App\Services\TaskService;

it('displays the task list with initial preloaded demo tasks', function () {
    $response = $this->get('/');

    $response->assertStatus(200);
    $response->assertSee('TaskFlow');
    $response->assertSee('Gestion des tâches');
    $response->assertSee('Initialiser le pipeline CI/CD GitHub Actions');
    $response->assertSee('Configurer la suite de tests automatisés (Pest)');
    $response->assertSee('Intégrer le modèle IA pour l\'analyse prédictive des builds');

    // Stats should be visible
    $response->assertSee('Total');
    $response->assertSee('À faire');
    $response->assertSee('Terminées');
});

it('can add a new task with valid title', function () {
    $response = $this->post('/tasks', [
        'title' => 'Déployer l\'agent d\'observabilité IA en staging',
    ]);

    $response->assertRedirect('/');
    $response->assertSessionHas('success', 'Tâche ajoutée avec succès !');

    $tasks = session(TaskService::SESSION_KEY);
    expect($tasks)->toBeArray()
        ->and(collect($tasks)->pluck('title'))->toContain('Déployer l\'agent d\'observabilité IA en staging');
});

it('validates that a task title is required and cannot be empty', function () {
    $response = $this->post('/tasks', [
        'title' => '',
    ]);

    $response->assertSessionHasErrors(['title']);
});

it('validates that a task title cannot exceed 255 characters', function () {
    $response = $this->post('/tasks', [
        'title' => str_repeat('a', 256),
    ]);

    $response->assertSessionHasErrors(['title']);
});

it('can toggle a task completion status', function () {
    // 1. Initial request to populate session
    $this->get('/');
    $tasks = session(TaskService::SESSION_KEY);
    $pendingTask = collect($tasks)->firstWhere('completed', false);

    expect($pendingTask)->not->toBeNull();

    // 2. Toggle to completed
    $response = $this->patch("/tasks/{$pendingTask['id']}/toggle");
    $response->assertRedirect('/');
    $response->assertSessionHas('success', 'Tâche marquée comme terminée !');

    $updatedTasks = session(TaskService::SESSION_KEY);
    $updatedTask = collect($updatedTasks)->firstWhere('id', $pendingTask['id']);
    expect($updatedTask['completed'])->toBeTrue();

    // 3. Toggle back to pending
    $response2 = $this->patch("/tasks/{$pendingTask['id']}/toggle");
    $response2->assertRedirect('/');
    $response2->assertSessionHas('success', 'Tâche réactivée (à faire) !');

    $revertedTasks = session(TaskService::SESSION_KEY);
    $revertedTask = collect($revertedTasks)->firstWhere('id', $pendingTask['id']);
    expect($revertedTask['completed'])->toBeFalse();
});

it('can delete an existing task', function () {
    $this->get('/');
    $tasks = session(TaskService::SESSION_KEY);
    $targetTask = $tasks[0];

    $response = $this->delete("/tasks/{$targetTask['id']}");
    $response->assertRedirect('/');
    $response->assertSessionHas('success', 'Tâche supprimée avec succès.');

    $remainingTasks = session(TaskService::SESSION_KEY);
    expect(collect($remainingTasks)->pluck('id'))->not->toContain($targetTask['id']);
});

it('handles toggling or deleting a non-existent task gracefully', function () {
    $responseToggle = $this->patch('/tasks/non-existent-uuid/toggle');
    $responseToggle->assertRedirect('/');
    $responseToggle->assertSessionHas('error', 'Tâche introuvable ou déjà supprimée.');

    $responseDelete = $this->delete('/tasks/non-existent-uuid');
    $responseDelete->assertRedirect('/');
    $responseDelete->assertSessionHas('error', 'Tâche introuvable ou déjà supprimée.');
});

it('filters tasks correctly by status', function () {
    // Seed and get default tasks
    $this->get('/');

    // 1. All tasks
    $responseAll = $this->get('/?filter=all');
    $responseAll->assertStatus(200);
    $responseAll->assertSee('Initialiser le pipeline CI/CD GitHub Actions');
    $responseAll->assertSee('Intégrer le modèle IA pour l\'analyse prédictive des builds');

    // 2. Pending only
    $responsePending = $this->get('/?filter=pending');
    $responsePending->assertStatus(200);
    $responsePending->assertSee('Intégrer le modèle IA pour l\'analyse prédictive des builds');
    $responsePending->assertDontSee('Initialiser le pipeline CI/CD GitHub Actions');

    // 3. Completed only
    $responseCompleted = $this->get('/?filter=completed');
    $responseCompleted->assertStatus(200);
    $responseCompleted->assertSee('Initialiser le pipeline CI/CD GitHub Actions');
    $responseCompleted->assertDontSee('Intégrer le modèle IA pour l\'analyse prédictive des builds');
});

it('preserves the active filter when adding, toggling or deleting a task', function () {
    $this->get('/');
    $tasks = session(TaskService::SESSION_KEY);
    $targetTask = $tasks[0];

    // Toggle with filter=completed
    $responseToggle = $this->patch("/tasks/{$targetTask['id']}/toggle", ['filter' => 'completed']);
    $responseToggle->assertRedirect('/?filter=completed');

    // Delete with filter=completed
    $responseDelete = $this->delete("/tasks/{$targetTask['id']}", ['filter' => 'completed']);
    $responseDelete->assertRedirect('/?filter=completed');
});

it('can reset the task list to default demo tasks', function () {
    // Delete all or modify
    $this->post('/tasks', ['title' => 'Tâche temporaire à supprimer']);
    expect(collect(session(TaskService::SESSION_KEY))->pluck('title'))->toContain('Tâche temporaire à supprimer');

    // Reset
    $response = $this->post('/tasks/reset');
    $response->assertRedirect('/');
    $response->assertSessionHas('success', 'Démonstration réinitialisée avec les tâches initiales.');

    $tasks = session(TaskService::SESSION_KEY);
    expect(collect($tasks)->pluck('title'))->not->toContain('Tâche temporaire à supprimer')
        ->and(collect($tasks)->count())->toBe(5);
});
