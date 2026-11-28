@extends('layouts.app')

@section('content')
<div class="space-y-8 animate-fade-in">

    <!-- 1. Hero Section: Titre & Courte phrase d'accroche -->
    <div class="flex flex-col sm:flex-row sm:items-end justify-between gap-4 pb-2">
        <div>
            <h1 class="text-2xl sm:text-3xl font-extrabold text-slate-900 tracking-tight">
                Gestion des tâches
            </h1>
            <p class="text-slate-500 text-sm sm:text-base mt-1.5">
                Suivez et validez vos flux de travail DevOps avec clarté et rapidité.
            </p>
        </div>

        <!-- Badges d'état rapide -->
        <div class="inline-flex items-center gap-2 self-start sm:self-auto px-3 py-1.5 rounded-lg bg-emerald-50/80 border border-emerald-200/60 text-emerald-900 text-xs font-semibold">
            <svg class="w-4 h-4 text-emerald-700" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 10V3L4 14h7v7l9-11h-7z"></path>
            </svg>
            <span>{{ $stats['pending'] }} à faire</span>
        </div>
    </div>

    <!-- 2. KPI / Résumé visuel des tâches -->
    <div class="space-y-3">
        <div class="grid grid-cols-3 gap-3 sm:gap-4">
            <!-- Total -->
            <div class="stat-card">
                <div class="flex items-center justify-between text-slate-500 mb-1">
                    <span class="text-xs font-medium uppercase tracking-wider">Total</span>
                    <svg class="w-4 h-4 text-slate-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2"></path>
                    </svg>
                </div>
                <div class="text-2xl sm:text-3xl font-bold text-slate-900">
                    {{ $stats['total'] }}
                </div>
                <span class="text-xs text-slate-400">tâches créées</span>
            </div>

            <!-- À faire (Restantes) -->
            <div class="stat-card border-emerald-200/60 bg-gradient-to-br from-white to-emerald-50/20">
                <div class="flex items-center justify-between text-emerald-800 mb-1">
                    <span class="text-xs font-semibold uppercase tracking-wider">À faire</span>
                    <span class="w-2 h-2 rounded-full bg-emerald-600"></span>
                </div>
                <div class="text-2xl sm:text-3xl font-bold text-emerald-950">
                    {{ $stats['pending'] }}
                </div>
                <span class="text-xs text-emerald-700 font-medium">restante{{ $stats['pending'] > 1 ? 's' : '' }}</span>
            </div>

            <!-- Terminées -->
            <div class="stat-card">
                <div class="flex items-center justify-between text-slate-500 mb-1">
                    <span class="text-xs font-medium uppercase tracking-wider">Terminées</span>
                    <svg class="w-4 h-4 text-emerald-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"></path>
                    </svg>
                </div>
                <div class="text-2xl sm:text-3xl font-bold text-slate-900">
                    {{ $stats['completed'] }}
                </div>
                <span class="text-xs text-slate-400">{{ $stats['percentage'] }}% de complétion</span>
            </div>
        </div>

        <!-- Barre de progression de complétion -->
        <div class="bg-white p-3 rounded-xl border border-slate-200/80 shadow-sm flex items-center gap-3">
            <span class="text-xs font-medium text-slate-500 whitespace-nowrap">Progression globale</span>
            <div class="flex-grow bg-slate-100 rounded-full h-2 overflow-hidden">
                <div class="progress-fill h-full rounded-full" style="width: {{ $stats['percentage'] }}%;"></div>
            </div>
            <span class="text-xs font-bold text-emerald-800">{{ $stats['percentage'] }}%</span>
        </div>
    </div>

    <!-- 3. Zone d'Ajout d'une tâche -->
    <div class="bg-white rounded-2xl border border-slate-200 p-2 sm:p-2.5 shadow-sm hover:border-slate-300 focus-within:border-emerald-800 focus-within:ring-2 focus-within:ring-emerald-800/10 transition-all">
        <form action="{{ route('tasks.store') }}" method="POST" class="flex items-center gap-2">
            @csrf
            <input type="hidden" name="filter" value="{{ $activeFilter }}">

            <div class="pl-3 text-slate-400">
                <svg class="w-5 h-5 text-slate-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <circle cx="12" cy="12" r="9" stroke-width="2"></circle>
                    <path stroke-linecap="round" stroke-width="2" d="M12 8v8M8 12h8"></path>
                </svg>
            </div>

            <input 
                type="text" 
                name="title" 
                value="{{ old('title') }}" 
                placeholder="Ajouter une tâche... (ex: Intégrer la validation des commits avec IA)" 
                class="w-full py-2.5 px-2 text-sm sm:text-base text-slate-900 placeholder:text-slate-400 bg-transparent border-0 focus:outline-none focus:ring-0"
                required
                autocomplete="off"
            >

            <button 
                type="submit" 
                class="flex-shrink-0 inline-flex items-center gap-1.5 px-4 sm:px-5 py-2.5 bg-emerald-900 hover:bg-emerald-950 active:scale-[0.98] text-white text-sm font-semibold rounded-xl transition-all shadow-sm shadow-emerald-950/20"
            >
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M12 4v16m8-8H4"></path>
                </svg>
                <span class="hidden sm:inline">Ajouter</span>
            </button>
        </form>

        @error('title')
            <div class="mt-2 px-3 py-1.5 text-xs text-red-600 flex items-center gap-1.5">
                <svg class="w-4 h-4 text-red-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <circle cx="12" cy="12" r="9" stroke-width="2"></circle>
                    <line x1="12" y1="8" x2="12" y2="12" stroke-width="2"></line>
                    <line x1="12" y1="16" x2="12.01" y2="16" stroke-width="2"></line>
                </svg>
                <span>{{ $message }}</span>
            </div>
        @enderror
    </div>

    <!-- 4. Filtres & Compteur -->
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 pt-2">
        <div class="flex items-center gap-1.5 p-1 bg-slate-200/60 rounded-full self-start">
            <a 
                href="{{ route('tasks.index', ['filter' => 'all']) }}" 
                class="filter-pill {{ $activeFilter === 'all' ? 'active' : '' }}"
            >
                <span>Toutes</span>
                <span class="text-xs px-1.5 py-0.2 rounded-full {{ $activeFilter === 'all' ? 'bg-white/20' : 'bg-slate-300/60 text-slate-600' }}">
                    {{ $stats['total'] }}
                </span>
            </a>

            <a 
                href="{{ route('tasks.index', ['filter' => 'pending']) }}" 
                class="filter-pill {{ $activeFilter === 'pending' ? 'active' : '' }}"
            >
                <span>À faire</span>
                <span class="text-xs px-1.5 py-0.2 rounded-full {{ $activeFilter === 'pending' ? 'bg-white/20' : 'bg-slate-300/60 text-slate-600' }}">
                    {{ $stats['pending'] }}
                </span>
            </a>

            <a 
                href="{{ route('tasks.index', ['filter' => 'completed']) }}" 
                class="filter-pill {{ $activeFilter === 'completed' ? 'active' : '' }}"
            >
                <span>Terminées</span>
                <span class="text-xs px-1.5 py-0.2 rounded-full {{ $activeFilter === 'completed' ? 'bg-white/20' : 'bg-slate-300/60 text-slate-600' }}">
                    {{ $stats['completed'] }}
                </span>
            </a>
        </div>

        <div class="text-xs text-slate-500 font-medium flex items-center gap-1.5 self-end sm:self-auto">
            <span class="w-1.5 h-1.5 rounded-full bg-emerald-600"></span>
            <span>{{ $stats['pending'] }} tâche{{ $stats['pending'] > 1 ? 's' : '' }} restante{{ $stats['pending'] > 1 ? 's' : '' }}</span>
        </div>
    </div>

    <!-- 5. Liste des Tâches -->
    <div class="space-y-2.5">
        @forelse ($tasks as $task)
            <div class="task-row {{ $task['completed'] ? 'is-completed' : '' }} p-3.5 sm:p-4 flex items-center justify-between gap-3 group">
                <!-- Checkbox & Titre -->
                <div class="flex items-center gap-3.5 flex-grow min-w-0">
                    <form action="{{ route('tasks.toggle', $task['id']) }}" method="POST" class="inline-flex">
                        @csrf
                        @method('PATCH')
                        <input type="hidden" name="filter" value="{{ $activeFilter }}">
                        <button 
                            type="submit" 
                            class="custom-checkbox-btn"
                            title="{{ $task['completed'] ? 'Marquer comme non terminée' : 'Marquer comme terminée' }}"
                            aria-label="{{ $task['completed'] ? 'Marquer comme non terminée' : 'Marquer comme terminée' }}"
                        >
                            <span class="task-checkbox {{ $task['completed'] ? 'checked' : '' }}">
                                <svg class="w-3.5 h-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3.5" stroke-linecap="round" stroke-linejoin="round">
                                    <polyline points="20 6 9 17 4 12"></polyline>
                                </svg>
                            </span>
                        </button>
                    </form>

                    <span class="task-title-text text-sm sm:text-base font-medium text-slate-800 break-words flex-grow select-none">
                        {{ $task['title'] }}
                    </span>
                </div>

                <!-- Action de suppression -->
                <div class="flex items-center gap-2 flex-shrink-0">
                    @if ($task['completed'])
                        <span class="hidden sm:inline-block px-2 py-0.5 text-[11px] font-medium text-emerald-800 bg-emerald-50 rounded-full border border-emerald-200/50">
                            Fait
                        </span>
                    @endif

                    <form action="{{ route('tasks.destroy', $task['id']) }}" method="POST" onsubmit="return confirm('Supprimer définitivement cette tâche ?');" class="inline">
                        @csrf
                        @method('DELETE')
                        <input type="hidden" name="filter" value="{{ $activeFilter }}">
                        <button 
                            type="submit" 
                            class="delete-btn p-1.5 text-slate-400 hover:text-red-600 rounded-lg transition-colors focus:opacity-100" 
                            title="Supprimer la tâche"
                            aria-label="Supprimer la tâche"
                        >
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"></path>
                            </svg>
                        </button>
                    </form>
                </div>
            </div>
        @empty
            <!-- 6. État vide élégant -->
            <div class="bg-white rounded-2xl border border-dashed border-slate-200 p-8 sm:p-12 text-center">
                <div class="w-12 h-12 rounded-full bg-emerald-50 text-emerald-800 flex items-center justify-center mx-auto mb-3.5 border border-emerald-100">
                    @if ($activeFilter === 'completed')
                        <svg class="w-6 h-6 text-emerald-700" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                        </svg>
                    @elseif ($activeFilter === 'pending')
                        <svg class="w-6 h-6 text-emerald-700" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"></path>
                        </svg>
                    @else
                        <svg class="w-6 h-6 text-emerald-700" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-6 9l2 2 4-4"></path>
                        </svg>
                    @endif
                </div>

                <h3 class="text-base font-bold text-slate-800">
                    @if ($activeFilter === 'completed')
                        Aucune tâche terminée pour le moment
                    @elseif ($activeFilter === 'pending')
                        Toutes les tâches sont terminées ! 🎉
                    @else
                        Aucune tâche enregistrée
                    @endif
                </h3>

                <p class="text-sm text-slate-500 mt-1 max-w-sm mx-auto">
                    @if ($activeFilter === 'completed')
                        Cochez des tâches dans l'onglet « À faire » pour les marquer comme terminées.
                    @elseif ($activeFilter === 'pending')
                        Votre to-do list est vide. Profitez-en ou ajoutez de nouveaux objectifs ci-dessus.
                    @else
                        Utilisez le formulaire ci-dessus pour ajouter votre première tâche DevOps ou IA.
                    @endif
                </p>

                @if ($activeFilter !== 'all')
                    <div class="mt-4">
                        <a href="{{ route('tasks.index', ['filter' => 'all']) }}" class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg text-xs font-semibold text-emerald-800 bg-emerald-50 hover:bg-emerald-100 transition-colors">
                            <span>Voir toutes les tâches</span>
                            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M14 5l7 7m0 0l-7 7m7-7H3"></path>
                            </svg>
                        </a>
                    </div>
                @endif
            </div>
        @endforelse
    </div>

</div>
@endsection
