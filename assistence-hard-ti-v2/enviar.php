<?php
declare(strict_types=1);
ini_set('display_errors', '0');
error_reporting(E_ALL);

header('Content-Type: application/json; charset=utf-8');

const EMAIL_DESTINO = 'contato@assistencehardti.com.br';
const EMAIL_REMETENTE = 'contato@assistencehardti.com.br';
const SERVICOS_PERMITIDOS = ['Web site', 'Web page', 'Hospedagem', 'App', 'Sistema'];
const MODO_TESTE_LOCAL = true;

function responder(int $status, bool $success, string $message, ?string $mode = null): void
{
    http_response_code($status);
    $payload = ['success' => $success, 'message' => $message];
    if ($mode !== null) {
        $payload['mode'] = $mode;
    }
    echo json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}

function receberTexto(string $campo, int $limite): string
{
    $valor = $_POST[$campo] ?? '';
    if (!is_string($valor)) {
        responder(422, false, 'Um dos campos recebidos possui formato inválido.');
    }

    $valor = trim($valor);
    $tamanho = function_exists('mb_strlen') ? mb_strlen($valor, 'UTF-8') : strlen($valor);
    if ($tamanho > $limite) {
        responder(422, false, 'Um dos campos ultrapassou o tamanho permitido.');
    }
    return $valor;
}

function ambienteLocal(): bool
{
    $host = strtolower((string)($_SERVER['HTTP_HOST'] ?? ''));
    return strpos($host, 'localhost') === 0
        || strpos($host, '127.0.0.1') === 0
        || strpos($host, '[::1]') === 0;
}

if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
    responder(405, false, 'Método não permitido.');
}

// Limite simples de tamanho
$contentLength = (int)($_SERVER['CONTENT_LENGTH'] ?? 0);
if ($contentLength > 20000) {
    responder(413, false, 'O formulário enviado é muito grande.');
}

// Campo-isca antispam: robôs costumam preencher, pessoas não veem.
$campoIsca = $_POST['company_site'] ?? '';
if (is_string($campoIsca) && trim($campoIsca) !== '') {
    responder(200, true, 'Sua mensagem foi enviada com sucesso');
}

$nome = receberTexto('nome', 100);
$email = receberTexto('email', 254);
$telefone = receberTexto('telefone', 25);
$endereco = receberTexto('endereco', 180);

if ($nome === '' || $email === '' || $telefone === '' || $endereco === '') {
    responder(422, false, 'Preencha todos os campos obrigatórios.');
}
if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    responder(422, false, 'Informe um endereço de e-mail válido.');
}
if (!preg_match('/^[0-9()+\-.\s]{8,25}$/', $telefone)) {
    responder(422, false, 'Informe um telefone válido.');
}

$servicosRecebidos = $_POST['servicos'] ?? [];
if (!is_array($servicosRecebidos) || count($servicosRecebidos) < 1 || count($servicosRecebidos) > count(SERVICOS_PERMITIDOS)) {
    responder(422, false, 'Selecione pelo menos um serviço válido.');
}

$servicos = [];
foreach ($servicosRecebidos as $servico) {
    if (!is_string($servico) || !in_array($servico, SERVICOS_PERMITIDOS, true)) {
        responder(422, false, 'A lista de serviços contém uma opção inválida.');
    }
    $servicos[] = $servico;
}
$servicos = array_values(array_unique($servicos));

// Evita injeção de cabeçalhos
$emailReplyTo = str_replace(["\r", "\n"], '', $email);
$nomeCorpo = str_replace(["\r", "\n"], ' ', $nome);
$telefoneCorpo = str_replace(["\r", "\n"], ' ', $telefone);
$enderecoCorpo = str_replace(["\r", "\n"], ' ', $endereco);

$assunto = 'Nova solicitacao de contato - Assistence Hard TI';
$corpo = "Nova solicitacao recebida pelo site Assistence Hard TI\n\n"
    . "Nome: {$nomeCorpo}\n"
    . "E-mail: {$emailReplyTo}\n"
    . "Telefone: {$telefoneCorpo}\n"
    . "Endereco: {$enderecoCorpo}\n"
    . "Servicos de interesse: " . implode(', ', $servicos) . "\n";

// Teste em localhost: grava em arquivo em vez de enviar.
if (MODO_TESTE_LOCAL && ambienteLocal()) {
    @file_put_contents(
        __DIR__ . '/emails-teste.log',
        '[' . date('Y-m-d H:i:s') . "]\n" . $corpo . "\n---\n",
        FILE_APPEND | LOCK_EX
    );
    responder(200, true, 'Modo de teste: mensagem gravada em emails-teste.log, sem envio real.', 'local-test');
}

$cabecalhos = [
    'MIME-Version: 1.0',
    'Content-Type: text/plain; charset=UTF-8',
    'From: Assistence Hard TI <' . EMAIL_REMETENTE . '>',
    'Reply-To: ' . $emailReplyTo,
    'X-Mailer: PHP/' . PHP_VERSION,
];

$assuntoCodificado = '=?UTF-8?B?' . base64_encode($assunto) . '?=';

// O parâmetro -f informa o remetente ao servidor (muitas hospedagens exigem).
$enviado = mail(
    EMAIL_DESTINO,
    $assuntoCodificado,
    $corpo,
    implode("\r\n", $cabecalhos),
    '-f' . EMAIL_REMETENTE
);

if (!$enviado) {
    error_log('Falha no envio do formulário de contato da Assistence Hard TI.');
    responder(500, false, 'O servidor não conseguiu encaminhar sua solicitação. Tente novamente mais tarde.');
}

responder(200, true, 'Sua mensagem foi enviada com sucesso');