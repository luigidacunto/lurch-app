<x-filament-widgets::widget class="lurch-profilo-utente">
    <x-filament::section>
        @php($ruolo = $this->ruolo())
        <dl style="display: grid; grid-template-columns: auto 1fr; gap: 0.5rem 1rem; align-items: center; font-size: 0.875rem;">
            <dt style="color: var(--gray-500);">Ruolo</dt>
            <dd><x-filament::badge :color="$ruolo['colore']" style="display: inline-flex;">{{ $ruolo['etichetta'] }}</x-filament::badge></dd>

            @foreach ($this->ambito() as $etichetta => $valore)
                <dt style="color: var(--gray-500);">{{ $etichetta }}</dt>
                <dd style="font-weight: 600;">{{ $valore }}</dd>
            @endforeach
        </dl>
    </x-filament::section>
</x-filament-widgets::widget>
