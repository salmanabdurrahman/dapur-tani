<?php

namespace App\Filament\Supplier\Resources\FarmingContractResource\Pages;

use App\Filament\Supplier\Resources\FarmingContractResource;
use Filament\Resources\Pages\ViewRecord;

class ViewFarmingContract extends ViewRecord
{
    protected static string $resource = FarmingContractResource::class;

    protected function getHeaderActions(): array
    {
        return [];
    }
}
