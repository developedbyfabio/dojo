<div
    x-data="{
        shake: false,
        flash: false,
        passed: @js((bool) $completed),
        muted: window.dojoEffects.isMuted(),
        onResult(sucesso) {
            this.passed = sucesso;
            if (sucesso) {
                this.flash = true;
                window.dojoEffects.success();
                setTimeout(() => this.flash = false, 1200);
            } else {
                this.shake = true;
                window.dojoEffects.error();
                setTimeout(() => this.shake = false, 500);
            }
        },
    }"
    @resultado-exercicio.window="onResult($event.detail.sucesso)"
    @subiu-nivel.window="window.dojoEffects.levelUp()"
    @keydown.enter.window="passed ? $wire.goToNext() : $wire.run()"
    class="space-y-6"
>
    {{-- Cabeçalho --}}
    <div>
        <div class="mb-3 flex items-center justify-between gap-3">
            <a href="{{ route('dashboard') }}" wire:navigate
               class="inline-flex items-center gap-1 text-sm text-zinc-500 hover:text-zinc-700 dark:text-zinc-400 dark:hover:text-zinc-200">
                ← voltar ao painel
            </a>
            {{-- Toggle de modo (persistido) --}}
            <button type="button" wire:click="toggleMode"
                class="inline-flex items-center gap-2 rounded-full border px-3 py-1 text-xs font-semibold transition
                       {{ $mode === 'facil'
                            ? 'border-emerald-300 bg-emerald-50 text-emerald-700 dark:border-emerald-700/50 dark:bg-emerald-900/20 dark:text-emerald-300'
                            : 'border-zinc-300 bg-zinc-100 text-zinc-600 dark:border-zinc-600 dark:bg-zinc-700/50 dark:text-zinc-300' }}"
                title="Alternar entre Fácil (com exemplo e dicas de conceito) e Difícil (só o enunciado)">
                <span>{{ $mode === 'facil' ? '🟢' : '🔴' }}</span>
                Modo: {{ $mode === 'facil' ? 'Fácil' : 'Difícil' }}
                <span class="text-[10px] font-normal opacity-70">· alternar</span>
            </button>
        </div>
        <div class="flex flex-wrap items-center gap-3">
            <h1 class="text-2xl font-bold tracking-tight">{{ $exercise->title }}</h1>
            @if ($completed)
                <span class="rounded-full bg-emerald-100 px-2.5 py-0.5 text-xs font-semibold text-emerald-700 dark:bg-emerald-900/40 dark:text-emerald-300">
                    ✅ concluído
                </span>
            @endif
            @if ($exercise->from_scratch)
                <span class="rounded-full bg-purple-100 px-2.5 py-0.5 text-xs font-semibold text-purple-700 dark:bg-purple-900/40 dark:text-purple-300">
                    ✍️ escreva do zero
                </span>
            @endif
            @php($tipoLabel = match ($exercise->type) {
                'sql_query' => '🗄️ SQL',
                'artisan_command' => '🧪 Comando Artisan',
                'http_endpoint' => '🧪 Endpoint HTTP',
                'livewire_component' => '🧪 Componente Livewire',
                default => null,
            })
            @if ($tipoLabel)
                <span class="rounded-full bg-rose-100 px-2.5 py-0.5 text-xs font-semibold text-rose-700 dark:bg-rose-900/40 dark:text-rose-300">
                    {{ $tipoLabel }}
                </span>
            @endif
            <span class="flex items-center gap-1">
                @for ($i = 0; $i < $exercise->difficulty; $i++)
                    <span class="h-1.5 w-1.5 rounded-full bg-amber-400"></span>
                @endfor
            </span>
            <span class="text-xs font-medium text-zinc-400">+{{ $xpValue }} XP</span>
        </div>
    </div>

    {{-- Seletor de variação (só quando o grupo tem mais de uma) --}}
    @if ($variations->count() > 1)
        <div class="flex flex-wrap items-center gap-2 rounded-xl border border-zinc-200 bg-white p-3 dark:border-zinc-700 dark:bg-zinc-800">
            <span class="text-xs font-semibold uppercase tracking-wide text-zinc-500 dark:text-zinc-400">Variações</span>
            @foreach ($variations as $v)
                @php($atual = $v->slug === $exercise->slug)
                <a href="{{ route('exercise', $v->slug) }}" wire:navigate
                   class="inline-flex items-center gap-1.5 rounded-lg border px-3 py-1 text-xs font-medium transition
                          {{ $atual
                                ? 'border-indigo-500 bg-indigo-600 text-white'
                                : ($v->isCompleted()
                                    ? 'border-emerald-300 bg-emerald-50 text-emerald-700 hover:shadow-sm dark:border-emerald-700/50 dark:bg-emerald-900/20 dark:text-emerald-300'
                                    : 'border-zinc-300 bg-white text-zinc-600 hover:shadow-sm dark:border-zinc-600 dark:bg-zinc-800 dark:text-zinc-300') }}">
                    <span>Variação {{ $v->variation }}</span>
                    @if ($v->isCompleted())
                        <span>✓</span>
                    @endif
                    <span class="opacity-70">· {{ $v->title }}</span>
                </a>
            @endforeach
        </div>
    @endif

    {{-- Modo Fácil: tags de conceitos + exemplo parecido (não é a resposta) --}}
    @if ($mode === 'facil')
        @if (! empty($exercise->tags))
            <div class="flex flex-wrap items-center gap-2">
                @foreach ($exercise->tags as $tag)
                    <span class="rounded-full bg-sky-100 px-2.5 py-0.5 text-xs font-medium text-sky-700 dark:bg-sky-900/30 dark:text-sky-300">
                        {{ $tag }}
                    </span>
                @endforeach
            </div>
        @endif

        @if (! empty($exercise->example))
            <div class="rounded-2xl border border-amber-200 bg-amber-50/60 p-4 dark:border-amber-800/40 dark:bg-amber-900/10">
                <p class="mb-2 flex items-center gap-2 text-xs font-semibold uppercase tracking-wide text-amber-700 dark:text-amber-400">
                    💡 Exemplo — código parecido, <span class="normal-case">não é a resposta</span>
                </p>
                <pre class="overflow-x-auto rounded-lg bg-zinc-900 p-4 text-xs leading-relaxed text-zinc-100"><code>{{ rtrim($exercise->example) }}</code></pre>
            </div>
        @endif
    @endif

    {{-- Enunciado --}}
    <div class="rounded-2xl border border-zinc-200 bg-white p-6 shadow-sm dark:border-zinc-700 dark:bg-zinc-800">
        <div class="prose-dojo">{!! $statementHtml !!}</div>
    </div>

    {{-- Onde editar --}}
    <div class="rounded-2xl border p-5
                {{ $exercise->from_scratch
                    ? 'border-purple-200 bg-purple-50 dark:border-purple-800/50 dark:bg-purple-900/20'
                    : 'border-indigo-200 bg-indigo-50 dark:border-indigo-800/50 dark:bg-indigo-900/20' }}">
        @if ($exercise->from_scratch)
            <p class="mb-2 text-sm font-semibold text-purple-800 dark:text-purple-300">
                ✍️ Crie a função <code class="rounded bg-white/70 px-1 dark:bg-zinc-900/60">{{ $exercise->function_name }}(…)</code> do zero neste arquivo — inclusive a assinatura:
            </p>
        @else
            <p class="mb-2 text-sm font-semibold text-indigo-800 dark:text-indigo-300">📄 Abra este arquivo no VS Code:</p>
        @endif
        <div class="flex items-center gap-2" x-data="{ copied: false }">
            <code class="flex-1 overflow-x-auto rounded-lg bg-white px-3 py-2 font-mono text-sm text-indigo-700 dark:bg-zinc-900 dark:text-indigo-300">{{ $exercise->workspacePath() }}</code>
            <flux:button size="sm" variant="ghost" icon="clipboard"
                x-on:click="navigator.clipboard.writeText(@js($exercise->workspacePath())); copied = true; setTimeout(() => copied = false, 1500)">
                <span x-show="!copied">copiar</span>
                <span x-show="copied" x-cloak>copiado!</span>
            </flux:button>
        </div>
        <p class="mt-2 text-xs {{ $exercise->from_scratch ? 'text-purple-600/80 dark:text-purple-400/80' : 'text-indigo-600/80 dark:text-indigo-400/80' }}">
            Edite {{ $exercise->type === 'sql_query' ? 'a consulta' : 'a função' }}, <strong>salve</strong> (Ctrl+S) e volte aqui para rodar.
        </p>
    </div>

    {{-- Dicas --}}
    @if (count($exercise->hints ?? []) > 0)
        <div class="rounded-2xl border border-zinc-200 bg-white p-5 shadow-sm dark:border-zinc-700 dark:bg-zinc-800">
            <div class="flex items-center justify-between">
                <p class="text-sm font-semibold text-zinc-700 dark:text-zinc-300">💡 Dicas</p>
                @if ($revealedHints < count($exercise->hints))
                    <flux:button size="sm" variant="ghost" wire:click="revealHint">
                        Ver dica {{ $revealedHints + 1 }}
                    </flux:button>
                @endif
            </div>
            @if ($revealedHints > 0)
                <ol class="mt-3 space-y-2">
                    @foreach (array_slice($exercise->hints, 0, $revealedHints) as $i => $hint)
                        <li class="flex gap-2 text-sm text-zinc-600 dark:text-zinc-300">
                            <span class="font-semibold text-amber-500">{{ $i + 1 }}.</span>
                            <span>{{ $hint }}</span>
                        </li>
                    @endforeach
                </ol>
            @endif
        </div>
    @endif

    {{-- Ações --}}
    <div class="flex flex-wrap items-center gap-3">
        <flux:button variant="primary" icon="play" wire:click="run" wire:loading.attr="disabled" wire:target="run">
            <span wire:loading.remove wire:target="run">Rodar</span>
            <span wire:loading wire:target="run">Rodando testes…</span>
        </flux:button>

        <flux:button variant="ghost" icon="arrow-path" wire:click="resetExercise"
            wire:confirm="Isso vai reescrever seu solucao.php com o código inicial. Continuar?">
            Resetar exercício
        </flux:button>

        {{-- Se já estava concluído ao abrir, permite seguir sem rerodar --}}
        @if ($completed)
            @if ($isLast)
                <flux:button href="{{ route('dashboard') }}" variant="ghost" icon:trailing="home">
                    Voltar ao painel
                </flux:button>
            @else
                <flux:button wire:click="goToNext" variant="ghost" icon:trailing="arrow-right">
                    Próximo exercício
                </flux:button>
            @endif
        @endif

        {{-- Mudo do som --}}
        <button type="button"
            @click="muted = window.dojoEffects.toggleMute()"
            class="ml-auto inline-flex items-center gap-1 rounded-lg px-2 py-1 text-xs text-zinc-400 hover:text-zinc-600 dark:hover:text-zinc-200"
            :title="muted ? 'Som desligado' : 'Som ligado'">
            <span x-text="muted ? '🔇' : '🔊'"></span>
            <span x-text="muted ? 'som off' : 'som on'"></span>
        </button>
    </div>

    {{-- Feedback de conclusão --}}
    @if ($completion)
        <div class="rounded-2xl bg-emerald-600 p-6 text-center text-white shadow-lg">
            <p class="text-lg font-bold">🎉 Passou em todos os casos!</p>
            <p class="mt-1 text-emerald-100">+{{ $completion['awarded_xp'] }} XP · streak 🔥 {{ $completion['streak'] }}</p>
            @if ($completion['leveled_up'])
                <p class="dojo-levelup mt-3 inline-block rounded-full bg-white/25 px-5 py-1.5 text-base font-bold">
                    ⬆️ Subiu para o nível {{ $completion['new_level'] }}! ⭐
                </p>
            @endif
            @if ($conceptHtml)
                <div class="prose-dojo mt-4 rounded-xl bg-white/10 p-4 text-left text-emerald-50">
                    <p class="mb-1 text-xs font-semibold uppercase tracking-wide text-emerald-200">Por quê</p>
                    {!! $conceptHtml !!}
                </div>
            @endif
            <div class="mt-4">
                @if ($isLast)
                    <p class="mb-3 text-emerald-100">Você chegou ao fim por enquanto! 🏁</p>
                    <flux:button href="{{ route('dashboard') }}" variant="filled" icon:trailing="home">
                        Voltar ao painel
                    </flux:button>
                @else
                    <flux:button wire:click="goToNext" variant="filled" icon:trailing="arrow-right">
                        Próximo exercício
                    </flux:button>
                @endif
            </div>
        </div>
    @endif

    {{-- Resultados --}}
    @if (! empty($result))
        <div class="rounded-2xl border border-zinc-200 bg-white p-5 shadow-sm transition dark:border-zinc-700 dark:bg-zinc-800"
             :class="{ 'dojo-shake': shake, 'dojo-flash': flash }">
            <p class="mb-1 text-sm font-semibold text-zinc-700 dark:text-zinc-300">Resultado dos testes</p>
            @if (in_array($exercise->type, ['artisan_command', 'http_endpoint', 'livewire_component'], true))
                <p class="mb-3 text-xs text-zinc-400">cada linha é um teste que valida sua solução no sandbox</p>
            @endif

            @if ($result['error'])
                <div class="rounded-xl border border-red-200 bg-red-50 p-4 text-sm text-red-700 dark:border-red-800/50 dark:bg-red-900/20 dark:text-red-300">
                    ⚠️ {{ $result['error'] }}
                </div>
            @endif

            {{-- Resultado de SQL: tabelas recebido × esperado --}}
            @if ($exercise->type === 'sql_query' && ! empty($result['sql']))
                @php($sqlR = $result['sql'])
                @if ($sqlR['message'])
                    <div class="mb-3 rounded-xl border border-amber-200 bg-amber-50 p-3 text-sm text-amber-700 dark:border-amber-800/50 dark:bg-amber-900/20 dark:text-amber-300">
                        {{ $sqlR['message'] }}
                    </div>
                @endif
                <div class="grid gap-4 sm:grid-cols-2">
                    @foreach (['got_rows' => 'Seu resultado', 'expected_rows' => 'Esperado'] as $chave => $rotulo)
                        <div>
                            <p class="mb-1 text-xs font-semibold uppercase tracking-wide {{ $chave === 'got_rows' && ! $sqlR['match'] ? 'text-red-500' : 'text-zinc-500 dark:text-zinc-400' }}">
                                {{ $rotulo }}
                                @if ($chave === 'got_rows')
                                    {{ $sqlR['match'] ? '✅' : '❌' }}
                                @endif
                            </p>
                            @php($rows = $sqlR[$chave])
                            <div class="overflow-x-auto rounded-lg border border-zinc-200 dark:border-zinc-700">
                                @if (count($rows) > 0)
                                    @php($cols = array_keys($rows[0]))
                                    <table class="w-full text-left text-xs">
                                        <thead class="bg-zinc-100 dark:bg-zinc-700/50">
                                            <tr>
                                                @foreach ($cols as $c)
                                                    <th class="px-2 py-1 font-semibold">{{ $c }}</th>
                                                @endforeach
                                            </tr>
                                        </thead>
                                        <tbody>
                                            @foreach ($rows as $r)
                                                <tr class="border-t border-zinc-100 dark:border-zinc-700/60">
                                                    @foreach ($cols as $c)
                                                        <td class="px-2 py-1 font-mono">{{ $r[$c] ?? 'NULL' }}</td>
                                                    @endforeach
                                                </tr>
                                            @endforeach
                                        </tbody>
                                    </table>
                                @else
                                    <p class="px-2 py-2 text-xs text-zinc-400">(nenhuma linha)</p>
                                @endif
                            </div>
                        </div>
                    @endforeach
                </div>
            @elseif (! empty($result['cases']))
                <div class="space-y-2">
                    @foreach ($result['cases'] as $case)
                        <div class="rounded-xl border p-3
                                    {{ $case['ok']
                                        ? 'border-emerald-200 bg-emerald-50 dark:border-emerald-800/50 dark:bg-emerald-900/20'
                                        : 'border-red-200 bg-red-50 dark:border-red-800/50 dark:bg-red-900/20' }}">
                            <div class="flex items-center gap-2">
                                <span>{{ $case['ok'] ? '✅' : '❌' }}</span>
                                <code class="font-mono text-sm text-zinc-700 dark:text-zinc-200">{{ $case['input'] }}</code>
                            </div>
                            @unless ($case['ok'])
                                <div class="mt-2 grid grid-cols-1 gap-1 pl-7 font-mono text-xs sm:grid-cols-2">
                                    <span class="text-zinc-500 dark:text-zinc-400">esperado: <span class="text-emerald-600 dark:text-emerald-400">{{ $case['expected'] }}</span></span>
                                    <span class="text-zinc-500 dark:text-zinc-400">recebido: <span class="text-red-600 dark:text-red-400">{{ $case['got'] }}</span></span>
                                </div>
                            @endunless
                        </div>
                    @endforeach
                </div>
            @endif
        </div>
    @endif

    {{-- Histórico de tentativas --}}
    @if ($attemptsTotal > 0)
        <div class="rounded-2xl border border-zinc-200 bg-white p-5 shadow-sm dark:border-zinc-700 dark:bg-zinc-800">
            <div class="mb-3 flex items-center justify-between">
                <p class="text-sm font-semibold text-zinc-700 dark:text-zinc-300">Histórico de tentativas</p>
                <span class="text-xs text-zinc-400">
                    {{ $attemptsTotal }} {{ $attemptsTotal === 1 ? 'tentativa' : 'tentativas' }}
                    · {{ $attemptsPassed }} {{ $attemptsPassed === 1 ? 'certa' : 'certas' }}
                </span>
            </div>
            <div class="flex flex-wrap gap-1.5">
                @foreach ($attempts as $log)
                    <span class="inline-flex h-6 w-6 items-center justify-center rounded-md text-xs
                                 {{ $log->passed
                                    ? 'bg-emerald-100 text-emerald-700 dark:bg-emerald-900/40 dark:text-emerald-300'
                                    : 'bg-red-100 text-red-700 dark:bg-red-900/40 dark:text-red-300' }}"
                          title="{{ $log->created_at?->format('d/m H:i') }}">
                        {{ $log->passed ? '✓' : '✗' }}
                    </span>
                @endforeach
            </div>
        </div>
    @endif
</div>
