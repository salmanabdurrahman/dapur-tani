<?php

namespace App\Filament\Supplier\Resources\CreditLimitResource\Pages;

use App\Filament\Supplier\Resources\CreditLimitResource;
use Filament\Resources\Pages\ListRecords;

class ListCreditLimits extends ListRecords
{
    protected static string $resource = CreditLimitResource::class;

    protected function getHeaderActions(): array
    {
        return [];
    }
}
