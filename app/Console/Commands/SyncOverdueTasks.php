<?php

namespace App\Console\Commands;

use App\Models\Task;
use Illuminate\Console\Command;

class SyncOverdueTasks extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'tasks:sync-overdue';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Tandai otomatis semua tugas yang melewati due_date dan belum selesai menjadi overdue';

    /**
     * Execute the console command.
     */
    public function handle(): int
    {
        $updatedCount = Task::query()
            ->whereIn('status', ['pending', 'in_progress'])
            ->whereDate('due_date', '<', today())
            ->update(['status' => 'overdue']);

        $this->info("Sinkronisasi selesai: {$updatedCount} tugas ditandai sebagai overdue.");

        return self::SUCCESS;
    }
}
