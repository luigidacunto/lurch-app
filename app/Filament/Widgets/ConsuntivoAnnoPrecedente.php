<?php

namespace App\Filament\Widgets;

use App\Filament\Resources\CorsoResource;
use App\Filament\Resources\EventoResource;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

/** Dashboard: consuntivo dell'anno precedente (StatisticheEventiCorsi::consuntivo), sotto «Corsi ed eventi». */
class ConsuntivoAnnoPrecedente extends StatsOverviewWidget
{
    protected static ?int $sort = 4;

    protected ?string $pollingInterval = null;

    protected int|array|null $columns = 3;

    /** Nascosto se l'anno precedente non ha né eventi né corsi visibili all'utente: niente riquadro di zeri. */
    public static function canView(): bool
    {
        $anno = today()->year - 1;

        return (EventoResource::canViewAny() && EventoResource::getEloquentQuery()->whereYear('data_inizio', $anno)->exists())
            || (CorsoResource::canViewAny() && CorsoResource::getEloquentQuery()->whereYear('data_inizio', $anno)->exists());
    }

    protected function getHeading(): ?string
    {
        return 'Consuntivo ' . (today()->year - 1);
    }

    protected function getDescription(): ?string
    {
        return 'Eventi e corsi iniziati nell\'anno, sulle iscrizioni (corsi annullati e ritirati esclusi).';
    }

    protected function getStats(): array
    {
        $c     = StatisticheEventiCorsi::consuntivo(today()->year - 1);
        $n     = fn (string $k) => StatisticheSoci::numero($c[$k]);
        $stats = [];

        if (isset($c['eventi'])) {
            $url = EventoResource::getUrl();
            $stats[] = Stat::make('Eventi svolti', $n('eventi'))->url($url);
            $stats[] = Stat::make('Docenti', $n('docenti'))->description('persone diverse nello staff di docenza')->url($url);
            $stats[] = Stat::make('Logistica', $n('logistica'))->description('persone diverse nello staff di logistica')->url($url);
        }

        if (isset($c['corsi'])) {
            $url = CorsoResource::getUrl();
            $stats[] = Stat::make('Corsi svolti', $n('corsi'))->description('annullati: ' . $n('annullati'))->url($url);
            $stats[] = Stat::make('Iscritti ai corsi', $n('iscritti'))->description('la stessa persona su più corsi conta più volte')->url($url);
            $stats[] = Stat::make('Persone iscritte', $n('persone'))->description('ognuna contata una volta sola')->url($url);
        }

        return $stats;
    }
}
