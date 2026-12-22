<?php
require __DIR__ . '/../includes/bootstrap.php';
require __DIR__ . '/../includes/photos.php';
require __DIR__ . '/../includes/image-import.php';

require_admin();
$adminPage = true;
if (is_post()) {
    $action = $_POST['action'] ?? '';
    $jobId = null;
    if ($action === 'job') {
        $jobId = positive_id($_POST['job_id'] ?? null);
        if ($jobId === false) {
            abort_request(422, 'Invalid image job.');
        }
    } elseif ($action !== 'next') {
        abort_request(422, 'Invalid import action.');
    }

    $ajax = ($_SERVER['HTTP_ACCEPT'] ?? '') === 'application/json';
    session_write_close();
    $result = import_job($jobId);
    if ($ajax) {
        json_response($result);
    }
    session_start();
    flash($result['message']);
    redirect('admin/imports.php');
}
read_only();
$jobs = sql(
    "SELECT j.*, v.brand, v.model, v.trim_level, v.is_demo,
            (j.status = 'Processing' AND j.updated_at < NOW() - INTERVAL 10 MINUTE) AS stalled
     FROM image_import_jobs j JOIN vehicle_catalog v ON v.id = j.vehicle_id ORDER BY j.id"
)->fetchAll();
$title = 'Demonstration image imports';
$importScript = true;
require __DIR__ . '/../includes/header.php';
?>
<p>Imports look for licensed Wikimedia Commons photographs for demonstration vehicles.</p>
<form method="post" id="import-pending" class="admin-toolbar actions">
    <?php csrf_field(); ?>
    <input type="hidden" name="action" value="next">
    <button class="button-primary" type="submit">Process pending jobs</button>
    <a href="<?= e(app_url('admin/imports.php')) ?>">Refresh status</a>
</form>
<p id="import-progress" role="status"></p>
<?php if (!$jobs): ?>
    <p>No import jobs have been scheduled.</p>
<?php else: ?>
    <div class="table-scroll" tabindex="0" role="region" aria-label="Image import jobs">
        <table>
            <thead><tr>
                <th scope="col">Vehicle and search</th><th scope="col">Status</th><th scope="col">Attempts</th>
                <th scope="col">Completed at</th><th scope="col">Last error</th><th scope="col">Actions</th>
            </tr></thead>
            <tbody>
            <?php foreach ($jobs as $job): ?>
                <tr>
                    <th scope="row">
                        <a href="<?= e(app_url('admin/photos.php?id=' . $job['vehicle_id'])) ?>">
                            <?= e(trim($job['brand'] . ' ' . $job['model'] . ' ' . ($job['trim_level'] ?? ''))) ?>
                        </a>
                        <small class="inventory-label"><?= e($job['search_query']) ?></small>
                    </th>
                    <td><span class="status status--<?= e(strtolower($job['status'])) ?>"><?= e($job['status']) ?><?= $job['stalled'] ? ' (stalled)' : '' ?></span></td>
                    <td><?= e($job['attempts']) ?></td>
                    <td><?= e($job['completed_at'] ?? '—') ?></td>
                    <td><?= e($job['last_error'] ?? '—') ?></td>
                    <td>
                    <?php if ($job['is_demo'] && ($job['stalled'] || in_array($job['status'], ['Pending', 'Failed'], true))): ?>
                        <form method="post">
                            <?php csrf_field(); ?>
                            <input type="hidden" name="job_id" value="<?= e($job['id']) ?>">
                            <button type="submit" name="action" value="job"><?= $job['status'] === 'Pending' ? 'Run' : 'Retry' ?></button>
                        </form>
                    <?php elseif (!$job['is_demo']): ?>
                        Dealership stock
                    <?php endif; ?>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
<?php endif; ?>
<?php require __DIR__ . '/../includes/footer.php'; ?>
