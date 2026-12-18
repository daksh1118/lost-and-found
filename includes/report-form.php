<?php
// The report form, shared by report-item.php and edit-report.php.
// Expects: $data, $errors, $submitLabel, $currentPhoto (path or null), $cancelUrl.

$oldest = date('Y-m-d', strtotime('-2 years'));
?>
<form method="post" enctype="multipart/form-data" class="panel" data-validate>
    <?= csrf_field() ?>
    <fieldset class="mb-4">
        <legend class="form-label">What happened?</legend>
        <div class="type-choice">
            <?php foreach (['Lost' => 'I lost something', 'Found' => 'I found something'] as $type => $text): ?>
                <input type="radio" class="btn-check" name="report_type" id="type-<?= $type ?>" value="<?= $type ?>" required
                    <?= $data['report_type'] === $type ? 'checked' : '' ?>
                    <?= isset($errors['report_type']) ? 'aria-describedby="report_type-error"' : '' ?>>
                <label class="btn type-<?= strtolower($type) ?>" for="type-<?= $type ?>"><?= $text ?></label>
            <?php endforeach ?>
        </div>
        <?php if (isset($errors['report_type'])): ?>
            <div class="invalid-feedback d-block" id="report_type-error"><?= e($errors['report_type']) ?></div>
        <?php endif ?>
    </fieldset>

    <div class="row g-4">
        <div class="col-md-7">
            <?= field('item_name', 'Item name', $data['item_name'], $errors, ['attrs' => ['required' => true, 'minlength' => 3, 'maxlength' => 120, 'placeholder' => 'Black Casio calculator']]) ?>
        </div>
        <div class="col-md-5">
            <?= field('category', 'Category', $data['category'], $errors, ['type' => 'select', 'options' => choices(CATEGORIES, 'Choose a category'), 'attrs' => ['required' => true]]) ?>
        </div>
        <div class="col-12">
            <?= field('description', 'Description', $data['description'], $errors, ['type' => 'textarea', 'rows' => 5, 'hint' => 'Colour, brand, marks or stickers. If you found the item, leave out one detail only its owner would know.', 'attrs' => ['required' => true, 'minlength' => 10, 'maxlength' => 2000]]) ?>
        </div>
        <div class="col-md-7">
            <?= field('location', 'Location where it was lost or found', $data['location'], $errors, ['attrs' => ['required' => true, 'minlength' => 3, 'maxlength' => 180, 'placeholder' => 'Library, second floor']]) ?>
        </div>
        <div class="col-md-5">
            <?= field('event_date', 'Date lost or found', $data['event_date'], $errors, ['type' => 'date', 'attrs' => ['required' => true, 'min' => $oldest, 'max' => date('Y-m-d')]]) ?>
        </div>
        <div class="col-12">
            <?= field('photo', $currentPhoto ? 'Replace photo' : 'Photo', '', $errors, ['type' => 'file', 'hint' => 'JPEG, PNG or WebP, up to 2 MB.', 'attrs' => ['accept' => 'image/jpeg,image/png,image/webp', 'data-preview' => 'photo-preview']]) ?>
            <img id="photo-preview" class="photo-preview" alt="Selected photo"
                <?= $currentPhoto ? 'src="' . e(url($currentPhoto)) . '"' : 'hidden' ?>>
            <?php if ($currentPhoto): ?>
                <div class="form-check mt-2">
                    <input class="form-check-input" type="checkbox" id="remove_photo" name="remove_photo" value="1">
                    <label class="form-check-label" for="remove_photo">Remove the current photo</label>
                </div>
            <?php endif ?>
        </div>
    </div>
    <div class="form-actions">
        <button class="btn btn-primary"><?= e($submitLabel) ?></button>
        <a class="btn btn-link" href="<?= e($cancelUrl) ?>">Cancel</a>
    </div>
</form>
