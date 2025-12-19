<?php

namespace App\Services;

class HardwareService 
{
    public static function getMachineId()
    {
        try {
            if (strtoupper(substr(PHP_OS, 0, 3)) === 'WIN') {
                return self::getWindowsDiskSerial();
            } else {
                return self::getLinuxDiskSerial();
            }
        } catch (\Exception $e) {
            return 'UNKNOWN-MACHINE-ID';
        }
    }

    private static function getWindowsDiskSerial()
    {
        // Get the serial number of the physical drive where C: is located, or just the first drive
        $output = shell_exec('wmic diskdrive get serialnumber 2>&1');
        $lines = explode("\n", $output);
        
        // Output usually looks like:
        // SerialNumber
        // 20202020202020202020202058463132
        
        foreach ($lines as $line) {
            $line = trim($line);
            if (!empty($line) && strpos($line, 'SerialNumber') === false) {
                return trim($line);
            }
        }
        
        return 'DISK-ERROR-WIN';
    }

    private static function getLinuxDiskSerial()
    {
        // Try getting product_uuid
        if (file_exists('/sys/class/dmi/id/product_uuid')) {
            return trim(file_get_contents('/sys/class/dmi/id/product_uuid'));
        }
        
        // Fallback to machine-id
        if (file_exists('/etc/machine-id')) {
            return trim(file_get_contents('/etc/machine-id'));
        }
        
        return 'DISK-ERROR-LINUX';
    }
}
