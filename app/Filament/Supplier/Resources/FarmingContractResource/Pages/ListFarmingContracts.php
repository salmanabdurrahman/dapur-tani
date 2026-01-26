<?php

namespace App\Filament\Supplier\Resources\FarmingContractResource\Pages;

use App\Filament\Supplier\Resources\FarmingContractResource;
use Filament\Resources\Pages\ListRecords;

class ListFarmingContracts extends ListRecords
{
    protected static string $resource = FarmingContractResource::class;

    protected function getHeaderActions(): array
    {
        return [];
    }
}
