<?php

namespace App\Http\Controllers\Admin;

use App\Enums\SpeciesCategory;
use App\Enums\TrackingMode;
use App\Http\Requests\Admin\StoreSpeciesRequest;
use App\Http\Requests\Admin\UpdateSpeciesRequest;
use App\Http\Resources\Admin\SpeciesResource;
use App\Models\Species;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Resources\Json\JsonResource;
use Inertia\Response as InertiaResponse;

class SpeciesController extends MasterDataController
{
    public function store(StoreSpeciesRequest $request): RedirectResponse
    {
        return $this->persistRecord($request);
    }

    public function edit(Species $species): InertiaResponse
    {
        return $this->editView($species);
    }

    public function update(UpdateSpeciesRequest $request, Species $species): RedirectResponse
    {
        return $this->persistRecord($request, $species);
    }

    public function destroy(Species $species): RedirectResponse
    {
        return $this->deleteRecord($species);
    }

    protected function modelClass(): string
    {
        return Species::class;
    }

    protected function routePrefix(): string
    {
        return 'species';
    }

    protected function inertiaPage(): string
    {
        return 'Species';
    }

    protected function editResource(Model $record): JsonResource
    {
        return new SpeciesResource($record);
    }

    /**
     * @return array<string, string>
     */
    protected function indexEnumLabels(): array
    {
        return array_merge(SpeciesCategory::options(), TrackingMode::options());
    }

    protected function titleKey(): string
    {
        return 'admin.master.species.title';
    }

    protected function searchColumns(): array
    {
        return ['name_en', 'name_bn'];
    }

    protected function referenceRelations(): array
    {
        return ['breeds'];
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
            ['key' => 'name_en', 'label' => __('admin.master.species.name_en'), 'type' => 'text'],
            ['key' => 'name_bn', 'label' => __('admin.master.species.name_bn'), 'type' => 'text'],
            ['key' => 'category', 'label' => __('admin.master.species.category'), 'type' => 'enum'],
            ['key' => 'tracking_mode', 'label' => __('admin.master.species.tracking_mode'), 'type' => 'enum'],
        ];
    }

    protected function formFields(): array
    {
        return [
            [
                'name' => 'name_bn',
                'label' => __('admin.master.species.name_bn'),
                'type' => 'text',
                'required' => true,
                'maxlength' => 100,
            ],
            [
                'name' => 'name_en',
                'label' => __('admin.master.species.name_en'),
                'type' => 'text',
                'required' => true,
                'maxlength' => 100,
            ],
            [
                'name' => 'category',
                'label' => __('admin.master.species.category'),
                'type' => 'select',
                'required' => true,
                'options' => SpeciesCategory::options(),
            ],
            [
                'name' => 'tracking_mode',
                'label' => __('admin.master.species.tracking_mode'),
                'type' => 'select',
                'required' => true,
                'options' => TrackingMode::options(),
            ],
        ];
    }
}
