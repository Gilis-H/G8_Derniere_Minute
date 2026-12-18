# Dernière Minute – dossier de remise du 18 décembre 2026

## Inventaire

- 01-reseau regroupe le plan, les flux et la topologie logique. switch.txt reproduit le journal du 17 décembre (6d3f346), switch-avant.txt conserve celui du merge. Les lignes potentiellement sensibles sont retirées. Ces relevés historiques ne doivent pas être exécutés. Joindre le schéma physique validé du groupe séparément.
- 02-web contient le MCD, le schéma relationnel extrait du SQL, la vue des classes et les quatre séquences. Ouvrir les .puml dans PlantUML, ou lancer localement `java -jar plantuml.jar -tsvg *.puml` depuis ce dossier. Le SQL fait référence pour les champs actuels.
- 03-serveurs contient les journaux Linux et Windows expurgés.
- 04-production contient le site, ses tests et les scripts adaptés pour cette copie. L'installation sur les deux VM reste à valider.

## Mise en service sur une VM AlmaLinux 9 dédiée et vierge

1. Sauvegarder les configurations et prendre un instantané des VM. Prévoir une console de secours pour le pare-feu. Les scripts modifient Apache, PHP-FPM, MariaDB et firewalld. Ne pas les lancer sur un serveur partagé ou une base existante.
2. Sur Windows Server, vérifier AD et DNS pour derniere.minute.lan en 192.168.10.3, les comptes correspondant à Employe.id_ad, les étendues DHCP et le relais du switch. Confirmer l'adresse Linux avec ip -br a (plan 192.168.10.2/29, passerelle .1). Faire pointer intranet.derniere.minute.lan et extranet.derniere.minute.lan vers Linux. Synchroniser les horloges. Suivre docs/scripts/linux/SSO.md pour le SPN et la keytab, à transmettre séparément hors du répertoire web.
3. Vérifier config.sh, transférer depuis le dossier décompressé avec `scp -r 04-production admin@192.168.10.2:~/`. Adapter le compte. Sur Linux, en SSH IPv4 sur le port 22, zone public, exécuter chaque étape après vérification de la précédente.

```bash
cd ~/04-production/docs/scripts/linux
sudo bash 01_pare_feu.sh "$SSH_CONNECTION"
# Dans une deuxième session SSH depuis le même poste
cd ~/04-production/docs/scripts/linux
sudo bash 01_pare_feu.sh "$SSH_CONNECTION" confirmer
sudo dnf module list php
sudo dnf module enable php:8.2
sudo bash 02_services.sh
sudo bash 03_sites.sh
sudo bash 04_base.sh
sudo bash 05_sso.sh "$HOME/.dm-secrets/dm-http.keytab"
sudo bash ../../../publier.sh
sudo bash 06_verifier.sh
sudo bash 07_sauvegarde.sh
sudo bash 08_installer_cron.sh
```

04_base initialise escape_game et importe les données. La publication crée deux comptes MariaDB liés aux utilisateurs Linux des pools PHP-FPM par socket local. Ne pas exposer le dossier du paquet via Apache. Remplacer le certificat de test par un certificat approuvé avant ouverture. Vérifier les droits métier de l'accueil avant diffusion. En cas d'échec, arrêter la procédure, consulter journalctl pour httpd, php-fpm et mariadb, puis restaurer l'instantané si nécessaire.

## Recette à consigner sur les serveurs

Pour chaque test, noter date, poste, résultat et référence de la capture. Masquer les identifiants et secrets.

- [ ] Depuis chaque VLAN, contrôler le bail, la passerelle, la résolution des deux noms et HTTPS.
- [ ] Tester extranet /reservation.php puis vérifier la réservation en attente et sa validation sur intranet /accueil.php.
- [ ] Vérifier Kerberos depuis un poste du domaine et le refus hors réseau interne. Vérifier les restrictions par rôle.
- [ ] En environnement de test uniquement, examiner puis importer docs/scripts/db/insert_seances_test.sql si aucune séance disponible. La validation seule ne garantit pas la création d'une séance.
- [ ] Sur /preparation.php affecter une mallette valide, contrôler le refus d'un conflit de créneau et d'un accessoire défectueux. Vérifier /responsable.php avec le responsable concerné.
- [ ] Contrôler les journaux des deux serveurs et restaurer une sauvegarde dans une instance isolée selon SAUVEGARDES.md.
