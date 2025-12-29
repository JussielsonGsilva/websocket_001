<?php

session_start();

$mysqli = new mysqli("localhost", "root", "", "websocket_db");

if ($mysqli->connect_error) {
    die("Erro ao conectar ao MySQL: " . $mysqli->connect_error);
}

date_default_timezone_set('America/Sao_Paulo');

$host = "0.0.0.0";
$port = 8080;

$null = NULL;
$clients = [];

$socket = socket_create(AF_INET, SOCK_STREAM, SOL_TCP);
socket_set_option($socket, SOL_SOCKET, SO_REUSEADDR, 1);
socket_bind($socket, $host, $port);
socket_listen($socket);

echo "Servidor WebSocket iniciado em ws://$host:$port\n";

while (true) {

    $changed = $clients;
    $changed[] = $socket;

    socket_select($changed, $null, $null, 0, 10);

    if (in_array($socket, $changed)) {
        $client = socket_accept($socket);
        $clients[] = $client;

        $header = socket_read($client, 1024);
        perform_handshaking($header, $client, $host, $port);

        echo "Novo cliente conectado\n";

        $found_socket = array_search($socket, $changed);
        unset($changed[$found_socket]);
    }

    foreach ($changed as $client) {
        $data = @socket_recv($client, $buf, 2048, 0);

        if ($data === false || $data === 0) {
            $index = array_search($client, $clients);
            if ($index !== false) unset($clients[$index]);
            socket_close($client);
            echo "Cliente desconectado\n";
            continue;
        }

        $opcode = ord($buf[0]) & 0x0F;
        if ($opcode !== 1) continue;

        $msg = unmask($buf);

        if (!mb_check_encoding($msg, 'UTF-8')) continue;
        if (trim($msg) === "") continue;

        echo "Mensagem recebida: $msg\n";

        $data = json_decode($msg, true);
        // Pega o usuário da sessão PHP
        $usuario = $data['usuario'] ?? 'Desconhecido';
        $mensagem = $data['mensagem'] ?? '';
        // Salvar no banco
        $stmt = $mysqli->prepare("
            INSERT INTO mensagens (usuario, mensagem, tipo, status) 
            VALUES (?, ?, 'texto', 'enviada')
        ");
        $stmt->bind_param("ss", $usuario, $mensagem);
        $stmt->execute();
        $stmt->close();

        // Criar JSON com data/hora
        $json = json_encode([
            "usuario" => $usuario,
            "mensagem" => $mensagem,
            "data_hora" => date("d/m/Y \\à\\s H:i")
        ]);

        foreach ($clients as $send_client) {
            if ($send_client !== $client) { // não enviar para quem enviou
                send_message(mask($json), $send_client);
            }
        }
    }
}

function unmask($payload)
{
    $length = ord($payload[1]) & 127;

    if ($length == 126) {
        $masks = substr($payload, 4, 4);
        $data = substr($payload, 8);
    } elseif ($length == 127) {
        $masks = substr($payload, 10, 4);
        $data = substr($payload, 14);
    } else {
        $masks = substr($payload, 2, 4);
        $data = substr($payload, 6);
    }

    $text = "";
    for ($i = 0; $i < strlen($data); ++$i) {
        $text .= $data[$i] ^ $masks[$i % 4];
    }
    return $text;
}

function mask($text)
{
    $b1 = 0x81;
    $length = strlen($text);

    if ($length <= 125) {
        return chr($b1) . chr($length) . $text;
    } elseif ($length <= 65535) {
        return chr($b1) . chr(126) . pack("n", $length) . $text;
    } else {
        return chr($b1) . chr(127) . pack("xxxxN", $length) . $text;
    }
}

function send_message($msg, $client)
{
    socket_write($client, $msg, strlen($msg));
}

function perform_handshaking($header, $client, $host, $port)
{
    $headers = [];
    $lines = preg_split("/\r\n/", $header);

    foreach ($lines as $line) {
        $line = chop($line);
        if (preg_match('/\A(\S+): (.*)\z/', $line, $matches)) {
            $headers[$matches[1]] = $matches[2];
        }
    }

    $secKey = $headers['Sec-WebSocket-Key'] ?? null;

    if (!$secKey) {
        socket_close($client);
        return;
    }

    $secAccept = base64_encode(
        pack('H*', sha1($secKey . "258EAFA5-E914-47DA-95CA-C5AB0DC85B11"))
    );

    $upgrade = "HTTP/1.1 101 Switching Protocols\r\n" .
        "Upgrade: websocket\r\n" .
        "Connection: Upgrade\r\n" .
        "Sec-WebSocket-Accept: $secAccept\r\n\r\n";

    socket_write($client, $upgrade, strlen($upgrade));
}
?>