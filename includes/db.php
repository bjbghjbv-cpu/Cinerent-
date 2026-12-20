<?php
// Database connection (XAMPP defaults: root, no password). Import cinerent.sql first.
$conn = mysqli_connect('localhost', 'root', '', 'cinerent');
if (!$conn) {
    die('Database connection failed: ' . mysqli_connect_error());
}
mysqli_set_charset($conn, 'utf8mb4');
