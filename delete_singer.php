<?php
session_start();
require_once 'db.php';

if (!isset($_SESSION['admin_logged_in'])) {
    header('Location: admin_login.php');
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $singer_id = $_POST['singer_id'];
    
    $database = new Database();
    $db = $database->getConnection();
    
    $query = "DELETE FROM singers WHERE id = :id";
    $stmt = $db->prepare($query);
    $stmt->bindParam(':id', $singer_id);
    $stmt->execute();
}

header('Location: ' . $_SERVER['HTTP_REFERER']);
exit;
?>