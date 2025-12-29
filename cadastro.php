<?php
$mysqli = new mysqli("localhost", "root", "", "websocket_db");


if ($mysqli->connect_error) {
    die("Erro: " . $mysqli->connect_error);
}

$nome = $_POST['nome'];
$email = $_POST['email'];
$senha = password_hash($_POST['senha'], PASSWORD_DEFAULT);

$stmt = $mysqli->prepare("INSERT INTO usuarios (nome, email, senha) VALUES (?, ?, ?)");
$stmt->bind_param("sss", $nome, $email, $senha);

if ($stmt->execute()) {
    echo "OK";
} else {
    echo "ERRO";
}