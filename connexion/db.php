<?php
    $host = 'localhost';
    $dbname = 'restaurant';
    $username = 'root';
    $password = '';
    $conn = new mysqli($host, $username, $password, $dbname);
    if ($conn->connect_error) {
        echo "erreur!: {$conn->connect_error}";
    }
?>