<?php
header("Content-Type: application/json; charset=utf-8");

$mysqli = new mysqli("localhost", "root", "", "websocket_db");

if ($mysqli->connect_error) {
    die(json_encode(["erro" => "Falha na conexão com MySQL"]));
}

$result = $mysqli->query("
    SELECT usuario, mensagem, DATE_FORMAT(data_envio, '%d/%m/%Y às %H:%i') AS data_hora
    FROM mensagens
    ORDER BY id ASC
");

$mensagens = [];

while ($row = $result->fetch_assoc()) {
    $mensagens[] = $row;
}

echo json_encode($mensagens);