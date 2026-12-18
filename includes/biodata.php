<?php
// Options, validation and queries for bio-data.

const GENDERS = ['Female', 'Male', 'Other', 'Prefer not to say'];
const MAX_EDUCATION_ROWS = 8;

// The only style values the site accepts. Keys are stored in the database.
const TEMPLATES = ['classic' => 'Classic', 'modern' => 'Modern', 'minimal' => 'Minimal'];
const FONTS = [
    'Helvetica'    => 'Helvetica (clean)',
    'Times'        => 'Times (formal)',
    'Courier'      => 'Courier (typewriter)',
    'DejaVu Sans'  => 'DejaVu Sans (wide)',
    'DejaVu Serif' => 'DejaVu Serif (bookish)',
];
const FONT_SIZES = [9 => '9 pt', 10 => '10 pt', 11 => '11 pt', 12 => '12 pt', 13 => '13 pt', 14 => '14 pt'];
const LINE_SPACINGS = ['1.2' => 'Tight', '1.4' => 'Normal', '1.6' => 'Relaxed', '1.8' => 'Open'];
const PHOTO_POSITIONS = ['right' => 'Right', 'left' => 'Left'];

const STYLE_FIELDS = ['template', 'font_family', 'font_size', 'heading_color', 'text_color', 'photo_position', 'line_spacing'];
const EDUCATION_FIELDS = ['qualification', 'institution', 'board', 'year', 'score'];
const BIODATA_FIELDS = [
    'title', 'full_name', 'dob', 'gender', 'father_name', 'mother_name', 'nationality', 'languages',
    'phone', 'email', 'address', 'objective', 'skills', 'experience', 'hobbies',
    ...STYLE_FIELDS,
];

function default_biodata(): array
{
    return array_merge(array_fill_keys(BIODATA_FIELDS, ''), [
        'title' => 'My bio-data', 'nationality' => 'Indian', 'full_name' => $_SESSION['name'] ?? '',
        'template' => 'classic', 'font_family' => 'Helvetica', 'font_size' => '11',
        'heading_color' => '#1f4e5f', 'text_color' => '#222222',
        'photo_position' => 'right', 'line_spacing' => '1.4',
    ]);
}

/** Read style values from a form. Anything not on the lists becomes the default. */
function read_style(array $post): array
{
    $defaults = default_biodata();
    $style = [];
    foreach (STYLE_FIELDS as $key) {
        $value = strtolower(input($post, $key));
        $allowed = match ($key) {
            'template'       => isset(TEMPLATES[$value]),
            'font_family'    => isset(FONTS[$value = input($post, $key)]),
            'font_size'      => isset(FONT_SIZES[$value]),
            'line_spacing'   => isset(LINE_SPACINGS[$value]),
            'photo_position' => isset(PHOTO_POSITIONS[$value]),
            'heading_color', 'text_color' => preg_match('/^#[0-9a-f]{6}$/D', $value) === 1,
        };
        $style[$key] = $allowed ? $value : $defaults[$key];
    }
    return $style;
}

/** Read the education rows, skipping rows left completely blank. */
function read_education(array $post): array
{
    $rows = [];
    $count = is_array($post['edu_qualification'] ?? null) ? count($post['edu_qualification']) : 0;
    for ($i = 0; $i < min($count, MAX_EDUCATION_ROWS); $i++) {
        $row = [];
        foreach (EDUCATION_FIELDS as $key) {
            $column = is_array($post["edu_$key"] ?? null) ? array_values($post["edu_$key"]) : [];
            $row[$key] = input($column, (string) $i);
        }
        if (implode('', $row) !== '') {
            $rows[] = $row;
        }
    }
    return $rows;
}

function read_biodata(array $post): array
{
    $data = [];
    foreach (BIODATA_FIELDS as $key) {
        $data[$key] = input($post, $key);
    }
    return array_merge($data, read_style($post));
}

function validate_biodata(array $data, array $education): array
{
    $errors = array_filter([
        'title'       => check_length($data['title'], 'Title', 1, 100),
        'full_name'   => check_length($data['full_name'], 'Full name', 2, 100),
        'dob'         => match (true) {
            !is_valid_date($data['dob'])      => 'Enter a valid date of birth.',
            $data['dob'] > date('Y-m-d')      => 'The date of birth cannot be in the future.',
            $data['dob'] < '1920-01-01'       => 'Check the year of birth.',
            default                           => null,
        },
        'gender'      => in_array($data['gender'], GENDERS, true) ? null : 'Choose an option.',
        'father_name' => check_length($data['father_name'], "Father's name", 0, 100),
        'mother_name' => check_length($data['mother_name'], "Mother's name", 0, 100),
        'nationality' => check_length($data['nationality'], 'Nationality', 0, 60),
        'languages'   => check_length($data['languages'], 'Languages', 0, 200),
        'phone'       => preg_match('/^\+?[0-9][0-9 \-]{6,17}$/D', $data['phone'])
            ? null : 'Enter a phone number using digits, spaces or hyphens.',
        'email'       => filter_var($data['email'], FILTER_VALIDATE_EMAIL) && strlen($data['email']) <= 150
            ? null : 'Enter a valid email address.',
        'address'     => check_length($data['address'], 'Address', 5, 400),
        'objective'   => check_length($data['objective'], 'Objective', 0, 1000),
        'skills'      => check_length($data['skills'], 'Skills', 0, 1000),
        'experience'  => check_length($data['experience'], 'Experience', 0, 3000),
        'hobbies'     => check_length($data['hobbies'], 'Hobbies', 0, 400),
    ]);

    $limits = ['qualification' => 100, 'institution' => 150, 'board' => 100, 'year' => 20, 'score' => 30];
    foreach ($education as $i => $row) {
        if ($row['qualification'] === '' || $row['institution'] === '') {
            $errors['education'] = 'Row ' . ($i + 1) . ' needs both a qualification and an institution.';
            break;
        }
        foreach ($limits as $key => $max) {
            if (mb_strlen($row[$key]) > $max) {
                $errors['education'] = 'Row ' . ($i + 1) . ": the $key must be $max characters or fewer.";
                break 2;
            }
        }
    }
    return $errors;
}

/** Load the current user's bio-data, or stop. Admins get no special access. */
function require_own_biodata(PDO $pdo, int $id): array
{
    $stmt = $pdo->prepare('SELECT * FROM biodata WHERE id = ? AND user_id = ?');
    $stmt->execute([$id, user_id()]);
    $row = $stmt->fetch();
    if (!$row) {
        not_found();
    }
    return array_map(fn($value) => $value === null ? '' : (string) $value, $row);
}

function find_education(PDO $pdo, int $biodataId): array
{
    $stmt = $pdo->prepare('SELECT qualification, institution, board, year, score FROM biodata_education WHERE biodata_id = ? ORDER BY sort_order, id');
    $stmt->execute([$biodataId]);
    return array_map(fn($row) => array_map('strval', $row), $stmt->fetchAll());
}

/** Insert (id 0) or update a bio-data together with its education rows. */
function save_biodata(PDO $pdo, int $id, array $data, array $education, ?string $photoPath): int
{
    // Column names come from the constant above, never from the form.
    $columns = [...BIODATA_FIELDS, 'photo_path'];
    $values = [];
    foreach (BIODATA_FIELDS as $key) {
        $values[] = $data[$key] === '' ? null : $data[$key];
    }
    $values[] = $photoPath;

    $pdo->beginTransaction();
    try {
        if ($id === 0) {
            $sql = 'INSERT INTO biodata (' . implode(', ', $columns) . ', user_id) VALUES ('
                . str_repeat('?, ', count($columns)) . '?)';
            $pdo->prepare($sql)->execute([...$values, user_id()]);
            $id = (int) $pdo->lastInsertId();
        } else {
            $sql = 'UPDATE biodata SET ' . implode(' = ?, ', $columns)
                . ' = ?, updated_at = NOW() WHERE id = ? AND user_id = ?';
            $pdo->prepare($sql)->execute([...$values, $id, user_id()]);
            $pdo->prepare('DELETE FROM biodata_education WHERE biodata_id = ?')->execute([$id]);
        }

        $stmt = $pdo->prepare(
            'INSERT INTO biodata_education (biodata_id, qualification, institution, board, year, score, sort_order)
             VALUES (?, ?, ?, ?, ?, ?, ?)'
        );
        foreach ($education as $order => $row) {
            $stmt->execute([$id, $row['qualification'], $row['institution'], $row['board'], $row['year'], $row['score'], $order]);
        }
        $pdo->commit();
    } catch (PDOException $e) {
        $pdo->rollBack();
        throw $e;
    }
    return $id;
}
