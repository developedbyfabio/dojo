<div class="space-y-8">
    {{-- Toggle de modo (persistido) --}}
    <div class="flex justify-end">
        <button type="button" wire:click="toggleMode"
            class="inline-flex items-center gap-2 rounded-full border px-3 py-1 text-xs font-semibold transition
                   {{ $mode === 'facil'
                        ? 'border-emerald-300 bg-emerald-50 text-emerald-700 dark:border-emerald-700/50 dark:bg-emerald-900/20 dark:text-emerald-300'
                        : 'border-zinc-300 bg-zinc-100 text-zinc-600 dark:border-zinc-600 dark:bg-zinc-700/50 dark:text-zinc-300' }}"
            title="Alternar entre Fácil (com exemplo e conceitos) e Difícil (só o enunciado)">
            <span>{{ $mode === 'facil' ? '🟢' : '🔴' }}</span>
            Modo: {{ $mode === 'facil' ? 'Fácil' : 'Difícil' }}
            <span class="text-[10px] font-normal opacity-70">· alternar</span>
        </button>
    </div>

    @if (session('reset_ok'))
        <div class="rounded-xl border border-emerald-300 bg-emerald-50 px-4 py-3 text-sm font-medium text-emerald-800 dark:border-emerald-700/50 dark:bg-emerald-900/20 dark:text-emerald-300">
            ✅ {{ session('reset_ok') }}
        </div>
    @endif

    @if (config('dojo.unlock_all'))
        <div class="rounded-xl border border-amber-300 bg-amber-50 px-4 py-3 text-sm text-amber-800 dark:border-amber-700/50 dark:bg-amber-900/20 dark:text-amber-300">
            🔓 Modo de teste: todos os exercícios estão liberados (desbloqueio linear desativado). Para voltar ao normal, defina <code>DOJO_UNLOCK_ALL=false</code> no <code>.env</code>.
        </div>
    @endif

    @if (session('locked'))
        <div class="rounded-xl border border-amber-200 bg-amber-50 px-4 py-3 text-sm text-amber-800 dark:border-amber-800/50 dark:bg-amber-900/20 dark:text-amber-300">
            🔒 {{ session('locked') }}
        </div>
    @endif

    {{-- Cartões de status --}}
    <div class="grid grid-cols-1 gap-4 sm:grid-cols-3">
        {{-- Nível + XP --}}
        <div class="rounded-2xl border border-zinc-200 bg-white p-5 shadow-sm dark:border-zinc-700 dark:bg-zinc-800">
            <div class="flex items-baseline justify-between">
                <span class="text-sm font-medium text-zinc-500 dark:text-zinc-400">Nível</span>
                <span class="text-3xl font-bold text-indigo-600 dark:text-indigo-400">{{ $profile->level }}</span>
            </div>
            <div class="mt-3">
                <div class="h-2.5 w-full overflow-hidden rounded-full bg-zinc-100 dark:bg-zinc-700">
                    <div class="h-full rounded-full bg-indigo-500 transition-all duration-500"
                         style="width: {{ round($levelProgress['ratio'] * 100) }}%"></div>
                </div>
                <p class="mt-2 text-xs text-zinc-500 dark:text-zinc-400">
                    {{ $profile->total_xp }} XP ·
                    @if ($levelProgress['xp_for_next'] > 0)
                        faltam {{ $levelProgress['xp_for_next'] }} para o nível {{ $profile->level + 1 }}
                    @else
                        nível máximo por enquanto
                    @endif
                </p>
            </div>
        </div>

        {{-- Streak --}}
        <div class="rounded-2xl border border-zinc-200 bg-white p-5 shadow-sm dark:border-zinc-700 dark:bg-zinc-800">
            <div class="flex items-baseline justify-between">
                <span class="text-sm font-medium text-zinc-500 dark:text-zinc-400">Streak</span>
                <span class="text-3xl font-bold text-orange-500">
                    🔥 {{ $profile->streak }}
                </span>
            </div>
            <p class="mt-3 text-xs text-zinc-500 dark:text-zinc-400">
                {{ $profile->streak === 1 ? 'dia seguido' : 'dias seguidos' }}
                · recorde: {{ $profile->longest_streak }}
            </p>
        </div>

        {{-- Progresso geral --}}
        <div class="rounded-2xl border border-zinc-200 bg-white p-5 shadow-sm dark:border-zinc-700 dark:bg-zinc-800">
            <div class="flex items-baseline justify-between">
                <span class="text-sm font-medium text-zinc-500 dark:text-zinc-400">Concluídos</span>
                <span class="text-3xl font-bold text-emerald-600 dark:text-emerald-400">
                    {{ $completedCount }}<span class="text-lg text-zinc-400">/{{ $totalCount }}</span>
                </span>
            </div>
            <p class="mt-3 text-xs text-zinc-500 dark:text-zinc-400">exercícios resolvidos</p>
        </div>
    </div>

    {{-- Meta diária --}}
    <div class="rounded-2xl border p-5 shadow-sm
                {{ $dailyGoal['met']
                    ? 'border-emerald-300 bg-emerald-50 dark:border-emerald-700/50 dark:bg-emerald-900/20'
                    : 'border-zinc-200 bg-white dark:border-zinc-700 dark:bg-zinc-800' }}">
        <div class="mb-2 flex items-center justify-between">
            <span class="text-sm font-semibold text-zinc-600 dark:text-zinc-300">
                🎯 Meta de hoje
                @if ($dailyGoal['met'])
                    <span class="ml-1 text-emerald-600 dark:text-emerald-400">— batida! 🎉</span>
                @endif
            </span>
            <span class="text-sm font-bold {{ $dailyGoal['met'] ? 'text-emerald-600 dark:text-emerald-400' : 'text-zinc-500 dark:text-zinc-400' }}">
                {{ $dailyGoal['done'] }}/{{ $dailyGoal['goal'] }}
            </span>
        </div>
        <div class="h-2.5 w-full overflow-hidden rounded-full bg-zinc-100 dark:bg-zinc-700">
            <div class="h-full rounded-full transition-all duration-500 {{ $dailyGoal['met'] ? 'bg-emerald-500' : 'bg-amber-400' }}"
                 style="width: {{ round($dailyGoal['ratio'] * 100) }}%"></div>
        </div>
    </div>

    {{-- Continuar --}}
    @if ($next)
        <div class="flex flex-col items-start justify-between gap-4 rounded-2xl bg-indigo-600 p-6 text-white sm:flex-row sm:items-center">
            <div>
                <p class="text-sm font-medium text-indigo-200">Continue de onde parou</p>
                <p class="text-lg font-semibold">{{ $next->title }}</p>
            </div>
            <flux:button href="{{ route('exercise', $next->slug) }}" variant="filled" icon:trailing="arrow-right">
                Continuar
            </flux:button>
        </div>
    @else
        <div class="rounded-2xl bg-emerald-600 p-6 text-center text-white">
            <p class="text-lg font-semibold">🎉 Você concluiu todos os exercícios disponíveis!</p>
        </div>
    @endif

    {{-- Mapa de módulos --}}
    <div class="space-y-6">
        @foreach ($modules as $module)
            <div>
                <h2 class="mb-3 text-sm font-semibold uppercase tracking-wide text-zinc-500 dark:text-zinc-400">
                    {{ $module['title'] }}
                </h2>
                <div class="space-y-2">
                    @foreach ($module['exercises'] as $item)
                        @php($ex = $item['exercise'])
                        @php($state = $item['state'])
                        @if ($state === 'bloqueado')
                            <div class="flex items-center gap-3 rounded-xl border border-zinc-200 bg-zinc-50 px-4 py-3 opacity-60 dark:border-zinc-700 dark:bg-zinc-800/50">
                                <span class="text-lg">🔒</span>
                                <span class="flex-1 font-medium text-zinc-400 dark:text-zinc-500">{{ $ex->title }}</span>
                                <span class="text-xs text-zinc-400">bloqueado</span>
                            </div>
                        @else
                            <a href="{{ route('exercise', $ex->slug) }}"
                               class="flex items-center gap-3 rounded-xl border px-4 py-3 transition hover:shadow-md
                                      {{ $state === 'concluido'
                                            ? 'border-emerald-200 bg-emerald-50 dark:border-emerald-800/50 dark:bg-emerald-900/20'
                                            : 'border-zinc-200 bg-white dark:border-zinc-700 dark:bg-zinc-800' }}">
                                <span class="text-lg">{{ $state === 'concluido' ? '✅' : '▶️' }}</span>
                                <span class="flex-1 font-medium">
                                    {{ $ex->title }}
                                    @if ($ex->from_scratch)
                                        <span class="ml-1 text-xs text-purple-500" title="escreva do zero">✍️</span>
                                    @endif
                                    @if ($ex->type === 'sql_query')
                                        <span class="ml-1 text-xs text-sky-500" title="SQL">🗄️</span>
                                    @endif
                                    @if (in_array($ex->type, ['artisan_command', 'http_endpoint', 'livewire_component'], true))
                                        <span class="ml-1 text-xs text-rose-500" title="Laravel">🧪</span>
                                    @endif
                                </span>
                                <span class="flex items-center gap-2">
                                    @for ($i = 0; $i < $ex->difficulty; $i++)
                                        <span class="h-1.5 w-1.5 rounded-full bg-amber-400"></span>
                                    @endfor
                                    <span class="ml-1 text-xs font-medium text-zinc-400">+{{ $ex->xp }} XP</span>
                                </span>
                            </a>
                        @endif
                    @endforeach
                </div>
            </div>
        @endforeach
    </div>

    {{-- Conquistas --}}
    <div>
        <h2 class="mb-3 text-sm font-semibold uppercase tracking-wide text-zinc-500 dark:text-zinc-400">
            Conquistas
        </h2>
        <div class="grid grid-cols-2 gap-3 sm:grid-cols-4">
            @foreach ($badges as $badge)
                <div class="flex flex-col items-center rounded-xl border p-3 text-center transition
                            {{ $badge['earned']
                                ? 'border-amber-200 bg-amber-50 dark:border-amber-700/50 dark:bg-amber-900/20'
                                : 'border-zinc-200 bg-zinc-50 opacity-50 grayscale dark:border-zinc-700 dark:bg-zinc-800/50' }}"
                     title="{{ $badge['description'] }}">
                    <span class="text-3xl">{{ $badge['emoji'] }}</span>
                    <span class="mt-1 text-xs font-semibold text-zinc-700 dark:text-zinc-200">{{ $badge['label'] }}</span>
                    <span class="mt-0.5 text-[10px] leading-tight text-zinc-400">{{ $badge['description'] }}</span>
                </div>
            @endforeach
        </div>
    </div>

    {{-- Recomeçar do zero (discreto, no rodapé) --}}
    <div class="mt-10 border-t border-zinc-200 pt-6 text-center dark:border-zinc-800">
        <flux:modal.trigger name="reset-dojo">
            <button type="button"
                class="text-xs font-medium text-zinc-400 underline-offset-2 hover:text-red-600 hover:underline dark:text-zinc-500 dark:hover:text-red-400">
                Recomeçar do zero
            </button>
        </flux:modal.trigger>

        <flux:modal name="reset-dojo" class="md:w-[28rem]">
            <div class="space-y-4 text-left">
                <flux:heading size="lg">Recomeçar do zero?</flux:heading>

                <flux:text>
                    Isso apaga <strong>todo o seu progresso</strong> — XP, nível, streak e todos os
                    exercícios concluídos — e restaura todos os exercícios ao estado inicial para
                    você refazer.
                </flux:text>
                <flux:text class="text-sm text-zinc-500 dark:text-zinc-400">
                    Um backup automático será salvo antes. Esta ação zera a sua jornada atual.
                </flux:text>

                <div class="flex justify-end gap-2 pt-2">
                    <flux:modal.close>
                        <flux:button variant="ghost">Cancelar</flux:button>
                    </flux:modal.close>
                    <flux:button variant="danger" icon="arrow-path"
                        wire:click="resetTudo"
                        wire:loading.attr="disabled" wire:target="resetTudo">
                        <span wire:loading.remove wire:target="resetTudo">Sim, recomeçar</span>
                        <span wire:loading wire:target="resetTudo">Recomeçando…</span>
                    </flux:button>
                </div>
            </div>
        </flux:modal>
    </div>
</div>
