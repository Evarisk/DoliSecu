#!/usr/bin/env php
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
 * \file    scripts/module_deployer_key.php
 * \ingroup dolisecu
 * \brief   Make the key of a person allowed to open the module installation
 *
 * Writes nothing: prints the line to add to conf.php, and the QR code to scan with an authenticator
 * application. The key is a secret, do not run it where the output is kept.
 *
 * Usage: php scripts/module_deployer_key.php <login> [name shown in the application]
 */

if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit;
}

require_once __DIR__ . '/../class/dolisecutotp.class.php';
require_once __DIR__ . '/../../../includes/tecnickcom/tcpdf/tcpdf_barcodes_2d.php';

$login = (string) ($argv[1] ?? '');
if ($login === '') {
    fwrite(STDERR, 'Usage: php ' . $argv[0] . ' <login> [name shown in the application]' . PHP_EOL);
    exit(1);
}

$name    = (string) ($argv[2] ?? 'Dolibarr');
$key     = DoliSecuTotp::newKey();
$uri     = 'otpauth://totp/' . rawurlencode($name . ':' . $login) . '?secret=' . $key . '&issuer=' . rawurlencode($name);
$barcode = (new TCPDF2DBarcode($uri, 'QRCODE,M'))->getBarcodeArray();

print '$dolisecu_module_deployers[' . var_export($login, true) . '] = ' . var_export($key, true) . ';' . PHP_EOL . PHP_EOL;

// Dark squares printed as spaces on white ones, two lines of the code per line of text, with a margin.
$cells = $barcode['bcode'];
for ($row = -2; $row < $barcode['num_rows'] + 2; $row += 2) {
    for ($col = -2; $col < $barcode['num_cols'] + 2; $col++) {
        $top    = empty($cells[$row][$col]);
        $bottom = empty($cells[$row + 1][$col]);
        print $top ? ($bottom ? '█' : '▀') : ($bottom ? '▄' : ' ');
    }
    print PHP_EOL;
}
