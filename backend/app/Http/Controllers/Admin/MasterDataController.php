<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Support\AuditLogger;
use BackedEnum;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Inertia\Response as InertiaResponse;

abstract class MasterDataController extends Controller
{
    /**
     * @return class-string<Model>
     */
    abstract protected function modelClass(): string;

    abstract protected function routePrefix(): string;

    abstract protected function titleKey(): string;

    /**
     * @return list<array{key: string, label: string, type: string}>
     */
    abstract protected function indexColumns(): array;

    /**
     * @return list<array<string, mixed>>
     */
    abstract protected function formFields(): array;

    /**
     * @return list<string>
     */
    protected function searchColumns(): array
    {
        return [];
    }

    /**
     * @return list<string>
     */
    protected function indexWith(): array
    {
        return [];
    }

    /**
     * Relations that block deletion while rows still exist.
     *
     * @return list<string>
     */
    protected function referenceRelations(): array
    {
        return [];
    }

    protected function orderColumn(): string
    {
        return 'id';
    }

    protected function orderDirection(): string
    {
        return 'desc';
    }

    /**
     * Inertia page folder (for example "Sheds").
     */
    abstract protected function inertiaPage(): string;

    /**
     * Resource returned to the Inertia Edit page.
     */
    abstract protected function editResource(Model $record): JsonResource;

    /**
     * Translated labels for enum values shown in the Index table.
     *
     * @return array<string, string>
     */
    protected function indexEnumLabels(): array
    {
        return [];
    }

    public function index(Request $request): InertiaResponse
    {
        $model = $this->modelClass();
        $this->authorize('viewAny', $model);

        $query = $model::query()->with($this->indexWith());
        $search = trim((string) $request->query('q', ''));
        $searchColumns = $this->searchColumns();

        if ($search !== '' && $searchColumns !== []) {
            $query->where(function (Builder $query) use ($search, $searchColumns): void {
                foreach ($searchColumns as $column) {
                    $query->orWhere($column, 'like', '%'.$search.'%');
                }
            });
        }

        $records = $query
            ->orderBy($this->orderColumn(), $this->orderDirection())
            ->paginate(15)
            ->withQueryString();

        $can = [
            'create' => $request->user()->can($this->routePrefix().'.create'),
            'update' => $request->user()->can($this->routePrefix().'.update'),
            'delete' => $request->user()->can($this->routePrefix().'.delete'),
        ];

        return Inertia::render($this->inertiaPage().'/Index', [
            'title' => __($this->titleKey()),
            'columns' => $this->indexColumns(),
            'enumLabels' => $this->indexEnumLabels(),
            'records' => $records->through(fn (Model $record): array => $this->indexRow($record, $can)),
            'filters' => ['q' => $search],
            'can' => $can,
            'urls' => [
                'index' => route($this->routePrefix().'.index'),
                'create' => route($this->routePrefix().'.create'),
            ],
            'labels' => $this->indexLabels(),
        ]);
    }

    public function create(): InertiaResponse
    {
        $model = $this->modelClass();
        $this->authorize('create', $model);

        return $this->formView(new $model);
    }

    protected function editView(Model $record): InertiaResponse
    {
        $this->authorize('update', $record);

        return $this->formView($record);
    }

    protected function persistRecord(FormRequest $request, ?Model $record = null): RedirectResponse
    {
        $model = $this->modelClass();
        $this->authorize($record === null ? 'create' : 'update', $record ?? $model);

        $data = $request->validated();

        if ($record === null) {
            DB::transaction(function () use ($model, $data): void {
                $created = $model::create($data);

                AuditLogger::log(
                    $this->routePrefix().'.created',
                    $created,
                    [],
                    $this->auditPayload($created),
                );
            });

            return redirect()
                ->route($this->routePrefix().'.index')
                ->with('status', __('admin.messages.record_created'));
        }

        DB::transaction(function () use ($record, $data): void {
            $oldValues = $this->auditPayload($record);

            $record->update($data);
            $record->refresh();

            AuditLogger::log(
                $this->routePrefix().'.updated',
                $record,
                $oldValues,
                $this->auditPayload($record),
            );
        });

        return redirect()
            ->route($this->routePrefix().'.index')
            ->with('status', __('admin.messages.record_updated'));
    }

    protected function deleteRecord(Model $record): RedirectResponse
    {
        $this->authorize('delete', $record);

        foreach ($this->referenceRelations() as $relation) {
            if ($record->{$relation}()->exists()) {
                return back()->with('error', __('admin.messages.record_delete_blocked'));
            }
        }

        try {
            DB::transaction(function () use ($record): void {
                $oldValues = $this->auditPayload($record);

                $record->delete();

                AuditLogger::log(
                    $this->routePrefix().'.deleted',
                    $record,
                    $oldValues,
                    [],
                );
            });
        } catch (QueryException) {
            return back()->with('error', __('admin.messages.record_delete_blocked'));
        }

        return redirect()
            ->route($this->routePrefix().'.index')
            ->with('status', __('admin.messages.record_deleted'));
    }

    private function formView(Model $record): InertiaResponse
    {
        $module = $this->routePrefix();
        $title = $record->exists
            ? __('admin.master.'.$module.'.edit')
            : __('admin.master.'.$module.'.create');

        return Inertia::render($this->inertiaPage().'/'.($record->exists ? 'Edit' : 'Create'), [
            'title' => $title,
            'record' => $record->exists ? $this->editResource($record)->resolve() : $this->formDefaults(),
            'fields' => $this->formFields(),
            'urls' => $record->exists
                ? [
                    'update' => route($module.'.update', $record),
                    'index' => route($module.'.index'),
                ]
                : [
                    'store' => route($module.'.store'),
                    'index' => route($module.'.index'),
                ],
            'labels' => [
                'save' => __('admin.common.save'),
                'cancel' => __('admin.common.cancel'),
                'back' => __('admin.common.back'),
                'none' => __('admin.common.none'),
            ],
        ]);
    }

    /**
     * Explicit empty-form defaults derived from the configured fields.
     *
     * @return array<string, mixed>
     */
    private function formDefaults(): array
    {
        $defaults = [];

        foreach ($this->formFields() as $field) {
            $name = $field['name'];
            $type = $field['type'] ?? 'text';
            $default = $field['default'] ?? null;

            if ($type === 'checkbox') {
                $defaults[$name] = (bool) ($default ?? false);
            } elseif ($default !== null) {
                $defaults[$name] = $default;
            } elseif ($type === 'select') {
                $options = $field['options'] ?? [];
                $defaults[$name] = ($field['required'] ?? false) && $options !== []
                    ? (string) array_key_first($options)
                    : null;
            } elseif ($type === 'pairs') {
                $defaults[$name] = '';
            } else {
                $defaults[$name] = null;
            }
        }

        return $defaults;
    }

    /**
     * Explicit Index row whitelist: the configured column keys plus the record
     * key and, only for permitted roles, its edit/delete URLs.
     *
     * @param  array{create: bool, update: bool, delete: bool}  $can
     * @return array<string, mixed>
     */
    private function indexRow(Model $record, array $can): array
    {
        $row = ['id' => $record->getKey()];

        foreach ($this->indexColumns() as $column) {
            $value = data_get($record, $column['key']);
            $row[$column['key']] = $value instanceof BackedEnum ? $value->value : $value;
        }

        if ($can['update']) {
            $row['edit_url'] = route($this->routePrefix().'.edit', $record);
        }

        if ($can['delete']) {
            $row['destroy_url'] = route($this->routePrefix().'.destroy', $record);
        }

        return $row;
    }

    /**
     * @return array<string, string>
     */
    private function indexLabels(): array
    {
        return [
            'new' => __('admin.master.new'),
            'search' => __('admin.common.search'),
            'actions' => __('admin.common.actions'),
            'edit' => __('admin.common.edit'),
            'delete' => __('admin.common.delete'),
            'no_records' => __('admin.common.no_records'),
            'active' => __('admin.common.active'),
            'inactive' => __('admin.common.inactive'),
            'none' => __('admin.common.none'),
            'confirm_delete' => __('admin.master.confirm_delete'),
            'cancel' => __('admin.common.cancel'),
            'previous' => __('admin.common.previous'),
            'next' => __('admin.common.next'),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    protected function auditPayload(Model $record): array
    {
        return array_intersect_key($record->getAttributes(), array_flip($record->getFillable()));
    }
}
