<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class AuditLogController extends Controller
{
    public function index(Request $request): View
    {
        $filters = $this->validatedFilters($request);
        $logs = $this->filteredQuery($filters)
            ->with('actor')
            ->latest()
            ->paginate(25)
            ->withQueryString();
        $actors = User::query()->orderBy('name')->get(['id', 'name', 'email']);

        return view('audit-logs.index', [
            'logs' => $logs,
            'actors' => $actors,
            'eventTypes' => AuditLog::EVENT_TYPES,
            'filters' => $filters,
        ]);
    }

    public function export(Request $request): StreamedResponse
    {
        $filters = $this->validatedFilters($request);
        $filename = 'audit-logs-'.now()->format('Y-m-d').'.csv';

        return response()->streamDownload(function () use ($filters): void {
            $output = fopen('php://output', 'w');
            fputcsv($output, [
                'Timestamp',
                'Actor',
                'Actor email',
                'Event type',
                'Description',
                'Subject type',
                'Subject ID',
                'Old values',
                'New values',
                'IP address',
            ]);

            $this->filteredQuery($filters)
                ->with('actor')
                ->orderBy('id')
                ->chunk(500, function ($logs) use ($output): void {
                    foreach ($logs as $log) {
                        fputcsv($output, [
                            $log->created_at?->toIso8601String(),
                            $this->csvSafe($log->actor?->name),
                            $this->csvSafe($log->actor?->email),
                            $log->event_type,
                            $this->csvSafe($log->description),
                            $log->subject_type,
                            $log->subject_id,
                            $this->csvSafe($this->jsonValue($log->old_values)),
                            $this->csvSafe($this->jsonValue($log->new_values)),
                            $log->ip_address,
                        ]);
                    }
                });

            fclose($output);
        }, $filename, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    /**
     * @return array{date_from?: string|null, date_to?: string|null, actor_id?: string|null, event_type?: string|null}
     */
    private function validatedFilters(Request $request): array
    {
        return $request->validate([
            'date_from' => ['nullable', 'date'],
            'date_to' => ['nullable', 'date', 'after_or_equal:date_from'],
            'actor_id' => ['nullable', 'integer', Rule::exists('users', 'id')],
            'event_type' => ['nullable', Rule::in(array_keys(AuditLog::EVENT_TYPES))],
        ]);
    }

    /**
     * @param  array<string, mixed>  $filters
     */
    private function filteredQuery(array $filters): Builder
    {
        return AuditLog::query()
            ->when($filters['date_from'] ?? null, fn (Builder $query, string $date) => $query->whereDate('created_at', '>=', $date))
            ->when($filters['date_to'] ?? null, fn (Builder $query, string $date) => $query->whereDate('created_at', '<=', $date))
            ->when($filters['actor_id'] ?? null, fn (Builder $query, string $actorId) => $query->where('actor_id', $actorId))
            ->when($filters['event_type'] ?? null, fn (Builder $query, string $eventType) => $query->where('event_type', $eventType));
    }

    private function jsonValue(?array $values): string
    {
        return $values === null
            ? ''
            : (string) json_encode($values, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
    }

    private function csvSafe(?string $value): string
    {
        $value = (string) $value;

        return preg_match('/^[\t\r\n ]*[=+\-@]/', $value) === 1
            ? "'".$value
            : $value;
    }
}
