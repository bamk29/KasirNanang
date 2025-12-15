<?php

namespace App\Livewire\System;

use Livewire\Component;
use Illuminate\Support\Facades\Process;
use Symfony\Component\Process\Process as SymfonyProcess;

class Update extends Component
{
    public $output = [];
    public $isUpdating = false;

    public function checkUpdate()
    {
        // Simple git fetch and status check
        // Note: This might require git to be in path and accessible
        try {
            $result = Process::run('git fetch origin main && git status -uno');
            $this->output[] = "Checking for updates...";
            $this->output[] = $result->output();
        } catch (\Exception $e) {
            $this->output[] = "Error checking update: " . $e->getMessage();
        }
    }

    public function runUpdate()
    {
        $this->isUpdating = true;
        $this->output = [];
        $this->output[] = "Starting update process...";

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
            $command = 'bash ' . $scriptPath; // Force bash execution
        }

        $this->output[] = "Detected OS: $os";
        
        // Connectivity check (PHP side fallback)
        if (!$this->checkInternet()) {
             $this->output[] = "ERROR: No Internet Connection detected (PHP check). Aborting.";
             $this->dispatch('show-alert', ['type' => 'error', 'message' => 'No Internet Connection']);
             $this->isUpdating = false;
             return;
        }

        $this->output[] = "Executing: $command";


        // Dispatch background process or run synchronously?
        // Synchronous for now to capture output easily, but might timeout.
        // using Symfony Process for better real-time output handling if possible,
        // but for simplicity in Livewire we often just run it.
        
        // Increase timeout
        set_time_limit(300); 

        try {
            $process = Process::timeout(300)->start($command);
            
            while ($process->running()) {
                $output = $process->latestOutput();
                $error = $process->latestErrorOutput();
                
                if ($output) {
                    $this->streamOutput($output);
                }
                if ($error) {
                    $this->streamOutput($error);
                }
                
                usleep(100000); // 100ms
            }

            $result = $process->wait();
            $this->streamOutput($result->output());
            $this->streamOutput($result->errorOutput());
            
            if ($result->successful()) {
                $this->dispatch('show-alert', ['type' => 'success', 'message' => 'Update Success!']);
            } else {
                $this->dispatch('show-alert', ['type' => 'error', 'message' => 'Update Failed. Check logs.']);
            }

        } catch (\Exception $e) {
            $this->output[] = "CRITICAL ERROR: " . $e->getMessage();
        }

        $this->isUpdating = false;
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
