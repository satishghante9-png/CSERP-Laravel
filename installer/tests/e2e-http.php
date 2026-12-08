<?php

/*
 * CampusSetuERP installer verification: end-to-end HTTP test against an INSTALLED copy (Apache service).
 * Usage: php e2e-http.php <base url> <admin login> <routes.json> <installed .env>
 * Admin password: environment variable CSE_E2E_PASSWORD.
 * Needs the demo data (college SCACS) in the installed database. Test data only - never run against live data.
 */

[$self, $base, $login, $routesFile, $envFile] = $argv + [null, null, null, null, null];
$password = getenv('CSE_E2E_PASSWORD');
$base = rtrim($base, '/');
$fail = 0;
$pass = 0;

function out(string $status, string $msg): void
{
    global $fail, $pass;
    $status === 'PASS' ? $pass++ : ($status === 'FAIL' ? $fail++ : null);
    echo str_pad("[$status]", 7).' '.$msg."\n";
}

/** Minimal browser: cookie jar, CSRF token, redirects not followed. */
class Browser
{
    public string $jar;
    public string $token = '';
    public array $lastHeaders = [];

    public function __construct(public string $base)
    {
        $this->jar = tempnam(sys_get_temp_dir(), 'cse');
    }

    public function request(string $method, string $path, ?array $fields = null): array
    {
        $ch = curl_init($this->base.$path);
        $headers = [];
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true, CURLOPT_COOKIEJAR => $this->jar, CURLOPT_COOKIEFILE => $this->jar,
            CURLOPT_CUSTOMREQUEST => $method, CURLOPT_TIMEOUT => 120, CURLOPT_FOLLOWLOCATION => false,
            CURLOPT_HEADERFUNCTION => function ($c, $h) use (&$headers) {
                if (strpos($h, ':') !== false) {
                    [$k, $v] = explode(':', $h, 2);
                    $headers[strtolower(trim($k))] = trim($v);
                }

                return strlen($h);
            },
        ]);
        if ($fields !== null) {
            $fields['_token'] = $this->token;
            $multipart = false;
            array_walk_recursive($fields, function ($v) use (&$multipart) {
                if ($v instanceof CURLFile) {
                    $multipart = true;
                }
            });
            curl_setopt($ch, CURLOPT_POSTFIELDS, $multipart ? self::flatten($fields) : http_build_query($fields));
        }
        $body = (string) curl_exec($ch);
        $code = curl_getinfo($ch, CURLINFO_RESPONSE_CODE);
        curl_close($ch);
        $this->lastHeaders = $headers;
        if (preg_match('/name="csrf-token" content="([^"]+)"/', $body, $m) || preg_match('/name="_token" value="([^"]+)"/', $body, $m)) {
            $this->token = $m[1];
        }

        return [$code, $body, $headers];
    }

    public static function flatten(array $a, string $prefix = ''): array
    {
        $r = [];
        foreach ($a as $k => $v) {
            $key = $prefix === '' ? $k : $prefix.'['.$k.']';
            if (is_array($v)) {
                $r += self::flatten($v, $key);
            } else {
                $r[$key] = $v;
            }
        }

        return $r;
    }
}

// ---------------------------------------------------------------- database (read-only lookups)
$env = [];
foreach (file($envFile) as $l) {
    if (preg_match('/^([A-Z0-9_]+)=(.*)$/', trim($l), $m)) {
        $env[$m[1]] = trim($m[2], '"');
    }
}
$pdo = new PDO("mysql:host={$env['DB_HOST']};port={$env['DB_PORT']};dbname={$env['DB_DATABASE']};charset=utf8mb4", $env['DB_USERNAME'], $env['DB_PASSWORD'], [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC]);
$one = fn (string $sql, array $p = []) => (function () use ($pdo, $sql, $p) { $s = $pdo->prepare($sql); $s->execute($p); return $s->fetch(); })();
$all = fn (string $sql, array $p = []) => (function () use ($pdo, $sql, $p) { $s = $pdo->prepare($sql); $s->execute($p); return $s->fetchAll(); })();

// ---------------------------------------------------------------- test files
$tmp = sys_get_temp_dir().DIRECTORY_SEPARATOR.'cse-e2e';
@mkdir($tmp);
$pdf = "%PDF-1.4\n1 0 obj<</Type/Catalog/Pages 2 0 R>>endobj 2 0 obj<</Type/Pages/Kids[3 0 R]/Count 1>>endobj 3 0 obj<</Type/Page/Parent 2 0 R/MediaBox[0 0 200 200]>>endobj\ntrailer<</Root 1 0 R>>\n%%EOF\n".str_repeat('%', 4000)."\n";
file_put_contents("$tmp/marksheet.pdf", $pdf);
file_put_contents("$tmp/aadhaar.pdf", $pdf);
file_put_contents("$tmp/extra.pdf", $pdf);
$img = imagecreatetruecolor(300, 400);
imagefill($img, 0, 0, imagecolorallocate($img, 30, 90, 160));
imagejpeg($img, "$tmp/photo.jpg");
$file = fn ($n, $mime) => new CURLFile("$tmp/$n", $mime, $n);

// ---------------------------------------------------------------- 1. login
$b = new Browser($base);
[$c] = $b->request('GET', '/login');
out($c === 200 ? 'PASS' : 'FAIL', "GET /login -> $c");
[$c, , $h] = $b->request('POST', '/login', ['login' => $login, 'password' => $password]);
out($c === 302 && str_contains($h['location'] ?? '', '/dashboard') ? 'PASS' : 'FAIL', "Administrator login ($login) -> $c ".($h['location'] ?? ''));
[$c, $body] = $b->request('GET', '/dashboard');
out($c === 200 && str_contains($body, 'Dashboard') ? 'PASS' : 'FAIL', "Dashboard -> $c");
out(! isset($b->lastHeaders['x-powered-by']) ? 'PASS' : 'FAIL', 'No X-Powered-By header ('.($b->lastHeaders['server'] ?? '').')');

// ---------------------------------------------------------------- 2. every simple page
$routes = json_decode(preg_replace('/^\xEF\xBB\xBF/', '', file_get_contents($routesFile)), true);
$skip = '/^(logout|login|password\.|apply\.success|masters\.options|portal\.|apply\.courses)/';
$pages = 0;
$bad = [];
foreach ($routes as $r) {
    if (! str_contains($r['method'], 'GET') || str_contains($r['uri'], '{') || ! ($r['name'] ?? null) || preg_match($skip, $r['name'])
        || str_starts_with($r['uri'], '_') || str_starts_with($r['uri'], 'storage') || $r['uri'] === 'up') {
        continue;
    }
    [$c] = $b->request('GET', '/'.ltrim($r['uri'], '/'));
    $pages++;
    if ($c >= 500 || $c === 0) {
        $bad[] = $r['uri']." ($c)";
    }
}
out($bad ? 'FAIL' : 'PASS', "Opened $pages screens as Super Admin, server errors: ".($bad ? implode(', ', $bad) : 'none'));

// ---------------------------------------------------------------- 3. admission workflow with document uploads
$college = $one("SELECT id FROM colleges WHERE code='SCACS'");
$course = $one('SELECT id FROM courses WHERE college_id=? AND is_active=1 ORDER BY id LIMIT 1', [$college['id']]);
$year = $one('SELECT id FROM academic_years WHERE college_id=? AND is_current=1', [$college['id']]);
$phone = '98765'.random_int(10000, 99999);
$form = ['course_id' => $course['id'], 'academic_year_id' => $year['id'], 'first_name' => 'Installer', 'last_name' => 'Verification', 'gender' => 'female',
    'dob' => '2007-05-14', 'phone' => $phone, 'email' => 'e2e@example.com', 'category' => 'OBC', 'nationality' => 'Indian', 'father_name' => 'Test Parent',
    'address' => '12 MG Road', 'city' => 'Pune', 'state' => 'Maharashtra', 'pincode' => '411001', 'previous_qualification' => 'HSC', 'percentage' => '78.5',
    'documents' => ['marksheet' => $file('marksheet.pdf', 'application/pdf'), 'aadhaar' => $file('aadhaar.pdf', 'application/pdf')]];
$b->request('GET', '/dashboard');
[$c] = $b->request('POST', '/switch-college', ['college_id' => $college['id']]);
out($c === 302 ? 'PASS' : 'FAIL', 'Active college selected from the top bar (SCACS)');
$b->request('GET', '/admissions/create');
[$c, , $h] = $b->request('POST', '/admissions', $form);
$app = $one('SELECT * FROM admission_applications WHERE phone=? ORDER BY id DESC LIMIT 1', [$phone]);
out($c === 302 && $app && $app['status'] === 'submitted' ? 'PASS' : 'FAIL', "Student registration (admission application) with 2 PDF uploads -> $c, status ".($app['status'] ?? 'none'));
$docs = $app ? $all('SELECT * FROM admission_documents WHERE application_id=?', [$app['id']]) : [];
$storage = getenv('CSE_E2E_DOCROOT');
$onDisk = 0;
foreach ($docs as $d) {
    if (is_file($storage.'/private/'.$d['file_path'])) {
        $onDisk++;
    }
}
out(count($docs) === 2 && $onDisk === 2 ? 'PASS' : 'FAIL', "Uploaded documents stored in C:\\ProgramData\\CampusSetuERP\\Documents ($onDisk of ".count($docs).')');
if ($docs) {
    [$c, $body, $h] = $b->request('GET', '/files/admission-document/'.$docs[0]['id']);
    out($c === 200 && str_starts_with($body, '%PDF') ? 'PASS' : 'FAIL', "Document opened through the permission-checked route -> $c");
    $g = new Browser($base);
    [$c] = $g->request('GET', '/files/admission-document/'.$docs[0]['id']);
    out($c === 302 || $c === 403 ? 'PASS' : 'FAIL', "Same document without login -> $c (refused)");
}
$b->request('GET', '/verification/documents');
foreach ($docs as $d) {
    $b->request('POST', '/verification/documents/'.$d['id'], ['decision' => 'approve']);
}
$b->request('GET', '/verification/eligibility');
$b->request('POST', '/verification/eligibility/'.$app['id'], ['decision' => 'eligible', 'remarks' => 'Meets 45% criterion']);
$b->request('GET', '/verification/principal');
$b->request('POST', '/verification/principal/'.$app['id'], ['decision' => 'approve']);
$class = $one('SELECT id FROM classes WHERE course_id=? ORDER BY id LIMIT 1', [$app['course_id']]);
$b->request('GET', '/admissions/'.$app['id']);
[$c] = $b->request('POST', '/admissions/'.$app['id'].'/admit', ['class_id' => $class['id'] ?? '', 'admission_date' => date('Y-m-d')]);
$student = $one('SELECT * FROM students WHERE application_id=?', [$app['id']]);
$app2 = $one('SELECT status FROM admission_applications WHERE id=?', [$app['id']]);
out($student && $app2['status'] === 'admitted' ? 'PASS' : 'FAIL', 'Admission workflow (documents verified, eligible, principal approved, admitted) -> student '.($student['admission_no'] ?? 'NOT CREATED'));

// ---------------------------------------------------------------- 4. student document upload
if ($student) {
    $b->request('GET', '/students/'.$student['id']);
    [$c] = $b->request('POST', '/students/'.$student['id'].'/documents', ['document_type' => 'aadhaar', 'title' => 'Aadhaar copy (E2E)', 'file' => $file('extra.pdf', 'application/pdf')]);
    $sd = $one("SELECT * FROM student_documents WHERE student_id=? AND title='Aadhaar copy (E2E)'", [$student['id']]);
    out($sd && is_file($storage.'/private/'.$sd['file_path']) ? 'PASS' : 'FAIL', "Student document upload -> $c, stored: ".($sd ? 'yes' : 'no'));
    $php = $file('extra.pdf', 'application/pdf');
    file_put_contents("$tmp/evil.php", "<?php echo 'x';");
    [$c] = $b->request('POST', '/students/'.$student['id'].'/documents', ['document_type' => 'aadhaar', 'file' => new CURLFile("$tmp/evil.php", 'application/pdf', 'evil.pdf')]);
    $evil = $one("SELECT COUNT(*) n FROM student_documents WHERE student_id=? AND original_name='evil.pdf'", [$student['id']]);
    out((int) $evil['n'] === 0 ? 'PASS' : 'FAIL', 'A PHP file disguised as PDF is rejected');
}

// ---------------------------------------------------------------- 5. fees: invoice, collection, receipt
if ($student) {
    $fs = $one('SELECT id FROM fee_structures WHERE course_id=? ORDER BY id LIMIT 1', [$student['course_id']]);
    $b->request('GET', '/fees/collect');
    [$c] = $b->request('POST', '/fees/invoices', ['admission_no' => $student['admission_no'], 'fee_structure_id' => $fs['id'] ?? '']);
    $inv = $one('SELECT * FROM student_invoices WHERE student_id=? ORDER BY id DESC LIMIT 1', [$student['id']]);
    out($inv ? 'PASS' : 'FAIL', "Fee invoice created -> $c ".($inv['invoice_no'] ?? ''));
    if ($inv) {
        $b->request('GET', '/fees/invoices/'.$inv['id']);
        [$c] = $b->request('POST', '/fees/invoices/'.$inv['id'].'/pay', ['amount' => 1000, 'mode' => 'cash', 'payment_date' => date('Y-m-d')]);
        $pay = $one('SELECT * FROM payments WHERE student_invoice_id=? ORDER BY id DESC LIMIT 1', [$inv['id']]);
        $receipt = $pay ? $one('SELECT * FROM payment_receipts WHERE payment_id=?', [$pay['id']]) : null;
        out($pay && $receipt ? 'PASS' : 'FAIL', "Fee collection (cash 1000) -> $c, receipt ".($receipt['receipt_no'] ?? 'none'));
        if ($pay) {
            [$c, $body, $h] = $b->request('GET', '/fees/receipts/'.$pay['id']);
            out($c === 200 && str_starts_with($body, '%PDF') ? 'PASS' : 'FAIL', "Receipt PDF -> $c, ".strlen($body).' bytes');
            file_put_contents("$tmp/receipt.pdf", $body);
        }
    }
}

// ---------------------------------------------------------------- 6. PDF and Excel reports
$exam = $one('SELECT id FROM examinations ORDER BY id LIMIT 1');
foreach (['/fees/outstanding?format=pdf' => '%PDF', '/fees/outstanding?format=xlsx' => 'PK', '/fees/payments?format=xlsx' => 'PK', '/accounts/cashbook?format=pdf' => '%PDF',
    '/accounts/daily-collection?format=pdf' => '%PDF', '/exams/'.$exam['id'].'/results?format=pdf' => '%PDF', '/exams/'.$exam['id'].'/results?format=xlsx' => 'PK'] as $url => $sig) {
    [$c, $body] = $b->request('GET', $url);
    out($c === 200 && str_starts_with($body, $sig) ? 'PASS' : 'FAIL', 'Report '.$url.' -> '.$c.', '.($sig === 'PK' ? 'Excel' : 'PDF').' '.strlen($body).' bytes');
}
$reports = 0;
$badReports = [];
$class0 = $one('SELECT id FROM classes ORDER BY id LIMIT 1');
$q = http_build_query(['examination_id' => $exam['id'], 'class_id' => $class0['id'], 'from' => date('Y-m-d', strtotime('-1 year')), 'to' => date('Y-m-d')]);
foreach (['student-register', 'course-wise', 'college-wise', 'admissions', 'attendance', 'exam-results', 'library', 'staff', 'staff-attendance', 'payroll',
    'fee-collection', 'daily-collection', 'outstanding', 'income-expense'] as $key) {
    foreach (['html' => '<', 'pdf' => '%PDF', 'xlsx' => 'PK'] as $fmt => $sig) {
        [$c, $body] = $b->request('GET', "/reports/$key?$q".($fmt === 'html' ? '' : "&format=$fmt"));
        $reports++;
        if ($c !== 200 || ! str_starts_with(ltrim($body), $sig)) {
            $badReports[] = "$key $fmt ($c)";
        }
    }
}
out($badReports ? 'FAIL' : 'PASS', "Reports module: 14 reports x screen/PDF/Excel = $reports downloads".($badReports ? ', failed: '.implode(', ', $badReports) : ', all valid'));

// ---------------------------------------------------------------- 7. public online application (guest)
$g = new Browser($base);
[$c] = $g->request('GET', '/apply');
$phone2 = '98764'.random_int(10000, 99999);
$form2 = $form;
$form2['phone'] = $phone2;
$form2['college_id'] = $college['id'];
$form2['declaration'] = '1';
$form2['photo'] = $file('photo.jpg', 'image/jpeg');
[$c] = $g->request('POST', '/apply', $form2);
$online = $one('SELECT * FROM admission_applications WHERE phone=?', [$phone2]);
out($online && $online['mode'] === 'online' ? 'PASS' : 'FAIL', "Public online application with photo and documents -> $c");

// ---------------------------------------------------------------- 8. web security of the installed server
$g = new Browser($base);
foreach (['/.env', '/../.env', '/%2e%2e/.env', '/vendor/autoload.php', '/vendor/composer/installed.json', '/storage/logs/laravel.log', '/artisan', '/composer.json',
    '/database/schema.sql', '/bootstrap/installed-paths.php', '/.htaccess', '/index.php/../.env'] as $p) {
    [$c, $body] = $g->request('GET', $p);
    $leak = str_contains($body, 'DB_PASSWORD') || str_contains($body, 'APP_KEY') || str_contains($body, 'CREATE TABLE') || str_contains($body, '"packages"');
    out(($c === 403 || $c === 404 || $c === 400 || $c === 302) && ! $leak ? 'PASS' : 'FAIL', "Protected path $p -> $c");
}

echo "\nRESULT: $pass passed, $fail failed\n";
exit($fail ? 1 : 0);
