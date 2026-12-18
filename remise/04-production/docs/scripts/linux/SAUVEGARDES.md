# Sauvegarde quotidienne sur AlmaLinux

Le script 07 crée une archive locale dans `/var/backups/derniere-minute/`. Elle contient le dump MySQL de `escape_game` avec les procédures, événements et déclencheurs, ainsi que les dossiers `intranet/` et `extranet/` de `/var/www/derniere-minute/`. Les comptes du serveur MySQL, les fichiers de configuration système, les certificats et les clés Kerberos situés hors de ces dossiers sont exclus.

## Installation

Prérequis : les deux sites existent, MySQL est démarré et `sudo mariadb --protocol=socket escape_game` fonctionne sans saisie interactive. Ne pas mettre de mot de passe dans le script ou la crontab. Prévoir de la place pour le dump temporaire et la nouvelle archive en plus des précédentes.

Depuis PowerShell à la racine du dépôt, remplacer le compte Linux.

```powershell
$serveur = "moncompte@192.168.10.2"
ssh $serveur "mkdir -p ~/dm/scripts/linux"
scp .\docs\scripts\linux\07_sauvegarde.sh .\docs\scripts\linux\08_installer_cron.sh "${serveur}:dm/scripts/linux/"
ssh $serveur
```

Dans la session AlmaLinux, exécuter une fois les commandes suivantes.

```bash
cd ~/dm/scripts/linux
sudo bash 08_installer_cron.sh
sudo systemctl is-active crond
sudo cat /etc/cron.d/dm-backup
sudo ls -lh /var/backups/derniere-minute/
```

L'installateur effectue une première sauvegarde avant de créer la tâche. Il installe ensuite cette [crontab système](https://man7.org/linux/man-pages/man5/crontab.5.html) sans remplacer les autres tâches.

```cron
CRON_TZ=UTC
0 3 * * * root /usr/local/sbin/dm-backup
```

Exécution quotidienne à 03 h UTC, soit 04 h en hiver et 05 h en été à Bruxelles. L'UTC maintient 24 h entre deux déclenchements. La VM doit être allumée à cette heure. Cron ne rattrape pas automatiquement les exécutions manquées. Ne pas dupliquer cette ligne avec `crontab -e`, dont le format ne comprend pas le champ utilisateur.

## Contrôle

```bash
sudo journalctl -t dm-backup --since yesterday
sudo journalctl -u crond --since yesterday
sudo /usr/local/sbin/dm-backup
```

Chaque exécution manuelle compte parmi les **sept dernières archives réussies**. Modifier `conserver` dans le script 07 et relancer 08 pour changer la rétention. Les fichiers de travail et les archives ne sont accessibles qu'à root. Les archives sont compressées, sans chiffrement. Elles peuvent contenir des données personnelles et des secrets applicatifs. Conserver également une copie chiffrée hors du serveur, jamais dans Git.

Le verrou évite deux exécutions simultanées. La rotation suit la vérification gzip et la lecture du sommaire de l'archive. Éviter les déploiements et changements de schéma pendant la sauvegarde. Le [dump transactionnel MySQL](https://dev.mysql.com/doc/refman/8.4/en/mariadb-dump.html) assure la cohérence des tables InnoDB, sans synchroniser les modifications des fichiers web.

## Tester une restauration

Utiliser une **VM de test isolée** avec MySQL compatible, ordonnanceur d'événements désactivé et base de contrôle inexistante. Copier l'archive sélectionnée sur cette VM. Dans un shell administrateur, remplacer le chemin d'exemple.

```bash
sudo -i
set -e
umask 077
archive=/var/backups/derniere-minute/dm-20261216T030000Z.tar.gz
testdir=$(mktemp -d)
gzip -t "$archive"
tar -xzf "$archive" -C "$testdir"
mysql -e 'CREATE DATABASE dm_controle CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci'
mysql dm_controle < "$testdir/escape_game.sql"
mysql dm_controle -e 'SHOW TABLES; SELECT COUNT(*) FROM Employe; SHOW TRIGGERS;'
ls -la "$testdir/intranet/public" "$testdir/extranet/public"
exit
```

Comparer les effectifs et les fichiers à ceux attendus. Ne jamais écraser le site actif pour effectuer ce test. Les procédures peuvent dépendre du compte MySQL qui les a créées. Pour le retour en service, vérifier les comptes, les permissions et les contextes SELinux des dossiers restaurés.
