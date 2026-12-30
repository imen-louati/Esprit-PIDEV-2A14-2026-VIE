<?php
// Si tu as déjà un fichier de connexion PDO, garde le tien et adapte les require.
$pdo = new PDO(
    'mysql:host=localhost;dbname=NOM_DE_TA_BASE;charset=utf8mb4',
    'root',
    '',
    [
        PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES   => false,
    ]
);
