// PEGAR NOME DO USUÁRIO DA SESSÃO (enviado pelo client.php)
let usuario = document.getElementById("usuario_logado").value;

// Controle de saída
let saiu = false;

// Elementos principais
const log = document.getElementById("log");
const WS_URL = document.getElementById("ws_url").value;

// Conexão WebSocket
const ws = new WebSocket(WS_URL);

// Gerador de IDs únicos para mensagens
function gerarId() {
    return "msg_" + Date.now() + "_" + Math.floor(Math.random() * 9999);
}

// Limpar log ao carregar
window.addEventListener("load", () => {
    log.innerHTML = "";
});

// Receber mensagens do servidor
ws.onmessage = (event) => {
    if (saiu) return;

    try {
        const dados = JSON.parse(event.data);

        // Confirmação de entrega
        if (dados.tipo === "entregue") {
            atualizarStatus(dados.id_msg, "✓✓");
            return;
        }

        // Confirmação de leitura
        if (dados.tipo === "lida") {
            atualizarStatus(dados.id_msg, "✓✓ azul");
            return;
        }

        // Mensagem normal recebida
        adicionarMensagem(dados.usuario, dados.mensagem, dados.data_hora, false, dados.id_msg);

        // Enviar confirmação de leitura
        ws.send(JSON.stringify({
            tipo: "lida",
            id_msg: dados.id_msg
        }));

    } catch (e) {
        console.log("Mensagem inválida recebida:", event.data);
    }
};

// Enviar mensagem
function enviar() {
    const texto = document.getElementById("msg").value.trim();
    if (texto === "") return;

    const id_msg = gerarId();

    ws.send(JSON.stringify({
        tipo: "mensagem",
        usuario: usuario,
        mensagem: texto,
        id_msg: id_msg
    }));

    // Criar data/hora local
    const agora = new Date();
    const dataHora = agora.toLocaleDateString("pt-BR") +
                     " às " +
                     agora.toLocaleTimeString("pt-BR", { hour: "2-digit", minute: "2-digit" });

    adicionarMensagem(usuario, texto, dataHora, true, id_msg);

    document.getElementById("msg").value = "";
}

// Exibir mensagem no chat
function adicionarMensagem(usuario, mensagem, dataHora, isVoce, id_msg) {
    const div = document.createElement("div");
    div.classList.add("msg", isVoce ? "msg-voce" : "msg-outro");
    div.id = id_msg;

    div.innerHTML = `
        <div class="linha1">${usuario}: ${mensagem}</div>
        <div class="linha2">
            ${dataHora}
            ${isVoce ? `<span class="status" id="status_${id_msg}">✓</span>` : ""}
        </div>
    `;

    log.appendChild(div);
    log.scrollTop = log.scrollHeight;
}

// Atualizar status da mensagem
function atualizarStatus(id_msg, status) {
    const el = document.getElementById("status_" + id_msg);
    if (!el) return;

    if (status === "✓✓") {
        el.textContent = "✓✓";
        el.style.color = "#999";
    }

    if (status === "✓✓ azul") {
        el.textContent = "✓✓";
        el.style.color = "#4fc3f7"; // azul estilo WhatsApp
    }
}

// Sair do chat
function sair() {
    saiu = true;

    log.innerHTML = "";

    if (ws.readyState === WebSocket.OPEN) {
        ws.close();
    }

    window.location.href = "../logout.php";
}