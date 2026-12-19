<?php

namespace App\Http\Controllers\Admin;

use App\Http\Requests\Admin\StoreBreedRequest;
use App\Http\Requests\Admin\UpdateBreedRequest;
use App\Http\Resources\Admin\BreedResource;
use App\Models\Breed;
use App\Models\Species;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Resources\Json\JsonResource;
use Inertia\Response as InertiaResponse;

class BreedController extends MasterDataController
{
    public function store(StoreBreedRequest $request): RedirectResponse
    {
        return $this->persistRecord($request);
    }

    public function edit(Breed $breed): InertiaResponse
    {
        return $this->editView($breed);
    }

    public function update(UpdateBreedRequest $request, Breed $breed): RedirectResponse
    {
        return $this->persistRecord($request, $breed);
    }

    public function destroy(Breed $breed): RedirectResponse
    {
        return $this->deleteRecord($breed);
    }

    protected function modelClass(): string
    {
        return Breed::class;
    }

    protected function routePrefix(): string
    {
        return 'breeds';
    }

    protected function inertiaPage(): string
    {
        return 'Breeds';
    }

    protected function editResource(Model $record): JsonResource
    {
        return new BreedResource($record);
    }

    protected function titleKey(): string
    {
        return 'admin.master.breeds.title';
    }

    protected function searchColumns(): array
    {
        return ['name_en', 'name_bn'];
    }

    protected function indexWith(): array
    {
        return ['species'];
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
            ['key' => 'name_en', 'label' => __('admin.master.breeds.name_en'), 'type' => 'text'],
            ['key' => 'name_bn', 'label' => __('admin.master.breeds.name_bn'), 'type' => 'text'],
            ['key' => 'species.name_en', 'label' => __('admin.master.breeds.species'), 'type' => 'text'],
        ];
    }

    protected function formFields(): array
    {
        $speciesOptions = [];

        foreach (Species::query()->orderBy('name_en')->get(['id', 'name_en', 'name_bn']) as $species) {
            $speciesOptions[(string) $species->id] = $species->name_en.' — '.$species->name_bn;
        }

        return [
            [
                'name' => 'species_id',
                'label' => __('admin.master.breeds.species'),
                'type' => 'select',
                'required' => true,
                'options' => $speciesOptions,
            ],
            [
                'name' => 'name_bn',
                'label' => __('admin.master.breeds.name_bn'),
                'type' => 'text',
                'required' => true,
                'maxlength' => 100,
            ],
            [
                'name' => 'name_en',
                'label' => __('admin.master.breeds.name_en'),
                'type' => 'text',
                'required' => true,
                'maxlength' => 100,
            ],
        ];
    }
}
