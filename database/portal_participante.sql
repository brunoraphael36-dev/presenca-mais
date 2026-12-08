-- Portal do Participante
-- Adiciona as credenciais de acesso dos participantes (login por registro/matrícula + senha).
-- Seguro para rodar mais de uma vez.

BEGIN;

ALTER TABLE "Participante" ADD COLUMN IF NOT EXISTS password_hash VARCHAR(255);
ALTER TABLE "Participante" ADD COLUMN IF NOT EXISTS auth_key VARCHAR(32);

COMMIT;
