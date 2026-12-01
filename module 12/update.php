<?php

include_once('config.php');

if(isset($_POST['update']))
{
    $id = $_POST['id'];
    $username = $_POST['username'];
    $name = $_POST['name'];
    $surname = $_POST['surname'];
    $email = $_POST['email'];
    $enrollment_date = $_POST['enrollment_date'];
    $status = $_POST['status'];

    $sql = "UPDATE students SET username=:username, name=:name, surname=:surname, email=:email, enrollment_date=:enrollment_date, status=:status WHERE id=:id";
    $prep = $pdo->prepare($sql);
    $prep->bindParam(':id', $id);
    $prep->bindParam(':username', $username);
    $prep->bindParam(':name', $name);
    $prep->bindParam(':surname', $surname);
    $prep->bindParam(':email', $email);
    $prep->bindParam(':enrollment_date', $enrollment_date);
    $prep->bindParam(':status', $status);

    $prep->execute();

    header("Location: index.php");
}


?>
