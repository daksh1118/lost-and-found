<?php
// Renders a labelled form field with its error message linked for screen readers.

/**
 * $options: type, hint, options (for select), rows (for textarea), attrs
 */
function field(string $name, string $label, string $value, array $errors = [], array $options = []): string
{
    $type = $options['type'] ?? 'text';
    $attrs = $options['attrs'] ?? [];
    $error = $errors[$name] ?? null;

    $describedBy = [];
    if (isset($options['hint'])) {
        $describedBy[] = "$name-hint";
    }
    if ($error) {
        $describedBy[] = "$name-error";
        $attrs['aria-invalid'] = 'true';
    }
    if ($describedBy) {
        $attrs['aria-describedby'] = implode(' ', $describedBy);
    }

    $attrText = '';
    foreach ($attrs as $key => $attr) {
        if ($attr === true) {
            $attrText .= " $key";
        } elseif ($attr !== false) {
            $attrText .= " $key=\"" . e($attr) . '"';
        }
    }

    $invalid = $error ? ' is-invalid' : '';
    $common = "id=\"$name\" name=\"$name\"$attrText";
    $optional = empty($attrs['required']) && $type !== 'select' && $type !== 'color'
        ? ' <span class="optional">optional</span>' : '';
    $html = "<label class=\"form-label\" for=\"$name\">" . e($label) . "$optional</label>";

    if ($type === 'textarea') {
        $html .= "<textarea class=\"form-control$invalid\" rows=\"" . ($options['rows'] ?? 4) . "\" $common>" . e($value) . '</textarea>';
    } elseif ($type === 'select') {
        $html .= "<select class=\"form-select$invalid\" $common>";
        foreach ($options['options'] as $optionValue => $text) {
            $selected = (string) $optionValue === $value ? ' selected' : '';
            $html .= '<option value="' . e($optionValue) . "\"$selected>" . e($text) . '</option>';
        }
        $html .= '</select>';
    } else {
        $class = $type === 'color' ? 'form-control form-control-color' : 'form-control';
        $valueAttr = $type === 'password' || $type === 'file' ? '' : ' value="' . e($value) . '"';
        $html .= "<input class=\"$class$invalid\" type=\"$type\" $common$valueAttr>";
    }

    if (isset($options['hint'])) {
        $html .= "<div class=\"form-text\" id=\"$name-hint\">" . e($options['hint']) . '</div>';
    }
    if ($error) {
        $html .= "<div class=\"invalid-feedback\" id=\"$name-error\">" . e($error) . '</div>';
    }
    return $html;
}

/** Turn ['Keys', 'Other'] into select options, with an optional first entry. */
function choices(array $values, ?string $placeholder = null): array
{
    $options = array_combine($values, $values);
    return $placeholder === null ? $options : ['' => $placeholder] + $options;
}

function error_summary(array $errors): string
{
    if (!$errors) {
        return '';
    }
    $count = count($errors);
    return '<div class="alert alert-danger" role="alert">Please fix '
        . ($count === 1 ? 'the problem' : "the $count problems") . ' marked below.</div>';
}
