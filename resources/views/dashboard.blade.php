<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard de Eficiência — Planta A | LG Electronics</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700&family=IBM+Plex+Mono:wght@400;500&display=swap" rel="stylesheet">
    <style>
        body    { font-family: 'Plus Jakarta Sans', sans-serif; }
        .f-mono { font-family: 'IBM Plex Mono', monospace; }
    </style>
</head>
<body class="bg-[#f4f5f7] min-h-screen text-gray-900 antialiased">

    {{-- ═══ HEADER ══════════════════════════════════════════════ --}}
    <header class="bg-white border-b border-gray-200 sticky top-0 z-10">
        <div class="max-w-6xl mx-auto px-4 sm:px-6 h-16 flex items-center justify-between gap-4">
            <div class="flex items-center gap-3 min-w-0">
                <span class="text-[#a50034] font-bold text-lg tracking-tight flex-shrink-0">LG Electronics</span>
                <span class="hidden sm:block w-px h-5 bg-gray-200"></span>
                <span class="hidden sm:block text-sm text-gray-500 font-medium truncate">
                    Dashboard de Eficiência de Produção — Planta A
                </span>
            </div>
            <span class="flex-shrink-0 text-[11px] font-bold text-gray-500 bg-gray-100 border border-gray-200 rounded-full px-3 py-1 uppercase tracking-widest">
                Jan 2026
            </span>
        </div>
    </header>

    <main class="max-w-6xl mx-auto px-4 sm:px-6 py-8 space-y-6">

        {{-- ═══ SUMMARY CARDS ═══════════════════════════════════ --}}
        @php
            $ef       = $resumo->eficiencia ?? 0;
            $efColor  = $ef >= 95 ? 'text-green-600'  : ($ef >= 85 ? 'text-amber-600'  : 'text-red-600');
            $efLabel  = $ef >= 95 ? 'Excelente'        : ($ef >= 85 ? 'Dentro da meta'  : 'Abaixo da meta');
        @endphp

        <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">

            {{-- Total Produzido --}}
            <div class="bg-white border border-gray-200 rounded-lg p-5">
                <div class="flex items-center gap-2 mb-3">
                    <svg class="w-4 h-4 text-gray-400" fill="none" stroke="currentColor" stroke-width="1.75" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M20 7l-8-4-8 4m16 0v10l-8 4m0-10L4 7m8 10V7"/>
                    </svg>
                    <span class="text-[11px] font-semibold text-gray-400 uppercase tracking-wider">Total Produzido</span>
                </div>
                <p class="f-mono text-[2rem] font-medium text-gray-900 leading-none">
                    {{ number_format($resumo->total_produzida ?? 0, 0, ',', '.') }}
                </p>
                <p class="text-xs text-gray-400 mt-2">unidades · jan/2026</p>
            </div>

            {{-- Total Defeitos --}}
            <div class="bg-white border border-gray-200 rounded-lg p-5">
                <div class="flex items-center gap-2 mb-3">
                    <svg class="w-4 h-4 text-gray-400" fill="none" stroke="currentColor" stroke-width="1.75" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v3.75m-9.303 3.376c-.866 1.5.217 3.374 1.948 3.374h14.71c1.73 0 2.813-1.874 1.948-3.374L13.949 3.378c-.866-1.5-3.032-1.5-3.898 0L2.697 16.126ZM12 15.75h.007v.008H12v-.008Z"/>
                    </svg>
                    <span class="text-[11px] font-semibold text-gray-400 uppercase tracking-wider">Total Defeitos</span>
                </div>
                <p class="f-mono text-[2rem] font-medium text-gray-900 leading-none">
                    {{ number_format($resumo->total_defeitos ?? 0, 0, ',', '.') }}
                </p>
                <p class="text-xs text-gray-400 mt-2">unidades com não-conformidade</p>
            </div>

            {{-- Eficiência Geral --}}
            <div class="bg-white border border-gray-200 rounded-lg p-5">
                <div class="flex items-center gap-2 mb-3">
                    <svg class="w-4 h-4 text-gray-400" fill="none" stroke="currentColor" stroke-width="1.75" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M2.25 18 9 11.25l4.306 4.306a11.95 11.95 0 0 1 5.814-5.518l2.74-1.22m0 0-5.94-2.281m5.94 2.28-2.28 5.941"/>
                    </svg>
                    <span class="text-[11px] font-semibold text-gray-400 uppercase tracking-wider">Eficiência Geral</span>
                </div>
                <p class="f-mono text-[2rem] font-medium leading-none {{ $efColor }}">
                    {{ number_format($ef, 2, ',', '.') }}%
                </p>
                <p class="text-xs text-gray-400 mt-2">{{ $efLabel }}</p>
            </div>
        </div>

        {{-- ═══ FILTER BAR ═══════════════════════════════════════ --}}
        <div class="flex items-center gap-2 flex-wrap">
            <span class="text-[11px] font-semibold text-gray-400 uppercase tracking-wider mr-1">Linha:</span>

            <a href="{{ route('dashboard') }}"
               class="px-3 py-1.5 rounded text-sm font-semibold transition-colors duration-150
                      {{ !$linhaSelecionada
                          ? 'bg-[#a50034] text-white'
                          : 'border border-gray-300 text-gray-500 hover:bg-gray-100 hover:text-gray-700' }}">
                Todas
            </a>

            @foreach ($linhas as $linha)
                <a href="{{ route('dashboard', ['linha' => $linha]) }}"
                   class="px-3 py-1.5 rounded text-sm font-semibold transition-colors duration-150
                          {{ $linhaSelecionada === $linha
                              ? 'bg-[#a50034] text-white'
                              : 'border border-gray-300 text-gray-500 hover:bg-gray-100 hover:text-gray-700' }}">
                    {{ $linha }}
                </a>
            @endforeach
        </div>

        {{-- ═══ TABLE ════════════════════════════════════════════ --}}
        <div class="bg-white border border-gray-200 rounded-lg overflow-hidden">

            {{-- Section label --}}
            <div class="px-6 py-3 border-b border-gray-100 flex items-center justify-between">
                <h2 class="text-xs font-semibold text-gray-500 uppercase tracking-wider">
                    Eficiência por Linha de Produção
                    @if ($linhaSelecionada)
                        <span class="text-gray-300 mx-1">·</span>
                        <span class="text-gray-600 normal-case tracking-normal">{{ $linhaSelecionada }}</span>
                    @endif
                </h2>
                <span class="text-[11px] text-gray-400 f-mono">{{ $dados->count() }} {{ $dados->count() === 1 ? 'linha' : 'linhas' }}</span>
            </div>

            <table class="w-full">
                <thead>
                    <tr class="bg-gray-50 border-b border-gray-200">
                        <th class="px-6 py-3 text-left text-[11px] font-semibold text-gray-500 uppercase tracking-wider">Linha de Produto</th>
                        <th class="px-6 py-3 text-right text-[11px] font-semibold text-gray-500 uppercase tracking-wider">Qtd. Produzida</th>
                        <th class="px-6 py-3 text-right text-[11px] font-semibold text-gray-500 uppercase tracking-wider">Qtd. Defeitos</th>
                        <th class="px-6 py-3 text-left text-[11px] font-semibold text-gray-500 uppercase tracking-wider">Eficiência</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($dados as $i => $item)
                        @php
                            $leftBorders = [
                                'Geladeira'        => 'border-l-blue-400',
                                'Máquina de Lavar' => 'border-l-cyan-500',
                                'TV'               => 'border-l-violet-500',
                                'Ar-Condicionado'  => 'border-l-emerald-500',
                            ];
                            $lb = $leftBorders[$item->linha_produto] ?? 'border-l-gray-300';

                            $ief      = $item->eficiencia;
                            $iefColor = $ief >= 95 ? 'text-green-600'  : ($ief >= 85 ? 'text-amber-600'  : 'text-red-600');
                            $iefBar   = $ief >= 95 ? 'bg-green-500'    : ($ief >= 85 ? 'bg-amber-500'    : 'bg-red-500');
                            $stripe   = $i % 2 !== 0 ? 'bg-gray-50/60' : 'bg-white';
                        @endphp
                        <tr class="{{ $stripe }} border-b border-gray-100 hover:bg-gray-50 transition-colors duration-100">

                            {{-- Left border accent on first cell --}}
                            <td class="px-6 py-4 border-l-4 {{ $lb }}">
                                <span class="text-sm font-semibold text-gray-800">{{ $item->linha_produto }}</span>
                            </td>

                            <td class="px-6 py-4 text-right">
                                <span class="f-mono text-sm text-gray-700">
                                    {{ number_format($item->total_produzida, 0, ',', '.') }}
                                </span>
                            </td>

                            <td class="px-6 py-4 text-right">
                                <span class="f-mono text-sm text-gray-500">
                                    {{ number_format($item->total_defeitos, 0, ',', '.') }}
                                </span>
                            </td>

                            <td class="px-6 py-4">
                                <span class="f-mono text-sm font-semibold {{ $iefColor }}">
                                    {{ number_format($ief, 2, ',', '.') }}%
                                </span>
                                <div class="mt-1.5 h-1 w-28 bg-gray-100 rounded-full overflow-hidden">
                                    <div class="h-full rounded-full {{ $iefBar }}" style="width: {{ min($ief, 100) }}%"></div>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="4" class="px-6 py-14 text-center text-sm text-gray-400">
                                Nenhum dado encontrado para o filtro selecionado.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

    </main>

    {{-- ═══ FOOTER ═══════════════════════════════════════════════ --}}
    <footer class="border-t border-gray-200 bg-gray-100 mt-8 py-4">
        <p class="text-center text-[11px] text-gray-400 tracking-wide">
            Período: Janeiro 2026 &nbsp;·&nbsp; Planta A &nbsp;·&nbsp; LG Electronics
        </p>
    </footer>

</body>
</html>
