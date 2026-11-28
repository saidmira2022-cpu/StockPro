# Mini-projet : Gestion de stock (PHP + MySQL + Redis + phpMyAdmin)

## Lancement
    docker compose up -d --build
    docker compose ps

- Application : http://IP_DE_LA_VM:8080
- phpMyAdmin  : http://IP_DE_LA_VM:8081 (root / rootpass)

## Test de la persistance
    docker compose down      # sans -v
    docker compose up -d     # produits et compteur de visites conservés

## Arrêt complet (supprime les données)
    docker compose down -v
