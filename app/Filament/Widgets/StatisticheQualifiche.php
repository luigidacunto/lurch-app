<?php

namespace App\Filament\Widgets;

use App\Filament\Resources\QualificheSociResource;
use App\Services\StatisticheDashboard;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

/** Dashboard: qualifiche dei soci del territorio dell'utente (StatisticheDashboard). */
class StatisticheQualifiche extends StatsOverviewWidget
{
    protected static ?int $sort = 2;

    protected ?string $pollingInterval = null;

    protected ?string $heading = 'Qualifiche';

    protected ?string $description = 'Qualifiche registrate per i soci attivi del tuo territorio.';

    protected int|array|null $columns = 4;

    public static function canView(): bool
    {
        return QualificheSociResource::canViewAny();
    }

    protected function getStats(): array
    {
        $q = (new StatisticheDashboard(auth()->user()))->conteggiQualifiche();
        $url = QualificheSociResource::getUrl();

        return [
            Stat::make('Qualifiche registrate', StatisticheSoci::numero($q['totale']))->url($url),
            Stat::make('Soci con qualifiche', StatisticheSoci::numero($q['soci']))->description('almeno una qualifica')->url($url),
            Stat::make('Scadute', StatisticheSoci::numero($q['scadute']))->description('data di scadenza passata')->color('danger')->url($url),
            Stat::make('In scadenza', StatisticheSoci::numero($q['in_scadenza']))->description('entro i prossimi 3 mesi')->color('warning')->url($url),
        ];
    }
}
