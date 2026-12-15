<?php

namespace App\Http\Controllers\Admin;

use App\Http\Requests\Admin\StoreSupplierRequest;
use App\Http\Requests\Admin\UpdateSupplierRequest;
use App\Models\Supplier;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class SupplierController extends MasterDataController
{
    public function store(StoreSupplierRequest $request): RedirectResponse
    {
        return $this->persistRecord($request);
    }

    public function edit(Supplier $supplier): View
    {
        return $this->editView($supplier);
    }

    public function update(UpdateSupplierRequest $request, Supplier $supplier): RedirectResponse
    {
        return $this->persistRecord($request, $supplier);
    }

    public function destroy(Supplier $supplier): RedirectResponse
    {
        return $this->deleteRecord($supplier);
    }

    protected function modelClass(): string
    {
        return Supplier::class;
    }

    protected function routePrefix(): string
    {
        return 'suppliers';
    }

    protected function titleKey(): string
    {
        return 'admin.master.suppliers.title';
    }

    protected function searchColumns(): array
    {
        return ['name', 'phone'];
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
            ['key' => 'name', 'label' => __('admin.master.suppliers.name'), 'type' => 'text'],
            ['key' => 'phone', 'label' => __('admin.master.suppliers.phone'), 'type' => 'text'],
            ['key' => 'address', 'label' => __('admin.master.suppliers.address'), 'type' => 'text'],
        ];
    }

    protected function formFields(): array
    {
        return [
            [
                'name' => 'name',
                'label' => __('admin.master.suppliers.name'),
                'type' => 'text',
                'required' => true,
                'maxlength' => 150,
            ],
            [
                'name' => 'phone',
                'label' => __('admin.master.suppliers.phone'),
                'type' => 'tel',
                'required' => false,
                'maxlength' => 30,
            ],
            [
                'name' => 'address',
                'label' => __('admin.master.suppliers.address'),
                'type' => 'textarea',
                'required' => false,
                'maxlength' => 2000,
            ],
            [
                'name' => 'notes',
                'label' => __('admin.master.suppliers.notes'),
                'type' => 'textarea',
                'required' => false,
                'maxlength' => 2000,
            ],
        ];
    }
}
