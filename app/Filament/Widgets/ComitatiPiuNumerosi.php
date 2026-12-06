<?php

namespace App\Filament\Widgets;

use App\Filament\Resources\SocioResource;
use App\Models\ComitatoSottosede;
use App\Services\StatisticheDashboard;
use Filament\Widgets\Widget;

/**
 * Dashboard: i 5 comitati locali con più volontari (superadmin, regione) o, per chi lavora
 * su un comitato, i 5 sottocomitati; nascosto se il comitato non ha sottocomitati.
 */
class ComitatiPiuNumerosi extends Widget
{
    protected static ?int $sort = 5;

    protected int|string|array $columnSpan = 'full';

    protected string $view = 'filament.widgets.comitati-piu-numerosi';

    public static function canView(): bool
    {
        if (! SocioResource::canViewAny()) {
            return false;
        }

        $statistiche = new StatisticheDashboard($user = auth()->user());

        return $statistiche->livello() !== 'locale'
            || ComitatoSottosede::where('comitato_locale_id', $user->comitato_locale_id)->exists();
    }

    public function titolo(): string
    {
        return (new StatisticheDashboard(auth()->user()))->livello() === 'locale'
            ? 'Sottocomitati più numerosi'
            : 'Comitati più numerosi';
    }

    /** @return array<int, array{nome: string, volontari: int, percentuale: float}> */
    public function righe(): array
    {
        $righe = (new StatisticheDashboard(auth()->user()))->piuNumerosi();
        $massimo = max(array_column($righe, 'volontari') ?: [1]);

        return array_map(fn ($r) => $r + ['percentuale' => round($r['volontari'] / $massimo * 100, 1)], $righe);
    }
}
