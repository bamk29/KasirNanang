<?php

namespace App\Livewire\System;

use Livewire\Component;
use App\Models\BackupLog;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Storage;

class DatabaseBackup extends Component
{
    public $output = [];
    public $isProcessing = false;
    public $selectedBackupId = null;
    public $showDeleteModal = false;
    public $showRestoreModal = false;

    public function mount()
    {
        // Initial load
    }

    public function createBackup()
    {
        $this->isProcessing = true;
        $this->output = [];
        $this->output[] = "Starting database backup...";

        try {
            // Run backup command
            Artisan::call('db:backup');
            $commandOutput = Artisan::output();
            
            $this->streamOutput($commandOutput);
            $this->output[] = "Backup completed successfully!";
            $this->dispatch('show-alert', ['type' => 'success', 'message' => 'Backup berhasil dibuat!']);
            
        } catch (\Exception $e) {
            $this->output[] = "Error: " . $e->getMessage();
            $this->dispatch('show-alert', ['type' => 'error', 'message' => 'Backup gagal: ' . $e->getMessage()]);
        }

        $this->isProcessing = false;
    }

    public function downloadBackup($backupId)
    {
        $backup = BackupLog::find($backupId);
        
        if (!$backup) {
            $this->dispatch('show-alert', ['type' => 'error', 'message' => 'Backup tidak ditemukan!']);
            return;
        }

        if (!$backup->fileExists()) {
            $this->dispatch('show-alert', ['type' => 'error', 'message' => 'File backup tidak ditemukan!']);
            return;
        }

        return Storage::disk('local')->download($backup->filepath, $backup->filename);
    }

    public function confirmDelete($backupId)
    {
        $this->selectedBackupId = $backupId;
        $this->showDeleteModal = true;
    }

    public function deleteBackup()
    {
        $backup = BackupLog::find($this->selectedBackupId);
        
        if (!$backup) {
            $this->dispatch('show-alert', ['type' => 'error', 'message' => 'Backup tidak ditemukan!']);
            $this->showDeleteModal = false;
            return;
        }

        try {
            // Delete file if exists
            if ($backup->fileExists()) {
                Storage::disk('local')->delete($backup->filepath);
            }

            // Update status or delete record
            $backup->update(['status' => 'deleted']);
            
            $this->dispatch('show-alert', ['type' => 'success', 'message' => 'Backup berhasil dihapus!']);
            
        } catch (\Exception $e) {
            $this->dispatch('show-alert', ['type' => 'error', 'message' => 'Gagal menghapus backup: ' . $e->getMessage()]);
        }

        $this->showDeleteModal = false;
        $this->selectedBackupId = null;
    }

    public function confirmRestore($backupId)
    {
        $this->selectedBackupId = $backupId;
        $this->showRestoreModal = true;
    }

    public function restoreBackup()
    {
        $this->isProcessing = true;
        $this->output = [];
        $this->output[] = "Starting database restore...";
        $this->output[] = "WARNING: This will overwrite your current database!";

        try {
            // Run restore command
            Artisan::call('db:restore', [
                'backup_id' => $this->selectedBackupId,
                '--force' => true
            ]);
            
            $commandOutput = Artisan::output();
            $this->streamOutput($commandOutput);
            
            $this->output[] = "Restore completed successfully!";
            $this->output[] = "Please refresh the page.";
            $this->dispatch('show-alert', ['type' => 'success', 'message' => 'Database berhasil di-restore! Silakan refresh halaman.']);
            
        } catch (\Exception $e) {
            $this->output[] = "Error: " . $e->getMessage();
            $this->dispatch('show-alert', ['type' => 'error', 'message' => 'Restore gagal: ' . $e->getMessage()]);
        }

        $this->isProcessing = false;
        $this->showRestoreModal = false;
        $this->selectedBackupId = null;
    }

    public function refreshBackups()
    {
        // Just re-render
        $this->dispatch('show-alert', ['type' => 'info', 'message' => 'Daftar backup diperbarui!']);
    }

    protected function streamOutput($text)
    {
        if (empty($text)) return;
        $lines = explode("\n", $text);
        foreach ($lines as $line) {
            if (trim($line)) {
                $this->output[] = trim($line);
            }
        }
    }

    public function render()
    {
        $backups = BackupLog::where('status', '!=', 'deleted')
            ->orderBy('created_at', 'desc')
            ->get();

        return view('livewire.system.database-backup', [
            'backups' => $backups
        ]);
    }
}
