<?php
/**
 * API de inscrição no Clube do Oceano.
 *
 * Configure no servidor as variáveis de ambiente:
 *   DB_HOST, DB_NAME, DB_USER e DB_PASSWORD
 *
 * Espera POST com JSON (ou formulário URL-encoded) contendo:
 *   nome, email, cpf (opcional), telefone (opcional), consentimento
 */
declare(strict_types=1);

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');

function responder(int $status, array $dados): never
{
    http_response_code($status);
    echo json_encode($dados, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}

if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
    header('Allow: POST');
    responder(405, ['ok' => false, 'mensagem' => 'Método não permitido.']);
}

$tipoConteudo = strtolower(trim(explode(';', $_SERVER['CONTENT_TYPE'] ?? '')[0]));
if ($tipoConteudo === 'application/json') {
    $entrada = json_decode(file_get_contents('php://input') ?: '', true);
    if (!is_array($entrada)) {
        responder(400, ['ok' => false, 'mensagem' => 'O conteúdo enviado não é um JSON válido.']);
    }
} else {
    $entrada = $_POST;
}

$nome = trim((string)($entrada['nome'] ?? ''));
$email = trim((string)($entrada['email'] ?? ''));
$cpf = trim((string)($entrada['cpf'] ?? ''));
$telefone = trim((string)($entrada['telefone'] ?? ''));
$consentimento = filter_var($entrada['consentimento'] ?? false, FILTER_VALIDATE_BOOLEAN);

if ($nome === '' || mb_strlen($nome) > 100) {
    responder(422, ['ok' => false, 'mensagem' => 'Informe seu nome (até 100 caracteres).']);
}
if (!filter_var($email, FILTER_VALIDATE_EMAIL) || mb_strlen($email) > 150) {
    responder(422, ['ok' => false, 'mensagem' => 'Informe um endereço de e-mail válido.']);
}
if ($cpf !== '' && mb_strlen($cpf) > 14) {
    responder(422, ['ok' => false, 'mensagem' => 'O CPF deve ter no máximo 14 caracteres.']);
}
if ($telefone !== '' && mb_strlen($telefone) > 20) {
    responder(422, ['ok' => false, 'mensagem' => 'O telefone deve ter no máximo 20 caracteres.']);
}
if (!$consentimento) {
    responder(422, ['ok' => false, 'mensagem' => 'É necessário aceitar o consentimento para concluir a inscrição.']);
}

$host = getenv('DB_HOST') ?: 'localhost';
$database = getenv('DB_NAME') ?: 'mare_de_conhecimento';
$user = getenv('DB_USER');
$password = getenv('DB_PASSWORD');

if (!$user || $password === false) {
    error_log('Ocean Wiki: as variáveis DB_USER e DB_PASSWORD não estão configuradas.');
    responder(500, ['ok' => false, 'mensagem' => 'O serviço de inscrição está temporariamente indisponível.']);
}

try {
    $pdo = new PDO(
        "mysql:host={$host};dbname={$database};charset=utf8mb4",
        $user,
        $password,
        [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false,
        ]
    );

    $sql = 'INSERT INTO apoiadores_clube
                (nome_completo, email, cpf, telefone, aceitou_novidades)
            VALUES
                (:nome, :email, :cpf, :telefone, :consentimento)';
    $stmt = $pdo->prepare($sql);
    $stmt->execute([
        ':nome' => $nome,
        ':email' => $email,
        ':cpf' => $cpf !== '' ? $cpf : null,
        ':telefone' => $telefone !== '' ? $telefone : null,
        ':consentimento' => 1,
    ]);

    responder(201, ['ok' => true, 'mensagem' => 'Inscrição registrada com sucesso.']);
} catch (PDOException $erro) {
    // A tabela define e-mail único; não exponha detalhes da conexão nem do banco ao visitante.
    if ($erro->getCode() === '23000') {
        responder(409, ['ok' => false, 'mensagem' => 'Este e-mail já possui uma inscrição.']);
    }
    error_log('Ocean Wiki: falha ao gravar inscrição no banco de dados.');
    responder(500, ['ok' => false, 'mensagem' => 'Não foi possível registrar sua inscrição agora. Tente novamente mais tarde.']);
}
