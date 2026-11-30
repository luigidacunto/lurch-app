{{-- Riquadro «Schede singole»: una compilazione anonima alla volta, con punteggi e commenti della stessa persona.
     Variabili: $scheda (StatisticheQuestionario::scheda), $indice (da 0), $totale. --}}
<div style="display:flex; gap:12px; align-items:center; flex-wrap:wrap; margin-bottom:14px;">
    <x-filament::button size="sm" color="gray" icon="heroicon-m-chevron-left" wire:click="cambiaScheda(-1)" :disabled="$indice <= 0">Precedente</x-filament::button>
    <span style="font-size:13px; color:#374151; font-weight:600;">Scheda {{ $indice + 1 }} di {{ $totale }}</span>
    <x-filament::button size="sm" color="gray" icon="heroicon-m-chevron-right" icon-position="after" wire:click="cambiaScheda(1)" :disabled="$indice >= $totale - 1">Successiva</x-filament::button>
    <span wire:loading wire:target="cambiaScheda" style="font-size:12px; color:#9ca3af;">Caricamento…</span>
</div>

<div wire:loading.class="opacity-50" wire:target="cambiaScheda" style="display:flex; flex-direction:column; gap:14px;">
    @foreach($scheda as $blocco)
        @continue(collect($blocco['parti'])->every(fn ($p) => ! $p['domande']))
        <div style="border:1px solid #e5e7eb; border-radius:8px; padding:12px 14px;">
            <p style="font-size:14px; font-weight:700; color:#111827; margin-bottom:6px;">{{ $blocco['titolo'] }}</p>
            @foreach($blocco['parti'] as $parte)
                @continue(! $parte['domande'])
                @if($parte['sottotitolo'])
                    <p style="font-size:12px; font-weight:600; color:#6b7280; margin:10px 0 4px;">{{ $parte['sottotitolo'] }}</p>
                @endif
                @foreach($parte['domande'] as $d)
                    <div style="display:flex; gap:16px; padding:6px 0; border-top:1px solid #f3f4f6; font-size:13px; {{ in_array($d['tipo'], ['text_long', 'text_short'], true) ? 'flex-direction:column; gap:4px;' : 'justify-content:space-between; align-items:baseline;' }}">
                        <span style="color:#4b5563;">{{ $d['label'] }}</span>
                        @if($d['tipo'] === 'scale5')
                            @php [$sfondo, $inchiostro] = \App\Questionari\StatisticheQuestionario::COLORI_SCALA[(int) $d['valore']] ?? ['#e5e7eb', '#111827']; @endphp
                            <span style="flex-shrink:0; padding:2px 10px; border-radius:9999px; font-weight:600; background:{{ $sfondo }}; color:{{ $inchiostro }};">{{ $d['valore'] }} · {{ \App\Questionari\Domande::SCALA[(int) $d['valore']] ?? '' }}</span>
                        @elseif(in_array($d['tipo'], ['text_long', 'text_short'], true))
                            <span style="color:#111827; white-space:pre-line; background:#f9fafb; border-radius:6px; padding:8px 10px;">{{ $d['valore'] }}</span>
                        @else
                            <span style="flex-shrink:0; color:#111827; font-weight:600; text-align:right;">{{ $d['valore'] }}@if($d['altro']): {{ $d['altro'] }}@endif</span>
                        @endif
                    </div>
                @endforeach
            @endforeach
        </div>
    @endforeach
</div>
