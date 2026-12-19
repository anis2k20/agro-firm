<?php

namespace App\Http\Controllers\Admin;

use App\Http\Requests\Admin\StorePondRequest;
use App\Http\Requests\Admin\UpdatePondRequest;
use App\Http\Resources\Admin\PondResource;
use App\Models\Pond;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Resources\Json\JsonResource;
use Inertia\Response as InertiaResponse;

class PondController extends MasterDataController
{
    public function store(StorePondRequest $request): RedirectResponse
    {
        return $this->persistRecord($request);
    }

    public function edit(Pond $pond): InertiaResponse
    {
        return $this->editView($pond);
    }

    public function update(UpdatePondRequest $request, Pond $pond): RedirectResponse
    {
        return $this->persistRecord($request, $pond);
    }

    public function destroy(Pond $pond): RedirectResponse
    {
        return $this->deleteRecord($pond);
    }

    protected function modelClass(): string
    {
        return Pond::class;
    }

    protected function routePrefix(): string
    {
        return 'ponds';
    }

    protected function inertiaPage(): string
    {
        return 'Ponds';
    }

    protected function editResource(Model $record): JsonResource
    {
        return new PondResource($record);
    }

    protected function titleKey(): string
    {
        return 'admin.master.ponds.title';
    }

    protected function searchColumns(): array
    {
        return ['name'];
    }

    protected function orderColumn(): string
    {
        return 'name';
    }

    protected function orderDirection(): string
    {
        return 'asc';
    }

    protected function indexColumns(): array
    {
        return [
            ['key' => 'name', 'label' => __('admin.master.ponds.name'), 'type' => 'text'],
            ['key' => 'area_decimal', 'label' => __('admin.master.ponds.area_decimal'), 'type' => 'text'],
            ['key' => 'depth_ft', 'label' => __('admin.master.ponds.depth_ft'), 'type' => 'text'],
            ['key' => 'is_active', 'label' => __('admin.master.ponds.is_active'), 'type' => 'bool'],
        ];
    }

    protected function formFields(): array
    {
        return [
            [
                'name' => 'name',
                'label' => __('admin.master.ponds.name'),
                'type' => 'text',
                'required' => true,
                'maxlength' => 100,
            ],
            [
                'name' => 'area_decimal',
                'label' => __('admin.master.ponds.area_decimal'),
                'type' => 'number',
                'required' => false,
                'min' => 0,
                'step' => '0.01',
            ],
            [
                'name' => 'depth_ft',
                'label' => __('admin.master.ponds.depth_ft'),
                'type' => 'number',
                'required' => false,
                'min' => 0,
                'step' => '0.01',
            ],
            [
                'name' => 'is_active',
                'label' => __('admin.master.ponds.is_active'),
                'type' => 'checkbox',
                'default' => true,
            ],
            [
                'name' => 'notes',
                'label' => __('admin.master.ponds.notes'),
                'type' => 'textarea',
                'required' => false,
                'maxlength' => 2000,
            ],
        ];
    }
}
