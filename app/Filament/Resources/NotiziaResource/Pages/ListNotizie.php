<?php

namespace App\Filament\Resources\NotiziaResource\Pages;

use App\Filament\Resources\NotiziaResource;
use App\Traits\HasResourceOnlyBreadcrumb;
use Filament\Resources\Pages\ListRecords;

class ListNotizie extends ListRecords
{
    use HasResourceOnlyBreadcrumb;

    protected static string $resource = NotiziaResource::class;
}
