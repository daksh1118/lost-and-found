<?php
// Create a bio-data, or edit one when ?id= is given.

require __DIR__ . '/includes/bootstrap.php';
require __DIR__ . '/includes/auth-check.php';
require __DIR__ . '/includes/form.php';
require __DIR__ . '/includes/biodata.php';
require __DIR__ . '/includes/upload.php';

$id = 0;
$data = default_biodata();
$education = [];
$savedPhoto = null;
$errors = [];

if (isset($_GET['id'])) {
    $data = require_own_biodata($pdo, input_id($_GET, 'id'));
    $id = (int) $data['id'];
    $education = find_education($pdo, $id);
    $savedPhoto = $data['photo_path'] ?: null;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_post();
    $data = read_biodata($_POST);
    $education = read_education($_POST);
    $errors = validate_biodata($data, $education);

    $photo = ['path' => null, 'error' => null];
    if (!$errors) {
        $photo = save_image($_FILES['photo'] ?? null, 'biodata');
        if ($photo['error']) {
            $errors['photo'] = $photo['error'];
        }
    } elseif (($_FILES['photo']['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE) {
        $errors['photo'] = 'Please choose your photo again. Browsers clear it when a form is returned.';
    }

    if (!$errors) {
        $newPhoto = $photo['path'] ?? (isset($_POST['remove_photo']) ? null : $savedPhoto);
        try {
            $id = save_biodata($pdo, $id, $data, $education, $newPhoto);
        } catch (PDOException $e) {
            delete_image($photo['path']);
            throw $e;
        }
        if ($newPhoto !== $savedPhoto) {
            delete_image($savedPhoto);
        }
        flash('success', 'Bio-data saved.');
        redirect("bio-data-view.php?id=$id");
    }
}

/** One education row. The page also prints a blank one for the "Add" button to copy. */
function education_row(array $row = []): void
{
    $fields = [
        'qualification' => ['Qualification', 100, 'B.E. Computer Science'],
        'institution'   => ['Institution', 150, 'College or school'],
        'board'         => ['Board / University', 100, 'VTU'],
        'year'          => ['Year', 20, '2027'],
        'score'         => ['Score', 30, '8.4 CGPA'],
    ];
    ?>
    <div class="edu-row">
        <?php foreach ($fields as $key => [$label, $max, $example]): ?>
            <label class="edu-<?= $key ?>"><?= $label ?>
                <input class="form-control" name="edu_<?= $key ?>[]" maxlength="<?= $max ?>"
                       placeholder="<?= e($example) ?>" value="<?= e($row[$key] ?? '') ?>">
            </label>
        <?php endforeach ?>
        <button type="button" class="btn btn-sm btn-outline-danger" data-remove-row>Remove this row</button>
    </div>
    <?php
}

$required = ['required' => true];
$pageTitle = $id ? 'Edit bio-data' : 'Create bio-data';
require __DIR__ . '/includes/header.php';
?>
<h1><?= e($pageTitle) ?></h1>
<?= error_summary($errors) ?>

<div class="studio">
    <form method="post" enctype="multipart/form-data" class="studio-form" id="biodata-form" data-validate
          data-preview-url="<?= e(url('bio-data-preview.php')) ?>">
        <?= csrf_field() ?>
        <input type="hidden" name="id" value="<?= $id ?>">

        <fieldset class="panel">
            <legend>Style</legend>
            <div class="row g-3">
                <div class="col-sm-6"><?= field('template', 'Template', $data['template'], [], ['type' => 'select', 'options' => TEMPLATES]) ?></div>
                <div class="col-sm-6"><?= field('font_family', 'Font', $data['font_family'], [], ['type' => 'select', 'options' => FONTS]) ?></div>
                <div class="col-sm-4"><?= field('font_size', 'Text size', $data['font_size'], [], ['type' => 'select', 'options' => FONT_SIZES]) ?></div>
                <div class="col-sm-4"><?= field('line_spacing', 'Line spacing', $data['line_spacing'], [], ['type' => 'select', 'options' => LINE_SPACINGS]) ?></div>
                <div class="col-sm-4"><?= field('photo_position', 'Photo side', $data['photo_position'], [], ['type' => 'select', 'options' => PHOTO_POSITIONS]) ?></div>
                <div class="col-6 col-sm-4"><?= field('heading_color', 'Heading colour', $data['heading_color'], [], ['type' => 'color']) ?></div>
                <div class="col-6 col-sm-4"><?= field('text_color', 'Text colour', $data['text_color'], [], ['type' => 'color']) ?></div>
            </div>
        </fieldset>

        <fieldset class="panel">
            <legend>Personal details</legend>
            <div class="row g-3">
                <div class="col-12"><?= field('title', 'Title for your own list', $data['title'], $errors, ['hint' => 'Not printed on the bio-data.', 'attrs' => $required + ['maxlength' => 100]]) ?></div>
                <div class="col-12"><?= field('full_name', 'Full name', $data['full_name'], $errors, ['attrs' => $required + ['minlength' => 2, 'maxlength' => 100, 'autocomplete' => 'name']]) ?></div>
                <div class="col-sm-6"><?= field('dob', 'Date of birth', $data['dob'], $errors, ['type' => 'date', 'attrs' => $required + ['min' => '1920-01-01', 'max' => date('Y-m-d')]]) ?></div>
                <div class="col-sm-6"><?= field('gender', 'Gender', $data['gender'], $errors, ['type' => 'select', 'options' => choices(GENDERS, 'Choose'), 'attrs' => $required]) ?></div>
                <div class="col-sm-6"><?= field('father_name', "Father's name", $data['father_name'], $errors, ['attrs' => ['maxlength' => 100]]) ?></div>
                <div class="col-sm-6"><?= field('mother_name', "Mother's name", $data['mother_name'], $errors, ['attrs' => ['maxlength' => 100]]) ?></div>
                <div class="col-sm-6"><?= field('nationality', 'Nationality', $data['nationality'], $errors, ['attrs' => ['maxlength' => 60]]) ?></div>
                <div class="col-sm-6"><?= field('languages', 'Languages known', $data['languages'], $errors, ['attrs' => ['maxlength' => 200, 'placeholder' => 'English, Kannada, Hindi']]) ?></div>
                <div class="col-12">
                    <?= field('photo', $savedPhoto ? 'Replace photo' : 'Photo', '', $errors, ['type' => 'file', 'hint' => 'JPEG, PNG or WebP, up to 2 MB. A passport-style photo works best.', 'attrs' => ['accept' => 'image/jpeg,image/png,image/webp']]) ?>
                    <?php if ($savedPhoto): ?>
                        <div class="form-check mt-2">
                            <input class="form-check-input" type="checkbox" id="remove_photo" name="remove_photo" value="1">
                            <label class="form-check-label" for="remove_photo">Remove the current photo</label>
                        </div>
                    <?php endif ?>
                </div>
            </div>
        </fieldset>

        <fieldset class="panel">
            <legend>Contact</legend>
            <div class="row g-3">
                <div class="col-sm-6"><?= field('phone', 'Phone', $data['phone'], $errors, ['type' => 'tel', 'attrs' => $required + ['maxlength' => 19, 'autocomplete' => 'tel']]) ?></div>
                <div class="col-sm-6"><?= field('email', 'Email', $data['email'], $errors, ['type' => 'email', 'attrs' => $required + ['maxlength' => 150, 'autocomplete' => 'email']]) ?></div>
                <div class="col-12"><?= field('address', 'Address', $data['address'], $errors, ['type' => 'textarea', 'rows' => 3, 'attrs' => $required + ['minlength' => 5, 'maxlength' => 400]]) ?></div>
            </div>
        </fieldset>

        <fieldset class="panel">
            <legend>Education</legend>
            <?php if (isset($errors['education'])): ?><p class="text-danger" role="alert"><?= e($errors['education']) ?></p><?php endif ?>
            <div id="edu-rows" data-max="<?= MAX_EDUCATION_ROWS ?>">
                <?php foreach ($education ?: [[]] as $row) {
                    education_row($row);
                } ?>
            </div>
            <template id="edu-template"><?php education_row() ?></template>
            <button type="button" class="btn btn-sm btn-outline-primary" id="edu-add">Add another qualification</button>
        </fieldset>

        <fieldset class="panel">
            <legend>About you</legend>
            <div class="stack">
                <div><?= field('objective', 'Objective', $data['objective'], $errors, ['type' => 'textarea', 'rows' => 3, 'attrs' => ['maxlength' => 1000]]) ?></div>
                <div><?= field('skills', 'Skills', $data['skills'], $errors, ['type' => 'textarea', 'rows' => 3, 'attrs' => ['maxlength' => 1000]]) ?></div>
                <div><?= field('experience', 'Projects and experience', $data['experience'], $errors, ['type' => 'textarea', 'rows' => 5, 'attrs' => ['maxlength' => 3000]]) ?></div>
                <div><?= field('hobbies', 'Hobbies and interests', $data['hobbies'], $errors, ['attrs' => ['maxlength' => 400]]) ?></div>
            </div>
        </fieldset>

        <div class="form-actions">
            <button class="btn btn-primary">Save bio-data</button>
            <a class="btn btn-link" href="<?= e(url($id ? "bio-data-view.php?id=$id" : 'bio-data.php')) ?>">Cancel</a>
        </div>
    </form>

    <section class="studio-preview" aria-labelledby="preview-title">
        <div class="preview-bar"><h2 id="preview-title">Live preview</h2><span id="preview-status" role="status"></span></div>
        <div class="sheet"><iframe id="preview-frame" title="Bio-data preview" sandbox="allow-same-origin"></iframe></div>
    </section>
</div>
<?php require __DIR__ . '/includes/footer.php';
