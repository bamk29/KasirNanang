<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Models\BackupLog;
use Illuminate\Support\Facades\Storage;

class DatabaseBackup extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'db:backup 
                            {--auto : Mark this backup as automatic}
                            {--notes= : Add notes to this backup}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Create a backup of the database';

    /**
     * Execute the console command.
     */
    public function handle()
    {
        $this->info('Starting database backup...');
        
        $dbDriver = config('database.default');
        $dbConfig = config("database.connections.{$dbDriver}");
        
        // Create backup directory if not exists
        $backupDir = 'backups';
        if (!Storage::disk('local')->exists($backupDir)) {
            Storage::disk('local')->makeDirectory($backupDir);
        }
        
        // Generate filename
        $filename = 'backup_' . date('Ymd_His') . '.sql';
        $filepath = $backupDir . '/' . $filename;
        $fullPath = storage_path('app/' . $filepath);
        
        try {
            if ($dbDriver === 'mysql') {
                $this->backupMySQL($dbConfig, $fullPath);
            } elseif ($dbDriver === 'sqlite') {
                $this->backupSQLite($dbConfig, $fullPath);
            } else {
                $this->error("Database driver '{$dbDriver}' is not supported for backup.");
                return 1;
            }
            
            // Get file size
            $fileSize = filesize($fullPath);
            
            // Log backup
            BackupLog::create([
                'filename' => $filename,
                'filepath' => $filepath,
                'size' => $fileSize,
                'type' => $this->option('auto') ? 'auto' : 'manual',
                'status' => 'success',
                'performed_by' => auth()->id() ?? null,
                'notes' => $this->option('notes'),
            ]);
            
            $this->info("Backup created successfully: {$filename}");
            $this->info("Size: " . $this->formatBytes($fileSize));
            
            return 0;
            
        } catch (\Exception $e) {
            $this->error('Backup failed: ' . $e->getMessage());
            
            // Log failed backup
            BackupLog::create([
                'filename' => $filename,
                'filepath' => $filepath,
                'size' => 0,
                'type' => $this->option('auto') ? 'auto' : 'manual',
                'status' => 'failed',
                'performed_by' => auth()->id() ?? null,
                'notes' => 'Error: ' . $e->getMessage(),
            ]);
            
            return 1;
        }
    }
    
    protected function backupMySQL($config, $outputPath)
    {
        $host = $config['host'];
        $port = $config['port'] ?? 3306;
        $database = $config['database'];
        $username = $config['username'];
        $password = $config['password'];
        
        $command = sprintf(
            'mysqldump --host=%s --port=%s --user=%s --password=%s %s > %s',
            escapeshellarg($host),
            escapeshellarg($port),
            escapeshellarg($username),
            escapeshellarg($password),
            escapeshellarg($database),
            escapeshellarg($outputPath)
        );
        
        $this->info('Executing: mysqldump...');
        
        $output = [];
        $returnVar = 0;
        exec($command, $output, $returnVar);
        
        if ($returnVar !== 0) {
            throw new \Exception("mysqldump failed with exit code {$returnVar}");
        }
    }
    
    protected function backupSQLite($config, $outputPath)
    {
        $databasePath = $config['database'];
        
        if (!file_exists($databasePath)) {
            throw new \Exception("SQLite database file not found: {$databasePath}");
        }
        
        $this->info('Copying SQLite database...');
        
        if (!copy($databasePath, $outputPath)) {
            throw new \Exception("Failed to copy SQLite database");
        }
    }
    
    protected function formatBytes($bytes)
    {
        if ($bytes >= 1073741824) {
            return number_format($bytes / 1073741824, 2) . ' GB';
        } elseif ($bytes >= 1048576) {
            return number_format($bytes / 1048576, 2) . ' MB';
        } elseif ($bytes >= 1024) {
            return number_format($bytes / 1024, 2) . ' KB';
        } else {
            return $bytes . ' B';
        }
    }
}
