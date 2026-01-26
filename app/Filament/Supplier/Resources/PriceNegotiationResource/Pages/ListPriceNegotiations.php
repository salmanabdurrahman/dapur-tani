<?php

namespace App\Filament\Supplier\Resources\PriceNegotiationResource\Pages;

use App\Filament\Supplier\Resources\PriceNegotiationResource;
use Filament\Resources\Pages\ListRecords;

class ListPriceNegotiations extends ListRecords
{
    protected static string $resource = PriceNegotiationResource::class;

    protected function getHeaderActions(): array
    {
        return [];
    }
}
