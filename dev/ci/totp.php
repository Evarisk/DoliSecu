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
 * \file    dev/ci/totp.php
 * \ingroup dolisecu
 * \brief   Check the one-time codes against the test vectors of RFC 6238, appendix B (last six digits)
 *
 * Usage: php dev/ci/totp.php
 */

require_once __DIR__ . '/../../class/dolisecutotp.class.php';

// « 12345678901234567890 » in base32.
$key     = 'GEZDGNBVGY3TQOJQGEZDGNBVGY3TQOJQ';
$vectors = [59 => '287082', 1111111109 => '081804', 1111111111 => '050471', 1234567890 => '005924', 2000000000 => '279037', 20000000000 => '353130'];
$errors  = [];

foreach ($vectors as $time => $code) {
    $step = intdiv($time, DoliSecuTotp::STEP_SECONDS);
    if (DoliSecuTotp::findStep($key, $code, $time) !== $step) {
        $errors[] = 'code ' . $code . ' refused at ' . $time;
    }
    if (DoliSecuTotp::findStep($key, $code, $time + 2 * DoliSecuTotp::STEP_SECONDS) !== 0) {
        $errors[] = 'code ' . $code . ' accepted one minute later';
    }
}
if (DoliSecuTotp::findStep($key, '', 59) !== 0 || DoliSecuTotp::findStep($key, '000000', 59) !== 0) {
    $errors[] = 'wrong code accepted';
}
if (DoliSecuTotp::decodeKey('GEZDGNBVGY3TQOJQ') !== '') {
    $errors[] = 'short key accepted';
}
if (strlen(DoliSecuTotp::decodeKey(DoliSecuTotp::newKey())) !== 20) {
    $errors[] = 'new key of a wrong length';
}

if (!empty($errors)) {
    fwrite(STDERR, implode(PHP_EOL, $errors) . PHP_EOL);
    exit(1);
}

print 'One-time codes OK (' . count($vectors) . ' vectors).' . PHP_EOL;
