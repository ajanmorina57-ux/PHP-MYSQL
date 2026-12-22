<?php
$adminPage = true;
$action = page_action(['list', 'add', 'edit', 'delete']);
$errors = [];
$name = '';
// The table is set by the two admin entry pages, never by request input.
if ($action === 'edit' || $action === 'delete') {
    $id = record_id();
    $entry = sql("SELECT id, name FROM $table WHERE id = ?", [$id])->fetch();
    if (!$entry) {
        abort_request(404, 'Record not found.');
    }
    $name = $entry['name'];
}

if ($action === 'list') {
    read_only();
    $items = sql("SELECT id, name FROM $table ORDER BY name")->fetchAll();
    $title = $listTitle;
} elseif ($action === 'delete') {
    $title = 'Delete ' . $itemLabel;
    if (is_post()) {
        try {
            sql("DELETE FROM $table WHERE id = ?", [$id]);
            flash(ucfirst($itemLabel) . ' deleted.');
            redirect($page);
        } catch (PDOException $error) {
            if (!database_error_is($error, 1451)) {
                throw $error;
            }
            $errors[] = $inUseMessage;
            http_response_code(409);
        }
    } else {
        read_only();
    }
} else {
    $title = ucfirst($action) . ' ' . $itemLabel;
    if (is_post()) {
        $name = post_values(['name'])['name'];
        if (!valid_text($name, $nameLimit)) {
            $errors[] = "Enter a name up to $nameLimit characters.";
        } else {
            try {
                if ($action === 'add') {
                    sql("INSERT INTO $table (name) VALUES (?)", [$name]);
                } else {
                    sql("UPDATE $table SET name = ? WHERE id = ?", [$name, $id]);
                }
                flash(ucfirst($itemLabel) . ' saved.');
                redirect($page);
            } catch (PDOException $error) {
                if (!database_error_is($error, 1062)) {
                    throw $error;
                }
                $errors[] = 'That name already exists.';
            }
        }
        http_response_code(422);
    } else {
        read_only();
    }
}

require __DIR__ . '/header.php';
form_errors($errors);
?>
<?php if ($action === 'list'): ?>
    <div class="admin-toolbar"><a class="button button-primary" href="<?= e(app_url($page . '?action=add')) ?>">Add <?= e($itemLabel) ?></a></div>
    <?php if ($items === []): ?>
        <p>No records found.</p>
    <?php else: ?>
        <div class="table-scroll" tabindex="0" role="region" aria-label="Management records">
            <table>
                <thead><tr><th scope="col">Name</th><th scope="col">Actions</th></tr></thead>
                <tbody>
                <?php foreach ($items as $item): ?>
                    <tr>
                        <th scope="row"><?= e($item['name']) ?></th>
                        <td><div class="actions">
                            <a href="<?= e(app_url($page . '?action=edit&id=' . $item['id'])) ?>">Edit</a>
                            <a href="<?= e(app_url($page . '?action=delete&id=' . $item['id'])) ?>">Delete</a>
                        </div></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
<?php elseif ($action === 'delete'): ?>
    <?php if ($table === 'vehicle_categories'): ?>
        <p>Deleting a category also clears it as the default category on car models.</p>
    <?php endif; ?>
    <?php delete_confirmation($name, $page); ?>
<?php else: ?>
    <form method="post" class="fields">
        <?php csrf_field(); ?>
        <?php input_field('Name', 'name', $name, ['required' => true, 'maxlength' => $nameLimit]); ?>
        <div class="actions">
            <button type="submit">Save</button>
            <a href="<?= e(app_url($page)) ?>">Cancel</a>
        </div>
    </form>
<?php endif; ?>
<?php require __DIR__ . '/footer.php'; ?>
