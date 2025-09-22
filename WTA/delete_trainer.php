<?php
session_start();
require_once __DIR__ . '/app/config.php';

$id = $_GET['id'] ?? null;
if($id){
    $stmt = $pdo->prepare("DELETE FROM trainers WHERE id = ?");
    $stmt->execute([$id]);
}

header('Location: trainers.php');
exit();
