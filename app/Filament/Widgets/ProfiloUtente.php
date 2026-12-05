<?php

namespace App\Filament\Widgets;

use App\Models\ComitatoLocale;
use App\Models\ComitatoRegionale;
use App\Services\QualificheSociQueryBuilder;
use Filament\Widgets\Widget;

/** Dashboard, accanto a «Benvenuto»: ruolo e territorio su cui l'utente lavora. */
class ProfiloUtente extends Widget
{
    protected static ?int $sort = -2;

    protected static ?bool $isLazyLoaded = false;

    protected string $view = 'filament.widgets.profilo-utente';

    /** @return array{etichetta: string, colore: string} */
    public function ruolo(): array
    {
        $user = auth()->user();

        return ['etichetta' => $user->etichettaRuolo(), 'colore' => $user->coloreRuolo()];
    }

    /**
     * Righe dell'ambito, stesso territorio di qualifiche e statistiche
     * (QualificheSociQueryBuilder::ambito): regione e, per chi lavora su un comitato, comitato locale.
     *
     * @return array<string, string> etichetta => valore
     */
    public function ambito(): array
    {
        [$livello, $id] = QualificheSociQueryBuilder::ambito(auth()->user()) ?? [null, null];

        if ($livello === 'comitato_locale') {
            $locale = ComitatoLocale::with('comitatoRegionale')->find($id);

            return [
                'Comitato regionale' => $locale?->comitatoRegionale?->nome ?? '—',
                'Comitato locale'    => $locale?->nome ?? 'Non assegnato',
            ];
        }

        if ($livello === 'comitato_regionale') {
            return ['Comitato regionale' => ComitatoRegionale::find($id)?->nome ?? 'Non assegnato'];
        }

        return ['Ambito' => 'Nazionale: tutte le regioni'];
    }
}
