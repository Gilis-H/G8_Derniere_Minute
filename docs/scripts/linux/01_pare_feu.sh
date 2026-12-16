#!/usr/bin/env bash
# Sur un serveur dédié, avec la zone public standard et SSH sur le port 22.
set -euo pipefail
source "$(dirname "$0")/config.sh"
read -r admin _ serveur port <<< "${1:?Transmettre SSH_CONNECTION entre guillemets}"
if [[ $port != 22 || ! $admin =~ ^[0-9]+(\.[0-9]+){3}$ ]]; then
    echo "Session SSH IPv4 sur le port 22 requise. Aucun changement." >&2
    exit 1
fi
interface=$(ip -o route get "$admin" from "$serveur" | awk 'NR==1 {for(i=1;i<NF;i++) if($i=="dev") print $(i+1)}')
[[ -n $interface && $interface != lo ]] || exit 1
dnf install -y firewalld
systemctl enable --now firewalld
zone=$(firewall-cmd --get-zone-of-interface="$interface" || true)
if [[ $zone != public ]]; then
    echo "Zone attendue public, trouvée $zone sur $interface. Vérifier avec firewall-cmd --get-active-zones." >&2
    exit 1
fi
fw=(firewall-cmd --zone=public)
autoriser="rule family=ipv4 priority=-100 source address=$admin/32 service name=ssh accept"
bloquer='rule priority=-90 service name=ssh log prefix="DM_SSH " limit value="5/m" reject'
journal='rule priority=32000 log prefix="DM_REFUS " limit value="5/m"'
if [[ ${2:-} == confirmer ]]; then
    # Tester la présence de la règle avant de limiter les autres sources.
    "${fw[@]}" --query-rich-rule="$autoriser"
    "${fw[@]}" --permanent --query-rich-rule="$autoriser"
    for mode in permanent runtime; do
        options=()
        if [[ $mode == permanent ]]; then options=(--permanent); fi
        "${fw[@]}" "${options[@]}" --add-rich-rule="$bloquer"
        for service in ssh http mysql cockpit; do
            if "${fw[@]}" "${options[@]}" --query-service="$service" >/dev/null; then
                "${fw[@]}" "${options[@]}" --remove-service="$service"
            fi
        done
    done
else
    for mode in permanent runtime; do
        options=()
        if [[ $mode == permanent ]]; then options=(--permanent); fi
        "${fw[@]}" "${options[@]}" --add-rich-rule="$autoriser"
        "${fw[@]}" "${options[@]}" --add-service=https
        "${fw[@]}" "${options[@]}" --add-rich-rule="$journal"
    done
    echo "Ouvrir une deuxième session depuis $admin avant de confirmer."
fi
"${fw[@]}" --list-all
