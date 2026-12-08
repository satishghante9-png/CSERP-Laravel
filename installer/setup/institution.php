<?php

/*
 * CampusSetuERP installer: saves the trust and college entered in the setup wizard.
 * Developed by SAISCOM - AI SaaS LAB (saiscom.in)
 *
 * Usage: php institution.php <laravel root>
 * Values come from the environment: CSE_TRUST, CSE_COLLEGE, CSE_COLLEGE_EMAIL.
 * Runs only on a new installation; existing trusts / colleges are never changed.
 */

$root = $argv[1] ?? null;
if (! $root || ! is_file($root.'/artisan')) {
    fwrite(STDERR, "Laravel root not found\n");
    exit(2);
}

require $root.'/vendor/autoload.php';
$app = require $root.'/bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

use App\Models\College;
use App\Models\Trust;
use App\Support\CollegeDefaults;
use Illuminate\Support\Facades\DB;

$trustName = trim((string) getenv('CSE_TRUST'));
$collegeName = trim((string) getenv('CSE_COLLEGE'));
$email = trim((string) getenv('CSE_COLLEGE_EMAIL'));

if ($collegeName === '') {
    fwrite(STDERR, "College name is empty\n");
    exit(2);
}
if ($trustName === '') {
    $trustName = $collegeName.' Trust';
}
if ($email !== '' && ! filter_var($email, FILTER_VALIDATE_EMAIL)) {
    $email = '';
}

/** Short code from the initials, e.g. "Saraswati College of Arts" -> "SCA". */
function cse_code(string $name, string $class, int $max): string
{
    $words = preg_split('/[^A-Za-z0-9]+/', $name, -1, PREG_SPLIT_NO_EMPTY) ?: ['C'];
    $skip = ['of', 'and', 'the', 'for', 'in', 'at'];
    $code = '';
    foreach ($words as $w) {
        if (! in_array(strtolower($w), $skip, true)) {
            $code .= strtoupper($w[0]);
        }
    }
    $code = substr($code !== '' ? $code : 'C', 0, $max - 2);
    $candidate = $code;
    for ($i = 2; $class::withoutGlobalScopes()->withTrashed()->where('code', $candidate)->exists(); $i++) {
        $candidate = $code.$i;
    }

    return $candidate;
}

if (College::withoutGlobalScopes()->exists()) {
    echo "Colleges already exist - nothing changed.\n";
    exit(0);
}

DB::transaction(function () use ($trustName, $collegeName, $email) {
    $trust = Trust::withoutGlobalScopes()->where('name', $trustName)->first()
        ?? Trust::create(['name' => $trustName, 'code' => cse_code($trustName, Trust::class, 30), 'email' => $email ?: null, 'is_active' => true]);
    $college = College::withoutGlobalScopes()->create([
        'trust_id' => $trust->id,
        'name' => $collegeName,
        'code' => cse_code($collegeName, College::class, 20),
        'email' => $email ?: null,
        'is_active' => true,
    ]);
    CollegeDefaults::seed($college->id);
    echo "Trust saved: {$trust->name} ({$trust->code})\n";
    echo "College saved: {$college->name} ({$college->code}) with standard grades, certificates, leave types, fee categories and account heads.\n";
});

exit(0);
