<x-filament-widgets::widget>
    <x-filament::section icon="heroicon-o-building-office-2" :description="'Per numero di volontari'">
        <x-slot name="heading">{{ $this->titolo() }}</x-slot>

        @php($righe = $this->righe())

        @if ($righe === [])
            <p style="color: var(--gray-500); font-size: 0.875rem;">Nessun volontario registrato.</p>
        @else
            <ol style="display: flex; flex-direction: column; gap: 0.6rem;">
                @foreach ($righe as $r)
                    <li style="display: grid; grid-template-columns: minmax(10rem, 16rem) 1fr 4rem; align-items: center; gap: 0.75rem; font-size: 0.875rem;">
                        <span style="overflow: hidden; text-overflow: ellipsis; white-space: nowrap;" title="{{ $r['nome'] }}">{{ $r['nome'] }}</span>
                        <span style="height: 0.6rem; border-radius: 9999px; background: var(--gray-100);">
                            <span style="display: block; height: 100%; width: {{ $r['percentuale'] }}%; border-radius: 9999px; background: var(--primary-500);"></span>
                        </span>
                        <span style="text-align: right; font-weight: 600;">{{ \App\Filament\Widgets\StatisticheSoci::numero($r['volontari']) }}</span>
                    </li>
                @endforeach
            </ol>
        @endif
    </x-filament::section>
</x-filament-widgets::widget>
