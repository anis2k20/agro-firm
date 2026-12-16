<?php

namespace App\Console\Commands;

use App\Models\Activity;
use App\Models\Item;
use App\Models\Setting;
use App\Models\VaccineSchedule;
use App\Services\Accounting\ItemStockService;
use Illuminate\Console\Command;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

class RunReminders extends Command
{
    protected $signature = 'reminders:run';

    protected $description = 'Create in-app alerts for upcoming/overdue vaccines and low stock items.';

    public function handle(ItemStockService $stock): int
    {
        $days = max(0, (int) Setting::value('vaccine_reminder_days', '3'));
        $today = Carbon::now()->startOfDay();
        $cutoff = $today->copy()->addDays($days);

        $schedules = VaccineSchedule::query()
            ->pending()
            ->with(['livestockUnit:id,code', 'item:id,name_bn,name_en'])
            ->whereDate('due_on', '<=', $cutoff->toDateString())
            ->orderBy('due_on')
            ->orderBy('id')
            ->get();

        $vaccineCount = 0;

        foreach ($schedules as $schedule) {
            $dueDate = $schedule->due_on->copy()->startOfDay();
            $isOverdue = $dueDate->lt($today);
            $unitCode = $schedule->livestockUnit?->code ?? '—';

            $this->line(__('admin.reminders.vaccine_line', [
                'unit' => $unitCode,
                'title' => $schedule->title,
                'date' => $schedule->due_on->toDateString(),
                'status' => $isOverdue
                    ? __('admin.reminders.overdue')
                    : __('admin.reminders.upcoming'),
            ]));

            $vaccineCount++;

            $this->createAlert(
                'reminders.vaccine_due',
                $schedule,
                [
                    'livestock_unit_id' => $schedule->livestock_unit_id,
                    'title' => $schedule->title,
                    'due_on' => $schedule->due_on->toDateString(),
                    'overdue' => $isOverdue,
                ],
            );
        }

        $items = Item::query()
            ->where('is_active', true)
            ->orderBy('name_en')
            ->get();

        $snapshots = $stock->snapshots($items);
        $lowStockCount = 0;
        $locale = app()->getLocale();

        foreach ($items as $item) {
            $snapshot = $snapshots[$item->getKey()] ?? null;

            if ($snapshot === null || ! $snapshot['is_low']) {
                continue;
            }

            $itemName = $locale === 'bn' ? $item->name_bn : $item->name_en;

            $this->line(__('admin.reminders.low_stock_line', [
                'item' => $itemName,
                'quantity' => $snapshot['quantity'],
                'reorder' => (string) $item->reorder_level,
            ]));

            $lowStockCount++;

            $this->createAlert(
                'reminders.low_stock',
                $item,
                [
                    'item_id' => $item->getKey(),
                    'quantity' => $snapshot['quantity'],
                    'reorder_level' => (string) $item->reorder_level,
                ],
            );
        }

        if ($vaccineCount === 0 && $lowStockCount === 0) {
            $this->info(__('admin.reminders.none'));
        } else {
            $this->info(__('admin.reminders.summary', [
                'vaccines' => $vaccineCount,
                'low_stock' => $lowStockCount,
                'days' => $days,
            ]));
        }

        return self::SUCCESS;
    }

    /**
     * @param  array<string, mixed>  $newValues
     */
    private function createAlert(string $event, Model $subject, array $newValues): void
    {
        $alreadyExists = Activity::query()
            ->where('log_name', 'reminder')
            ->where('event', $event)
            ->where('subject_type', $subject->getMorphClass())
            ->where('subject_id', $subject->getKey())
            ->whereDate('created_at', Carbon::now()->toDateString())
            ->exists();

        if ($alreadyExists) {
            return;
        }

        Activity::create([
            'log_name' => 'reminder',
            'description' => $event,
            'event' => $event,
            'subject_type' => $subject->getMorphClass(),
            'subject_id' => $subject->getKey(),
            'causer_type' => null,
            'causer_id' => null,
            'attribute_changes' => ['old' => [], 'attributes' => $newValues],
            'properties' => ['old' => [], 'new' => $newValues],
            'old_values' => [],
            'new_values' => $newValues,
            'ip_address' => null,
            'user_agent' => null,
        ]);
    }
}
