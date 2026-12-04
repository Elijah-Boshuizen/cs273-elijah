<?php // db.php
$dsn = 'mysql:host=localhost;dbname=PokemonData;charset=utf8mb4';
$pdo = new PDO($dsn, 'root', '1234', [
PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
PDO::ATTR_EMULATE_PREPARES => false,
]);
