USE `josefinasilvaphotography_demo`;
SET NAMES utf8mb4;
INSERT INTO contas_utilizador (nome,email,telefone,password,tipo,ativo)
SELECT 'Ana Ribeiro','ana.ribeiro@exemplo.pt','912345678',password,'user',1 FROM contas_utilizador WHERE email='cliente@exemplo.pt';
INSERT INTO contas_utilizador (nome,email,telefone,password,tipo,ativo)
SELECT 'Tiago Moreira','tiago.moreira@exemplo.pt','965432187',password,'user',1 FROM contas_utilizador WHERE email='cliente@exemplo.pt';
INSERT INTO contas_utilizador (nome,email,telefone,password,tipo,ativo)
SELECT 'Inês Carvalho','ines.carvalho@exemplo.pt','938765432',password,'user',0 FROM contas_utilizador WHERE email='cliente@exemplo.pt';
SET @c=(SELECT id FROM contas_utilizador WHERE email='cliente@exemplo.pt');
SET @a=(SELECT id FROM contas_utilizador WHERE email='ana.ribeiro@exemplo.pt');
SET @t=(SELECT id FROM contas_utilizador WHERE email='tiago.moreira@exemplo.pt');
INSERT INTO reservas (id_conta,id_servico,data_reserva,horas,detalhes,status) VALUES
(@c,2,'2026-12-15','11:00:00','Sessão de retrato de família (4 pessoas).','confirmada'),
(@a,1,'2026-12-19','10:00:00','Casamento na Quinta do Lago, cerimónia às 15h.','confirmada'),
(@t,3,'2026-12-19','15:00:00','Batizado da Leonor.','pendente'),
(@c,2,'2027-01-08','17:00:00','','pendente'),
(@a,2,'2027-01-14','14:00:00','Sessão de noivado.','pendente'),
(@t,2,'2026-11-20','16:00:00','','confirmada'),
(@a,3,'2026-12-22','12:00:00','Jantar de empresa.','cancelada');
INSERT INTO mensagens (nome,email,mensagem,lida,criado_em) VALUES
('Marta Sousa','marta.sousa@exemplo.pt','Olá! Gostaria de saber se fazem sessões fotográficas ao ar livre e qual o preço para uma família de 5 pessoas.',0,'2026-12-08 18:42:00'),
('Rui Fernandes','rui.fernandes@exemplo.pt','Bom dia, ainda têm disponibilidade para um casamento em junho de 2027? Obrigado.',0,'2026-12-07 10:15:00'),
('Carla Mendes','carla.mendes@exemplo.pt','Muito obrigada pelas fotografias do batizado, ficaram lindas!',1,'2026-11-28 21:03:00');
