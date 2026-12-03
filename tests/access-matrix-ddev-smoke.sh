#!/usr/bin/env bash
set -euo pipefail

base_url="${FLZU_BASE_URL:-https://nextcloud-dev.ddev.site}"
ddev_project="${FLZU_DDEV_PROJECT:-$(cd "$(dirname "$0")/../../nextcloud-dev" && pwd)}"
suffix="$(date +%s)-$$"
# Lokaler Testvertrag: synthetische Konten verwenden ihre UID auch als Passwort.
team_code="Smoke$$"
team_group="ASN-$team_code"
created_users=()

occ() {
    (cd "$ddev_project" && ddev exec -d /var/www/html/html php occ "$@")
}

cleanup() {
    local uid
    for uid in "${created_users[@]}"; do
        occ user:delete "$uid" >/dev/null 2>&1 || true
    done
    occ group:delete "$team_group" >/dev/null 2>&1 || true
    occ config:app:delete flzurlaub visibility_settings >/dev/null 2>&1 || true
}
trap cleanup EXIT

create_user() {
    local uid="$1"
    shift
    (cd "$ddev_project" && ddev exec -d /var/www/html/html env OC_PASS="$uid" php occ user:add --password-from-env "$uid") >/dev/null
    created_users+=("$uid")
    local group
    for group in "$@"; do
        occ group:adduser "$group" "$uid" >/dev/null
    done
}

assert_access() {
    local uid="$1"
    local expected="$2"
    FLZU_BASE_URL="$base_url" FLZU_USER="$uid" FLZU_PASSWORD="$uid" FLZU_EXPECTED="$expected" \
        "$(dirname "$0")/access-http-smoke.sh"
}

# AppConfig-Cache der Web-Instanz schlaegt config:app:set verzoegert durch; daher Retry.
assert_access_retry() {
    local uid="$1"
    local expected="$2"
    local tries="${3:-15}"
    for _ in $(seq 1 "$tries"); do
        if assert_access "$uid" "$expected" 2>/dev/null; then return 0; fi
        sleep 1
    done
    assert_access "$uid" "$expected"
}

occ group:add "$team_group" >/dev/null
# Ausgangsbasis: app-lokale Sichtbarkeits-Konfiguration auf Default (Modus "own") zurücksetzen.
occ config:app:delete flzurlaub visibility_settings >/dev/null 2>&1 || true

prefix="flz-vacation-smoke-${suffix}"
pdl="${prefix}-pdl"
bl_now="${prefix}-bl-now"
bo_actor="${prefix}-bo-actor"
pfk_actor="${prefix}-pfk-actor"
eb_actor="${prefix}-eb"
assistant_actor="${prefix}-assistant"
bo_in_team="${prefix}-bo-in-team"
bl_in_team="${prefix}-bl-in-team"
pfk_target="${prefix}-pfk-target"
bo_no="${prefix}-bo-no"
bo_west="${prefix}-bo-west"
bo_south="${prefix}-bo-south"
bo_peer="${prefix}-bo-peer"
pdl_target="${prefix}-pdl-target"
bl_target="${prefix}-bl-target"

create_user "$pdl" PDL
create_user "$bl_now" BL Bereich-Nordost Bereich-West
create_user "$bo_actor" Buero Bereich-Nordost
create_user "$pfk_actor" PFK
create_user "$eb_actor" EB Bereich-West "$team_group"
create_user "$assistant_actor" "$team_group"
create_user "$bo_in_team" Buero Bereich-West "$team_group"
create_user "$bl_in_team" BL Bereich-West "$team_group"
create_user "$pfk_target" PFK
create_user "$bo_no" Buero Bereich-Nordost
create_user "$bo_west" Buero Bereich-West
create_user "$bo_south" Buero Bereich-Sued
create_user "$bo_peer" Buero Bereich-Nordost
create_user "$pdl_target" PDL
create_user "$bl_target" BL Bereich-Nordost Bereich-West

# Sichtbarkeit: Jede Person sieht nur ihre Teams (ASN-Mitgliedschaft oder
# Bürozuordnung); die Büroleitung sieht alle Teams des eigenen Büros inklusive
# der ASN-Teams, deren EB im Büro ist. Schreib- und Genehmigungsrechte folgen
# der direkten Hierarchie, der zuständigen EB des ASN-Teams (unabhängig von
# weiteren Organigrammrollen des Teammitglieds) sowie expliziten Peer-Freigaben.
assert_access "$pdl" "$pdl=true:true:false,$pdl_target=true:false:false,$pfk_target=false:*:*,$bo_no=false:*:*"
assert_access "$bl_now" "$bl_now=true:true:false,$bl_target=true:false:false,$bo_no=true:true:true,$bo_actor=true:true:true,$bo_peer=true:true:true,$bo_west=true:true:true,$bo_south=false:*:*,$eb_actor=true:true:true,$assistant_actor=true:false:false"
assert_access "$bo_actor" "$bo_actor=true:true:false,$bo_peer=true:*:*,$bo_no=true:*:*,$bl_now=true:false:false,$bl_target=true:false:false"
assert_access "$pfk_actor" "$pfk_actor=true:true:false,$pfk_target=true:*:*"
assert_access "$eb_actor" "$eb_actor=true:true:false,$assistant_actor=true:true:true,$bo_in_team=true:true:true,$bl_in_team=true:false:false,$bo_west=false:*:*"
assert_access "$assistant_actor" "$assistant_actor=true:true:false,$eb_actor=true:*:*"

# Konfigurierbar: Modus "organization" stellt die alte Org-Sicht wieder her.
occ config:app:set flzurlaub visibility_settings --value '{"teamMode":"organization","officeLeadAllOfficeTeams":true}' >/dev/null
assert_access_retry "$pdl" "$pdl=true:true:false,$pfk_target=true:true:true,$bo_no=true:false:false"
assert_access_retry "$eb_actor" "$eb_actor=true:true:false,$assistant_actor=true:true:true,$bo_west=true:false:false"

# Zurück auf Default "own": Filter greift wieder.
occ config:app:set flzurlaub visibility_settings --value '{"teamMode":"own","officeLeadAllOfficeTeams":true}' >/dev/null
assert_access_retry "$pdl" "$pdl=true:true:false,$pfk_target=false:*:*"
assert_access_retry "$eb_actor" "$eb_actor=true:true:false,$assistant_actor=true:true:true,$bo_west=false:*:*"

echo "Filzmann Urlaubsplanung DDEV access matrix smoke: OK"
