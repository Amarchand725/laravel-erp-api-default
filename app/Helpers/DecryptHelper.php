<?php

namespace App\Helpers;

use ParagonIE\Halite\KeyFactory;
use ParagonIE\Halite\Symmetric\Crypto as Symmetric;
use ParagonIE\HiddenString\HiddenString;

class DecryptHelper {
    private static $storePath = 'app/letsworkit/letsworkit.key';
    public static function decryptdata($key){
        if(empty($key)){
            return '';
        }
        $fileName = storage_path(self::$storePath);
        $encryptionKey = KeyFactory::loadEncryptionKey($fileName);;
        // return $encryptionKey;
        $decrypted = Symmetric::decrypt($key, $encryptionKey);
        return $decrypted->getString();
    }

    public static function encryptdata($data){

        if(empty($data)){
            return '';
        }

        $fileName = storage_path(self::$storePath);
        $encryptionKey = KeyFactory::loadEncryptionKey($fileName);
        $message = new HiddenString($data);
        return Symmetric::encrypt($message, $encryptionKey);
    }

    public static function getEnv($key, $filePath = '.env') {
        // Open the .env file
        $file = fopen(base_path($filePath), 'r');

        if ($file) {
            // Loop through each line in the file
            while (($line = fgets($file)) !== false) {
                // Trim whitespace from the line
                $line = trim($line);

                // Check if the line starts with the key we're looking for
                if (strpos($line, $key) === 0) {
                    // Split the line into key and value
                    list($envKey, $envValue) = explode('=', $line, 2);

                    // Trim whitespace from the key and value
                    $envKey = trim($envKey);
                    $envValue = trim($envValue);

                    // If the key matches, return the value
                    if ($envKey === $key) {
                        fclose($file);
                        return $envValue;
                    }
                }
            }

            // Close the file
            fclose($file);
        }

        // Return null if the key is not found
        return null;
    }
}