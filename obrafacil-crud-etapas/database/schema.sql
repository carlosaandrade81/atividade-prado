-- ObraFácil · aula 12 · banco do primeiro CRUD (Etapas de uma obra)
--
-- Requer MySQL 8.0.16+ ou MariaDB 10.2+: em versões anteriores o CHECK é aceito, mas ignorado.
-- Rodar de novo apaga e recria as três tabelas (serve para recomeçar do zero em desenvolvimento).
-- Em hospedagem compartilhada o banco já existe: apague CREATE DATABASE e USE e importe dentro dele.

CREATE DATABASE IF NOT EXISTS obrafacil CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE obrafacil;

DROP TABLE IF EXISTS etapas;
DROP TABLE IF EXISTS obras;
DROP TABLE IF EXISTS usuarios;

-- Tabelas de apoio, simplificadas: a obra precisa de gestor e dono, que aqui vêm de dados iniciais.
-- Serão estendidas pelas tarefas T03 (cadastro e login) e T05 (obra) do plano.
CREATE TABLE usuarios (
    id     INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    nome   VARCHAR(120) NOT NULL,
    email  VARCHAR(254) NOT NULL,
    perfil ENUM('gestor', 'dono', 'profissional') NOT NULL,
    CONSTRAINT uq_usuarios_email UNIQUE (email)
) ENGINE = InnoDB DEFAULT CHARSET = utf8mb4 COLLATE = utf8mb4_unicode_ci;

CREATE TABLE obras (
    id             INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    nome           VARCHAR(120) NOT NULL,
    endereco       VARCHAR(200) NOT NULL,
    prazo_previsto DATE NOT NULL,
    gestor_id      INT UNSIGNED NOT NULL,
    dono_id        INT UNSIGNED NOT NULL,
    CONSTRAINT fk_obras_gestor FOREIGN KEY (gestor_id) REFERENCES usuarios (id),
    CONSTRAINT fk_obras_dono   FOREIGN KEY (dono_id)   REFERENCES usuarios (id)
) ENGINE = InnoDB DEFAULT CHARSET = utf8mb4 COLLATE = utf8mb4_unicode_ci;

-- Entidade principal do CRUD (PRD, Seção 10: nome, área, prazo, status, percentual; pertence a 1 obra).
CREATE TABLE etapas (
    id         INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    obra_id    INT UNSIGNED NOT NULL,
    nome       VARCHAR(120) NOT NULL,
    area       VARCHAR(60)  NOT NULL,
    prazo      DATE NOT NULL,
    status     ENUM('nao_iniciada', 'em_andamento', 'aguardando_material',
                    'aguardando_confirmacao', 'concluida') NOT NULL DEFAULT 'nao_iniciada',
    percentual TINYINT UNSIGNED NOT NULL DEFAULT 0,
    CONSTRAINT fk_etapas_obra FOREIGN KEY (obra_id) REFERENCES obras (id),
    -- Hipótese P18: o nome de uma etapa não se repete dentro da mesma obra.
    CONSTRAINT uq_etapas_obra_nome UNIQUE (obra_id, nome),
    CONSTRAINT ck_etapas_percentual CHECK (percentual <= 100),
    -- RN09: status e percentual precisam ser coerentes.
    CONSTRAINT ck_etapas_rn09 CHECK (
           (status = 'nao_iniciada'                          AND percentual = 0)
        OR (status = 'concluida'                             AND percentual = 100)
        OR (status IN ('em_andamento', 'aguardando_material') AND percentual BETWEEN 1 AND 99)
        OR (status = 'aguardando_confirmacao'                AND percentual <= 99)
    )
) ENGINE = InnoDB DEFAULT CHARSET = utf8mb4 COLLATE = utf8mb4_unicode_ci;

-- Dados iniciais (fictícios). A obra 2 fica sem etapas para exercitar o estado vazio.
INSERT INTO usuarios (id, nome, email, perfil) VALUES
    (1, 'Gestora de Teste', 'gestor@exemplo.test', 'gestor'),
    (2, 'Dono de Teste',    'dono@exemplo.test',    'dono');

INSERT INTO obras (id, nome, endereco, prazo_previsto, gestor_id, dono_id) VALUES
    (1, 'Reforma de apartamento', 'Rua das Acácias, 100, apto 42', '2027-02-28', 1, 2),
    (2, 'Reforma da cozinha',     'Avenida Exemplo, 250',          '2027-01-31', 1, 2);

INSERT INTO etapas (obra_id, nome, area, prazo, status, percentual) VALUES
    (1, 'Demolição',    'Alvenaria',  '2026-12-05', 'concluida',           100),
    (1, 'Elétrica',     'Elétrica',   '2026-12-20', 'em_andamento',         80),
    (1, 'Hidráulica',   'Hidráulica', '2027-01-10', 'nao_iniciada',          0),
    (1, 'Revestimento', 'Revestimento', '2027-02-05', 'aguardando_material', 30);
