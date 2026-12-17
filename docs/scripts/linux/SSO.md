# Authentification unique de l'intranet avec Active Directory

Un employé ouvre sa session Windows. Lorsqu'il visite l'intranet, son navigateur demande au contrôleur de domaine un ticket Kerberos pour le service HTTP. Apache valide ce ticket avec une clé de service locale. Il n'a pas besoin du mot de passe de l'employé. L'extranet garde son mécanisme d'authentification distinct.

La politique accepte les utilisateurs authentifiés du domaine configuré depuis les trois VLAN internes. Aucun groupe AD particulier n'est requis. Elle ne donne aucun droit de préparation ou d'animation dans le MVC.

## 1. Vérifications sur Windows Server

Le DNS et contrôleur indiqué est 192.168.10.3. Vérifier le domaine réel avec PowerShell et le module ActiveDirectory.

```powershell
$ad = Get-ADDomain
$ad | Select-Object DNSRoot, NetBIOSName
$site = "intranet.derniere.minute.lan"
$realm = $ad.DNSRoot.ToUpperInvariant()
Resolve-DnsName $site -Server 192.168.10.3
Resolve-DnsName "_kerberos._tcp.$($ad.DNSRoot)" -Type SRV -Server 192.168.10.3
setspn.exe -F -Q "HTTP/$site"
```

**Utiliser DNSRoot comme valeur de DOMAINE_AD dans config.sh.** Le nom fourni est `www.derniere.minute.lan`. Si DNSRoot renvoie `derniere.minute.lan`, corriger cette valeur avant d'activer le SSO. Le nom du site doit correspondre exactement au nom demandé par le navigateur, au certificat et au SPN. Le SPN commence par HTTP même en HTTPS.

Vérifier que les postes du domaine utilisent le DNS AD, que le serveur résout les noms internes et que les horloges sont synchronisées (`w32tm /query /status` sur Windows et `timedatectl` sur Linux). Le nom de l'intranet doit résoudre vers 192.168.10.2. Utiliser un enregistrement A direct.

## 2. Préparer la clé du service

À faire par l'administrateur AD. Créer un compte de service dédié, par exemple `svc_dm_http`, sans droit d'administration ni ouverture de session interactive. Activer la prise en charge AES 256 pour ce compte. Ne pas utiliser un compte utilisateur existant, un compte machine ou le compte administrateur.

Si la recherche de SPN précédente renvoie déjà un propriétaire, vérifier l'affectation avec l'administrateur avant toute modification. Pour une première installation, utiliser un répertoire temporaire accessible uniquement à l'administrateur et à SYSTEM. Ne jamais travailler dans le dépôt Git.

```powershell
$compte = "$($ad.NetBIOSName)\svc_dm_http"
$cle = Join-Path $env:TEMP "dm-http.keytab"
ktpass.exe /out $cle /princ "HTTP/$site@$realm" /mapuser $compte /mapop add /pass * /crypto AES256-SHA1 /ptype KRB5_NT_PRINCIPAL
if ($LASTEXITCODE -ne 0) { throw "Échec de ktpass" }
setspn.exe -F -Q "HTTP/$site"
```

Saisir le mot de passe réservé au service au prompt. Vérifier qu'un seul compte détient le SPN. La commande ktpass peut changer le mot de passe et les clés du compte. La relancer seulement lors d'une opération coordonnée de renouvellement. Toute modification du secret impose d'installer la nouvelle clé sur Linux.

## 3. Transférer et activer

La keytab est un **secret équivalent à une clé du service**. Utiliser le poste d'administration autorisé par le pare-feu. Si le contrôleur n'est pas ce poste, faire transférer le fichier par l'administrateur via un canal protégé avant SCP et adapter `$cle`. Ne pas ouvrir SSH à tout le VLAN. Depuis la session PowerShell autorisée, vérifier l'empreinte SSH comme décrit dans le [guide principal](README.md).

```powershell
$serveur = "moncompte@192.168.10.2"
ssh $serveur "install -d -m 700 ~/.dm-secrets"
scp $cle "${serveur}:.dm-secrets/dm-http.keytab"
```

Sur AlmaLinux, après 03_sites.sh, vérifier les paramètres puis installer la clé. Cette solution pour Apache ne nécessite pas de joindre tout le serveur au domaine.

```bash
cd ~/dm/scripts/linux
chmod 600 ~/.dm-secrets/dm-http.keytab
sudo bash 05_sso.sh "$HOME/.dm-secrets/dm-http.keytab"
sudo klist -k /etc/httpd/conf/dm-http.keytab
sudo bash 06_verifier.sh
```

Le script vérifie la présence d'un enregistrement Kerberos et du principal attendu. Il installe la clé en mode 0640, propriétaire root et groupe apache. Aucun mot de passe AD n'est stocké dans MySQL. Après validation, retirer les copies temporaires conformément aux procédures de votre groupe. Ne jamais versionner la keytab ni afficher son contenu brut.

## 4. Configurer les postes Windows et tester

1. Déployer la confiance dans le certificat du site via l'autorité interne. Ne jamais désactiver la validation TLS.
2. Sur un poste joint au domaine, ouvrir une session utilisateur. Avec Edge, si nécessaire, définir la stratégie **AuthServerAllowlist** sur `intranet.derniere.minute.lan` uniquement. Contrôler son application dans `edge://policy`. La délégation de credentials n'est pas nécessaire.
3. Demander un ticket et ouvrir le site par son nom complet.

```powershell
klist.exe get HTTP/intranet.derniere.minute.lan
curl.exe --negotiate -u : -I https://intranet.derniere.minute.lan/
```

Le test curl nécessite une version avec Negotiate et SSPI. Le navigateur doit afficher l'intranet sans deuxième saisie. Dans le journal `/var/log/httpd/dm-intranet-access.log`, une première réponse 401 peut précéder le 200 avec l'identité authentifiée. Hors réseau interne, attendre un refus 403. L'extranet ne doit pas demander de ticket Kerberos.

## 5. Raccordement au MVC et diagnostic

Dans l'intranet PHP, lire `$_SERVER['REMOTE_USER']` après validation Apache. Associer explicitement cette identité AD à une fiche employé unique. Les identifiants suggérés du CSV ne constituent pas une preuve d'identité. Tant que le lien est absent, refuser les opérations métier. Ne pas utiliser un en-tête envoyé par le navigateur pour décider des droits.

- 401 répété : vérifier DNSRoot, horloges, SPN, compte de service, validité de la clé et stratégie du navigateur.
- 403 : vérifier l'adresse source vue par Apache, le domaine du ticket et les règles de `/etc/httpd/dm-intranet.inc`.
- 500 : consulter `sudo journalctl -u httpd`, `sudo tail /var/log/httpd/dm-intranet-error.log` et les refus SELinux avec `sudo ausearch -m AVC -ts recent`. Ne pas désactiver SELinux.
- Pour fermer l'intranet en cas de problème, remplacer le contenu de `/etc/httpd/dm-intranet.inc` par `Require all denied`, puis exécuter `sudo httpd -t && sudo systemctl reload httpd`.

[Microsoft ktpass](https://learn.microsoft.com/en-us/windows-server/administration/windows-commands/ktpass) · [Microsoft Edge AuthServerAllowlist](https://learn.microsoft.com/en-us/deployedge/microsoft-edge-browser-policies/authserverallowlist) · [Module Apache GSSAPI](https://github.com/gssapi/mod_auth_gssapi)
