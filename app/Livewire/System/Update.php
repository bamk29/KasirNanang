<?php

namespace App\Livewire\System;

use Livewire\Component;
use Illuminate\Support\Facades\Process;

class Update extends Component
{
    public $output = [];
    public $logs = '';
    public $isUpdating = false;

    public function mount()
    {
        $this->logs = $this->getLogsProperty();
    }

    public function checkUpdate()
    {
        $this->output = [];
        $this->output[] = "Checking for updates...";
        $this->output[] = "Working directory: " . base_path();
        
        try {
            $result = Process::path(base_path())->run('git fetch origin && git status -uno');
            $this->streamOutput($result->output());
            
            if ($result->successful()) {
                $this->output[] = "Check completed!";
                $this->dispatch('show-alert', ['type' => 'success', 'message' => 'Check update berhasil!']);
            } else {
                $this->output[] = "Check failed!";
                $this->output[] = "Error: " . $result->errorOutput();
            }
        } catch (\Exception $e) {
            $this->output[] = "Error: " . $e->getMessage();
            $this->dispatch('show-alert', ['type' => 'error', 'message' => 'Error: ' . $e->getMessage()]);
        }
    }

    public function runUpdate()
    {
        $this->isUpdating = true;
        $this->output = [];
        $this->output[] = "Starting update process...";
        $this->output[] = "Working directory: " . base_path();

        $os = PHP_OS_FAMILY;
        $command = '';

        if ($os === 'Windows') {
            $command = base_path('update.bat');
        } else {
            $scriptPath = base_path('update.sh');
            // Ensure script is executable
            if (file_exists($scriptPath)) {
                chmod($scriptPath, 0755);
            }
            $command = 'bash ' . $scriptPath; 
        }

        $this->output[] = "Detected OS: $os";
        
        // Connectivity check
        if (!$this->checkInternet()) {
             $this->output[] = "ERROR: No Internet Connection detected (PHP check). Aborting.";
             $this->dispatch('show-alert', ['type' => 'error', 'message' => 'No Internet Connection']);
             $this->isUpdating = false;
             return;
        }

        $this->output[] = "Executing: $command";

        // Run with working directory set
        try {
             // 5 minutes timeout
            $process = Process::path(base_path())->timeout(300)->start($command);
            
            while ($process->running()) {
                $output = $process->latestOutput();
                if (!empty($output)) {
                    $this->streamOutput($output);
                }
                usleep(100000); // 100ms delay to prevent tight loop
            }
            
            $result = $process->wait();
            $this->streamOutput($result->output());

            if ($result->successful()) {
                $this->output[] = "Update completed successfully!";
                $this->dispatch('show-alert', ['type' => 'success', 'message' => 'Update Berhasil!']);
            } else {
                $this->output[] = "Update failed!";
                $this->output[] = "Error: " . $result->errorOutput();
                 $this->dispatch('show-alert', ['type' => 'error', 'message' => 'Update Gagal!']);
            }

        } catch (\Exception $e) {
            $this->output[] = "Execution Error: " . $e->getMessage();
            $this->dispatch('show-alert', ['type' => 'error', 'message' => 'Error: ' . $e->getMessage()]);
        }

        $this->isUpdating = false;
    }

    public function clearCache()
    {
        $this->output = [];
        $this->output[] = "Cleaning system cache...";
        
        try {
            $result = Process::run('php artisan optimize:clear');
            $this->streamOutput($result->output());
            $this->dispatch('show-alert', ['type' => 'success', 'message' => 'Cache berhasil dibersihkan!']);
        } catch (\Exception $e) {
             $this->output[] = "Error: " . $e->getMessage();
        }
    }

    public function deleteLogs()
    {
        $logFile = storage_path('logs/laravel.log');
        if (file_exists($logFile)) {
            file_put_contents($logFile, ''); // Empty the file
            $this->output[] = "Log file cleared/reset.";
            $this->logs = "Logs cleared.";
            $this->dispatch('show-alert', ['type' => 'success', 'message' => 'Log sistem berhasil direset!']);
        } else {
             $this->output[] = "No log file found to delete.";
        }
    }

    public function getLogsProperty()
    {
        $logFile = storage_path('logs/laravel.log');
        if (!file_exists($logFile)) {
            return "Log file not found.";
        }
        
        // Read last 200 lines to avoid memory issues
        $content = file($logFile);
        if ($content === false) return "Empty log or error reading.";
        
        $lines = array_slice($content, -200);
        return implode("", $lines);
    }
    
    public function refreshLogs()
    {
        $this->logs = $this->getLogsProperty();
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

    protected function checkInternet()
    {
        $connected = @fsockopen("www.google.com", 80); 
        if ($connected){
            $is_conn = true; //action when connected
            fclose($connected);
        }else{
            $is_conn = false; //action in connection failure
        }
        return $is_conn;
    }

    public function render()
    {
        return view('livewire.system.update');
    }
}
