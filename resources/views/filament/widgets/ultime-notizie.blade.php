<x-filament-widgets::widget>
    <x-filament::section icon="heroicon-o-newspaper">
        <x-slot name="heading">Ultime notizie</x-slot>
        <x-slot name="afterHeader">
            <x-filament::link :href="$this->urlTutte()" color="info" size="sm">Tutte le notizie</x-filament::link>
        </x-slot>

        @php($notizie = $this->notizie())
        @php($fissate = $this->fissate())

        @if ($notizie->isEmpty() && $fissate->isEmpty())
            <p style="color: var(--gray-500); font-size: 0.875rem;">Nessuna notizia.</p>
        @endif

        @foreach (['notizie' => $notizie, 'fissate' => $fissate] as $gruppo => $elenco)
            @continue($elenco->isEmpty())

            @if ($gruppo === 'fissate')
                <div style="display: flex; align-items: center; gap: 0.4rem; margin: {{ $notizie->isEmpty() ? '0' : '1.25rem' }} 0 0.75rem; padding-top: {{ $notizie->isEmpty() ? '0' : '1rem' }}; border-top: {{ $notizie->isEmpty() ? 'none' : '1px solid rgba(128,128,128,.2)' }}; font-size: 0.78rem; font-weight: 600; text-transform: uppercase; letter-spacing: .04em; color: var(--gray-500);">
                    <x-filament::icon icon="heroicon-s-bookmark" style="width: 1rem; height: 1rem; color: var(--info-500);" />
                    In evidenza
                </div>
            @endif

            <ul style="display: flex; flex-direction: column; gap: 0.9rem;">
                @foreach ($elenco as $n)
                    <li>
                        <a href="{{ $n['url'] }}" style="font-weight: 600; text-decoration: underline; text-underline-offset: 2px;">{{ $n['titolo'] }}</a>
                        <div style="font-size: 0.78rem; color: var(--gray-500);">{{ $n['data'] }} · {{ $n['autore'] }}</div>
                        @if ($n['estratto'] !== '')
                            <div style="font-size: 0.875rem; margin-top: 0.15rem;">{{ $n['estratto'] }}</div>
                        @endif
                    </li>
                @endforeach
            </ul>
        @endforeach
    </x-filament::section>
</x-filament-widgets::widget>
