<?php
require __DIR__ . '/config.php';
$fees = load_fees();
$today = date('Y-m-d');
$yesterday = date('Y-m-d', strtotime('-1 day'));

// Print a labelled input with a space for its error message
function field(string $name, string $label, string $type = 'text', string $extra = ''): void
{
    echo "<div class='field'><label for='$name'>$label</label>
    <input type='$type' id='$name' name='$name' required aria-describedby='$name-error' $extra>
    <span class='error' id='$name-error' aria-live='polite'></span></div>";
}

// Print a labelled drop-down list. $options is value => text.
function dropdown(string $name, string $label, array $options): void
{
    echo "<div class='field'><label for='$name'>$label</label>
    <select id='$name' name='$name' required aria-describedby='$name-error'><option value=''>Select</option>";
    foreach ($options as $value => $text) {
        echo "<option value='" . e($value) . "'>" . e($text) . "</option>";
    }
    echo "</select><span class='error' id='$name-error' aria-live='polite'></span></div>";
}
$same = fn(array $list) => array_combine($list, $list);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Hostel Allotment Request | GSSSIETW Lab Demo</title>
    <link rel="stylesheet" href="css/style.css">
</head>
<body>
<header>
    <p>GSSS Institute of Engineering and Technology for Women, Mysuru</p>
    <h1>Hostel Allotment Request</h1>
    <p>Department of Computer Science and Engineering. BCSL504 Assignment 2, Question 3. Siri V (4GW24CS101)</p>
</header>
<main>
    <p class="notice"><strong>Academic demonstration only.</strong> This is not an official hostel booking service.
    Use fictional student and guardian details and a made-up password while testing.</p>
<?php if ($fees === null): ?>
    <p class="notice bad">The fee list could not be read on the server. Check data/fees.json.</p>
<?php else: ?>
    <form id="hostelForm" method="POST" action="submit.php" novalidate>
        <div class="sections">
        <fieldset><legend>Student details</legend><div class="grid">
            <?php
            field('full_name', 'Full name', 'text', "maxlength='60' autocomplete='off'");
            field('usn', 'USN', 'text', "maxlength='10' placeholder='4GW24CS101' autocomplete='off'");
            field('email', 'Email', 'email', "maxlength='100' autocomplete='off'");
            field('mobile', 'Mobile number', 'tel', "maxlength='10' inputmode='numeric'");
            field('password', 'Password (8 or more characters)', 'password', "autocomplete='new-password'");
            field('confirm_password', 'Confirm password', 'password', "autocomplete='new-password'");
            field('dob', 'Date of birth', 'date', "max='$yesterday'");
            dropdown('department', 'Department', $same(DEPARTMENTS));
            dropdown('year', 'Year of study', $same(YEARS));
            ?>
        </div></fieldset>

        <fieldset><legend>Guardian details</legend><div class="grid">
            <?php
            field('guardian_name', 'Guardian name', 'text', "maxlength='60'");
            field('guardian_mobile', 'Guardian mobile number', 'tel', "maxlength='10' inputmode='numeric'");
            dropdown('relationship', 'Relationship', $same(RELATIONS));
            ?>
            <div class="field wide"><label for="address">Permanent address</label>
                <textarea id="address" name="address" rows="3" maxlength="300" required aria-describedby="address-error"></textarea>
                <span class="error" id="address-error" aria-live="polite"></span></div>
        </div></fieldset>

        <fieldset><legend>Hostel preferences</legend><div class="grid">
            <?php
            dropdown('room_type', 'Room type', array_map(fn($r) => $r['label'], $fees['room']));
            field('joining_date', 'Expected joining date', 'date', "min='$today'");
            ?>
            <div class="field wide" role="radiogroup" aria-labelledby="mess-label" aria-describedby="mess-error">
                <span class="label" id="mess-label">Mess preference</span>
                <?php foreach ($fees['mess'] as $key => $item): ?>
                <label class="choice"><input type="radio" name="mess" value="<?= e($key) ?>" required> <?= e($item['label']) ?></label>
                <?php endforeach; ?>
                <span class="error" id="mess-error" aria-live="polite"></span></div>
            <div class="field wide"><span class="label">Additional facilities (optional)</span>
                <?php foreach ($fees['facility'] as $key => $item): ?>
                <label class="choice"><input type="checkbox" name="facilities[]" value="<?= e($key) ?>"> <?= e($item['label']) ?></label>
                <?php endforeach; ?></div>
            <div class="field wide"><label class="choice"><input type="checkbox" id="declaration" name="declaration" value="yes" required aria-describedby="declaration-error">
                I understand that this is a demonstration, and no hostel room or payment is confirmed.</label>
                <span class="error" id="declaration-error" aria-live="polite"></span></div>
        </div></fieldset>
        </div>

        <aside aria-live="polite">
            <h2>Fee summary</h2>
            <p class="small">Sample annual fees for academic demonstration.</p>
            <p id="feeStatus">Loading fees…</p>
            <table><tbody id="feeRows"></tbody>
                <tfoot><tr><th>Total per year</th><td id="feeTotal">Rs. 0</td></tr></tfoot></table>
            <button type="submit" id="submitBtn" disabled>Submit request</button>
            <button type="reset" class="secondary">Reset form</button>
        </aside>
    </form>
    <noscript><p class="notice bad">Enable JavaScript to use this form.</p></noscript>
<?php endif; ?>
</main>
<script src="js/jquery-3.7.1.min.js"></script>
<script src="js/script.js"></script>
</body>
</html>
