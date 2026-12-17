<?php
// Shared settings and helper functions for index.php and submit.php
date_default_timezone_set('Asia/Kolkata');

const DEPARTMENTS = ['Computer Science and Engineering', 'Information Science and Engineering',
    'Electronics and Communication Engineering', 'Electrical and Electronics Engineering',
    'Artificial Intelligence and Machine Learning'];
const YEARS = ['1st Year', '2nd Year', '3rd Year', '4th Year'];
const RELATIONS = ['Father', 'Mother', 'Brother', 'Sister', 'Legal guardian', 'Other'];

// Read the fee catalogue. The browser reads this same file through Ajax.
function load_fees(): ?array
{
    $file = __DIR__ . '/data/fees.json';
    if (!is_readable($file)) return null;
    $fees = json_decode(file_get_contents($file), true);
    return isset($fees['room'], $fees['mess'], $fees['facility']) ? $fees : null;
}

// Escape text before printing it in HTML (prevents cross-site scripting)
function e(string $text): string
{
    return htmlspecialchars($text, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

// Indian currency grouping, for example 108000 becomes Rs. 1,08,000
function inr(int $amount): string
{
    $s = (string) $amount;
    if (strlen($s) > 3) {
        $head = preg_replace('/\B(?=(\d{2})+(?!\d))/', ',', substr($s, 0, -3));
        $s = $head . ',' . substr($s, -3);
    }
    return 'Rs. ' . $s;
}
