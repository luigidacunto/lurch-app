<?php

namespace App\Filament\Resources\NotiziaResource\Pages;

use App\Filament\Resources\NotiziaResource;
use Filament\Resources\Pages\CreateRecord;

class CreateNotizia extends CreateRecord
{
    protected static string $resource = NotiziaResource::class;

    // Il testo predefinito di Filament («Nuovo :label») è al maschile.
    protected static ?string $title = 'Nuova notizia';

    protected static ?string $breadcrumb = 'Nuova';

    protected function mutateFormDataBeforeCreate(array $data): array
    {
        $data['autore_id'] = auth()->id();

        return NotiziaResource::preparaDati($data);
    }

    protected function afterCreate(): void
    {
        NotiziaResource::allineaRegioni($this->record);
    }

    protected function getRedirectUrl(): string
    {
        return NotiziaResource::getUrl('view', ['record' => $this->record]);
    }
}
