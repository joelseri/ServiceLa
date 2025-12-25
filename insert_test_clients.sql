-- Insérer des clients de test

-- Clients actifs avec différents profils
INSERT INTO client (phone, password, roles, is_blocked, created_at) VALUES
('+22501234567', '$2y$13$dummyHashForTestClient123456789012345678901234567890', '["ROLE_CLIENT"]', false, NOW()),
('+22501345678', '$2y$13$dummyHashForTestClient123456789012345678901234567890', '["ROLE_CLIENT"]', false, NOW()),
('+22501456789', '$2y$13$dummyHashForTestClient123456789012345678901234567890', '["ROLE_CLIENT"]', false, NOW()),
('+22501567890', '$2y$13$dummyHashForTestClient123456789012345678901234567890', '["ROLE_CLIENT"]', false, NOW()),
('+22501678901', '$2y$13$dummyHashForTestClient123456789012345678901234567890', '["ROLE_CLIENT"]', false, NOW()),
('+22501789012', '$2y$13$dummyHashForTestClient123456789012345678901234567890', '["ROLE_CLIENT"]', false, NOW()),
('+22501890123', '$2y$13$dummyHashForTestClient123456789012345678901234567890', '["ROLE_CLIENT"]', false, NOW()),
('+22501901234', '$2y$13$dummyHashForTestClient123456789012345678901234567890', '["ROLE_CLIENT"]', false, NOW()),
('+22502012345', '$2y$13$dummyHashForTestClient123456789012345678901234567890', '["ROLE_CLIENT"]', false, NOW()),
('+22502123456', '$2y$13$dummyHashForTestClient123456789012345678901234567890', '["ROLE_CLIENT"]', false, NOW());

-- Quelques clients bloqués pour tester la fonctionnalité admin
INSERT INTO client (phone, password, roles, is_blocked, created_at) VALUES
('+22509876543', '$2y$13$dummyHashForTestClient123456789012345678901234567890', '["ROLE_CLIENT"]', true, NOW()),
('+22509765432', '$2y$13$dummyHashForTestClient123456789012345678901234567890', '["ROLE_CLIENT"]', true, NOW());
