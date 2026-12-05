<?php

namespace App\Filament\Resources\NotiziaResource\Pages;

use App\Filament\Resources\NotiziaResource;
use Filament\Actions\ActionGroup;
use Filament\Actions\EditAction;
use Filament\Resources\Pages\ViewRecord;
use Illuminate\Support\Str;

class ViewNotizia extends ViewRecord
{
    protected static string $resource = NotiziaResource::class;

    public function getTitle(): string
    {
        return $this->record->titolo;
    }

    public function getBreadcrumbs(): array
    {
        return [
            NotiziaResource::getUrl() => 'Notizie',
            Str::limit($this->record->titolo, 40),
        ];
    }

    protected function getHeaderActions(): array
    {
        // Convenzione delle azioni d'intestazione: 2+ azioni → un solo gruppo «Azioni», colore info.
        return [
            ActionGroup::make([
                EditAction::make()
                    ->label('Modifica')
                    ->icon('heroicon-o-pencil-square'),
                NotiziaResource::archiviaAction(),
                NotiziaResource::ripristinaAction(),
            ])
                ->label('Azioni')
                ->icon('heroicon-o-ellipsis-vertical')
                ->color('info')
                ->button()
                ->visible(fn () => NotiziaResource::canEdit($this->record)),
        ];
    }
}
