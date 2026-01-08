<?php
// MySQL Veritabanı Ayarları - XAMPP Varsayılanları
define('DB_HOST', 'localhost');
// Buradaki isim, phpMyAdmin'deki veritabanı adınızla eşleşmeli
define('DB_NAME', 'designer'); 
define('DB_USER', 'root'); 
define('DB_PASS', ''); 

global $pdo;

try {
    // PDO bağlantısı kuruluyor
    $dsn = "mysql:host=" . DB_HOST . ";dbname=" . DB_NAME . ";charset=utf8mb4";
    $options = [
        PDO::ATTR_ERRMODE             => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE  => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES    => false,
    ];
    $pdo = new PDO($dsn, DB_USER, DB_PASS, $options); 
} catch (\PDOException $e) {
    die("Veritabanı bağlantı hatası: " . $e->getMessage());
}