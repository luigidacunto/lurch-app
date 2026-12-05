<?php

namespace App\Filament\Resources\NotiziaResource\Pages;

use App\Filament\Resources\NotiziaResource;
use Filament\Resources\Pages\EditRecord;
use Illuminate\Support\Str;

class EditNotizia extends EditRecord
{
    protected static string $resource = NotiziaResource::class;

    public function getTitle(): string
    {
        return 'Modifica notizia — ' . Str::limit($this->record->titolo, 60);
    }

    public function getBreadcrumbs(): array
    {
        return [
            NotiziaResource::getUrl() => 'Notizie',
            NotiziaResource::getUrl('view', ['record' => $this->record]) => Str::limit($this->record->titolo, 40),
            'Modifica',
        ];
    }

    protected function getHeaderActions(): array
    {
        return [];
    }

    protected function mutateFormDataBeforeFill(array $data): array
    {
        $data['pubblica'] = $this->record->pubblicata_at !== null;

        return $data;
    }

    protected function mutateFormDataBeforeSave(array $data): array
    {
        return NotiziaResource::preparaDati($data, $this->record);
    }

    protected function afterSave(): void
    {
        NotiziaResource::allineaRegioni($this->record);
    }

    protected function getRedirectUrl(): string
    {
        return NotiziaResource::getUrl('view', ['record' => $this->record]);
    }
}
