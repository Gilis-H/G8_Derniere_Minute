# Dernière Minute sur AlmaLinux 9

Après l'installation des sites et de MySQL, consulter [Sauvegarde quotidienne et restauration](SAUVEGARDES.md).

Ce guide prépare un serveur **dédié et neuf** avec systemd, Apache, PHP-FPM, MySQL et firewalld. Les scripts installent des pages de test. L'application MVC sera transférée plus tard. Le SSO Kerberos protège uniquement l'intranet. Lire aussi [le guide Active Directory](SSO.md).

## 1. Vérifier les paramètres

| Paramètre | Valeur prévue |
|---|---|
| AlmaLinux | 192.168.10.2/29, passerelle 192.168.10.1 |
| Windows Server AD et DNS | 192.168.10.3 |
| Intranet | https://intranet.derniere.minute.lan |
| Extranet | https://extranet.derniere.minute.lan |
| Intranet autorisé | VLAN 20, 30, 40 en /27 et utilisateur du domaine |
| SSH et SCP | TCP 22 depuis le poste d'administration IPv4 |
| HTTPS | TCP 443 depuis les réseaux routés vers le serveur |
| MySQL | socket Unix local uniquement |

Les deux noms web sont proposés. Vérifier [config.sh](config.sh) et le domaine AD **avant** de lancer les scripts. Les trois /27 incluent aussi les équipements fixes. Pour limiter davantage, ajuster RESEAUX_INTERNES avec les adresses réellement autorisées. Le plan ne désigne aucun poste d'administration. Utiliser une adresse source stable. Les scripts ne modifient ni IP, ni passerelle, ni DNS du serveur.

Créer dans le DNS Windows deux enregistrements A, `intranet` et `extranet` dans la zone `derniere.minute.lan`, vers 192.168.10.2. Si cette zone n'existe pas, choisir deux noms dans une zone administrée et adapter config.sh. Les noms .lan sont destinés au laboratoire. Une publication Internet demande un domaine public, un certificat reconnu et un routage adapté. Ne pas exposer l'intranet par un proxy qui masque l'adresse source.

## 2. Transférer les fichiers depuis Windows par SCP

Prérequis côté serveur : un compte Linux avec sudo, SSH actif sur le port 22, accès à la console de la VM, dépôts AlmaLinux disponibles, SELinux actif. Garder une session ouverte pour les tests. Depuis **PowerShell à la racine du dépôt**, remplacer le nom de compte.

```powershell
$serveur = "moncompte@192.168.10.2"
Get-Command ssh, scp
Test-NetConnection 192.168.10.2 -Port 22
ssh $serveur "mkdir -p ~/dm/scripts"
scp -r .\docs\scripts\linux .\docs\scripts\db "${serveur}:dm/scripts/"
ssh $serveur "ls -l ~/dm/scripts/linux ~/dm/scripts/db"
```

À la première connexion, comparer l'empreinte affichée avec celle obtenue sur la console du serveur par `ssh-keygen -lf /etc/ssh/ssh_host_ed25519_key.pub` pour la clé ED25519. Ne jamais coller le mot de passe dans la commande.

- `scp` prend d'abord la source puis la destination. Le chemin après les deux-points est relatif au dossier personnel si aucune barre initiale n'est présente.
- `-r` copie un dossier et son contenu. `-P 22` indique le port SCP. Pour SSH, l'option est `-p 22`.
- Pour remplacer seulement la configuration avant installation, utiliser `scp .\docs\scripts\linux\config.sh "${serveur}:dm/scripts/linux/"`.
- Pour récupérer le certificat **public** après l'étape 4, utiliser `scp "${serveur}:sites.crt" .\sites.crt`. Ne jamais récupérer la clé privée.

## 3. Restreindre l'administration

Ouvrir une session avec `ssh $serveur`. Sous **AlmaLinux**, contrôler le contenu transféré avant sudo. Le pare-feu suppose une interface en zone public standard. Vérifier les règles existantes et l'accès console avant toute modification. Sur une machine déjà configurée, sauvegarder la configuration et adapter les scripts.

```bash
cd ~/dm/scripts/linux
sed -i 's/\r$//' *.sh
for f in *.sh; do bash -n "$f" || exit 1; done
cat config.sh
echo "$SSH_CONNECTION"
sudo bash 01_pare_feu.sh "$SSH_CONNECTION"
```

Le premier passage autorise l'adresse du poste vue par le serveur. Vérifier qu'elle correspond bien au poste d'administration et non à une passerelle NAT partagée. Ouvrir **une deuxième session SSH** depuis ce même poste. Après connexion réussie, exécuter dans celle-ci les commandes suivantes.

```bash
cd ~/dm/scripts/linux
sudo bash 01_pare_feu.sh "$SSH_CONNECTION" confirmer
sudo firewall-cmd --get-active-zones
sudo firewall-cmd --zone=public --list-all
sudo firewall-cmd --permanent --zone=public --list-all
```

Le second passage restreint SSH et SCP, retire les services généraux ssh, cockpit, http et mysql de la zone public et conserve HTTPS. Vérifier une troisième connexion avant de fermer les précédentes. Les autres règles préexistantes, zones et anciennes autorisations nominatives sont conservées. Les vérifier en cas de changement de poste. En cas de perte d'accès, utiliser la console de la VM pour rétablir temporairement SSH avec `sudo firewall-cmd --zone=public --add-service=ssh --timeout=10m` **après** retrait de la règle de rejet DM_SSH via `sudo firewall-cmd --zone=public --remove-rich-rule='rule priority=-90 service name=ssh log prefix="DM_SSH " limit value="5/m" reject'`. Corriger l'adresse, relancer les deux étapes, puis vérifier les règles permanentes.

## 4. Installer les services et la base

```bash
cd ~/dm/scripts/linux
sudo bash 02_services.sh
sudo bash 03_sites.sh
sudo bash 04_base.sh
sudo install -m 0644 /etc/pki/tls/derniere-minute/sites.crt "$HOME/sites.crt"
sudo bash 06_verifier.sh
```

- Le script 02 installe le MySQL des dépôts AlmaLinux. Les commandes SQL supposent un accès administrateur local via `sudo mysql`. Si cet accès exige un mot de passe, configurer le client administrateur local de façon protégée. Ne jamais mettre de secret dans Git.
- Le script 03 réserve le port 443 aux deux hôtes, sauvegarde le fichier SSL standard sous `/etc/httpd/conf.d/ssl.conf.dm-original` et génère un certificat de test de 90 jours si aucun certificat n'est fourni. Vérifier les noms et l'empreinte avant toute confiance. Pour les postes du domaine, préférer un certificat émis par votre autorité interne avec les deux noms DNS dans les SAN. Installer la chaîne PEM dans `/etc/pki/tls/derniere-minute/sites.crt` et sa clé dans `sites.key` (root, 0600). Relancer 03. Ne jamais distribuer cette clé.
- Le script 04 lit les fichiers de `../db` dans l'ordre création, objets, employés. Résultat attendu : 35 employés, 11 énigmes, 15 accessoires. Il refuse toute base escape_game existante, y compris un import partiel. Examiner les erreurs et sauvegarder avant toute reprise. Les migrations ne sont pas exécutées.
- Suivre ensuite [SSO.md](SSO.md) pour le script 05. L'intranet refuse tout accès tant que la règle SSO n'est pas installée. Le script 06 peut être relancé après activation.

## 5. Contrôler et journaliser

| Essai | Résultat attendu |
|---|---|
| Extranet depuis un poste routé | Page de test, HTTP 200 |
| Intranet avant activation ou depuis un réseau non autorisé | HTTP 403 |
| Intranet depuis un VLAN autorisé sans ticket après activation | HTTP 401 avec Negotiate |
| Intranet depuis un poste AD autorisé avec ticket valide | HTTP 200 et identité dans le journal |
| Port 22 depuis une autre adresse après confirmation | Connexion refusée |
| Ports 3306 et 33060 depuis un autre poste | Inaccessibles |

Depuis Windows, tester les noms avec `Resolve-DnsName intranet.derniere.minute.lan -Server 192.168.10.3` et l'équivalent extranet. Tester les ports avec `Test-NetConnection 192.168.10.2 -Port 3306`. Les scripts n'installent pas de service SSH s'il est absent.

```bash
sudo journalctl -u sshd -u mysqld -u php-fpm -u httpd --since today
sudo journalctl -k --grep='DM_SSH|DM_REFUS' --since today
sudo tail -n 25 /var/log/httpd/dm-*-access.log
sudo tail -n 25 /var/log/httpd/dm-*-error.log
sudo tail -n 25 /var/log/mysqld.log
sudo ausearch -m AVC -ts recent
```

Les accès web indiquent IP, heure, utilisateur authentifié, méthode, chemin, statut et taille. Les paramètres de requête sont exclus. Les refus réseau sont limités à cinq messages par minute et par règle. Conserver ces journaux sur le serveur, limiter leur accès et vérifier la rotation dans `/etc/logrotate.d/httpd`. Ne pas placer de secret dans les URL, les captures ni les journaux de projet.

## 6. Déployer l'application MVC plus tard

Depuis PowerShell, préparer une copie nettoyée des fichiers, sans secrets, journaux, dépôt Git ou sauvegardes. Copier chaque application dans une zone temporaire distincte.

```powershell
ssh $serveur "mkdir -p ~/dm/livraison/intranet ~/dm/livraison/extranet"
scp -r .\app\public .\app\controllers .\app\models .\app\views .\app\config "${serveur}:dm/livraison/intranet/"
```

Après sauvegarde de la version déjà publiée, déployer uniquement les dossiers contrôlés. Exemple pour l'intranet, à adapter pour l'extranet avec sa propre application.

```bash
cd ~/dm/livraison/intranet
test -f public/index.php && sudo cp -R public controllers models views config /var/www/derniere-minute/intranet/
sudo restorecon -RF /var/www/derniere-minute/intranet
```

Seul `public/` est exposé. L'index PHP est prioritaire sur la page de test. Le transfert ne supprime pas les anciens fichiers. Les pools PHP tournent sous `dm-intranet` et `dm-extranet`. Les fichiers applicatifs doivent être lisibles par le pool concerné, les ressources publiques par Apache. Créer ultérieurement un utilisateur SQL local par application avec les seuls droits nécessaires. Utiliser le socket Unix MySQL et conserver les secrets hors du dépôt et de public/. Les règles de réécriture MVC dépendront du routeur retenu.

## Références

[Manuel SCP](https://man.openbsd.org/scp) · [Règles firewalld](https://firewalld.org/documentation/man-pages/firewalld.richlanguage.html) · [Contrôle IP Apache](https://httpd.apache.org/docs/2.4/mod/mod_authz_host.html) · [MySQL sous Enterprise Linux 9](https://docs.redhat.com/en/documentation/red_hat_enterprise_linux/9/html/configuring_and_using_database_servers/assembly_using-mysql_configuring-and-using-database-servers)
