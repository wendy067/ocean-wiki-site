# Integração PHP do Clube do Oceano

O endpoint existente `api/apoiadores.php` grava inscrições na tabela `apoiadores_clube` do MySQL, criada pelo script `banco de dados.sql`. A página `Apoia-se.html` envia os dados ao endpoint; não há cobrança nem processamento de doações.

## Configuração

1. Publique o site em uma hospedagem com PHP 8.1+, MySQL e PDO MySQL habilitado. A validação de campos não depende da extensão `mbstring`. GitHub Pages, sozinho, não executa PHP.
2. Crie o banco pelo painel, selecione-o no phpMyAdmin e importe `banco de dados.sql`. O script não apaga bancos/tabelas nem inclui cadastros de demonstração.
3. Configure na hospedagem as variáveis `DB_HOST`, `DB_NAME`, `DB_USER`, `DB_PASSWORD`, `SITE_OPERATOR_NAME` e `PRIVACY_CONTACT_EMAIL`. Não coloque credenciais no JavaScript nem em arquivos públicos do repositório.
4. O formulário envia `POST` para `api/apoiadores.php` como formulário multipart. Os campos são `nome`, `email`, `telefone` (opcional), `aviso_privacidade` (obrigatório) e `consentimento` (opcional; no JSON, `true` apenas quando marcado). A API responde JSON; `201` indica que o cadastro foi salvo.
5. Revise `aviso-privacidade.php` com os dados do responsável. O endpoint não grava inscrições enquanto o nome e o contato de privacidade não estiverem configurados.

A API valida os campos no servidor, usa consulta preparada e não retorna detalhes internos do banco. CPF não é solicitado, e o campo de valor mensal é gravado como zero; não existe integração de pagamento ou envio de e-mails. Em um banco antigo, `CREATE TABLE IF NOT EXISTS` não migra a estrutura nem apaga registros existentes; faça backup e revise os dados antigos antes de usar em produção. O seed de espécies associa grupos por slug e ignora espécies já existentes.
