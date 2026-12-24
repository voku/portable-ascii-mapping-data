<?php

require __DIR__ . '/../vendor/autoload.php';
$contracts = json_decode(file_get_contents(__DIR__ . '/fixtures/contract.json'), true);
$raw = json_decode(file_get_contents(__DIR__ . '/fixtures/files.json'), true);
$files = glob(__DIR__ . '/../data/*.php');
if (count($files) !== count($contracts)) {
    throw new RuntimeException('Data file inventory differs');
}
foreach ($contracts as $name => $contract) {
    $map = \Voku\PortableAsciiMappingData\BankMap::load(substr($name, 0, -4));
    if (count($map) !== $contract['entries'] || hash('sha256', serialize($map)) !== $contract['sha256']) {
        throw new RuntimeException('Key/value/order contract differs: ' . $name);
    }
    if (hash_file('sha256', __DIR__ . '/../data/' . $name) !== $raw[$name]) {
        throw new RuntimeException('Deterministic representation differs: ' . $name);
    }
    // Callers can mutate their returned copy without poisoning another load.
    $map['caller mutation'] = 'changed';
    if (hash('sha256', serialize(\Voku\PortableAsciiMappingData\BankMap::load(substr($name, 0, -4)))) !== $contract['sha256']) {
        throw new RuntimeException('Provider leaked a caller mutation');
    }
}
if (\Voku\PortableAsciiMappingData\BankMap::load('x10ff') !== []) {
    throw new RuntimeException('Unknown bank contract differs');
}
foreach (['../composer', '../../data/x000', 'X000', 'x00', 'x000.php'] as $invalid) {
    try {
        \Voku\PortableAsciiMappingData\BankMap::load($invalid);
        throw new LogicException('Invalid bank identifier accepted');
    } catch (InvalidArgumentException $expected) {
    }
}

// A damaged installed package must fail explicitly, not return partial/silent mappings.
$path = __DIR__ . '/../data/x000.php';
$backup = $path . '.contract-backup';
if (!rename($path, $backup)) {
    throw new RuntimeException('Cannot prepare corruption probe');
}
try {
    try {
        \Voku\PortableAsciiMappingData\BankMap::load('x000');
        throw new LogicException('Missing known data did not throw');
    } catch (RuntimeException $error) {
        if (strpos($error->getMessage(), 'voku/portable-ascii-mapping-data') === false) {
            throw $error;
        }
    }
} finally {
    rename($backup, $path);
}
// Ŋ (U+014A) is the capital, ŋ (U+014B) the small letter; the upstream banks had their case swapped.
$x001 = \Voku\PortableAsciiMappingData\BankMap::load('x001');
if ($x001[0x4A] !== 'NG' || $x001[0x4B] !== 'ng') {
    throw new RuntimeException('U+014A/U+014B: case of ENG differs');
}
// Letters of living alphabets are letters in ASCII, too (the upstream banks had '@'), with the values of ASCII::to_ascii().
$letters = [
    'x001' => [0x8E => 'E', 0x8F => 'E', 0xDD => 'e'],                // Ǝ Ə ǝ
    'x002' => [0x59 => 'e'],                                          // ə
    'x004' => [0xD8 => 'A', 0xD9 => 'a', 0xDA => 'A', 0xDB => 'a'],   // Ә ә Ӛ ӛ
    'x1d4' => [0x9C => 'A', 0xA2 => 'G', 0xA9 => 'N', 0xB4 => 'Y', 0xB5 => 'Z'], // 𝒜 𝒢 𝒩 𝒴 𝒵 (were one letter further)
    // these were empty, and have the value of their compatibility decomposition (NFKC)
    'x01d' => [0x9C => 'c', 0xA0 => 'f', 0xBB => 'z'],                // ᶜ ᶠ ᶻ
    'x021' => [0x03 => 'degC', 0x26 => 'O'],                          // ℃ Ω (OHM SIGN)
    'x0fb' => [0x56 => 'p'],                                          // ﭖ
    'x0fe' => [0xE3 => 'm', 0xA4 => 'H', 0xE4 => 'm', 0xAA => 'd'],   // ﻣﺤﻤﺪ
    'x1d6' => [0xFC => 'a', 0xFD => 'b'],                             // 𝛼 𝛽
    'x1d7' => [0x0B => 'p'],                                          // 𝜋
    // letters of living languages that were missing (voku/portable-ascii#231)
    'x006' => [0x29 => 'h', 0xC3 => 'h', 0xD0 => 'e'],                // ة ۃ ې
    'x00b' => [0x35 => 'v', 0x71 => 'w'],                             // ଵ ୱ
    'x00d' => [0x54 => 'm', 0x55 => 'y', 0x56 => 'lll', 0x7A => 'nn', 0x7B => 'n', 0x7C => 'r', 0x7D => 'l', 0x7E => 'll', 0x7F => 'k'], // the chillu letters of Malayalam
    'x00e' => [0xAE => 'h'],                                          // ຮ
    'x012' => [0xA1 => "'u", 0xA2 => "'i", 0xA3 => "'aa"],            // ኡ ኢ ኣ
    'x013' => [0x47 => 'tzoa'],                                       // ፇ
    'x01c' => [0x90 => 'A', 0x97 => 'T`', 0xAD => 'CH', 0xB0 => 'H', 0xBB => '[?]'], // Ა Თ Ჭ Ჰ, not assigned
];
foreach ($letters as $name => $expected) {
    $bank = \Voku\PortableAsciiMappingData\BankMap::load($name);
    foreach ($expected as $position => $ascii) {
        if ($bank[$position] !== $ascii) {
            throw new RuntimeException(sprintf('%s[0x%02X] is not %s', $name, $position, $ascii));
        }
    }
}
// The Georgian capitals (U+1C90 - U+1CBF) have the values of the small letters (U+10D0 - U+10FF) in upper case.
$x010 = \Voku\PortableAsciiMappingData\BankMap::load('x010');
$x01c = \Voku\PortableAsciiMappingData\BankMap::load('x01c');
for ($position = 0xD0; $position <= 0xF6; ++$position) {
    if ($x01c[$position - 0x40] !== strtoupper($x010[$position])) {
        throw new RuntimeException(sprintf('x01c[0x%02X] is not the capital of x010[0x%02X]', $position - 0x40, $position));
    }
}
// No character is lost (empty value) if its compatibility decomposition (NFKC) has a value.
if (class_exists('Normalizer') && class_exists('IntlChar')) {
    $ascii = static function (int $codePoint): string {
        return $codePoint < 0x80
            ? chr($codePoint)
            : \Voku\PortableAsciiMappingData\BankMap::load(sprintf('x%03x', $codePoint >> 8))[$codePoint & 255] ?? '[?]';
    };
    foreach (array_keys($contracts) as $name) {
        $bank = substr($name, 0, -4);
        foreach (\Voku\PortableAsciiMappingData\BankMap::load($bank) as $position => $value) {
            $char = $value === '' ? IntlChar::chr((int) hexdec(substr($bank, 1)) << 8 | $position) : null;
            $decomposed = $char === null ? false : Normalizer::normalize($char, Normalizer::FORM_KC);
            if ($decomposed === false || $decomposed === $char) {
                continue;
            }
            $expected = '';
            foreach (preg_split('//u', str_replace(' ', '', $decomposed), -1, PREG_SPLIT_NO_EMPTY) as $part) {
                $expected .= $ascii(IntlChar::ord($part));
            }
            if ($expected !== '' && strpos($expected, '[?]') === false) {
                throw new RuntimeException(sprintf('%s[0x%02X] is empty and not %s', $bank, $position, $expected));
            }
        }
    }
}
echo count($contracts) . ' exact mapping contracts, mutation isolation and missing-data guards passed.' . PHP_EOL;
