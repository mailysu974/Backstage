START TRANSACTION;

INSERT INTO users (
    id, first_name, last_name, email, password_hash, role, is_active
) VALUES
    (1, 'Camille', 'Durand', 'camille.durand@example.test',
     '$2y$10$aBJVfV/N.aSLKgTziCC0DOGjChPBqxXgCPV5cOcQHLTaXXwgnMBG.', 'ADMIN', TRUE),
    (2, 'Alex', 'Bernard', 'alex.bernard@example.test',
     '$2y$10$aBJVfV/N.aSLKgTziCC0DOGjChPBqxXgCPV5cOcQHLTaXXwgnMBG.', 'MANAGER', TRUE),
    (3, 'Sarah', 'Petit', 'sarah.petit@example.test',
     '$2y$10$aBJVfV/N.aSLKgTziCC0DOGjChPBqxXgCPV5cOcQHLTaXXwgnMBG.', 'VOLUNTEER', TRUE),
    (4, 'Noa', 'Martin', 'noa.martin@example.test',
     '$2y$10$aBJVfV/N.aSLKgTziCC0DOGjChPBqxXgCPV5cOcQHLTaXXwgnMBG.', 'VOLUNTEER', TRUE),
    (5, 'Ines', 'Robert', 'ines.robert@example.test',
     '$2y$10$aBJVfV/N.aSLKgTziCC0DOGjChPBqxXgCPV5cOcQHLTaXXwgnMBG.', 'VOLUNTEER', TRUE),
    (6, 'Tom', 'Leroy', 'tom.leroy@example.test',
     '$2y$10$aBJVfV/N.aSLKgTziCC0DOGjChPBqxXgCPV5cOcQHLTaXXwgnMBG.', 'VOLUNTEER', TRUE);

INSERT INTO events (
    id, title, description, starts_at, ends_at, status
) VALUES
    (1, 'Journées solidaires d’hiver',
     'Événement fictif de démonstration sur deux jours.',
     '2026-12-10 08:00:00', '2026-12-11 20:00:00', 'PUBLISHED'),
    (2, 'Préparation des activités',
     'Événement de préparation non publié.',
     '2026-12-09 08:00:00', '2026-12-09 18:00:00', 'DRAFT'),
    (3, 'Forum associatif d’automne',
     'Événement fictif passé pour illustrer un retour de matériel en retard.',
     '2026-11-12 08:00:00', '2026-11-13 18:00:00', 'CLOSED');

INSERT INTO activities (
    id, event_id, title, description, location, starts_at, ends_at,
    status, min_volunteers
) VALUES
    (1, 1, 'Accueil des bénévoles',
     'Accueil et orientation de l’équipe.',
     'Entrée principale', '2026-12-10 08:00:00', '2026-12-10 10:00:00',
     'PUBLISHED', 2),
    (2, 1, 'Animation micro',
     'Présentation du programme sur scène.',
     'Scène principale', '2026-12-10 10:00:00', '2026-12-10 12:00:00',
     'PUBLISHED', 2),
    (3, 1, 'Distribution solidaire',
     'Préparation et distribution de kits.',
     'Espace associatif', '2026-12-11 09:00:00', '2026-12-11 12:00:00',
     'PUBLISHED', 3),
    (4, 2, 'Atelier de préparation',
     'Activité de brouillon, invisible au public.',
     'Salle de réunion', '2026-12-09 09:00:00', '2026-12-09 12:00:00',
     'PLANNED', 2),
    (5, 3, 'Montage des stands',
     'Activité passée associée à un retour de matériel en retard.',
     'Parc municipal', '2026-11-12 16:00:00', '2026-11-12 18:00:00',
     'PUBLISHED', 2);

INSERT INTO assignments (id, activity_id, user_id, status) VALUES
    (1, 1, 3, 'ASSIGNED'),
    (2, 1, 4, 'ASSIGNED'),
    (3, 2, 3, 'ASSIGNED'),
    (4, 2, 5, 'ASSIGNED'),
    (5, 3, 3, 'ASSIGNED'),
    (6, 3, 4, 'ASSIGNED'),
    (7, 3, 6, 'ASSIGNED'),
    (8, 5, 5, 'ASSIGNED'),
    (9, 5, 6, 'ASSIGNED');

INSERT INTO equipment (id, name, quantity, status) VALUES
    (1, 'Micro HF', 2, 'AVAILABLE'),
    (2, 'Talkie-walkie', 6, 'AVAILABLE'),
    (3, 'Vidéoprojecteur', 1, 'MAINTENANCE');

INSERT INTO equipment_allocations (
    id, activity_id, equipment_id, quantity_requested, status,
    expected_return_at, actual_return_at
) VALUES
    (1, 2, 1, 1, 'APPROVED', '2026-12-10 12:15:00', NULL),
    (2, 3, 2, 4, 'APPROVED', '2026-12-11 12:30:00', NULL),
    (3, 5, 2, 2, 'APPROVED', '2026-11-13 12:00:00', NULL),
    (4, 1, 1, 1, 'CANCELLED', NULL, NULL);

INSERT INTO incidents (
    id, activity_id, reported_by, title, description, status, resolved_at
) VALUES
    (1, 3, 4, 'Stockage à vérifier',
     'Vérifier l’espace de stockage des kits avant l’ouverture.',
     'OPEN', NULL),
    (2, 5, NULL, 'Matériel rangé',
     'Contrôle de rangement effectué après le forum.',
     'RESOLVED', '2026-11-12 19:00:00');

INSERT INTO audit_logs (
    actor_user_id, entity_type, entity_id, action, details
) VALUES
    (2, 'EVENT', 1, 'CREATED', 'Création de l’événement fictif de démonstration.');

COMMIT;
