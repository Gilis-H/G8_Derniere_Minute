# Dernière Minute · Adressage et flux principaux

Référence de conception du 18 décembre 2026 issue du plan d’adressage et des scripts. Les flux sont à vérifier sur les équipements du groupe. Les adresses de liaisons physiques et les numéros de ports du switch sont à lire sur le schéma validé par le groupe.

| VLAN | Réseau | Passerelle | Adresses fixes | Plage clients |
|---|---|---|---|---|
| 10 · Serveurs | 192.168.10.0/29 | 192.168.10.1 | .2 AlmaLinux, .3 Windows Server | aucune |
| 20 · Accueil | 192.168.20.0/27 | 192.168.20.1 | .2 à .4 imprimantes | .10 à .30 |
| 30 · Animation | 192.168.30.0/27 | 192.168.30.1 | .2 à .3 imprimantes | .10 à .30 |
| 40 · Préparation | 192.168.40.0/27 | 192.168.40.1 | .2 à .3 imprimantes | .10 à .30 |

## Topologie logique

```text
VLAN 20 Accueil      ─┐
VLAN 30 Animation    ─┼─ Routage inter-VLAN ─ VLAN 10 ┬─ .2 AlmaLinux
VLAN 40 Préparation  ─┘  et relais DHCP à vérifier     │  Apache → PHP-FPM → MariaDB
                                                      └─ .3 Windows Server
                                                         AD DS, DNS, DHCP
```

## Sens des connexions

| Source | Destination | Transport | Usage et contrôle |
|---|---|---|---|
| Poste sans adresse | Serveur DHCP Windows via relais inter-VLAN | UDP 68 → 67, relais 67 → 67 | Bail du bon VLAN, passerelle locale et DNS .3. Contrôler avec ipconfig /all. |
| Postes internes et Linux | Windows .3 | UDP/TCP 53 | Résolution des deux noms web vers .2 et découverte Kerberos. |
| Poste du domaine | Contrôleur AD .3 | UDP/TCP 88 | Ticket Kerberos pour HTTP/intranet.derniere.minute.lan. Contrôler avec klist. |
| Hôtes du domaine | Source de temps du domaine | UDP 123 | Synchronisation horaire nécessaire au SSO. |
| VLAN 20, 30, 40 | intranet.derniere.minute.lan sur .2 | TCP 443 | HTTPS avec négociation Kerberos. L’identité est transmise à PHP. Tester aussi le refus hors réseau interne. |
| Client avec accès au DNS du labo | extranet.derniere.minute.lan sur .2 | TCP 443 | Formulaire de réservation. Vérifier que les pages internes sont absentes de cet hôte. |
| Administration autorisée | Linux .2 | TCP 22 | SSH et transfert SCP. Vérifier la source autorisée avant de restreindre le pare-feu. |
| Apache | PHP-FPM local | Sockets Unix distincts | Un processus et un répertoire de session par site. |
| PHP-FPM | MariaDB locale | Socket Unix | Accès au schéma escape_game. Aucun besoin d’exposer le port TCP 3306 aux postes. |

Cette liste décrit les échanges du projet. Elle ne constitue pas la totalité des règles nécessaires au fonctionnement d’un domaine Windows. Le suffixe .lan suppose une résolution interne. Une publication Internet nécessiterait un nom public et une configuration supplémentaire.
