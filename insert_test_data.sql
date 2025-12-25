-- Insérer l'admin
INSERT INTO "user" (email, roles, password) VALUES ('admin@test.com', '["ROLE_ADMIN"]', '$2y$13$7p7xO.GNFhF6x7nLQJ5Qtu2Z8nO/NqZ9N6Q5N3Z5O6R7P8S9T0U1V2');

-- Insérer les catégories
INSERT INTO category (name, description, search_keywords) VALUES
('Électricité', 'Services d''électricité et électriciens', '["electricien","électricien","electrique","electricité"]'),
('Plomberie', 'Services de plomberie', '["plombier","plomberie","tuyauterie"]'),
('Ménage', 'Services de ménage et nettoyage', '["menage","ménage","nettoyage"]'),
('Coiffure', 'Services de coiffure', '["coiffeur","coiffure","barbier"]');

-- Insérer les zones (communes d'Abidjan)
INSERT INTO zone (name, code, description) VALUES
('Abobo', 'ABO', 'Commune d''Abidjan'),
('Adjamé', 'ADJ', 'Commune d''Abidjan'),
('Attécoubé', 'ATT', 'Commune d''Abidjan'),
('Cocody', 'COC', 'Commune d''Abidjan'),
('Koumassi', 'KOU', 'Commune d''Abidjan'),
('Marcory', 'MAR', 'Commune d''Abidjan'),
('Le Plateau', 'PLT', 'Commune d''Abidjan'),
('Port-Bouët', 'PBT', 'Commune d''Abidjan'),
('Treichville', 'TRV', 'Commune d''Abidjan'),
('Yopougon', 'YOP', 'Commune d''Abidjan'),
('Songon', 'SON', 'Commune d''Abidjan'),
('Anyama', 'ANY', 'Commune d''Abidjan'),
('Bingerville', 'BIN', 'Commune d''Abidjan');
