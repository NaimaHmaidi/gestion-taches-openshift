CREATE DATABASE gestion_taches;

-- Connectez-vous ensuite à la base gestion_taches puis exécutez :

CREATE TABLE users (
    id SERIAL PRIMARY KEY,
    nom VARCHAR(100) NOT NULL,
    email VARCHAR(150) UNIQUE NOT NULL,
    password VARCHAR(255) NOT NULL,
    role VARCHAR(20) NOT NULL DEFAULT 'user',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE tasks (
    id SERIAL PRIMARY KEY,
    titre VARCHAR(200) NOT NULL,
    description TEXT,
    date_debut DATE,
    date_fin DATE,
    statut VARCHAR(30) NOT NULL DEFAULT 'En attente',
    priorite VARCHAR(20) NOT NULL DEFAULT 'Normale',
    user_id INTEGER REFERENCES users(id) ON DELETE SET NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Compte administrateur :
-- Mot de passe : admin123
INSERT INTO users (nom, email, password, role)
VALUES (
    'Administrateur',
    'admin@example.com',
    '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC3w5yX2L8yVJ7QJfVwK',
    'admin'
);
