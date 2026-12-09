<?php

namespace App\Helpers;

use Exception;
use InvalidArgumentException;

class Encrypt
{
    /**
     * Default salt for encryption
     */
    private const DEFAULT_SALT = 'revive_business_2024';

    /**
     * Encryption method
     */
    private const CIPHER_METHOD = 'AES-256-CBC';

    /**
     * Encrypt data (supports both arrays and strings)
     *
     * @param mixed $data Data to encrypt (string or array)
     * @param string|null $salt Salt for encryption
     * @return string Base64 encoded encrypted data
     * @throws Exception
     */
    public static function encrypt($data, ?string $salt = null): string
    {
        try {
            // Use default salt if not provided
            $salt = $salt ?? self::DEFAULT_SALT;

            // Convert array to JSON string if needed
            if (is_array($data)) {
                $data = json_encode($data, JSON_UNESCAPED_UNICODE);
                if (json_last_error() !== JSON_ERROR_NONE) {
                    throw new InvalidArgumentException('Failed to encode array data: ' . json_last_error_msg());
                }
            }

            // Ensure data is string
            if (!is_string($data)) {
                $data = (string) $data;
            }

            // Generate a random IV for each encryption
            $iv = openssl_random_pseudo_bytes(16);

            // Create key from salt with key stretching (more secure)
            $key = hash_pbkdf2('sha256', $salt, 'revive_static_salt_2024', 10000, 32, true);

            // Encrypt the data
            $encrypted = openssl_encrypt($data, self::CIPHER_METHOD, $key, OPENSSL_RAW_DATA, $iv);

            if ($encrypted === false) {
                throw new Exception('Encryption failed: ' . openssl_error_string());
            }

            // Combine IV and encrypted data, then base64 encode
            $result = base64_encode($iv . $encrypted);

            return $result;

        } catch (Exception $e) {
            throw new Exception('Encryption error: ' . $e->getMessage());
        }
    }

    /**
     * Decrypt data and return original format
     *
     * @param string $encryptedData Base64 encoded encrypted data
     * @param string|null $salt Salt for decryption
     * @param bool $returnArray Whether to attempt JSON decode to array
     * @return mixed Decrypted data (string or array)
     * @throws Exception
     */
    public static function decrypt(string $encryptedData, ?string $salt = null, bool $returnArray = false)
    {
        try {
            // Use default salt if not provided
            $salt = $salt ?? self::DEFAULT_SALT;

            // Decode base64
            $data = base64_decode($encryptedData);
            if ($data === false) {
                throw new InvalidArgumentException('Invalid base64 encoded data');
            }

            // Extract IV (first 16 bytes) and encrypted data
            if (strlen($data) < 16) {
                throw new InvalidArgumentException('Invalid encrypted data format');
            }

            $iv = substr($data, 0, 16);
            $encrypted = substr($data, 16);

            // Create key from salt with key stretching (more secure)
            $key = hash_pbkdf2('sha256', $salt, 'revive_static_salt_2024', 10000, 32, true);

            // Decrypt the data
            $decrypted = openssl_decrypt($encrypted, self::CIPHER_METHOD, $key, OPENSSL_RAW_DATA, $iv);

            if ($decrypted === false) {
                throw new Exception('Decryption failed: ' . openssl_error_string());
            }

            // Try to decode as JSON if requested or if it looks like JSON
            if ($returnArray || self::isJson($decrypted)) {
                $jsonDecoded = json_decode($decrypted, true);
                if (json_last_error() === JSON_ERROR_NONE) {
                    return $jsonDecoded;
                }
            }

            return $decrypted;

        } catch (Exception $e) {
            throw new Exception('Decryption error: ' . $e->getMessage());
        }
    }

    /**
     * Encrypt with custom parameters (static method for convenience)
     *
     * @param mixed $data
     * @param string|null $salt
     * @return string
     * @throws Exception
     */
    public static function encryptData($data, ?string $salt = null): string
    {
        $instance = new self();
        return $instance->encrypt($data, $salt);
    }

    /**
     * Decrypt with custom parameters (static method for convenience)
     *
     * @param string $encryptedData
     * @param string|null $salt
     * @param bool $returnArray
     * @return mixed
     * @throws Exception
     */
    public static function decryptData(string $encryptedData, ?string $salt = null, bool $returnArray = false)
    {
        $instance = new self();
        return $instance->decrypt($encryptedData, $salt, $returnArray);
    }

    /**
     * Check if string is valid JSON
     *
     * @param string $string
     * @return bool
     */
    private static function isJson(string $string): bool
    {
        json_decode($string);
        return json_last_error() === JSON_ERROR_NONE;
    }

    /**
     * Generate a secure random salt
     *
     * @param int $length
     * @return string
     */
    public static function generateSalt(int $length = 32): string
    {
        return bin2hex(openssl_random_pseudo_bytes($length / 2));
    }

    /**
     * Generate a secure random password
     *
     * @param int $length
     * @return string
     */
    public static function generatePassword(int $length = 32): string
    {
        return bin2hex(openssl_random_pseudo_bytes($length / 2));
    }
}
