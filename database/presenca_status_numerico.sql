-- Padroniza "Presenca".presenca no formato numérico usado pela aplicação:
--   1 = Presente, 0 = Faltou, 2 = Falta Justificada
--
-- Bancos antigos guardavam o status como texto ('Presente', 'Faltou', 'Falta Justificada'),
-- com uma CHECK que rejeitava os valores gravados pelo lançamento de presença.
-- Os registros existentes são convertidos. Se a coluna já for numérica, nada é alterado.

BEGIN;

DO $$
BEGIN
    IF EXISTS (
        SELECT 1
        FROM information_schema.columns
        WHERE table_schema = 'public'
          AND table_name = 'Presenca'
          AND column_name = 'presenca'
          AND data_type IN ('character varying', 'text', 'character')
    ) THEN
        ALTER TABLE "Presenca" DROP CONSTRAINT IF EXISTS ck_frequencia_presenca;

        ALTER TABLE "Presenca"
            ALTER COLUMN presenca TYPE SMALLINT
            USING (CASE TRIM(presenca)
                WHEN 'Presente' THEN 1
                WHEN 'Faltou' THEN 0
                WHEN 'Falta Justificada' THEN 2
                ELSE TRIM(presenca)::SMALLINT
            END);
    END IF;

    IF NOT EXISTS (
        SELECT 1 FROM pg_constraint
        WHERE conrelid = '"Presenca"'::regclass AND conname = 'ck_presenca_status'
    ) THEN
        ALTER TABLE "Presenca" DROP CONSTRAINT IF EXISTS "Presenca_presenca_check";
        ALTER TABLE "Presenca" ADD CONSTRAINT ck_presenca_status CHECK (presenca IN (0, 1, 2));
    END IF;
END
$$;

COMMIT;
