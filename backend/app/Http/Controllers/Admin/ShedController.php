<?php

namespace App\Http\Controllers\Admin;

use App\Enums\SpeciesCategory;
use App\Http\Requests\Admin\StoreShedRequest;
use App\Http\Requests\Admin\UpdateShedRequest;
use App\Http\Resources\Admin\ShedResource;
use App\Models\Shed;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Resources\Json\JsonResource;
use Inertia\Response as InertiaResponse;

class ShedController extends MasterDataController
{
    public function store(StoreShedRequest $request): RedirectResponse
    {
        return $this->persistRecord($request);
    }

    public function edit(Shed $shed): InertiaResponse
    {
        return $this->editView($shed);
    }

    public function update(UpdateShedRequest $request, Shed $shed): RedirectResponse
    {
        return $this->persistRecord($request, $shed);
    }

    public function destroy(Shed $shed): RedirectResponse
    {
        return $this->deleteRecord($shed);
    }

    protected function modelClass(): string
    {
        return Shed::class;
    }

    protected function routePrefix(): string
    {
        return 'sheds';
    }

    protected function inertiaPage(): string
    {
        return 'Sheds';
    }

    protected function editResource(Model $record): JsonResource
    {
        return new ShedResource($record);
    }

    /**
     * @return array<string, string>
     */
    protected function indexEnumLabels(): array
    {
        return SpeciesCategory::options();
    }

    protected function titleKey(): string
    {
        return 'admin.master.sheds.title';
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
            ['key' => 'name', 'label' => __('admin.master.sheds.name'), 'type' => 'text'],
            ['key' => 'species_category', 'label' => __('admin.master.sheds.species_category'), 'type' => 'enum'],
            ['key' => 'capacity', 'label' => __('admin.master.sheds.capacity'), 'type' => 'text'],
        ];
    }

    protected function formFields(): array
    {
        return [
            [
                'name' => 'name',
                'label' => __('admin.master.sheds.name'),
                'type' => 'text',
                'required' => true,
                'maxlength' => 100,
            ],
            [
                'name' => 'species_category',
                'label' => __('admin.master.sheds.species_category'),
                'type' => 'select',
                'required' => false,
                'options' => SpeciesCategory::options(),
            ],
            [
                'name' => 'capacity',
                'label' => __('admin.master.sheds.capacity'),
                'type' => 'number',
                'required' => false,
                'min' => 0,
                'max' => 4294967295,
                'step' => 1,
            ],
            [
                'name' => 'notes',
                'label' => __('admin.master.sheds.notes'),
                'type' => 'textarea',
                'required' => false,
                'maxlength' => 2000,
            ],
        ];
    }
}
