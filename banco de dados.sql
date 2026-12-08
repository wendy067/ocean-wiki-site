-- Execute selecionando previamente o banco criado pelo painel da hospedagem.
-- O script não apaga bancos/tabelas, nem cria usuários ou credenciais.
-- O catálogo de espécies é apenas dado de referência; o formulário usa a API PHP.

-- 1. DDL - CRIAÇÃO DAS TABELAS
CREATE TABLE IF NOT EXISTS grupos_marinhos (
  id_grupo INT AUTO_INCREMENT PRIMARY KEY,
  slug VARCHAR(30) NOT NULL UNIQUE,
  nome_grupo VARCHAR(60) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS especies (
  id_especie INT AUTO_INCREMENT PRIMARY KEY,
  nome_popular VARCHAR(100) NOT NULL,
  nome_cientifico VARCHAR(120) NOT NULL UNIQUE,
  descricao TEXT NOT NULL,
  habitat VARCHAR(200) NOT NULL,
  dieta VARCHAR(150) NOT NULL,
  risco_extincao ENUM('BAIXO', 'MODERADO', 'AMEACADO') DEFAULT 'BAIXO',
  id_grupo INT NOT NULL,
  CONSTRAINT fk_especie_grupo
    FOREIGN KEY (id_grupo) REFERENCES grupos_marinhos(id_grupo)
    ON UPDATE CASCADE
    ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS apoiadores_clube (
  id_apoiador INT AUTO_INCREMENT PRIMARY KEY,
  nome_completo VARCHAR(100) NOT NULL,
  email VARCHAR(150) NOT NULL UNIQUE,
  telefone VARCHAR(20),
  valor_mensal DECIMAL(8, 2) NOT NULL DEFAULT 0.00,
  aceitou_novidades BOOLEAN NOT NULL DEFAULT FALSE,
  data_inscricao DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT chk_valor_positivo CHECK (valor_mensal >= 0)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- 2. DML - DADOS DE REFERÊNCIA DO CATÁLOGO (sem dados pessoais)
INSERT IGNORE INTO grupos_marinhos (slug, nome_grupo) VALUES
  ('mamiferos', 'Mamíferos'),
  ('peixes', 'Peixes'),
  ('repteis', 'Répteis'),
  ('invertebrados', 'Invertebrados'),
  ('aves', 'Aves marinhas');

INSERT IGNORE INTO especies
  (nome_popular, nome_cientifico, descricao, habitat, dieta, risco_extincao, id_grupo)
SELECT
  seed.nome_popular,
  seed.nome_cientifico,
  seed.descricao,
  seed.habitat,
  seed.dieta,
  seed.risco_extincao,
  grupo.id_grupo
FROM (
  SELECT 'Baleia-azul' AS nome_popular, 'Balaenoptera musculus' AS nome_cientifico,
    'Maior animal conhecido do planeta.' AS descricao, 'Oceanos de todo o mundo.' AS habitat,
    'Principalmente krill.' AS dieta, 'AMEACADO' AS risco_extincao, 'mamiferos' AS slug
  UNION ALL
  SELECT 'Tubarão-baleia', 'Rhincodon typus',
    'Maior peixe do mundo, alimenta-se por filtração.', 'Águas tropicais e subtropicais.',
    'Plâncton e pequenos peixes.', 'AMEACADO', 'peixes'
  UNION ALL
  SELECT 'Tartaruga-de-pente', 'Eretmochelys imbricata',
    'Bico estreito para alcançar frestas de recifes.', 'Recifes tropicais e praias de desova.',
    'Esponjas e invertebrados.', 'AMEACADO', 'repteis'
  UNION ALL
  SELECT 'Polvo-comum', 'Octopus vulgaris',
    'Tem oito braços e muda de cor e textura.', 'Recifes e fundos rochosos.',
    'Crustáceos e moluscos.', 'BAIXO', 'invertebrados'
  UNION ALL
  SELECT 'Pinguim-imperador', 'Aptenodytes forsteri',
    'Maior espécie de pinguim, suporta o frio antártico.', 'Gelo e águas costeiras da Antártida.',
    'Peixes, krill e lulas.', 'MODERADO', 'aves'
) AS seed
JOIN grupos_marinhos AS grupo ON grupo.slug = seed.slug;


-- 3. DQL - CONSULTAS E RELATÓRIOS
SELECT
  e.id_especie,
  e.nome_popular,
  e.nome_cientifico,
  g.nome_grupo AS categoria,
  e.habitat,
  e.dieta,
  e.risco_extincao
FROM especies e
JOIN grupos_marinhos g ON e.id_grupo = g.id_grupo;

SELECT e.nome_popular, e.nome_cientifico, e.dieta
FROM especies AS e
JOIN grupos_marinhos AS g ON g.id_grupo = e.id_grupo
WHERE e.risco_extincao = 'AMEACADO'
  AND g.slug IN ('mamiferos', 'peixes', 'repteis')
ORDER BY e.nome_popular ASC;

SELECT 
  g.nome_grupo,
  COUNT(e.id_especie) AS total_especies
FROM grupos_marinhos g
LEFT JOIN especies e ON g.id_grupo = e.id_grupo
GROUP BY g.id_grupo, g.nome_grupo
HAVING COUNT(e.id_especie) >= 1
ORDER BY total_especies DESC;

-- Relatório agregado, sem expor nomes ou endereços de e-mail.
SELECT
  COUNT(*) AS total_apoiadores,
  SUM(aceitou_novidades) AS inscritos_em_novidades
FROM apoiadores_clube;
