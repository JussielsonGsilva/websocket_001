<?php
$mysqli = new mysqli("localhost", "root", "", "websocket_db");

if ($mysqli->connect_error) {
    die("Erro: " . $mysqli->connect_error);
}

$email = $_POST['email'];
$senha = $_POST['senha'];

$stmt = $mysqli->prepare("SELECT id, nome, senha FROM usuarios WHERE email = ?");
$stmt->bind_param("s", $email);
$stmt->execute();
$stmt->store_result();

session_start();

if ($stmt->num_rows == 1) {
    $stmt->bind_result($id, $nome, $hash);
    $stmt->fetch();

    if (password_verify($senha, $hash)) {
        $_SESSION['usuario'] = $nome;
        echo $nome; // imprime APENAS UMA VEZ
        exit;
    }
}

echo "ERRO";
exit;