<?php
/**
 * API de inscrição no Clube do Oceano.
 *
 * Configure no servidor as variáveis de ambiente:
 *   DB_HOST, DB_NAME, DB_USER, DB_PASSWORD, SITE_OPERATOR_NAME e PRIVACY_CONTACT_EMAIL
 *
 * Espera POST com JSON ou formulário contendo nome, email, aviso_privacidade,
 * consentimento opcional e telefone opcional.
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

foreach (['nome', 'email', 'telefone'] as $campo) {
    if (isset($entrada[$campo]) && !is_string($entrada[$campo])) {
        responder(422, ['ok' => false, 'mensagem' => 'Os dados enviados não são válidos.']);
    }
}

$valorConsentimento = $entrada['consentimento'] ?? false;
if (
    (!is_bool($valorConsentimento) && !is_string($valorConsentimento) && !is_int($valorConsentimento))
    || (isset($entrada['aviso_privacidade'])
        && !is_bool($entrada['aviso_privacidade'])
        && !is_string($entrada['aviso_privacidade'])
        && !is_int($entrada['aviso_privacidade']))
) {
    responder(422, ['ok' => false, 'mensagem' => 'Os dados enviados não são válidos.']);
}

$nome = trim($entrada['nome'] ?? '');
$email = trim($entrada['email'] ?? '');
$telefone = trim($entrada['telefone'] ?? '');
$tamanhoNome = preg_match_all('/./us', $nome, $matches);
$consentimento = filter_var($valorConsentimento, FILTER_VALIDATE_BOOLEAN, FILTER_NULL_ON_FAILURE);
$avisoAceito = filter_var($entrada['aviso_privacidade'] ?? false, FILTER_VALIDATE_BOOLEAN);

if ($tamanhoNome === false || $tamanhoNome < 2 || $tamanhoNome > 100 || preg_match('/[\x00-\x1F\x7F]/', $nome)) {
    responder(422, ['ok' => false, 'mensagem' => 'Informe seu nome (até 100 caracteres).']);
}
if (strlen($email) > 150 || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
    responder(422, ['ok' => false, 'mensagem' => 'Informe um endereço de e-mail válido.']);
}
if (
    strlen($telefone) > 20
    || ($telefone !== '' && !preg_match('/\A[0-9+\s().-]{8,20}\z/D', $telefone))
) {
    responder(422, ['ok' => false, 'mensagem' => 'Confira o telefone informado ou deixe o campo em branco.']);
}
if (!$avisoAceito) {
    responder(422, ['ok' => false, 'mensagem' => 'Leia e confirme o Aviso de Privacidade antes de enviar o cadastro.']);
}
if ($consentimento === null) {
    responder(422, ['ok' => false, 'mensagem' => 'A opção de receber novidades não é válida.']);
}

$responsavel = trim((string) (getenv('SITE_OPERATOR_NAME') ?: ''));
$contatoPrivacidade = getenv('PRIVACY_CONTACT_EMAIL');
if (
    !$responsavel
    || !$contatoPrivacidade
    || !filter_var($contatoPrivacidade, FILTER_VALIDATE_EMAIL)
) {
    error_log('Ocean Wiki: SITE_OPERATOR_NAME e PRIVACY_CONTACT_EMAIL precisam estar configurados.');
    responder(503, ['ok' => false, 'mensagem' => 'O serviço de inscrição está temporariamente indisponível.']);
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
                (nome_completo, email, telefone, valor_mensal, aceitou_novidades)
            VALUES
                (:nome, :email, :telefone, 0.00, :consentimento)';
    $stmt = $pdo->prepare($sql);
    $stmt->execute([
        ':nome' => $nome,
        ':email' => $email,
        ':telefone' => $telefone !== '' ? $telefone : null,
        ':consentimento' => $consentimento ? 1 : 0,
    ]);

    responder(201, ['ok' => true, 'mensagem' => 'Cadastro registrado. Nenhuma doação ou cobrança foi processada.']);
} catch (PDOException $erro) {
    // A tabela define e-mail único; não exponha detalhes da conexão nem do banco ao visitante.
    if ($erro->getCode() === '23000') {
        responder(409, ['ok' => false, 'mensagem' => 'Este e-mail já possui uma inscrição.']);
    }
    error_log('Ocean Wiki: falha ao gravar inscrição no banco de dados.');
    responder(500, ['ok' => false, 'mensagem' => 'Não foi possível registrar sua inscrição agora. Tente novamente mais tarde.']);
}
