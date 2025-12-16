<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Models\BackupLog;
use Illuminate\Support\Facades\Artisan;

class DatabaseRestore extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'db:restore 
                            {backup_id : The ID of the backup to restore}
                            {--force : Skip confirmation prompt}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Restore database from a backup file';

    /**
     * Execute the console command.
     */
    public function handle()
    {
        $backupId = $this->argument('backup_id');
        
        // Find backup log
        $backup = BackupLog::find($backupId);
        
        if (!$backup) {
            $this->error("Backup with ID {$backupId} not found.");
            return 1;
        }
        
        $fullPath = storage_path('app/' . $backup->filepath);
        
        if (!file_exists($fullPath)) {
            $this->error("Backup file not found: {$backup->filename}");
            return 1;
        }
        
        // Confirmation
        if (!$this->option('force')) {
            if (!$this->confirm("Are you sure you want to restore from '{$backup->filename}'? This will OVERWRITE your current database!")) {
                $this->info('Restore cancelled.');
                return 0;
            }
        }
        
        $this->warn('Starting database restore...');
        $this->warn('WARNING: Current database will be overwritten!');
        
        $dbDriver = config('database.default');
        $dbConfig = config("database.connections.{$dbDriver}");
        
        try {
            if ($dbDriver === 'mysql') {
                $this->restoreMySQL($dbConfig, $fullPath);
            } elseif ($dbDriver === 'sqlite') {
                $this->restoreSQLite($dbConfig, $fullPath);
            } else {
                $this->error("Database driver '{$dbDriver}' is not supported for restore.");
                return 1;
            }
            
            // Clear all caches
            $this->info('Clearing application cache...');
            Artisan::call('optimize:clear');
            
            $this->info("Database restored successfully from: {$backup->filename}");
            
            return 0;
            
        } catch (\Exception $e) {
            $this->error('Restore failed: ' . $e->getMessage());
            return 1;
        }
    }
    
    protected function restoreMySQL($config, $inputPath)
    {
        $host = $config['host'];
        $port = $config['port'] ?? 3306;
        $database = $config['database'];
        $username = $config['username'];
        $password = $config['password'];
        
        $command = sprintf(
            'mysql --host=%s --port=%s --user=%s --password=%s %s < %s',
            escapeshellarg($host),
            escapeshellarg($port),
            escapeshellarg($username),
            escapeshellarg($password),
            escapeshellarg($database),
            escapeshellarg($inputPath)
        );
        
        $this->info('Executing: mysql restore...');
        
        $output = [];
        $returnVar = 0;
        exec($command, $output, $returnVar);
        
        if ($returnVar !== 0) {
            throw new \Exception("mysql restore failed with exit code {$returnVar}");
        }
    }
    
    protected function restoreSQLite($config, $inputPath)
    {
        $databasePath = $config['database'];
        
        $this->info('Replacing SQLite database...');
        
        // Backup current database first
        $backupCurrent = $databasePath . '.restore_backup';
        if (file_exists($databasePath)) {
            if (!copy($databasePath, $backupCurrent)) {
                throw new \Exception("Failed to backup current database");
            }
        }
        
        // Restore from backup
        if (!copy($inputPath, $databasePath)) {
            // Restore the backup if copy failed
            if (file_exists($backupCurrent)) {
                copy($backupCurrent, $databasePath);
            }
            throw new \Exception("Failed to restore SQLite database");
        }
        
        // Remove temporary backup
        if (file_exists($backupCurrent)) {
            unlink($backupCurrent);
        }
    }
}
