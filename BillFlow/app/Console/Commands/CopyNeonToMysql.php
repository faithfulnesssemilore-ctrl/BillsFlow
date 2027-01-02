<?php

namespace App\Console\Commands;

use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Throwable;

#[Signature('app:copy-neon-to-mysql {--chunk=500 : Number of rows copied per batch}')]
#[Description('Copy application data from Neon PostgreSQL to the MySQL connection')]
class CopyNeonToMysql extends Command
{
    /**
     * Execute the console command.
     */
    public function handle(): int
    {
        $source = 'neon';
        $target = 'mysql';
        $chunk = max(1, (int) $this->option('chunk'));

        if (DB::connection($source)->getDriverName() !== 'pgsql') {
            $this->components->error('The neon connection must use PostgreSQL.');

            return self::FAILURE;
        }

        if (DB::connection($target)->getDriverName() !== 'mysql') {
            $this->components->error('The mysql connection must use MySQL.');

            return self::FAILURE;
        }

        $this->components->info('Copying application data from Neon to MySQL.');

        try {
            $this->copyUsersWithDeferredTeamReferences();
            $this->copyTable('teams', $source, $target, $chunk);
            $this->restoreUserTeamReferences($source, $target);
            $this->copyTable('team_members', $source, $target, $chunk);
            $this->copyTable('team_invitations', $source, $target, $chunk);
            $this->copyTable('passkeys', $source, $target, $chunk);
            $this->copyTable('plans', $source, $target, $chunk);
            $this->copyTable('clients', $source, $target, $chunk);
            $this->copyTable('invoices', $source, $target, $chunk);
            $this->copyTable('invoice_items', $source, $target, $chunk);
            $this->copyTable('payments', $source, $target, $chunk);
            $this->copyTable('subscriptions', $source, $target, $chunk);
            $this->copyTable('webhook_logs', $source, $target, $chunk);
        } catch (Throwable $exception) {
            $this->components->error($exception->getMessage());

            return self::FAILURE;
        }

        $this->components->success('Neon application data copied to MySQL.');

        return self::SUCCESS;
    }

    protected function copyUsersWithDeferredTeamReferences(): void
    {
        $source = 'neon';
        $target = 'mysql';
        $chunk = max(1, (int) $this->option('chunk'));

        DB::connection($source)->table('users')
            ->orderBy('id')
            ->chunkById($chunk, function ($users) use ($target): void {
                foreach ($users as $user) {
                    $attributes = (array) $user;
                    $attributes['current_team_id'] = null;

                    DB::connection($target)->table('users')->updateOrInsert(
                        ['id' => $user->id],
                        $attributes,
                    );
                }
            }, 'id');
    }

    protected function restoreUserTeamReferences(string $source, string $target): void
    {
        DB::connection($source)->table('users')
            ->whereNotNull('current_team_id')
            ->select(['id', 'current_team_id'])
            ->orderBy('id')
            ->chunkById(500, function ($users) use ($target): void {
                foreach ($users as $user) {
                    DB::connection($target)->table('users')
                        ->where('id', $user->id)
                        ->update(['current_team_id' => $user->current_team_id]);
                }
            }, 'id');
    }

    protected function copyTable(string $table, string $source, string $target, int $chunk): void
    {
        if (! Schema::connection($source)->hasTable($table)) {
            $this->components->warn("Skipping {$table}: source table does not exist.");

            return;
        }

        if (! Schema::connection($target)->hasTable($table)) {
            throw new \RuntimeException("Target table {$table} does not exist. Run migrations on MySQL first.");
        }

        $copied = 0;

        DB::connection($source)->table($table)
            ->orderBy('id')
            ->chunkById($chunk, function ($rows) use ($table, $target, &$copied): void {
                foreach ($rows as $row) {
                    DB::connection($target)->table($table)->updateOrInsert(
                        ['id' => $row->id],
                        Arr::except((array) $row, ['id']),
                    );
                    $copied++;
                }
            }, 'id');

        $this->components->twoColumnDetail($table, (string) $copied);
    }
}
