<?php

namespace CampusFind\LostAndFound\DataGrids\Employee;

use CampusFind\LostAndFound\Enums\FoundResponseStatus;
use CampusFind\LostAndFound\Services\Application\LostAndFoundAuthorization;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Webkul\DataGrid\DataGrid;
use Webkul\User\Models\User;

class FoundResponseDataGrid extends DataGrid
{
    private const SORT_COLUMNS = [
        'id' => 'lost_found_report_responses.id',
        'public_reference' => 'lost_found_report_responses.public_reference',
        'report_reference' => 'lost_found_reports.public_reference',
        'responder_name' => 'students.name',
        'status' => 'lost_found_report_responses.status',
        'submitted_at' => 'lost_found_report_responses.submitted_at',
    ];

    public function prepareQueryBuilder(): Builder
    {
        LostAndFoundAuthorization::authorizeUser($this->actor(), 'lost_found.responses.view');

        return DB::table('lost_found_report_responses')
            ->join('lost_found_reports', 'lost_found_report_responses.lost_report_id', '=', 'lost_found_reports.id')
            ->join('students', 'lost_found_report_responses.responder_student_id', '=', 'students.id')
            ->select([
                'lost_found_report_responses.id',
                'lost_found_report_responses.public_reference',
                'lost_found_report_responses.dropoff_location',
                'lost_found_report_responses.status',
                'lost_found_report_responses.submitted_at',
                'lost_found_reports.public_reference as report_reference',
                'lost_found_reports.title as report_title',
                'students.name as responder_name',
            ]);
    }

    public function prepareColumns(): void
    {
        $this->addColumn([
            'index' => 'id',
            'label' => trans('lost_found::app.employee.claims.id'),
            'type' => 'integer',
            'sortable' => true,
            'searchable' => false,
            'filterable' => false,
        ]);

        $this->addColumn([
            'index' => 'public_reference',
            'label' => trans('lost_found::app.employee.responses.reference'),
            'type' => 'string',
            'sortable' => true,
            'searchable' => true,
            'filterable' => false,
        ]);

        $this->addColumn([
            'index' => 'report_reference',
            'label' => trans('lost_found::app.employee.responses.report'),
            'type' => 'string',
            'sortable' => true,
            'searchable' => true,
            'filterable' => false,
            'closure' => static fn ($row): string => e($row->report_reference).' — '.e($row->report_title),
        ]);

        $this->addColumn([
            'index' => 'responder_name',
            'label' => trans('lost_found::app.employee.responses.responder'),
            'type' => 'string',
            'sortable' => true,
            'searchable' => true,
            'filterable' => false,
        ]);

        $this->addColumn([
            'index' => 'dropoff_location',
            'label' => trans('lost_found::app.employee.responses.dropoff_location'),
            'type' => 'string',
            'sortable' => false,
            'searchable' => true,
            'filterable' => false,
        ]);

        $this->addColumn([
            'index' => 'status',
            'label' => trans('lost_found::app.employee.responses.status'),
            'type' => 'string',
            'sortable' => true,
            'searchable' => false,
            'filterable' => true,
            'filterable_type' => 'dropdown',
            'filterable_options' => array_map(
                static fn (FoundResponseStatus $status): array => [
                    'label' => trans("lost_found::app.employee.responses.statuses.{$status->value}"),
                    'value' => $status->value,
                ],
                FoundResponseStatus::cases(),
            ),
            'closure' => static fn ($row): string => match ($row->status) {
                'submitted' => '<span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-xs font-semibold text-amber-700 bg-amber-50 border border-amber-200 dark:bg-amber-950/40 dark:text-amber-300 dark:border-amber-800">● '.e(trans("lost_found::app.employee.responses.statuses.{$row->status}")).'</span>',
                'under_review' => '<span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-xs font-semibold text-blue-700 bg-blue-50 border border-blue-200 dark:bg-blue-950/40 dark:text-blue-300 dark:border-blue-800">● '.e(trans("lost_found::app.employee.responses.statuses.{$row->status}")).'</span>',
                'verified' => '<span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-xs font-semibold text-emerald-700 bg-emerald-50 border border-emerald-200 dark:bg-emerald-950/40 dark:text-emerald-300 dark:border-emerald-800">● '.e(trans("lost_found::app.employee.responses.statuses.{$row->status}")).'</span>',
                'rejected' => '<span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-xs font-semibold text-rose-700 bg-rose-50 border border-rose-200 dark:bg-rose-950/40 dark:text-rose-300 dark:border-rose-800">● '.e(trans("lost_found::app.employee.responses.statuses.{$row->status}")).'</span>',
                'cancelled' => '<span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-xs font-semibold text-slate-700 bg-slate-50 border border-slate-200 dark:bg-slate-900 dark:text-slate-300 dark:border-slate-800">● '.e(trans("lost_found::app.employee.responses.statuses.{$row->status}")).'</span>',
                default => '<span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-xs font-semibold text-slate-700 bg-slate-50 border border-slate-200">● '.e(trans("lost_found::app.employee.responses.statuses.{$row->status}")).'</span>',
            },
        ]);

        $this->addColumn([
            'index' => 'submitted_at',
            'label' => trans('lost_found::app.employee.responses.submitted_at'),
            'type' => 'date',
            'sortable' => true,
            'searchable' => false,
            'filterable' => false,
        ]);
    }

    public function prepareActions(): void
    {
        if ($this->can($this->actor(), 'lost_found.responses.view')) {
            $this->addAction([
                'icon' => 'icon-eye',
                'title' => trans('lost_found::app.employee.responses.view'),
                'method' => 'GET',
                'url' => fn ($row) => route('admin.lost_found.responses.show', (int) $row->id),
            ]);
        }
    }

    protected function validatedRequest(): array
    {
        return request()->validate([
            'filters' => ['sometimes', 'array:all,status'],
            'filters.all' => ['sometimes', 'array', 'max:1'],
            'filters.all.*' => ['string', 'max:100'],
            'filters.status' => ['sometimes', 'array', 'max:5'],
            'filters.status.*' => ['string', Rule::in(array_column(FoundResponseStatus::cases(), 'value'))],
            'sort' => ['sometimes', 'array:column,order'],
            'sort.column' => ['required_with:sort.order', Rule::in(array_keys(self::SORT_COLUMNS))],
            'sort.order' => ['required_with:sort.column', Rule::in(['asc', 'desc'])],
            'pagination' => ['sometimes', 'array:page,per_page'],
            'pagination.page' => ['sometimes', 'integer', 'min:1'],
            'pagination.per_page' => ['sometimes', 'integer', Rule::in($this->perPageOptions)],
            'export' => ['prohibited'],
            'format' => ['prohibited'],
        ]);
    }

    protected function processRequestedFilters(array $requestedFilters): Builder
    {
        if ($requestedFilters['status'] ?? []) {
            $this->queryBuilder->whereIn('lost_found_report_responses.status', $requestedFilters['status']);
        }

        foreach ($requestedFilters['all'] ?? [] as $term) {
            $pattern = '%'.str_replace(['!', '%', '_'], ['!!', '!%', '!_'], $term).'%';

            $this->queryBuilder->where(function (Builder $query) use ($pattern): void {
                $query->whereRaw("lost_found_report_responses.public_reference LIKE ? ESCAPE '!'", [$pattern])
                    ->orWhereRaw("lost_found_reports.public_reference LIKE ? ESCAPE '!'", [$pattern])
                    ->orWhereRaw("lost_found_reports.title LIKE ? ESCAPE '!'", [$pattern])
                    ->orWhereRaw("students.name LIKE ? ESCAPE '!'", [$pattern]);
            });
        }

        return $this->queryBuilder;
    }

    protected function processRequestedSorting($requestedSort): Builder
    {
        return $this->queryBuilder->orderBy(
            self::SORT_COLUMNS[$requestedSort['column'] ?? 'id'],
            $requestedSort['order'] ?? 'desc',
        );
    }

    protected function sanitizeRow($row): \stdClass
    {
        foreach ($row as $field => $value) {
            if (is_string($value)) {
                $row->{$field} = htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
            }
        }

        return $row;
    }

    private function actor(): User
    {
        return auth('user')->user();
    }

    private function can(User $actor, string $permission): bool
    {
        return $actor->role?->permission_type === 'all' || $actor->hasPermission($permission);
    }
}
