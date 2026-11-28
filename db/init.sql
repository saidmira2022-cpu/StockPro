CREATE TABLE IF NOT EXISTS produits (
  id INT AUTO_INCREMENT PRIMARY KEY,
  nom VARCHAR(120) NOT NULL,
  categorie VARCHAR(60) NOT NULL,
  prix DECIMAL(10,3) NOT NULL,
  quantite INT NOT NULL DEFAULT 0,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

INSERT INTO produits (nom, categorie, prix, quantite) VALUES
('Clavier sans fil', 'Informatique', 45.500, 20),
('Souris gaming', 'Informatique', 60.000, 3),
('Cahier 200 pages', 'Papeterie', 3.250, 150),
('Casque Bluetooth', 'Audio', 120.000, 8);
