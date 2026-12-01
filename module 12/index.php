<?php
require 'config.php';

$sql = 'SELECT * FROM students';
$query = $pdo->prepare($sql);
$query->execute();
$students = $query->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Students</title>
    <style>
    :root {
        --bg-page: #f4f6f9;
        --bg-card: #ffffff;
        --bg-header: #1e293b;
        --text-header: #f8fafc;
        --text-primary: #1e293b;
        --text-secondary: #64748b;
        --border-color: #e2e8f0;
        --row-stripe: #f8fafc;
        --row-hover: #eff6ff;
        --accent: #3b82f6;
    }

    * {
        box-sizing: border-box;
        margin: 0;
        padding: 0;
    }

    body {
        font-family: 'Inter', -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif;
        background-color: var(--bg-page);
        color: var(--text-primary);
        padding: 48px 24px;
        line-height: 1.5;
    }

    h1 {
        max-width: 800px;
        margin: 0 auto 6px;
        font-size: 1.75rem;
        font-weight: 700;
        letter-spacing: -0.02em;
    }

    p {
        max-width: 800px;
        margin: 0 auto 24px;
        color: var(--text-secondary);
        font-size: 0.95rem;
    }

    table {
        width: 100%;
        max-width: 800px;
        margin: 0 auto;
        border-collapse: separate;
        border-spacing: 0;
        background-color: var(--bg-card);
        border: 1px solid var(--border-color);
        border-radius: 10px;
        overflow: hidden;
        box-shadow: 0 4px 16px rgba(15, 23, 42, 0.06);
    }

    th {
        background-color: var(--bg-header);
        color: var(--text-header);
        font-size: 0.78rem;
        font-weight: 600;
        text-transform: uppercase;
        letter-spacing: 0.06em;
        padding: 14px 18px;
        text-align: left;
    }

    td {
        padding: 14px 18px;
        font-size: 0.92rem;
        border-bottom: 1px solid var(--border-color);
        transition: background-color 0.15s ease;
    }

    tr:last-child td {
        border-bottom: none;
    }

    tr:not(:first-child):nth-child(odd) td {
        background-color: var(--row-stripe);
    }

    tr:not(:first-child):hover td {
        background-color: var(--row-hover);
    }

    td:first-child {
        font-weight: 600;
        color: var(--accent);
        width: 70px;
    }

    td:last-child {
        color: var(--text-secondary);
        font-family: ui-monospace, SFMono-Regular, Menlo, Monaco, Consolas, monospace;
        font-size: 0.86rem;
    }
    </style>
</head>
<body>
    <h1>Students</h1>
    <p>This page reads students from the MySQL database.</p>

    <table>
        <tr>
            <th>ID</th>
            <th>Username</th>
            <th>Name</th>
            <th>Surname</th>
            <th>Email</th>
            <th>Phone</th>
            <th>Enrollment Date</th>
            <th>Status</th>
        </tr>
        <?php foreach ($students as $student): ?>
            <tr>
                <td><?= htmlspecialchars((string) $student['id']) ?></td>
                <td><?= htmlspecialchars((string) $student['username']) ?></td>
                <td><?= htmlspecialchars((string) $student['name']) ?></td>
                <td><?= htmlspecialchars((string) $student['surname']) ?></td>
                <td><?= htmlspecialchars((string) $student['email']) ?></td>
                <td><?= htmlspecialchars((string) $student['phone']) ?></td>
                <td><?= htmlspecialchars((string) $student['enrollment_date']) ?></td>
                <td><?= htmlspecialchars((string) $student['status']) ?></td>
            </tr>
        <?php endforeach; ?>
    </table>

    <?php if (empty($students)): ?>
        <p>No students found.</p>
    <?php endif; ?>
</body>
</html>
