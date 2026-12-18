#!/usr/bin/env bash
# Configuration du laboratoire. Modifier avant le transfert.
INTRANET=intranet.derniere.minute.lan
EXTRANET=extranet.derniere.minute.lan
# Renseigner le domaine DNS Active Directory en minuscules pour activer le SSO.
DOMAINE_AD=www.derniere.minute.lan
DNS_AD=192.168.10.3
# Apache autorise globalement ces VLAN; AccesVlan.php restreint l'accès page par page.
RESEAUX_INTERNES="192.168.20.0/27 192.168.30.0/27 192.168.40.0/27"
RACINE=/var/www/derniere-minute
CERTS=/etc/pki/tls/derniere-minute

# Les scripts appelants doivent être exécutés avec sudo.
if (( EUID != 0 )); then
    echo "Exécuter avec sudo bash." >&2
    exit 1
fi
if [[ $INTRANET == "$EXTRANET" ]]; then
    echo "Les deux noms DNS doivent être distincts." >&2
    exit 1
fi
if [[ ! -f /etc/almalinux-release ]]; then
    echo "Ce script cible AlmaLinux." >&2
    exit 1
fi
for nom in "$INTRANET" "$EXTRANET"; do
    [[ $nom =~ ^[a-z0-9][a-z0-9.-]*[.][a-z]+$ ]] || { echo "Nom DNS invalide." >&2; exit 1; }
done
