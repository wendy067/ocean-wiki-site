# Integração PHP do Clube do Oceano

O arquivo `api/apoiadores.php` grava inscrições na tabela `apoiadores_clube` do MySQL, criada pelo script `banco de dados.sql`.

## Configuração

1. Publique o site em uma hospedagem com PHP 8+, MySQL e a extensão PDO MySQL habilitada. GitHub Pages, sozinho, não executa PHP.
2. Importe o SQL do projeto no MySQL.
3. Configure as variáveis de ambiente `DB_HOST`, `DB_NAME`, `DB_USER` e `DB_PASSWORD` na hospedagem. Não coloque credenciais no JavaScript nem em arquivos públicos do repositório.
4. A página de inscrição deve enviar um `POST` para `api/apoiadores.php`, com `Content-Type: application/json` e os campos `nome`, `email`, `cpf` (opcional), `telefone` (opcional) e `consentimento` (`true` somente após o usuário marcar a caixa). A API responde JSON; `201` indica sucesso.

A API usa consulta preparada, valida os campos no servidor e não retorna detalhes internos do banco. Antes de coletar dados pessoais em produção, publique uma política de privacidade, limite o acesso aos dados e confirme que o consentimento e o período de retenção estão adequados ao projeto.
