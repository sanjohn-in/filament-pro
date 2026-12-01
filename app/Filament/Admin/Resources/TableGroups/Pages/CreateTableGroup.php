<?php

namespace App\Filament\Admin\Resources\TableGroups\Pages;

use App\Filament\Admin\Resources\TableGroups\TableGroupResource;
use Filament\Resources\Pages\CreateRecord;

class CreateTableGroup extends CreateRecord
{
    protected static string $resource = TableGroupResource::class;

    protected function mutateFormDataBeforeCreate(array $data): array
    {
        $categoryId = (int) session('main_category_id');
        $nextNumber = \App\Models\Admin\TableGroup::nextNumberForCategory($categoryId);
        $nextOrder = \App\Models\Admin\TableGroup::query()->where('main_category_id', $categoryId)->count() + 1;

        $data['main_category_id'] = $categoryId;
        $data['sort_order'] = $nextOrder;
        $data['number'] = filled($data['number'] ?? null) ? (string) $data['number'] : (string) $nextNumber;
        $data['name_is_auto'] = (bool) ($data['name_is_auto'] ?? false);
        $data['name'] = filled($data['name'] ?? null)
            ? $data['name']
            : \App\Models\Admin\TableGroup::suggestedName($data['number']);

        return $data;
    }
}
