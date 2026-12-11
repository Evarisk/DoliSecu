<?php
/* Copyright (C) 2026 EVARISK <technique@evarisk.com>
 *
 * This program is free software: you can redistribute it and/or modify
 * it under the terms of the GNU General Public License as published by
 * the Free Software Foundation, either version 3 of the License, or
 * (at your option) any later version.
 *
 * This program is distributed in the hope that it will be useful,
 * but WITHOUT ANY WARRANTY; without even the implied warranty of
 * MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.  See the
 * GNU General Public License for more details.
 *
 * You should have received a copy of the GNU General Public License
 * along with this program.  If not, see <https://www.gnu.org/licenses/>.
 */

/**
 * \file    class/dolisecutotp.class.php
 * \ingroup dolisecu
 * \brief   One-time codes of an authenticator application (TOTP, RFC 6238)
 */

/**
 * Class DoliSecuTotp
 *
 * Depends on nothing but PHP: it is also used from the command line, without Dolibarr.
 */
class DoliSecuTotp
{
    /**
     * Base32 alphabet, the encoding authenticator applications expect for a key
     */
    const ALPHABET = 'ABCDEFGHIJKLMNOPQRSTUVWXYZ234567';

    /**
     * Life of a code, in seconds
     */
    const STEP_SECONDS = 30;

    /**
     * Shortest key accepted, in bytes (RFC 4226)
     */
    const MIN_KEY_BYTES = 16;

    /**
     * New random key, in base32
     *
     * @return string
     */
    public static function newKey(): string
    {
        $key = '';
        foreach (str_split(random_bytes(32)) as $byte) {
            $key .= self::ALPHABET[ord($byte) % 32];
        }

        return $key;
    }

    /**
     * Binary key from its base32 form
     *
     * @param  string $key Key in base32, spaces and case ignored
     * @return string      Empty when the key is too short to be safe
     */
    public static function decodeKey(string $key): string
    {
        $bits = '';
        foreach (str_split((string) preg_replace('/[^A-Z2-7]/', '', strtoupper($key))) as $char) {
            $bits .= $char === '' ? '' : sprintf('%05b', strpos(self::ALPHABET, $char));
        }

        $binary = '';
        foreach (str_split(substr($bits, 0, strlen($bits) - strlen($bits) % 8), 8) as $byte) {
            $binary .= $byte === '' ? '' : chr((int) bindec($byte));
        }

        return strlen($binary) < self::MIN_KEY_BYTES ? '' : $binary;
    }

    /**
     * Code of a given step
     *
     * @param  string $binaryKey Binary key
     * @param  int    $step      Number of steps since the Unix epoch
     * @return string            Six digits
     */
    public static function code(string $binaryKey, int $step): string
    {
        $hash   = hash_hmac('sha1', pack('J', $step), $binaryKey, true);
        $offset = ord($hash[19]) & 0x0F;
        $chunk  = (array) unpack('N', substr($hash, $offset, 4));

        return str_pad((string) (((int) $chunk[1] & 0x7FFFFFFF) % 1000000), 6, '0', STR_PAD_LEFT);
    }

    /**
     * Step whose code was received, one step of clock drift being accepted on each side
     *
     * @param  string $key  Key in base32
     * @param  string $code Code received, spaces ignored
     * @param  int    $now  Current Unix timestamp
     * @return int          Matching step, 0 when the code is wrong
     */
    public static function findStep(string $key, string $code, int $now): int
    {
        $binaryKey = self::decodeKey($key);
        $code      = (string) preg_replace('/\s/', '', $code);
        if ($binaryKey === '') {
            return 0;
        }

        $current = intdiv($now, self::STEP_SECONDS);
        foreach ([$current, $current - 1, $current + 1] as $step) {
            if (hash_equals(self::code($binaryKey, $step), $code)) {
                return $step;
            }
        }

        return 0;
    }
}
