<?php
function csrf_field(): void
{
    $_SESSION['csrf_token'] ??= bin2hex(random_bytes(32));
    echo '<input type="hidden" name="csrf_token" value="' . e($_SESSION['csrf_token']) . '">';
}

function post_values(array $fields): array
{
    $values = [];
    foreach ($fields as $field) {
        $value = $_POST[$field] ?? '';
        if (!is_string($value)) {
            abort_request(422, 'Invalid form value.');
        }
        $values[$field] = trim($value);
    }
    return $values;
}

function valid_text(string $value, int $maxLength, bool $required = true): bool
{
    return (!$required || $value !== '')
        && mb_check_encoding($value, 'UTF-8')
        && !str_contains($value, "\0")
        && mb_strlen($value, 'UTF-8') <= $maxLength;
}

function profile_errors(array $values): array
{
    $errors = [];
    if (!valid_text($values['first_name'], 50) || !valid_text($values['last_name'], 50)) {
        $errors[] = 'Enter a first and last name, each up to 50 characters.';
    }
    if (!valid_text($values['email'], 150) || !filter_var($values['email'], FILTER_VALIDATE_EMAIL)) {
        $errors[] = 'Enter a valid email address up to 150 characters.';
    }
    return $errors;
}

function form_errors(array $errors): void
{
    if ($errors === []) {
        return;
    }
    echo '<ul class="errors" role="alert">';
    foreach ($errors as $error) {
        echo '<li>' . e($error) . '</li>';
    }
    echo '</ul>';
}

function input_field(string $label, string $name, string|int|null $value, array $attributes = []): void
{
    echo '<label>' . e($label) . '<input name="' . e($name) . '" value="' . e($value) . '"';
    foreach ($attributes as $attribute => $setting) {
        echo $setting === true ? ' ' . e($attribute) : ' ' . e($attribute) . '="' . e($setting) . '"';
    }
    echo '></label>';
}

function select_field(string $label, string $name, array $options, string|int|null $value, bool $required = true, string $emptyLabel = 'None'): void
{
    echo '<label>' . e($label) . '<select name="' . e($name) . '"' . ($required ? ' required' : '') . '>';
    echo '<option value="">' . e($required ? 'Select…' : $emptyLabel) . '</option>';
    foreach ($options as $id => $text) {
        echo '<option value="' . e($id) . '"' . ((string) $id === (string) $value ? ' selected' : '') . '>';
        echo e($text) . '</option>';
    }
    echo '</select></label>';
}

function named_options(string $statement): array
{
    return sql($statement)->fetchAll(PDO::FETCH_KEY_PAIR);
}

function delete_confirmation(string $name, string $cancelPath): void
{
    ?>
    <section class="admin-confirm" aria-label="Confirm deletion">
    <p>Delete <strong><?= e($name) ?></strong>?</p>
    <form method="post" class="actions">
        <?php csrf_field(); ?>
        <button class="danger" type="submit">Confirm deletion</button>
        <a href="<?= e(app_url($cancelPath)) ?>">Cancel</a>
    </form>
    </section>
    <?php
}
