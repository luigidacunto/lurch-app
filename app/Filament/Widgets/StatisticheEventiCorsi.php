<?php

namespace App\Filament\Widgets;

use App\Filament\Resources\CorsoResource;
use App\Filament\Resources\EventoResource;
use App\Models\Iscrizione;
use App\Models\IscrizioneStaff;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

/**
 * Dashboard: eventi e corsi dell'utente. Il perimetro è quello degli elenchi
 * (EventoResource / CorsoResource::getEloquentQuery), così i numeri coincidono con le liste.
 */
class StatisticheEventiCorsi extends StatsOverviewWidget
{
    protected static ?int $sort = 3;

    protected ?string $pollingInterval = null;

    protected ?string $heading = 'Corsi ed eventi';

    protected ?string $description = 'Eventi e corsi che vedi negli elenchi; i corsi annullati non sono contati.';

    protected int|array|null $columns = 3;

    public static function canView(): bool
    {
        return EventoResource::canViewAny() || CorsoResource::canViewAny();
    }

    /** @return array<string, int> solo le chiavi delle sezioni che l'utente vede */
    public static function conteggi(): array
    {
        $oggi = today();
        $anno = $oggi->year;
        $c    = [];

        if (EventoResource::canViewAny()) {
            $eventi = fn () => EventoResource::getEloquentQuery();
            $c['eventi_in_corso'] = $eventi()->whereDate('data_inizio', '<=', $oggi)->whereDate('data_fine', '>=', $oggi)->count();
            $c['eventi_prossimi'] = $eventi()->whereDate('data_inizio', '>', $oggi)->whereDate('data_inizio', '<=', $oggi->copy()->addDays(30))->count();
            $c['eventi_anno']     = $eventi()->whereYear('data_inizio', $anno)->count();
        }

        if (CorsoResource::canViewAny()) {
            $corsi       = fn () => CorsoResource::getEloquentQuery();
            $inProgramma = fn () => $corsi()->whereNull('annullato_at')->whereDate('data_inizio', '>', $oggi);
            $c['corsi_in_programma'] = $inProgramma()->count();
            $c['iscritti']           = Iscrizione::whereIn('corso_id', $inProgramma()->select('corsi.id'))->where('stato', '!=', 'ritirato')->count();
            $c['corsi_anno']         = $corsi()->whereNull('annullato_at')->whereYear('data_inizio', $anno)->count();
            $c['corsi_annullati']    = $corsi()->whereNotNull('annullato_at')->whereYear('data_inizio', $anno)->count();
        }

        return $c;
    }

    /**
     * Consuntivo di un anno (eventi e corsi iniziati nell'anno), sulle iscrizioni: il check-in
     * non è usato da tutti, quindi non è una base affidabile per contare i presenti.
     *
     * @return array<string, int> solo le chiavi delle sezioni che l'utente vede
     */
    public static function consuntivo(int $anno): array
    {
        $c = [];

        if (EventoResource::canViewAny()) {
            $eventi = EventoResource::getEloquentQuery()->whereYear('data_inizio', $anno);
            $staff  = fn (string $ruolo) => IscrizioneStaff::whereIn('evento_id', (clone $eventi)->select('eventi.id'))
                ->where('ruolo', $ruolo)->distinct()->count('partecipante_id');
            $c['eventi']    = (clone $eventi)->count();
            $c['docenti']   = $staff('docenza');
            $c['logistica'] = $staff('logistica');
        }

        if (CorsoResource::canViewAny()) {
            $corsi      = fn () => CorsoResource::getEloquentQuery()->whereYear('data_inizio', $anno);
            $iscrizioni = fn () => Iscrizione::whereIn('corso_id', $corsi()->whereNull('annullato_at')->select('corsi.id'))
                ->where('stato', '!=', 'ritirato');
            $c['corsi']     = $corsi()->whereNull('annullato_at')->count();
            $c['annullati'] = $corsi()->whereNotNull('annullato_at')->count();
            $c['iscritti']  = $iscrizioni()->count();
            $c['persone']   = $iscrizioni()->distinct()->count('partecipante_id');
        }

        return $c;
    }

    protected function getStats(): array
    {
        $c    = static::conteggi();
        $n    = fn (string $k) => StatisticheSoci::numero($c[$k]);
        $anno = today()->year;
        $stats = [];

        if (isset($c['eventi_anno'])) {
            $url = EventoResource::getUrl();
            $stats[] = Stat::make('Eventi in corso', $n('eventi_in_corso'))->description('oggi')->color('success')->url($url);
            $stats[] = Stat::make('Prossimi eventi', $n('eventi_prossimi'))->description('iniziano nei prossimi 30 giorni')->url($url);
            $stats[] = Stat::make("Eventi dell'anno in corso", $n('eventi_anno'))->description("iniziati o in programma nel {$anno}")->url($url);
        }

        if (isset($c['corsi_anno'])) {
            $url = CorsoResource::getUrl();
            $stats[] = Stat::make('Corsi in programma', $n('corsi_in_programma'))->description('non ancora iniziati')->url($url);
            $stats[] = Stat::make('Iscritti ai corsi in programma', $n('iscritti'))->description('esclusi i ritirati')->url($url);
            $stats[] = Stat::make("Corsi dell'anno in corso", $n('corsi_anno'))->description("nel {$anno}; annullati: " . $n('corsi_annullati'))->url($url);
        }

        return $stats;
    }
}
