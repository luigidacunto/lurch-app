<?php

namespace App\Filament\Widgets;

use App\Filament\Resources\SocioResource;
use App\Services\StatisticheDashboard;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

/** Dashboard: numeri dei soci del territorio dell'utente (StatisticheDashboard). */
class StatisticheSoci extends StatsOverviewWidget
{
    protected static ?int $sort = 1;

    protected ?string $pollingInterval = null;

    protected ?string $heading = 'Soci';

    // Breve: la descrizione dell'intestazione non va a capo e, se lunga, allarga il riquadro
    // oltre il contenuto della pagina quando il menu laterale è aperto.
    protected ?string $description = 'Soci attivi del tuo territorio, dimessi esclusi.';

    protected int|array|null $columns = 4;

    public static function canView(): bool
    {
        return SocioResource::canViewAny();
    }

    protected function getStats(): array
    {
        $statistiche = new StatisticheDashboard(auth()->user());
        $soci = $statistiche->conteggiSoci();
        $url = SocioResource::getUrl();

        $schede = [
            Stat::make('Soci attivi', self::numero($soci['totale']))->description('una persona può rientrare in più voci')->url($url),
            Stat::make('Volontari', self::numero($soci['volontari']))->description('appartenenza nel territorio')->url($url),
            Stat::make('In estensione', self::numero($soci['estensione']))->description('da altri comitati verso il territorio')->url($url),
            Stat::make('Dipendenti', self::numero($soci['dipendenti']))->description('rapporto di lavoro nel territorio')->url($url),
        ];

        if ($comitati = $statistiche->conteggiComitati()) {
            if ($comitati['regioni'] !== null) {
                $schede[] = Stat::make('Regioni', self::numero($comitati['regioni']));
            }
            $schede[] = Stat::make('Comitati locali', self::numero($comitati['comitati']));
        }

        $schede[] = Stat::make('Senza email', self::numero($soci['senza_email']))
            ->description('non ricevono comunicazioni né usano l\'app')->url($url);
        $schede[] = Stat::make('Senza ID GAIA', self::numero($soci['senza_id_gaia']))
            ->description('curriculum GAIA non importabile con lo script')->url($url);

        return $schede;
    }

    public static function numero(int $n): string
    {
        return number_format($n, 0, ',', '.');
    }
}
