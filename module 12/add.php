<?php

require 'config.php';

$message = '';

if (isset($_POST['submit'])) {
    $username = trim($_POST['username'] ?? '');
    $name = trim($_POST['name'] ?? '');
    $surname = trim($_POST['surname'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $phone = trim($_POST['phone'] ?? '');
    $enrollment_date = trim($_POST['enrollment_date'] ?? '');
    $status = trim($_POST['status'] ?? '');

    if ($username === '' || $name === '' || $surname === '' || $email === '' || $phone === '' || $enrollment_date === '' || $status === '') {
        $message = "Please fill in all fields.";
    } else {
        try {
            $sql = "INSERT INTO students (username, name, surname, email, phone, enrollment_date, status) VALUES (:username, :name, :surname, :email, :phone, :enrollment_date, :status)";
            $sqlQuery = $pdo->prepare($sql);

            $sqlQuery->bindParam(':username', $username);
            $sqlQuery->bindParam(':name', $name);
            $sqlQuery->bindParam(':surname', $surname);
            $sqlQuery->bindParam(':email', $email);
            $sqlQuery->bindParam(':phone', $phone);
            $sqlQuery->bindParam(':enrollment_date', $enrollment_date);
            $sqlQuery->bindParam(':status', $status);

            $sqlQuery->execute();

            $message = "Data added successfully...";
        } catch (PDOException $e) {
            $message = "Error: " . $e->getMessage();
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Add Student</title>
</head>
<body>


    <form action="add.php" method="POST">
        <input type="text" name="username" placeholder="Username" required>
        <input type="text" name="name" placeholder="Name" required>
        <input type="text" name="surname" placeholder="Surname" required>
        <input type="email" name="email" placeholder="Email" required>
        <input type="tel" name="phone" placeholder="Phone" required>
        <input type="date" name="enrollment_date" placeholder="Enrollment Date" required>
        <input type="text" name="status" placeholder="Status" required>
        <input type="submit" name="submit" value="Add">
    </form>

    <p><a href="index.php">View Students</a></p>
</body>
</html>
