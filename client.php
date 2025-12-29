<?php
session_start();
if (!isset($_SESSION['usuario'])) {
    header("Location: index.html");
    exit;
}
$usuario = $_SESSION['usuario'];
?>

<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <title>Chat WebSocket Moderno</title>

    <style>
        body {
            margin: 0;
            padding: 0;
            background: #f0f2f5;
            font-family: Arial, sans-serif;
            display: flex;
            justify-content: center;
            align-items: center;
            height: 100vh;
        }

        .chat-container {
            width: 350px;
            height: 520px;
            background: #fff;
            border-radius: 12px;
            box-shadow: 0 4px 20px rgba(0,0,0,0.15);
            display: flex;
            flex-direction: column;
            overflow: hidden;
        }

        .chat-header {
            background: #4a76a8;
            color: white;
            padding: 15px;
            font-size: 18px;
            font-weight: bold;
            text-align: center;
        }

        #log {
            flex: 1;
            padding: 15px;
            overflow-y: auto;
            background: #e9edf1;
        }

        .msg {
            margin-bottom: 12px;
            max-width: 80%;
            padding: 10px 14px;
            border-radius: 12px;
            font-size: 14px;
            line-height: 1.4;
            display: inline-block;
            clear: both;
        }

        .msg-voce {
            background: #d1ffd1;
            float: right;
        }

        .msg-outro {
            background: #fff;
            float: left;
        }

        .msg .linha1 {
            font-weight: bold;
            margin-bottom: 4px;
        }

        .msg .linha2 {
            font-size: 11px;
            color: #555;
            margin-top: 4px;
        }

        .chat-input {
            display: flex;
            padding: 10px;
            background: #fff;
            border-top: 1px solid #ccc;
        }

        .chat-input input {
            flex: 1;
            padding: 10px;
            border-radius: 8px;
            border: 1px solid #ccc;
            font-size: 14px;
        }

        .chat-input button {
            margin-left: 10px;
            padding: 10px 15px;
            background: #4a76a8;
            color: white;
            border: none;
            border-radius: 8px;
            cursor: pointer;
            font-size: 14px;
        }

        .chat-input button:hover {
            background: #3b5f87;
        }

        #btn-sair {
            float: right;
            background: #d9534f;
            border: none;
            color: white;
            padding: 6px 10px;
            border-radius: 6px;
            cursor: pointer;
            font-size: 12px;
            margin-top: -3px;
        }

        #btn-sair:hover {
            background: #c9302c;
        }

    </style>
</head>
<body>

<div class="chat-container">

    <div class="chat-header" id="header-title">
        Bem vindo(a): <?php echo $usuario; ?>
        <button id="btn-sair" onclick="sair()">Sair</button>
    </div>



    <div id="log"></div>

    <div class="chat-input">
        <input type="text" id="msg" placeholder="Digite sua mensagem...">
        <button onclick="enviar()">Enviar</button>
    </div>

</div>

<script>
    // PEGAR NOME DO USUÁRIO DA URL
    const params = new URLSearchParams(window.location.search);
    let usuario = params.get("user") || "Desconhecido";
    let saiu = false; // controla se o usuário já saiu do chat

    const log = document.getElementById("log");
    const ws = new WebSocket("ws://localhost:8080");

    window.addEventListener("load", () => {
        const log = document.getElementById("log");
        if (log) {
            log.innerHTML = "";
        }
    });

    // CARREGAR HISTÓRICO
    // fetch("historico.php")
    //     .then(r => r.json())
    //     .then(dados => {
    //         dados.forEach(msg => {
    //             adicionarMensagem(msg.usuario, msg.mensagem, msg.data_hora, false);
    //         });
    //     });

    ws.onmessage = (event) => {
    // se o usuário já saiu, ignora qualquer mensagem recebida
        if (saiu) {
            return;
        }

        try {
            const dados = JSON.parse(event.data);
            adicionarMensagem(dados.usuario, dados.mensagem, dados.data_hora, false);
        } catch (e) {
            console.log("Mensagem inválida recebida:", event.data);
        }
    };

    function enviar() {
        const texto = document.getElementById("msg").value.trim();
        if (texto === "") return;

        ws.send(JSON.stringify({
            usuario: usuario,
            mensagem: texto
        }));


        // Criar data/hora local para exibir imediatamente
        const agora = new Date();
        const dataHora = agora.toLocaleDateString("pt-BR") +
                         " às " +
                         agora.toLocaleTimeString("pt-BR", { hour: "2-digit", minute: "2-digit" });

        adicionarMensagem(usuario, texto, dataHora, true);

        document.getElementById("msg").value = "";
    }

    function adicionarMensagem(usuario, mensagem, dataHora, isVoce) {
        const div = document.createElement("div");
        div.classList.add("msg");
        div.classList.add(isVoce ? "msg-voce" : "msg-outro");

        div.innerHTML = `
            <div class="linha1">${usuario}: ${mensagem}</div>
            <div class="linha2">${dataHora}</div>
        `;

        log.appendChild(div);
        log.scrollTop = log.scrollHeight;
    }

    function sair() {
        saiu = true; // marca que o usuário saiu

    // limpa o conteúdo do chat na tela
        const log = document.getElementById("log");
        if (log) {
            log.innerHTML = "";
        }
    // encerra a conexão WebSocket
        if (ws && ws.readyState === WebSocket.OPEN) {
            ws.close();
        }
    // redireciona para o logout
        window.location.href = "logout.php";
}

</script>

</body>
</html>