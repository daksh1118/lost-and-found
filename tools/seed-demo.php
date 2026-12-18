<?php
// Add demo accounts and sample records for a presentation.
//
//   php tools/seed-demo.php
//
// Uses well-known passwords, so run it only on your own computer.

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}

require __DIR__ . '/../includes/bootstrap.php';

if ($pdo->query("SELECT 1 FROM users WHERE email LIKE '%@campusconnect.test'")->fetch()) {
    exit("The demo accounts already exist. Nothing was changed.\n");
}

const DEMO_PASSWORD = 'Campus@123';

/** Draw a simple picture, so the demo needs no photos of real belongings. */
function demo_image(string $folder, array $background, callable $draw): string
{
    $image = imagecreatetruecolor(800, 600);
    imageantialias($image, true);
    $color = fn(int $r, int $g, int $b) => imagecolorallocate($image, $r, $g, $b);
    imagefill($image, 0, 0, $color(...$background));
    $draw($image, $color);
    $path = "uploads/$folder/" . bin2hex(random_bytes(16)) . '.jpg';
    imagejpeg($image, ROOT . "/$path", 88);
    return $path;
}

$calculator = demo_image('items', [214, 224, 238], function ($im, $c) {
    imagefilledrectangle($im, 270, 60, 530, 540, $c(35, 40, 52));
    imagefilledrectangle($im, 295, 90, 505, 180, $c(176, 200, 170));
    for ($row = 0; $row < 5; $row++) {
        for ($col = 0; $col < 4; $col++) {
            $key = $col === 3 ? $c(230, 150, 40) : $c(225, 228, 235);
            imagefilledrectangle($im, 295 + $col * 55, 210 + $row * 62, 338 + $col * 55, 255 + $row * 62, $key);
        }
    }
});
$bottle = demo_image('items', [250, 232, 196], function ($im, $c) {
    imagefilledrectangle($im, 360, 60, 440, 110, $c(40, 44, 54));
    imagefilledrectangle($im, 340, 110, 460, 150, $c(24, 96, 130));
    imagefilledrectangle($im, 310, 150, 490, 540, $c(32, 124, 164));
    imagefilledrectangle($im, 310, 300, 490, 400, $c(245, 245, 240));
});
$keys = demo_image('items', [222, 236, 226], function ($im, $c) {
    imagefilledellipse($im, 280, 250, 186, 186, $c(120, 126, 136));
    imagefilledellipse($im, 280, 250, 154, 154, $c(222, 236, 226));
    imagefilledrectangle($im, 360, 235, 620, 265, $c(196, 152, 60));
    imagefilledrectangle($im, 560, 265, 580, 310, $c(196, 152, 60));
    imagefilledrectangle($im, 600, 265, 620, 320, $c(196, 152, 60));
    imagefilledellipse($im, 240, 400, 110, 110, $c(180, 35, 24));
});
$portrait = demo_image('biodata', [200, 214, 232], function ($im, $c) {
    imagefilledellipse($im, 400, 620, 520, 420, $c(40, 62, 104));
    imagefilledellipse($im, 400, 265, 250, 290, $c(52, 36, 30));
    imagefilledellipse($im, 400, 290, 200, 250, $c(196, 146, 112));
});
// Crop the portrait to passport proportions.
$source = imagecreatefromjpeg(ROOT . "/$portrait");
imagejpeg(imagecrop($source, ['x' => 175, 'y' => 20, 'width' => 450, 'height' => 580]), ROOT . "/$portrait", 88);

$addUser = $pdo->prepare('INSERT INTO users (name, email, password_hash, role) VALUES (?, ?, ?, ?)');
$hash = password_hash(DEMO_PASSWORD, PASSWORD_DEFAULT);
$users = [];
foreach ([
    'asha'  => ['Asha Rao', 'student'],
    'ravi'  => ['Ravi Kumar', 'student'],
    'admin' => ['Desk Admin', 'admin'],
] as $key => [$name, $role]) {
    $addUser->execute([$name, "$key@campusconnect.test", $hash, $role]);
    $users[$key] = (int) $pdo->lastInsertId();
}

$day = fn(int $ago): string => date('Y-m-d', strtotime("-$ago days"));
$addReport = $pdo->prepare(
    'INSERT INTO item_reports (user_id, report_type, item_name, category, description, location, event_date, photo_path, status)
     VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)'
);
$reports = [
    ['asha', 'Found', 'Scientific calculator', 'Electronics', "Black scientific calculator left on a desk after the afternoon session.\nThere is a name scratched on the back.", 'CSE Lab 2', $day(2), $calculator, 'Approved'],
    ['ravi', 'Lost', 'Blue steel water bottle', 'Bottles & Lunch Boxes', 'One-litre blue bottle with a white label band. Small dent near the base.', 'Basketball court', $day(3), $bottle, 'Approved'],
    ['asha', 'Found', 'Hostel keys with red tag', 'Keys', 'Two brass keys on a steel ring with a round red tag.', 'Canteen entrance', $day(1), $keys, 'Approved'],
    ['ravi', 'Lost', 'Data Structures notebook', 'Books & Stationery', 'Long ruled notebook with a green cover. My USN is on the first page.', 'Library, second floor', $day(5), null, 'Approved'],
    ['ravi', 'Found', 'College ID card', 'ID Cards & Documents', 'ID card in a transparent holder with a blue lanyard.', 'Main gate', $day(1), null, 'Pending'],
    ['asha', 'Lost', 'Grey hooded jacket', 'Clothing & Accessories', 'Grey zip-up jacket, size M, with a torn inner pocket.', 'Seminar hall', $day(6), null, 'Pending'],
];
$reportIds = [];
foreach ($reports as $report) {
    $report[0] = $users[$report[0]];
    $addReport->execute($report);
    $reportIds[] = (int) $pdo->lastInsertId();
}

$pdo->prepare('INSERT INTO claims (item_report_id, claimant_user_id, claim_message) VALUES (?, ?, ?)')
    ->execute([$reportIds[0], $users['ravi'], 'The name scratched on the back is "RK", and the battery cover is held on with clear tape.']);

$pdo->prepare(
    'INSERT INTO biodata (user_id, title, full_name, dob, gender, father_name, mother_name, nationality, languages,
                          phone, email, address, objective, skills, experience, hobbies, photo_path, template, heading_color)
     VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)'
)->execute([
    $users['asha'], 'Placement bio-data', 'Asha Rao', '2005-08-14', 'Female', 'Suresh Rao', 'Lakshmi Rao', 'Indian', 'English, Kannada, Hindi',
    '+91 90000 00000', 'asha@campusconnect.test', "12, Example Street\nBengaluru 560000",
    'To begin my career as a web developer and build software that people use every day.',
    'PHP, MySQL, JavaScript, Bootstrap, Git', "CampusConnect: a lost and found portal with a bio-data maker, built in PHP and MySQL.\nWeather station: an Arduino project that logs temperature and humidity.",
    'Badminton, sketching, reading', $portrait, 'modern', '#1f4e5f',
]);
$biodataId = (int) $pdo->lastInsertId();
$addEducation = $pdo->prepare('INSERT INTO biodata_education (biodata_id, qualification, institution, board, year, score, sort_order) VALUES (?, ?, ?, ?, ?, ?, ?)');
foreach ([
    ['B.E. Computer Science', 'Example College of Engineering', 'VTU', '2027', '8.6 CGPA'],
    ['PUC (PCMB)', 'Example PU College', 'Karnataka PU Board', '2023', '93%'],
    ['SSLC', 'Example High School', 'KSEAB', '2021', '95%'],
] as $order => $row) {
    $addEducation->execute([$biodataId, ...$row, $order]);
}

echo "Demo data added. Every account uses the password " . DEMO_PASSWORD . "\n"
    . "  Student  asha@campusconnect.test\n"
    . "  Student  ravi@campusconnect.test\n"
    . "  Admin    admin@campusconnect.test\n";
