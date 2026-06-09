<?php

namespace App\Filament\Resources\WarehouseRequisitions\RelationManagers;

use App\Filament\Resources\PurchaseRequests\Schemas\PurchaseRequestForm;
use App\Filament\Resources\PurchaseRequests\Tables\PurchaseRequestsTable;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Schemas\Schema;
use Filament\Tables\Table;

class PurchaseRequestsRelationManager extends RelationManager
{
    protected static string $relationship = 'purchaseRequests';

    public function form(Schema $schema): Schema
    {
        return PurchaseRequestForm::configure($schema);
    }

    public function table(Table $table): Table
    {
        return PurchaseRequestsTable::configure($table);
    }

    public static function getTitle(\Illuminate\Database\Eloquent\Model $ownerRecord, string $pageClass): string
    {
        return __('panel.resources.purchases.plural');
    }
}
