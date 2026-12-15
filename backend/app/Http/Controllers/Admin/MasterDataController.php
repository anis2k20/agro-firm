<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Support\AuditLogger;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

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

    public function index(Request $request): View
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

        return view('admin.master-data.index', [
            'records' => $records,
            'title' => __($this->titleKey()),
            'routePrefix' => $this->routePrefix(),
            'columns' => $this->indexColumns(),
            'search' => $search,
            'canCreate' => $request->user()->can($this->routePrefix().'.create'),
            'canEdit' => $request->user()->can($this->routePrefix().'.update'),
            'canDelete' => $request->user()->can($this->routePrefix().'.delete'),
        ]);
    }

    public function create(): View
    {
        $model = $this->modelClass();
        $this->authorize('create', $model);

        return $this->formView(new $model);
    }

    protected function editView(Model $record): View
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

    private function formView(Model $record): View
    {
        $module = $this->routePrefix();

        return view('admin.master-data.form', [
            'record' => $record,
            'fields' => $this->formFields(),
            'title' => $record->exists
                ? __('admin.master.'.$module.'.edit')
                : __('admin.master.'.$module.'.create'),
            'routePrefix' => $module,
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    protected function auditPayload(Model $record): array
    {
        return array_intersect_key($record->getAttributes(), array_flip($record->getFillable()));
    }
}
