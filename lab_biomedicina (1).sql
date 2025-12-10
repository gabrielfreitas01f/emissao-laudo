-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Tempo de geração: 10/12/2025 às 04:49
-- Versão do servidor: 10.4.32-MariaDB
-- Versão do PHP: 8.2.12

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Banco de dados: `lab_biomedicina`
--

-- --------------------------------------------------------

--
-- Estrutura para tabela `especialidade`
--

CREATE TABLE `especialidade` (
  `IDESPEC` int(11) NOT NULL,
  `CODESPEC` char(2) NOT NULL,
  `DECESPEC` varchar(100) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Estrutura para tabela `especproced`
--

CREATE TABLE `especproced` (
  `IDESCPROCED` int(11) NOT NULL,
  `ID_PROCED` int(11) NOT NULL,
  `ID_ESPEC` int(11) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Estrutura para tabela `laudo_profissional`
--

CREATE TABLE `laudo_profissional` (
  `IDLAUDOPROF` int(11) NOT NULL,
  `IDRESULEXME` int(11) NOT NULL,
  `ID_PROFISSIO` int(11) NOT NULL,
  `FUNCAO` enum('RESP_TEC','AUTORIZADO') DEFAULT 'RESP_TEC'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Despejando dados para a tabela `laudo_profissional`
--

INSERT INTO `laudo_profissional` (`IDLAUDOPROF`, `IDRESULEXME`, `ID_PROFISSIO`, `FUNCAO`) VALUES
(120, 3, 12, 'AUTORIZADO'),
(121, 3, 1, 'AUTORIZADO');

-- --------------------------------------------------------

--
-- Estrutura para tabela `laudo_resultado`
--

CREATE TABLE `laudo_resultado` (
  `ID` int(11) NOT NULL,
  `IDRESULEXME` int(11) NOT NULL,
  `IDREFPROCED` int(11) NOT NULL,
  `VALOR` varchar(50) DEFAULT NULL,
  `OBSERVACAO` varchar(255) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Despejando dados para a tabela `laudo_resultado`
--

INSERT INTO `laudo_resultado` (`ID`, `IDRESULEXME`, `IDREFPROCED`, `VALOR`, `OBSERVACAO`) VALUES
(1, 1, 1, '13.5', 'Dentro da faixa para adulto.'),
(2, 1, 2, '7800', 'Contagem global dentro da normalidade.'),
(26, 2, 3, '104', 'Valor discretamente acima do ideal.'),
(33, 3, 4, '234', '435'),
(34, 3, 5, '34', 'Aguardando liberação do resultado.'),
(57, 1, 6, '84.500', ''),
(58, 2, 7, '4.750', ''),
(59, 2, 8, '14.000', ''),
(60, 2, 9, '41.000', ''),
(61, 2, 10, '7000.000', ''),
(62, 2, 11, '300000.000', ''),
(64, 3, 12, '99.500', ''),
(65, 3, 13, '5019.500', ''),
(66, 3, 14, '64.500', ''),
(67, 3, 15, '74.500', '');

-- --------------------------------------------------------

--
-- Estrutura para tabela `lococolet`
--

CREATE TABLE `lococolet` (
  `ID_LOCOCOLET` int(11) NOT NULL,
  `DESCRICAO` varchar(150) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Despejando dados para a tabela `lococolet`
--

INSERT INTO `lococolet` (`ID_LOCOCOLET`, `DESCRICAO`) VALUES
(1, 'Matriz'),
(2, 'Unidade Centro');

-- --------------------------------------------------------

--
-- Estrutura para tabela `metodexame`
--

CREATE TABLE `metodexame` (
  `ID_METODEXAME` int(11) NOT NULL,
  `DESCRICAO` varchar(150) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Despejando dados para a tabela `metodexame`
--

INSERT INTO `metodexame` (`ID_METODEXAME`, `DESCRICAO`) VALUES
(1, 'Automatizado XYZ'),
(2, 'Enzimático Colorimétrico'),
(3, 'Quimioluminescência');

-- --------------------------------------------------------

--
-- Estrutura para tabela `paciente`
--

CREATE TABLE `paciente` (
  `ID_PACIENTE` int(11) NOT NULL,
  `NOME` varchar(150) NOT NULL,
  `CPF` varchar(14) DEFAULT NULL,
  `DTNASC` date DEFAULT NULL,
  `SEXO` char(1) DEFAULT NULL,
  `ID_DOCUMENTO` varchar(14) DEFAULT NULL,
  `ISTDOPACIE` enum('1','2','3') DEFAULT NULL COMMENT 'estado do paciente',
  `STATUSPESSOA` enum('1') DEFAULT NULL COMMENT '1 = nativo'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Despejando dados para a tabela `paciente`
--

INSERT INTO `paciente` (`ID_PACIENTE`, `NOME`, `CPF`, `DTNASC`, `SEXO`, `ID_DOCUMENTO`, `ISTDOPACIE`, `STATUSPESSOA`) VALUES
(1, 'Sophia Isabelly Nogueira', '682.115.301-98', '1990-01-10', 'F', NULL, NULL, NULL),
(2, 'Igor Gabriel da Costa', '732.278.383-20', '1985-05-20', 'M', NULL, NULL, NULL),
(3, 'Luciana Priscila Moreira', '714.168.429-85', '2002-09-15', 'F', NULL, NULL, NULL);

-- --------------------------------------------------------

--
-- Estrutura para tabela `procedimento`
--

CREATE TABLE `procedimento` (
  `ID_PROCED` int(11) NOT NULL,
  `DESCRICAO` varchar(150) NOT NULL,
  `UNIDADE_MEDIDA` varchar(20) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Despejando dados para a tabela `procedimento`
--

INSERT INTO `procedimento` (`ID_PROCED`, `DESCRICAO`, `UNIDADE_MEDIDA`) VALUES
(1, 'Hemograma Completo', 'g/dL'),
(2, 'Glicemia em Jejum', 'mg/dL'),
(3, 'Beta-hCG Quantitativo', 'mUI/mL'),
(4, 'Glicose (jejum)', 'mg/dL'),
(5, 'Hemograma completo', ''),
(6, 'Perfil lipídico', 'mg/dL'),
(7, 'TSH', 'µUI/mL'),
(8, 'T4 livre', 'ng/dL'),
(9, 'Urina tipo I', '');

-- --------------------------------------------------------

--
-- Estrutura para tabela `profissional`
--

CREATE TABLE `profissional` (
  `ID_PROFISSIO` int(11) NOT NULL,
  `ID_DOCUMENTO` int(11) DEFAULT NULL,
  `NOME` varchar(150) NOT NULL,
  `CONSELHO` varchar(20) DEFAULT NULL,
  `NUM_REGISTRO` varchar(30) DEFAULT NULL,
  `TIPOPROFI` enum('1','2','3','4') DEFAULT NULL COMMENT '1: administrativo, 2: técnico básico, 3: técnico supervisor, 4: master',
  `ID_SUPPROFI` int(11) DEFAULT NULL,
  `STATUSPROFI` enum('1','2','3') NOT NULL DEFAULT '1' COMMENT '1: ativo, 2: inativo, 3: suspenso',
  `IDCONSEPROFI` int(11) DEFAULT NULL,
  `ESPECIALIDADE` varchar(100) NOT NULL DEFAULT ''
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Despejando dados para a tabela `profissional`
--

INSERT INTO `profissional` (`ID_PROFISSIO`, `ID_DOCUMENTO`, `NOME`, `CONSELHO`, `NUM_REGISTRO`, `TIPOPROFI`, `ID_SUPPROFI`, `STATUSPROFI`, `IDCONSEPROFI`, `ESPECIALIDADE`) VALUES
(1, NULL, 'João Silva', 'CRBM', 'Estagiário(a) ', '2', NULL, '1', NULL, 'Estagiário(a) '),
(8, NULL, 'Dra. Luiza Lima', 'CRBM', '2003', '3', NULL, '1', NULL, 'Biomédico(a)/Professor '),
(10, NULL, 'Ana Silva', 'CRBM', 'Estagiário(a) ', '2', NULL, '1', NULL, 'Estagiário(a) '),
(12, NULL, 'Dr. Felipe Lima', 'CRBM', '4001', '4', NULL, '1', NULL, 'Coordenador(a)'),
(14, NULL, 'Dr. Rodrigo Moura', 'CRBM', '4003', '3', NULL, '1', NULL, 'Biomédico(a)/Professor ');

-- --------------------------------------------------------

--
-- Estrutura para tabela `profi_espec`
--

CREATE TABLE `profi_espec` (
  `IDPROFI_ESPEC` int(11) NOT NULL,
  `ID_PROFISSIO` int(11) NOT NULL,
  `ID_ESPEC` int(11) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Estrutura para tabela `refproced`
--

CREATE TABLE `refproced` (
  `IDREFPROCED` int(11) NOT NULL,
  `ID_PROCED` int(11) NOT NULL,
  `DESCRICAO` varchar(100) NOT NULL,
  `VALMIN` decimal(15,5) DEFAULT NULL,
  `VALMAX` decimal(15,5) DEFAULT NULL,
  `IDADEMIN` int(11) DEFAULT NULL,
  `IDADEMAX` int(11) DEFAULT NULL,
  `GESTANTE` tinyint(1) DEFAULT NULL,
  `JEJUM` tinyint(1) DEFAULT NULL,
  `OBSERV` varchar(250) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Despejando dados para a tabela `refproced`
--

INSERT INTO `refproced` (`IDREFPROCED`, `ID_PROCED`, `DESCRICAO`, `VALMIN`, `VALMAX`, `IDADEMIN`, `IDADEMAX`, `GESTANTE`, `JEJUM`, `OBSERV`) VALUES
(1, 1, 'Hemoglobina', 12.00000, 16.00000, 216, 600, NULL, NULL, 'Adulto, ambos os sexos'),
(2, 1, 'Leucócitos', 4000.00000, 11000.00000, 216, 600, NULL, NULL, 'Adulto, ambos os sexos'),
(3, 2, 'Glicemia jejum', 70.00000, 99.00000, 216, 600, NULL, 1, 'Valores de referência em jejum'),
(4, 3, 'Beta-hCG (não gestante)', 0.00000, 5.00000, 144, 600, 0, NULL, 'Valores esperados para não gestantes'),
(5, 3, 'Beta-hCG (gestante início)', 25.00000, 500000.00000, 144, 600, 1, NULL, 'Valores compatíveis com gestação inicial'),
(6, 1, 'Glicose plasmática em jejum', 70.00000, 99.00000, NULL, NULL, 0, 1, 'Adulto não diabético'),
(7, 2, 'Hemácias (RBC)', 4.00000, 5.50000, NULL, NULL, 0, 0, 'milhões/mm³'),
(8, 2, 'Hemoglobina (Hb)', 12.00000, 16.00000, NULL, NULL, 0, 0, 'g/dL'),
(9, 2, 'Hematócrito (Ht)', 36.00000, 46.00000, NULL, NULL, 0, 0, '%'),
(10, 2, 'Leucócitos totais', 4000.00000, 10000.00000, NULL, NULL, 0, 0, '/mm³'),
(11, 2, 'Plaquetas', 150000.00000, 450000.00000, NULL, NULL, 0, 0, '/mm³'),
(12, 3, 'Colesterol total', 0.00000, 199.00000, NULL, NULL, 0, 1, 'Desejável < 200 mg/dL'),
(13, 3, 'HDL-colesterol', 40.00000, 9999.00000, NULL, NULL, 0, 1, 'Desejável ≥ 40 mg/dL'),
(14, 3, 'LDL-colesterol (calc)', 0.00000, 129.00000, NULL, NULL, 0, 1, 'Ótimo < 100 mg/dL; desejável < 130 mg/dL'),
(15, 3, 'Triglicerídeos', 0.00000, 149.00000, NULL, NULL, 0, 1, '< 150 mg/dL'),
(16, 4, 'TSH', 0.27000, 4.20000, NULL, NULL, 0, 0, 'Valores de referência podem variar conforme o método'),
(17, 5, 'T4 livre', 0.93000, 1.70000, NULL, NULL, 0, 0, 'ng/dL'),
(18, 6, 'Cor', 0.00000, 0.00000, NULL, NULL, 0, 0, 'Amarelo claro a âmbar'),
(19, 6, 'Aspecto', 0.00000, 0.00000, NULL, NULL, 0, 0, 'Límpido'),
(20, 6, 'pH', 4.50000, 8.00000, NULL, NULL, 0, 0, ''),
(21, 6, 'Densidade', 1005.00000, 1030.00000, NULL, NULL, 0, 0, ''),
(22, 6, 'Glicose', 0.00000, 0.00000, NULL, NULL, 0, 0, 'Ausente'),
(23, 6, 'Proteínas', 0.00000, 0.00000, NULL, NULL, 0, 0, 'Ausente'),
(24, 6, 'Hemácias', 0.00000, 5.00000, NULL, NULL, 0, 0, 'por campo'),
(25, 6, 'Leucócitos', 0.00000, 10.00000, NULL, NULL, 0, 0, 'por campo');

-- --------------------------------------------------------

--
-- Estrutura para tabela `resulexame`
--

CREATE TABLE `resulexame` (
  `IDRESULEXME` int(11) NOT NULL,
  `ID_AGENDA` int(11) DEFAULT NULL,
  `ID_PROCED` int(11) NOT NULL,
  `ID_METODEXAME` int(11) DEFAULT NULL,
  `ID_PACIENTE` int(11) NOT NULL,
  `ID_PROFISSIO` int(11) DEFAULT NULL,
  `DATCOLE` datetime NOT NULL,
  `ID_LOCOCOLET` int(11) NOT NULL,
  `GESTANTE` tinyint(1) DEFAULT NULL,
  `JEJUM` tinyint(1) DEFAULT NULL,
  `RESULTADO` varchar(250) DEFAULT NULL,
  `OBSERVACAO` text DEFAULT NULL,
  `STATUSEXA` enum('PEND','ANDA','CONC','CANC') NOT NULL,
  `MOTCANC` varchar(250) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Despejando dados para a tabela `resulexame`
--

INSERT INTO `resulexame` (`IDRESULEXME`, `ID_AGENDA`, `ID_PROCED`, `ID_METODEXAME`, `ID_PACIENTE`, `ID_PROFISSIO`, `DATCOLE`, `ID_LOCOCOLET`, `GESTANTE`, `JEJUM`, `RESULTADO`, `OBSERVACAO`, `STATUSEXA`, `MOTCANC`) VALUES
(1, NULL, 1, 1, 1, NULL, '2025-11-16 08:30:00', 1, 0, 1, NULL, 'Resultados dentro dos valores de referência para adulto feminino.', 'ANDA', NULL),
(2, NULL, 2, 2, 2, NULL, '2025-11-16 09:00:00', 2, 0, 1, NULL, 'Resultados dentro dos valores de referência para adulto Masculino.', 'ANDA', NULL),
(3, NULL, 3, 3, 3, 14, '2025-11-16 10:15:00', 2, 1, 0, NULL, 'Resultados dentro dos valores de referência para adulto feminino.', 'ANDA', NULL);

--
-- Índices para tabelas despejadas
--

--
-- Índices de tabela `especialidade`
--
ALTER TABLE `especialidade`
  ADD PRIMARY KEY (`IDESPEC`),
  ADD UNIQUE KEY `CODESPEC` (`CODESPEC`);

--
-- Índices de tabela `especproced`
--
ALTER TABLE `especproced`
  ADD PRIMARY KEY (`IDESCPROCED`),
  ADD KEY `FK_ESPECPROCED_PROCEDIMENTO` (`ID_PROCED`),
  ADD KEY `FK_ESPECPROCED_ESPECIALIDADE` (`ID_ESPEC`);

--
-- Índices de tabela `laudo_profissional`
--
ALTER TABLE `laudo_profissional`
  ADD PRIMARY KEY (`IDLAUDOPROF`),
  ADD KEY `FK_LAUDOPROF_RESULEXAME` (`IDRESULEXME`),
  ADD KEY `FK_LAUDOPROF_PROFISSIONAL` (`ID_PROFISSIO`);

--
-- Índices de tabela `laudo_resultado`
--
ALTER TABLE `laudo_resultado`
  ADD PRIMARY KEY (`ID`),
  ADD KEY `IDREFPROCED` (`IDREFPROCED`),
  ADD KEY `laudo_resultado_ibfk_1` (`IDRESULEXME`);

--
-- Índices de tabela `lococolet`
--
ALTER TABLE `lococolet`
  ADD PRIMARY KEY (`ID_LOCOCOLET`);

--
-- Índices de tabela `metodexame`
--
ALTER TABLE `metodexame`
  ADD PRIMARY KEY (`ID_METODEXAME`);

--
-- Índices de tabela `paciente`
--
ALTER TABLE `paciente`
  ADD PRIMARY KEY (`ID_PACIENTE`);

--
-- Índices de tabela `procedimento`
--
ALTER TABLE `procedimento`
  ADD PRIMARY KEY (`ID_PROCED`);

--
-- Índices de tabela `profissional`
--
ALTER TABLE `profissional`
  ADD PRIMARY KEY (`ID_PROFISSIO`);

--
-- Índices de tabela `profi_espec`
--
ALTER TABLE `profi_espec`
  ADD PRIMARY KEY (`IDPROFI_ESPEC`),
  ADD KEY `FK_PROFIESPEC_PROFISSIONAL` (`ID_PROFISSIO`),
  ADD KEY `FK_PROFIESPEC_ESPECIALIDADE` (`ID_ESPEC`);

--
-- Índices de tabela `refproced`
--
ALTER TABLE `refproced`
  ADD PRIMARY KEY (`IDREFPROCED`),
  ADD KEY `ID_PROCED` (`ID_PROCED`);

--
-- Índices de tabela `resulexame`
--
ALTER TABLE `resulexame`
  ADD PRIMARY KEY (`IDRESULEXME`),
  ADD KEY `ID_PROCED` (`ID_PROCED`),
  ADD KEY `ID_METODEXAME` (`ID_METODEXAME`),
  ADD KEY `ID_PACIENTE` (`ID_PACIENTE`),
  ADD KEY `ID_LOCOCOLET` (`ID_LOCOCOLET`),
  ADD KEY `ID_PROFISSIO` (`ID_PROFISSIO`);

--
-- AUTO_INCREMENT para tabelas despejadas
--

--
-- AUTO_INCREMENT de tabela `especialidade`
--
ALTER TABLE `especialidade`
  MODIFY `IDESPEC` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT de tabela `especproced`
--
ALTER TABLE `especproced`
  MODIFY `IDESCPROCED` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT de tabela `laudo_profissional`
--
ALTER TABLE `laudo_profissional`
  MODIFY `IDLAUDOPROF` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=122;

--
-- AUTO_INCREMENT de tabela `laudo_resultado`
--
ALTER TABLE `laudo_resultado`
  MODIFY `ID` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=72;

--
-- AUTO_INCREMENT de tabela `lococolet`
--
ALTER TABLE `lococolet`
  MODIFY `ID_LOCOCOLET` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT de tabela `metodexame`
--
ALTER TABLE `metodexame`
  MODIFY `ID_METODEXAME` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- AUTO_INCREMENT de tabela `paciente`
--
ALTER TABLE `paciente`
  MODIFY `ID_PACIENTE` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- AUTO_INCREMENT de tabela `procedimento`
--
ALTER TABLE `procedimento`
  MODIFY `ID_PROCED` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=10;

--
-- AUTO_INCREMENT de tabela `profissional`
--
ALTER TABLE `profissional`
  MODIFY `ID_PROFISSIO` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=16;

--
-- AUTO_INCREMENT de tabela `profi_espec`
--
ALTER TABLE `profi_espec`
  MODIFY `IDPROFI_ESPEC` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT de tabela `refproced`
--
ALTER TABLE `refproced`
  MODIFY `IDREFPROCED` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=26;

--
-- AUTO_INCREMENT de tabela `resulexame`
--
ALTER TABLE `resulexame`
  MODIFY `IDRESULEXME` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=6;

--
-- Restrições para tabelas despejadas
--

--
-- Restrições para tabelas `especproced`
--
ALTER TABLE `especproced`
  ADD CONSTRAINT `FK_ESPECPROCED_ESPECIALIDADE` FOREIGN KEY (`ID_ESPEC`) REFERENCES `especialidade` (`IDESPEC`),
  ADD CONSTRAINT `FK_ESPECPROCED_PROCEDIMENTO` FOREIGN KEY (`ID_PROCED`) REFERENCES `procedimento` (`ID_PROCED`);

--
-- Restrições para tabelas `laudo_profissional`
--
ALTER TABLE `laudo_profissional`
  ADD CONSTRAINT `FK_LAUDOPROF_PROFISSIONAL` FOREIGN KEY (`ID_PROFISSIO`) REFERENCES `profissional` (`ID_PROFISSIO`) ON DELETE CASCADE,
  ADD CONSTRAINT `FK_LAUDOPROF_RESULEXAME` FOREIGN KEY (`IDRESULEXME`) REFERENCES `resulexame` (`IDRESULEXME`) ON DELETE CASCADE;

--
-- Restrições para tabelas `laudo_resultado`
--
ALTER TABLE `laudo_resultado`
  ADD CONSTRAINT `laudo_resultado_ibfk_1` FOREIGN KEY (`IDRESULEXME`) REFERENCES `resulexame` (`IDRESULEXME`) ON DELETE CASCADE,
  ADD CONSTRAINT `laudo_resultado_ibfk_2` FOREIGN KEY (`IDREFPROCED`) REFERENCES `refproced` (`IDREFPROCED`);

--
-- Restrições para tabelas `profi_espec`
--
ALTER TABLE `profi_espec`
  ADD CONSTRAINT `FK_PROFIESPEC_ESPECIALIDADE` FOREIGN KEY (`ID_ESPEC`) REFERENCES `especialidade` (`IDESPEC`),
  ADD CONSTRAINT `FK_PROFIESPEC_PROFISSIONAL` FOREIGN KEY (`ID_PROFISSIO`) REFERENCES `profissional` (`ID_PROFISSIO`);

--
-- Restrições para tabelas `refproced`
--
ALTER TABLE `refproced`
  ADD CONSTRAINT `refproced_ibfk_1` FOREIGN KEY (`ID_PROCED`) REFERENCES `procedimento` (`ID_PROCED`);

--
-- Restrições para tabelas `resulexame`
--
ALTER TABLE `resulexame`
  ADD CONSTRAINT `resulexame_ibfk_1` FOREIGN KEY (`ID_PROCED`) REFERENCES `procedimento` (`ID_PROCED`),
  ADD CONSTRAINT `resulexame_ibfk_2` FOREIGN KEY (`ID_METODEXAME`) REFERENCES `metodexame` (`ID_METODEXAME`),
  ADD CONSTRAINT `resulexame_ibfk_3` FOREIGN KEY (`ID_PACIENTE`) REFERENCES `paciente` (`ID_PACIENTE`),
  ADD CONSTRAINT `resulexame_ibfk_4` FOREIGN KEY (`ID_LOCOCOLET`) REFERENCES `lococolet` (`ID_LOCOCOLET`),
  ADD CONSTRAINT `resulexame_ibfk_5` FOREIGN KEY (`ID_PROFISSIO`) REFERENCES `profissional` (`ID_PROFISSIO`);
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
