-- Insérer des prestataires de test avec profils variés

-- Électriciens
INSERT INTO provider (name, phone, description, status, category, zone, price, rating_average, created_at) VALUES
('Kouassi Électricité', '+22507123456', 'Électricien professionnel avec 10 ans d''expérience. Installation électrique, dépannage et réparation. Disponible 7j/7.', 'active', 'Électricité', 'Cocody', 15000, 4.5, NOW()),
('Yao Électrique', '+22507234567', 'Spécialiste en installation et maintenance électrique résidentielle et commerciale. Devis gratuit.', 'active', 'Électricité', 'Yopougon', 12000, 4.8, NOW()),
('Bamba Installation', '+22507345678', 'Installation électrique complète, tableaux électriques, éclairage. Certification professionnelle.', 'active', 'Électricité', 'Le Plateau', 18000, 4.2, NOW());

-- Plombiers
INSERT INTO provider (name, phone, description, status, category, zone, price, rating_average, created_at) VALUES
('Traoré Plomberie', '+22507456789', 'Plombier expérimenté. Installation sanitaire, réparation fuites, débouchage canalisation. Intervention rapide.', 'active', 'Plomberie', 'Abobo', 10000, 4.6, NOW()),
('Koné Sanitaire', '+22507567890', 'Services de plomberie complète : installation, dépannage d''urgence, entretien. Prix compétitifs.', 'active', 'Plomberie', 'Adjamé', 9000, 4.7, NOW()),
('Diaby Plomberie Pro', '+22507678901', 'Plomberie moderne et traditionnelle. Spécialiste en installation de salle de bain et cuisine.', 'active', 'Plomberie', 'Marcory', 11000, 4.4, NOW());

-- Services de ménage
INSERT INTO provider (name, phone, description, status, category, zone, price, rating_average, created_at) VALUES
('Nettoyage Express Abi', '+22507789012', 'Service de ménage professionnel pour maisons et bureaux. Personnel qualifié et produits écologiques.', 'active', 'Ménage', 'Cocody', 8000, 4.9, NOW()),
('Clean & Shine', '+22507890123', 'Nettoyage résidentiel et commercial. Grand ménage, nettoyage régulier, vitrerie. Devis sur mesure.', 'active', 'Ménage', 'Le Plateau', 10000, 4.5, NOW()),
('Ménage Plus', '+22507901234', 'Service de ménage à domicile. Repassage inclus. Flexibilité horaire et tarifs attractifs.', 'active', 'Ménage', 'Attécoubé', 7000, 4.3, NOW());

-- Coiffeurs
INSERT INTO provider (name, phone, description, status, category, zone, price, rating_average, created_at) VALUES
('Salon Divine Coiffure', '+22508012345', 'Salon de coiffure moderne pour femmes. Coupe, coloration, lissage brésilien, mèches. Produits de qualité.', 'active', 'Coiffure', 'Cocody', 5000, 4.8, NOW()),
('Barbier Chic', '+22508123456', 'Coiffure homme et enfant. Barbe, dégradé, coupe tendance. Ambiance conviviale et professionnelle.', 'active', 'Coiffure', 'Yopougon', 3000, 4.7, NOW()),
('Style & Beauty', '+22508234567', 'Coiffure mixte, tresses africaines, nattes, tissage. Service de qualité à prix abordable.', 'active', 'Coiffure', 'Adjamé', 4000, 4.6, NOW());

-- Prestataires dans d'autres zones pour diversité
INSERT INTO provider (name, phone, description, status, category, zone, price, rating_average, created_at) VALUES
('Électro Service PB', '+22508345678', 'Dépannage électrique rapide. Intervention sous 2h pour urgences. Zone Port-Bouët et environs.', 'active', 'Électricité', 'Port-Bouët', 13000, 4.4, NOW()),
('Plombier 24/7 Abobo', '+22508456789', 'Service de plomberie d''urgence disponible jour et nuit. Réparation rapide et efficace.', 'active', 'Plomberie', 'Abobo', 12000, 4.5, NOW()),
('Nettoyage Pro Koumassi', '+22508567890', 'Société de nettoyage professionnel. Bureaux, résidences, immeubles. Contrats mensuels disponibles.', 'active', 'Ménage', 'Koumassi', 9000, 4.7, NOW());

-- Quelques prestataires bloqués pour tester la fonctionnalité admin
INSERT INTO provider (name, phone, description, status, category, zone, price, rating_average, created_at) VALUES
('Service Suspendu 1', '+22508678901', 'Prestataire actuellement suspendu pour non-respect des conditions.', 'blocked', 'Électricité', 'Treichville', 10000, 3.2, NOW()),
('Service Suspendu 2', '+22508789012', 'Compte temporairement bloqué. En cours de vérification.', 'blocked', 'Coiffure', 'Marcory', 4000, 3.5, NOW());
