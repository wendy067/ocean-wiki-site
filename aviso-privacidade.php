<?php
declare(strict_types=1);

$responsavel = trim((string) (getenv('SITE_OPERATOR_NAME') ?: ''));
$contato = trim((string) (getenv('PRIVACY_CONTACT_EMAIL') ?: ''));
$contatoValido = $contato !== '' && filter_var($contato, FILTER_VALIDATE_EMAIL);
$avisoConfigurado = $responsavel !== '' && $contatoValido;
$responsavelSeguro = htmlspecialchars($responsavel ?: 'não informado', ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
$contatoSeguro = htmlspecialchars($contato, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Aviso de Privacidade | Ocean Wiki</title>
  <link rel="stylesheet" href="styles.css">
</head>
<body>
  <header class="site-header">
    <nav class="nav-wrap" aria-label="Navegação principal">
      <a class="brand" href="index.html" aria-label="Ocean Wiki, início">
        <span class="brand-mark" aria-hidden="true">〰</span>
        <span>Ocean Wiki</span>
      </a>
      <div class="nav-links">
        <a href="index.html">Início</a>
        <a href="Descubra.html">Explore</a>
        <a href="Apoia-se.html">Como apoiar</a>
      </div>
    </nav>
  </header>
  <main class="content">
    <section class="community-card" aria-labelledby="privacy-title">
      <p class="eyebrow">Seus dados, com transparência</p>
      <h1 id="privacy-title">Aviso de Privacidade</h1>
      <?php if (!$avisoConfigurado): ?>
        <p role="status">Este aviso ainda precisa dos dados do responsável e do contato de privacidade antes de aceitar cadastros.</p>
      <?php endif; ?>
      <p><strong>Responsável pelo cadastro:</strong> <?= $responsavelSeguro ?>.</p>
      <h2>Quais dados são usados</h2>
      <p>O formulário solicita nome e e-mail; telefone é opcional. Não solicitamos CPF e este cadastro não processa pagamentos.</p>
      <h2>Para que usamos os dados</h2>
      <p>Usamos os dados para registrar e administrar sua inscrição no Clube do Oceano. A autorização para contato com novidades por e-mail é opcional e só será registrada se você marcar essa opção. O envio de mensagens depende da configuração de um serviço de e-mail.</p>
      <h2>Armazenamento e solicitações</h2>
      <p>Os dados do cadastro são armazenados no banco MySQL configurado pelo responsável na hospedagem. Eles são mantidos enquanto a inscrição estiver ativa. Para pedir acesso, correção ou exclusão dos dados, ou para cancelar o recebimento de novidades, entre em contato:</p>
      <?php if ($contatoValido): ?>
        <p><a href="mailto:<?= $contatoSeguro ?>"><?= $contatoSeguro ?></a></p>
      <?php else: ?>
        <p>O endereço de contato ainda não foi configurado.</p>
      <?php endif; ?>
      <p>O responsável deve revisar este aviso, confirmar as práticas de retenção e garantir que os dados de contato estejam corretos antes de publicar o formulário.</p>
      <a class="surprise-button" href="Apoia-se.html#missao">Voltar ao formulário</a>
    </section>
  </main>
  <footer class="site-footer">
    <p><strong>Ocean Wiki</strong> — educação e conservação da vida marinha.</p>
  </footer>
</body>
</html>
