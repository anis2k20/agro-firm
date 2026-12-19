<?php

namespace App\Http\Controllers\Admin;

use App\Enums\BaseUnit;
use App\Enums\PortalVisibility;
use App\Enums\ProductKind;
use App\Enums\StockMode;
use App\Http\Requests\Admin\StoreProductRequest;
use App\Http\Requests\Admin\UpdateProductRequest;
use App\Http\Resources\Admin\ProductResource;
use App\Models\Product;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Resources\Json\JsonResource;
use Inertia\Response as InertiaResponse;

class ProductController extends MasterDataController
{
    public function store(StoreProductRequest $request): RedirectResponse
    {
        return $this->persistRecord($request);
    }

    public function edit(Product $product): InertiaResponse
    {
        return $this->editView($product);
    }

    public function update(UpdateProductRequest $request, Product $product): RedirectResponse
    {
        return $this->persistRecord($request, $product);
    }

    public function destroy(Product $product): RedirectResponse
    {
        return $this->deleteRecord($product);
    }

    protected function modelClass(): string
    {
        return Product::class;
    }

    protected function routePrefix(): string
    {
        return 'products';
    }

    protected function inertiaPage(): string
    {
        return 'Products';
    }

    protected function editResource(Model $record): JsonResource
    {
        return new ProductResource($record);
    }

    /**
     * @return array<string, string>
     */
    protected function indexEnumLabels(): array
    {
        return array_merge(
            ProductKind::options(),
            StockMode::options(),
            BaseUnit::options(),
            PortalVisibility::options(),
        );
    }

    protected function titleKey(): string
    {
        return 'admin.master.products.title';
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
            ['key' => 'name_en', 'label' => __('admin.master.products.name_en'), 'type' => 'text'],
            ['key' => 'kind', 'label' => __('admin.master.products.kind'), 'type' => 'enum'],
            ['key' => 'stock_mode', 'label' => __('admin.master.products.stock_mode'), 'type' => 'enum'],
            ['key' => 'base_unit', 'label' => __('admin.master.products.base_unit'), 'type' => 'enum'],
            ['key' => 'default_price', 'label' => __('admin.master.products.default_price'), 'type' => 'text'],
            ['key' => 'portal_visibility', 'label' => __('admin.master.products.portal_visibility'), 'type' => 'enum'],
            ['key' => 'is_active', 'label' => __('admin.master.products.is_active'), 'type' => 'bool'],
        ];
    }

    protected function formFields(): array
    {
        return [
            [
                'name' => 'name_bn',
                'label' => __('admin.master.products.name_bn'),
                'type' => 'text',
                'required' => true,
                'maxlength' => 100,
            ],
            [
                'name' => 'name_en',
                'label' => __('admin.master.products.name_en'),
                'type' => 'text',
                'required' => true,
                'maxlength' => 100,
            ],
            [
                'name' => 'kind',
                'label' => __('admin.master.products.kind'),
                'type' => 'select',
                'required' => true,
                'options' => ProductKind::options(),
            ],
            [
                'name' => 'stock_mode',
                'label' => __('admin.master.products.stock_mode'),
                'type' => 'select',
                'required' => true,
                'options' => StockMode::options(),
                'hint' => __('admin.master.products.stock_mode_hint'),
            ],
            [
                'name' => 'base_unit',
                'label' => __('admin.master.products.base_unit'),
                'type' => 'select',
                'required' => true,
                'options' => BaseUnit::options(),
            ],
            [
                'name' => 'unit_options',
                'label' => __('admin.master.products.unit_options'),
                'type' => 'pairs',
                'required' => false,
                'placeholder' => __('admin.master.products.unit_options_example'),
                'hint' => __('admin.master.products.unit_options_hint'),
            ],
            [
                'name' => 'default_price',
                'label' => __('admin.master.products.default_price'),
                'type' => 'number',
                'required' => true,
                'min' => 0,
                'step' => '0.01',
            ],
            [
                'name' => 'portal_visibility',
                'label' => __('admin.master.products.portal_visibility'),
                'type' => 'select',
                'required' => true,
                'options' => PortalVisibility::options(),
                'default' => PortalVisibility::Availability->value,
            ],
            [
                'name' => 'is_active',
                'label' => __('admin.master.products.is_active'),
                'type' => 'checkbox',
                'default' => true,
            ],
        ];
    }
}
