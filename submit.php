<?php
// Validates the request again on the server and prints the request slip.
// Nothing is saved or logged, and passwords are never printed.
require __DIR__ . '/config.php';
header('Cache-Control: no-store');

$errors = [];
$data = [];
$fees = load_fees();

// Read one text value safely. Missing keys and arrays both become ''.
function post_text(string $key): string
{
    $value = $_POST[$key] ?? '';
    return is_string($value) && preg_match('//u', $value) ? $value : '';
}

// True only for a real calendar date written as YYYY-MM-DD
function real_date(string $value): bool
{
    $d = DateTime::createFromFormat('!Y-m-d', $value);
    return $d !== false && $d->format('Y-m-d') === $value;
}

if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
    http_response_code(405);
    header('Allow: POST');
    $errors[] = 'Open the application form and submit it. This page cannot be opened directly.';
} elseif ($fees === null) {
    http_response_code(500);
    $errors[] = 'The fee list is unavailable on the server. Please try later.';
} else {
    $labels = [
        'full_name' => 'Full name', 'usn' => 'USN', 'email' => 'Email', 'mobile' => 'Mobile number',
        'dob' => 'Date of birth', 'department' => 'Department', 'year' => 'Year of study',
        'guardian_name' => 'Guardian name', 'guardian_mobile' => 'Guardian mobile number',
        'relationship' => 'Relationship', 'address' => 'Permanent address', 'room_type' => 'Room type',
        'mess' => 'Mess preference', 'joining_date' => 'Expected joining date',
    ];
    foreach ($labels as $key => $label) {
        $data[$key] = trim(post_text($key));
        if ($data[$key] === '') $errors[$key] = "$label is required.";
    }
    // Add a message only for fields that are filled in but invalid
    $require = function (string $key, bool $valid, string $message) use (&$errors) {
        if (!isset($errors[$key]) && !$valid) $errors[$key] = $message;
    };

    $namePattern = "/^[A-Za-z][A-Za-z .'-]{1,59}$/D";
    $require('full_name', (bool) preg_match($namePattern, $data['full_name']), 'Full name is not valid.');
    $require('guardian_name', (bool) preg_match($namePattern, $data['guardian_name']), 'Guardian name is not valid.');
    $data['usn'] = strtoupper($data['usn']);
    $require('usn', (bool) preg_match('/^[1-4][A-Z]{2}\d{2}[A-Z]{2,3}\d{3}$/D', $data['usn']), 'USN must look like 4GW24CS101.');
    $require('email', strlen($data['email']) <= 100 && filter_var($data['email'], FILTER_VALIDATE_EMAIL) !== false, 'Email is not valid.');
    foreach (['mobile', 'guardian_mobile'] as $key) {
        $require($key, (bool) preg_match('/^[6-9]\d{9}$/D', $data[$key]), $labels[$key] . ' must be 10 digits starting with 6 to 9.');
    }
    $today = date('Y-m-d');
    $require('dob', real_date($data['dob']) && $data['dob'] < $today && $data['dob'] >= '1900-01-01', 'Date of birth must be a real past date.');
    $require('joining_date', real_date($data['joining_date']) && $data['joining_date'] >= $today, 'Joining date must be today or later.');
    $require('department', in_array($data['department'], DEPARTMENTS, true), 'Choose a listed department.');
    $require('year', in_array($data['year'], YEARS, true), 'Choose a listed year.');
    $require('relationship', in_array($data['relationship'], RELATIONS, true), 'Choose a listed relationship.');
    $length = strlen($data['address']);
    $require('address', $length >= 10 && $length <= 1200, 'Permanent address must be 10 to 300 characters.');
    $require('room_type', isset($fees['room'][$data['room_type']]), 'Choose a listed room type.');
    $require('mess', isset($fees['mess'][$data['mess']]), 'Choose a listed mess preference.');

    // Passwords are checked and then discarded
    $password = post_text('password');
    if (strlen($password) < 8) $errors[] = 'Password must have at least 8 characters.';
    if ($password !== post_text('confirm_password')) $errors[] = 'Password and confirm password do not match.';
    unset($password, $_POST['password'], $_POST['confirm_password']);

    if (post_text('declaration') !== 'yes') $errors[] = 'Accept the declaration.';

    // Facilities are the only field allowed to be an array
    $facilities = $_POST['facilities'] ?? [];
    $valid = is_array($facilities);
    foreach ($valid ? $facilities : [] as $f) {
        if (!is_string($f) || !isset($fees['facility'][$f])) $valid = false;
    }
    if (!$valid) {
        $errors[] = 'Additional facilities contain an invalid value.';
        $facilities = [];
    }
    $facilities = array_unique($facilities);
    if ($errors) http_response_code(422);
}

// Calculate the fee on the server. Any amount sent by the browser is ignored.
if (!$errors) {
    $room = $fees['room'][$data['room_type']];
    $mess = $fees['mess'][$data['mess']];
    $items = ['Room: ' . $room['label'] => $room['fee'], 'Mess: ' . $mess['label'] => $mess['fee']];
    $extras = [];
    foreach ($facilities as $f) {
        $extras[] = $fees['facility'][$f]['label'];
        $items[$fees['facility'][$f]['label']] = $fees['facility'][$f]['fee'];
    }
    $reference = 'HST-' . date('Ymd') . '-' . strtoupper(bin2hex(random_bytes(4)));
    $show = fn(string $date) => date('d-m-Y', strtotime($date));
    $sections = [
        'Student details' => [
            'Student name' => $data['full_name'], 'USN' => $data['usn'], 'Email' => $data['email'],
            'Mobile number' => $data['mobile'], 'Date of birth' => $show($data['dob']),
            'Department' => $data['department'], 'Year of study' => $data['year'],
        ],
        'Guardian details' => [
            'Guardian name' => $data['guardian_name'], 'Guardian mobile' => $data['guardian_mobile'],
            'Relationship' => $data['relationship'], 'Permanent address' => $data['address'],
        ],
        'Hostel preferences' => [
            'Room type' => $room['label'], 'Mess preference' => $mess['label'],
            'Additional facilities' => $extras ? implode(', ', $extras) : 'None',
            'Joining date' => $show($data['joining_date']),
        ],
    ];
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= $errors ? 'Request not accepted' : 'Hostel Allotment Request Slip' ?></title>
    <link rel="stylesheet" href="css/style.css">
</head>
<body>
<main class="slip">
<?php if ($errors): ?>
    <h1>Request not accepted</h1>
    <div class="notice bad" role="alert"><ul>
        <?php foreach ($errors as $message): ?><li><?= e($message) ?></li><?php endforeach; ?>
    </ul></div>
    <p><a class="button" href="index.php" onclick="if (history.length > 1) { history.back(); return false; }">Back to Application</a></p>
<?php else: ?>
    <p class="notice good">Your demonstration request was submitted successfully.</p>
    <p>GSSS Institute of Engineering and Technology for Women, Mysuru</p>
    <h1>Hostel Allotment Request Slip</h1>
    <p>Request reference: <strong><?= e($reference) ?></strong><br>
       Submission date: <?= date('d-m-Y, h:i A') ?> IST<br>
       Status: <strong class="status">Pending approval</strong></p>
    <?php foreach ($sections as $title => $rows): ?>
        <h2><?= e($title) ?></h2>
        <table>
            <?php foreach ($rows as $label => $value): ?>
            <tr><th scope="row"><?= e($label) ?></th><td><?= nl2br(e($value)) ?></td></tr>
            <?php endforeach; ?>
        </table>
    <?php endforeach; ?>
    <h2>Fee breakdown (sample annual fees)</h2>
    <table class="money">
        <?php foreach ($items as $label => $fee): ?>
        <tr><th scope="row"><?= e($label) ?></th><td><?= inr($fee) ?></td></tr>
        <?php endforeach; ?>
        <tr class="total"><th scope="row">Total annual fee</th><td><?= inr(array_sum($items)) ?></td></tr>
    </table>
    <p class="notice">This is a demonstration request slip. It does not confirm a hostel allotment or any payment.</p>
    <p class="actions">
        <button type="button" onclick="window.print()">Print Request Slip</button>
        <a class="button secondary" href="index.php">Back to Application</a>
    </p>
<?php endif; ?>
</main>
</body>
</html>
