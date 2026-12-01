<?php

include_once("config.php");

$id = $_GET['id'];

$sql = "DELETE FROM students WHERE id=:id";

$getStudents = $pdo->prepare($sql);
$getStudents->bindParam(':id', $id);

$getStudents->execute();

header('Location: index.php');
