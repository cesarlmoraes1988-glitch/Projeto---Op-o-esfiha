<?php
// ============================================
// Conexão com o Banco de Dados
// ============================================

$host = 'localhost';
$dbname = 'esfiharia_fidelidade';
$usuario = 'root';
$senha = ''; // padrão do XAMPP é vazio

try {
    $pdo = new PDO(
        "mysql:host={$host};dbname={$dbname};charset=utf8mb4",
        $usuario,
        $senha,
        [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        ]
    );
} catch (PDOException $e) {
    die('Erro ao conectar ao banco de dados: ' . $e->getMessage());
}
