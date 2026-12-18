<?php

namespace Tests\Feature\M13;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Tests\TestCase;
use ZipArchive;

class SchedulerAndBackupTest extends TestCase
{
    use RefreshDatabase;

    public function test_scheduled_commands_are_registered_daily(): void
    {
        $exitCode = Artisan::call('schedule:list', ['--json' => true]);
        $this->assertSame(0, $exitCode);

        $events = json_decode(Artisan::output(), true);
        $this->assertIsArray($events);

        $byCommand = collect($events)->keyBy('command');

        $reminders = $byCommand->first(fn (array $event) => str_contains($event['command'], 'reminders:run'));
        $backup = $byCommand->first(fn (array $event) => str_contains($event['command'], 'backup:run'));
        $cleanup = $byCommand->first(fn (array $event) => str_contains($event['command'], 'backup:clean'));

        $this->assertNotNull($reminders);
        $this->assertNotNull($backup);
        $this->assertNotNull($cleanup);

        $this->assertSame('0 6 * * *', $reminders['expression']);
        $this->assertSame('0 2 * * *', $backup['expression']);
        $this->assertSame('30 2 * * *', $cleanup['expression']);
        $this->assertSame('Asia/Dhaka', $reminders['timezone']);
        $this->assertSame('Asia/Dhaka', $backup['timezone']);
    }

    public function test_queue_and_backup_are_configured_for_database_and_uploads(): void
    {
        $this->assertSame('database', config('queue.connections.database.driver'));
        $this->assertSame('jobs', config('queue.connections.database.table'));
        $this->assertSame('database-uuids', config('queue.failed.driver'));
        $this->assertTrue(Schema::hasTable('jobs'));
        $this->assertTrue(Schema::hasTable('failed_jobs'));

        $this->assertSame([config('database.default')], config('backup.backup.source.databases'));
        $this->assertContains(storage_path('app/private'), config('backup.backup.source.files.include'));
        $this->assertContains(storage_path('app/public'), config('backup.backup.source.files.include'));
        $this->assertSame(['local'], config('backup.backup.destination.disks'));
        $this->assertSame(storage_path('app/backup-temp'), config('backup.backup.temporary_directory'));
        $this->assertTrue(config('backup.backup.verify_backup'));
    }

    public function test_backup_command_runs_locally_with_database_and_uploads(): void
    {
        Storage::fake('local');

        $markerName = 'test-upload-marker-'.Str::uuid().'.txt';
        $markerPath = storage_path('app/private/'.$markerName);
        file_put_contents($markerPath, 'AFMS backup upload marker');

        try {
            $this->artisan('backup:run', ['--disable-notifications' => true])
                ->expectsOutputToContain('Backup completed!')
                ->assertSuccessful();

            $backupFiles = collect(Storage::disk('local')->allFiles(config('backup.backup.name')))
                ->filter(fn (string $path) => str_ends_with($path, '.zip'))
                ->values();

            $this->assertCount(1, $backupFiles);

            $zipPath = Storage::disk('local')->path($backupFiles->first());
            $zip = new ZipArchive;
            $this->assertTrue($zip->open($zipPath) === true);

            $entries = [];
            for ($i = 0; $i < $zip->numFiles; $i++) {
                $entries[] = (string) $zip->getNameIndex($i);
            }
            $zip->close();

            $this->assertNotEmpty(
                array_filter($entries, fn (string $entry) => str_contains($entry, 'db-dumps/') && str_ends_with($entry, '.sql')),
                'Backup archive must contain a database dump.'
            );

            $this->assertNotEmpty(
                array_filter($entries, fn (string $entry) => str_contains($entry, $markerName)),
                'Backup archive must contain files from storage/app/private uploads.'
            );
        } finally {
            if (is_file($markerPath)) {
                unlink($markerPath);
            }
        }
    }
}
