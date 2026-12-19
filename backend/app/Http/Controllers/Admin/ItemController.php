<?php

namespace App\Http\Controllers\Admin;

use App\Enums\ItemType;
use App\Enums\ItemUnit;
use App\Http\Requests\Admin\StoreItemRequest;
use App\Http\Requests\Admin\UpdateItemRequest;
use App\Http\Resources\Admin\ItemResource;
use App\Models\Item;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Resources\Json\JsonResource;
use Inertia\Response as InertiaResponse;

class ItemController extends MasterDataController
{
    public function store(StoreItemRequest $request): RedirectResponse
    {
        return $this->persistRecord($request);
    }

    public function edit(Item $item): InertiaResponse
    {
        return $this->editView($item);
    }

    public function update(UpdateItemRequest $request, Item $item): RedirectResponse
    {
        return $this->persistRecord($request, $item);
    }

    public function destroy(Item $item): RedirectResponse
    {
        return $this->deleteRecord($item);
    }

    protected function modelClass(): string
    {
        return Item::class;
    }

    protected function routePrefix(): string
    {
        return 'items';
    }

    protected function inertiaPage(): string
    {
        return 'Items';
    }

    protected function editResource(Model $record): JsonResource
    {
        return new ItemResource($record);
    }

    /**
     * @return array<string, string>
     */
    protected function indexEnumLabels(): array
    {
        return array_merge(ItemType::options(), ItemUnit::options());
    }

    protected function titleKey(): string
    {
        return 'admin.master.items.title';
    }

    protected function searchColumns(): array
    {
        return ['name_en', 'name_bn'];
    }

    protected function orderColumn(): string
    {
        return 'name_en';
    }

    protected function orderDirection(): string
    {
        return 'asc';
    }

    protected function indexColumns(): array
    {
        return [
            ['key' => 'name_en', 'label' => __('admin.master.items.name_en'), 'type' => 'text'],
            ['key' => 'type', 'label' => __('admin.master.items.type'), 'type' => 'enum'],
            ['key' => 'unit', 'label' => __('admin.master.items.unit'), 'type' => 'enum'],
            ['key' => 'reorder_level', 'label' => __('admin.master.items.reorder_level'), 'type' => 'text'],
            ['key' => 'is_active', 'label' => __('admin.master.items.is_active'), 'type' => 'bool'],
        ];
    }

    protected function formFields(): array
    {
        return [
            [
                'name' => 'type',
                'label' => __('admin.master.items.type'),
                'type' => 'select',
                'required' => true,
                'options' => ItemType::options(),
            ],
            [
                'name' => 'name_bn',
                'label' => __('admin.master.items.name_bn'),
                'type' => 'text',
                'required' => true,
                'maxlength' => 100,
            ],
            [
                'name' => 'name_en',
                'label' => __('admin.master.items.name_en'),
                'type' => 'text',
                'required' => true,
                'maxlength' => 100,
            ],
            [
                'name' => 'unit',
                'label' => __('admin.master.items.unit'),
                'type' => 'select',
                'required' => true,
                'options' => ItemUnit::options(),
            ],
            [
                'name' => 'reorder_level',
                'label' => __('admin.master.items.reorder_level'),
                'type' => 'number',
                'required' => true,
                'min' => 0,
                'step' => '0.001',
                'default' => '0.000',
                'hint' => __('admin.master.items.reorder_level_hint'),
            ],
            [
                'name' => 'default_withdrawal_days',
                'label' => __('admin.master.items.default_withdrawal_days'),
                'type' => 'number',
                'required' => true,
                'min' => 0,
                'max' => 365,
                'step' => 1,
                'default' => 0,
                'hint' => __('admin.master.items.default_withdrawal_days_hint'),
            ],
            [
                'name' => 'is_active',
                'label' => __('admin.master.items.is_active'),
                'type' => 'checkbox',
                'default' => true,
            ],
        ];
    }
}
