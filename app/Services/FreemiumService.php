<?php

namespace App\Services;

use App\Models\Setting;
use Illuminate\Support\Facades\Cache;

class FreemiumService
{
    /**
     * Get the current plan type (lite/pro).
     */
    public function getPlan()
    {
        // Check for cached plan status to avoid repetitive disk I/O and crypto ops
        // Cache for 60 seconds is reasonable
        return Cache::remember('freemium_plan_status', 60, function () {
            return $this->verifyLicense() ? 'pro' : 'lite';
        });
    }

    /**
     * Check if the current installation is PRO.
     */
    public function isPro()
    {
        return $this->getPlan() === 'pro';
    }

    /**
     * Validate and Activate a License Key.
     * @param string $licenseKey
     * @return bool|string True if valid, error message string if invalid.
     */
    public function activateLicense($licenseKey)
    {
        $isValid = $this->verifyLicenseString($licenseKey);
        
        if ($isValid === true) {
            \Illuminate\Support\Facades\Storage::put('license.key', $licenseKey);
            Cache::forget('freemium_plan_status');
            return true;
        }
        
        return $isValid; // Returns error message
    }

    /**
     * Verify the stored license.
     */
    private function verifyLicense()
    {
        if (!\Illuminate\Support\Facades\Storage::exists('license.key')) {
            return false;
        }

        $licenseKey = \Illuminate\Support\Facades\Storage::get('license.key');
        return $this->verifyLicenseString($licenseKey) === true;
    }

    /**
     * Core verification logic.
     */
    private function verifyLicenseString($licenseKey)
    {
        try {
            $decoded = json_decode(base64_decode($licenseKey), true);
            if (!$decoded || !isset($decoded['payload']) || !isset($decoded['signature'])) {
                return 'Format lisensi tidak valid.';
            }

            $payloadJson = base64_decode($decoded['payload']);
            $signature = base64_decode($decoded['signature']);
            $payload = json_decode($payloadJson, true);

            // 1. Verify Signature
            $pubKeyPath = storage_path('app/keys/public.pem');
            if (!file_exists($pubKeyPath)) {
                // Return false silently for getPlan, but maybe log it?
                // If public key is missing, treat as Lite.
                return 'Public Key hilang. Hubungi developer.'; 
            }
            
            $pubKey = file_get_contents($pubKeyPath);
            $verify = openssl_verify($payloadJson, $signature, $pubKey, OPENSSL_ALGO_SHA256);

            if ($verify !== 1) {
                return 'Tanda tangan lisensi tidak valid (Tampered).';
            }

            // 2. Verify Hardware ID
            $currentHwId = \App\Services\HardwareService::getMachineId();
            if ($payload['hw_id'] !== $currentHwId) {
                return 'Lisensi ini tidak valid untuk mesin ini. (HWID Mismatch)';
            }

            // 3. Verify Expiration
            if (isset($payload['expires_at']) && $payload['expires_at'] < now()->timestamp) {
                return 'Masa berlaku lisensi telah habis.';
            }

            return true;

        } catch (\Exception $e) {
            return 'Terjadi kesalahan validasi: ' . $e->getMessage();
        }
    }

    /**
     * Get the limit for a specific feature.
     * Returns -1 for unlimited.
     */
    public function getLimit($feature)
    {
        if ($this->isPro()) {
            return -1; // Unlimited
        }

        // LITE Limits
        return match ($feature) {
            'print_daily' => 40,      // 20 Server + 20 USB (Total 40)
            'debt_customers' => 5,    // Max 5 customers with active debt
            'hold_transactions' => 3, // Max 3 saved carts
            'corrections_daily' => 1, // Max 1 correction/day
            'reports_daily' => 1,     // Max 1 report view/day (specifically cash drawer close)
            default => 0,
        };
    }

    /**
     * Check usage against limit.
     * @param string $feature
     * @param int $currentUsage
     * @return bool True if allowed, False if limit reached.
     */
    public function checkLimit($feature, $currentUsage)
    {
        $limit = $this->getLimit($feature);
        
        if ($limit === -1) return true; // Unlimited
        
        return $currentUsage < $limit;
    }
    
    /**
     * Get remaining quota for a feature
     */
    public function getRemaining($feature)
    {
        $limit = $this->getLimit($feature);
        if ($limit === -1) return 9999;
        
        $usage = $this->getUsage($feature);
        return max(0, $limit - $usage);
    }

    /**
     * Track usage for a feature (Increment count).
     */
    public function trackUsage($feature)
    {
        if ($this->isPro()) return;

        $key = $this->getCacheKey($feature);
        
        // Ensure atomic increment or create
        if (!Cache::has($key)) {
            // Set for 1 day (or until end of day for daily limits)
            $expiresAt = now()->endOfDay();
            Cache::put($key, 1, $expiresAt);
        } else {
            Cache::increment($key);
        }
    }

    /**
     * Get current usage count.
     */
    private function getCacheKey($feature)
    {
        // Daily limits reset every day
        if (in_array($feature, ['print_daily', 'corrections_daily', 'reports_daily'])) {
            return "freemium:usage:{$feature}:" . date('Y-m-d');
        }
        
        return "freemium:usage:{$feature}";
    }

    public function getUsage($feature)
    {
        if ($this->isPro()) return 0;
        
        // Dynamic DB Checks for Specific Features
        if ($feature === 'debt_customers') {
            return \App\Models\Customer::where('debt', '>', 0)->count();
        }

        if ($feature === 'hold_transactions') {
            // Checks for transactions with status 'hold' or 'draft' that are active
            return \App\Models\Transaction::whereIn('status', ['hold', 'pending'])->count();
        }
        
        return Cache::get($this->getCacheKey($feature), 0);
    }

    /**
     * SELF-INTEGRITY CHECK (Anti-Tamper)
     * Scans critical files to ensure limit checks haven't been removed.
     */
    public function verifyCoreIntegrity()
    {
        $targetFile = app_path('Livewire/Pos/Cart.php');
        if (!file_exists($targetFile)) return false;

        $content = file_get_contents($targetFile);
        
        // Critical signatures that MUST exist in Cart.php
        $signatures = [
            'FreemiumService',
            'checkLimit',
            'debt_customers',
            'hold_transactions'
        ];

        foreach ($signatures as $sig) {
            if (strpos($content, $sig) === false) {
                return false; // Tampering detected!
            }
        }

        return true;
    }
}
