-- Dados de teste para o ambiente LOCAL (não rodar em produção).
-- Pode ser executado mais de uma vez: recria os mesmos registros.
--
-- Pré-requisitos: database/portal_participante.sql e database/presenca_status_numerico.sql
--
-- Acessos:
--   Administrador ........ /admin/login   usuário: admin          senha: admin
--   Participante ......... /portal/login  registro: participante  senha: participante   (Lucas Andrade Teste)

BEGIN;

-- Bancos carregados por versões anteriores deste script usavam o registro 2026001 para o Lucas
UPDATE "Presenca" SET matricula = 'participante' WHERE matricula = '2026001'
    AND NOT EXISTS (SELECT 1 FROM "Participante" WHERE matricula = 'participante');
UPDATE "Participante" SET matricula = 'participante' WHERE matricula = '2026001'
    AND NOT EXISTS (SELECT 1 FROM "Participante" WHERE matricula = 'participante');

-- ---------------------------------------------------------------- Grupos
INSERT INTO "Grupo" (descricao)
SELECT d FROM (VALUES ('Grupo Aventura'), ('Grupo Exploradores'), ('Grupo Pioneiros')) v(d)
WHERE NOT EXISTS (SELECT 1 FROM "Grupo" g WHERE g.descricao = v.d);

-- ---------------------------------------------------------------- Participantes
INSERT INTO "Participante" (nome, matricula, "grupoId", idade)
SELECT v.nome, v.matricula, g.id, v.idade
FROM (VALUES
    ('Lucas Andrade Teste',     'participante', 'Grupo Aventura',     12),
    ('Mariana Costa Teste',     '2026002',      'Grupo Aventura',     11),
    ('Pedro Henrique Teste',    '2026003',      'Grupo Aventura',     12),
    ('Beatriz Lima Teste',      '2026004',      'Grupo Aventura',     13),
    ('Gabriel Souza Teste',     '2026005',      'Grupo Aventura',     11),
    ('Isabela Rocha Teste',     '2026006',      'Grupo Exploradores', 14),
    ('Rafael Martins Teste',    '2026007',      'Grupo Exploradores', 15),
    ('Julia Fernandes Teste',   '2026008',      'Grupo Exploradores', 14),
    ('Thiago Almeida Teste',    '2026009',      'Grupo Exploradores', 15),
    ('Larissa Gomes Teste',     '2026010',      'Grupo Exploradores', 14),
    ('Matheus Ribeiro Teste',   '2026011',      'Grupo Pioneiros',    17),
    ('Camila Barbosa Teste',    '2026012',      'Grupo Pioneiros',    16),
    ('Felipe Carvalho Teste',   '2026013',      'Grupo Pioneiros',    17),
    ('Amanda Pereira Teste',    '2026014',      'Grupo Pioneiros',    16),
    ('Bruno Nascimento Teste',  '2026015',      'Grupo Pioneiros',    18),
    ('Sofia Mendes Teste',      '2026016',      'Grupo Pioneiros',    16)
) v(nome, matricula, grupo, idade)
JOIN "Grupo" g ON g.descricao = v.grupo
ON CONFLICT (matricula) DO UPDATE SET
    nome = EXCLUDED.nome,
    "grupoId" = EXCLUDED."grupoId",
    idade = EXCLUDED.idade;

-- Acesso ao Portal do Participante: registro "participante", senha "participante"
UPDATE "Participante"
SET password_hash = '$2y$13$8c87dZW8MLJa6WR3DDVLR.5DS2pCa5dN1njmcwNqkylfPa5OzALui',
    auth_key = 'teste-portal-participante-key-01'
WHERE matricula = 'participante';

-- ---------------------------------------------------------------- Presenças
-- Encontros aos sábados, de 29/08/2026 a 21/11/2026, para todos os grupos.
-- Status pseudoaleatório e reproduzível (~70% presente, 20% falta, 10% justificada).
DELETE FROM "Presenca"
WHERE matricula = 'participante' OR matricula BETWEEN '2026001' AND '2026016';

INSERT INTO "Presenca" (matricula, data, presenca, justificativa, "grupoId")
SELECT
    pa.matricula,
    d::date,
    s.status,
    CASE WHEN s.status = 2 THEN
        (ARRAY['Consulta médica', 'Viagem com a família', 'Prova na escola', 'Doente (atestado)', 'Compromisso familiar'])
            [1 + (ABS(HASHTEXT(s.semente || d::text || 'j')) % 5)]
    END,
    pa."grupoId"
FROM "Participante" pa
CROSS JOIN generate_series(DATE '2026-08-29', DATE '2026-11-21', INTERVAL '7 days') d
-- Semente do sorteio: mantém para o Lucas os mesmos dados de quando o registro dele era 2026001
CROSS JOIN LATERAL (
    SELECT CASE pa.matricula WHEN 'participante' THEN '2026001' ELSE pa.matricula END AS semente
) k
CROSS JOIN LATERAL (
    SELECT k.semente, CASE
        -- Participante do portal: últimas presenças seguidas para mostrar a sequência
        WHEN pa.matricula = 'participante' AND d >= DATE '2026-10-31' THEN 1
        WHEN ABS(HASHTEXT(k.semente || d::text)) % 10 < 7 THEN 1
        WHEN ABS(HASHTEXT(k.semente || d::text)) % 10 < 9 THEN 0
        ELSE 2
    END AS status
) s
WHERE (pa.matricula = 'participante' OR pa.matricula BETWEEN '2026002' AND '2026015')
  -- O Grupo Pioneiros não teve encontro em 10/10
  AND NOT (d::date = DATE '2026-10-10' AND pa."grupoId" = (SELECT id FROM "Grupo" WHERE descricao = 'Grupo Pioneiros' LIMIT 1));

-- Garante ao menos uma falta justificada e uma falta para o participante do portal
UPDATE "Presenca" SET presenca = 2, justificativa = 'Consulta médica'
WHERE matricula = 'participante' AND data = DATE '2026-09-19';
UPDATE "Presenca" SET presenca = 0, justificativa = NULL
WHERE matricula = 'participante' AND data = DATE '2026-10-03';

-- Elegibilidade: Thiago tinha boa frequência, mas faltou os 3 últimos encontros (ponto de atenção)
UPDATE "Presenca" SET presenca = 0, justificativa = NULL
WHERE matricula = '2026009' AND data IN (DATE '2026-11-07', DATE '2026-11-14', DATE '2026-11-21');

-- Elegibilidade: Sofia entrou agora e tem só 1 registro (dados insuficientes)
INSERT INTO "Presenca" (matricula, data, presenca, justificativa, "grupoId")
SELECT '2026016', DATE '2026-11-21', 1, NULL, id FROM "Grupo" WHERE descricao = 'Grupo Pioneiros' LIMIT 1;

-- Atividade conjunta: o participante do portal também participou de um encontro do Grupo Exploradores
INSERT INTO "Presenca" (matricula, data, presenca, justificativa, "grupoId")
SELECT 'participante', DATE '2026-10-17', 1, NULL, id FROM "Grupo" WHERE descricao = 'Grupo Exploradores' LIMIT 1;

-- ---------------------------------------------------------------- Administrador: admin / admin
-- Se o usuário "admin" já existir, só a senha é redefinida (e-mail e demais dados são mantidos).
INSERT INTO "user" (username, auth_key, password_hash, email, status, created_at, updated_at)
VALUES (
    'admin',
    md5(random()::text),
    '$2y$13$uEFij.E.qaTw40ys9tI.B.gJOPUnhdm1F.nv94QO7XmWVTCLAxuxS',
    'admin@admin.com',
    1,
    FLOOR(EXTRACT(EPOCH FROM NOW())),
    FLOOR(EXTRACT(EPOCH FROM NOW()))
)
ON CONFLICT (username) DO UPDATE SET
    password_hash = EXCLUDED.password_hash,
    status = 1,
    updated_at = EXCLUDED.updated_at;

INSERT INTO permission (name)
SELECT v.n FROM (VALUES ('presenca.access'), ('grupo.access'), ('participante.access')) v(n)
WHERE NOT EXISTS (SELECT 1 FROM permission p WHERE p.name = v.n);

INSERT INTO user_permission (user_id, permission_id)
SELECT u.id, p.id
FROM "user" u
CROSS JOIN permission p
WHERE u.username = 'admin'
  AND p.name IN ('presenca.access', 'grupo.access', 'participante.access')
ON CONFLICT DO NOTHING;

-- Usuário de teste das versões anteriores deste script
DELETE FROM "user" WHERE username = 'admin.teste';

COMMIT;
