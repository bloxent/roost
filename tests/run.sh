#!/usr/bin/env bash
# tests/run.sh <url> <panel container>: every test that runs by itself. Roost of this folder must be installed there, with the servers of own-seed.php
# (this puts them there) and the extensions Players, Worlds and Versions for the tabs of a game. PANEL_PASSWORD is the one of the test people.
# What the tests change for Roost is put back at the end. Not in here: move.sh (an update, it installs), speed.mjs (numbers, no right or wrong), ways.mjs (pictures).
cd "$(dirname "$0")/.." || exit 2
export MSYS_NO_PATHCONV=1
url=$1 panel=$2 bad=0
[ -n "$panel" ] && [ -n "$PANEL_PASSWORD" ] || { echo "usage: PANEL_PASSWORD=... tests/run.sh <url> <panel container>"; exit 2; }
work=$(mktemp -d "${TEMP_DIR:-/tmp}/run-XXXXXX") || exit 2
version() { sed -n 's/.*"version": *"\([^"]*\)".*/\1/p' | head -1; }
want=$(version < extension.json) have=$(docker exec "$panel" cat /app/extensions/roost/extension.json 2>/dev/null | version)
[ "$want" = "$have" ] || { echo "did not run: $panel has '${have:-none}' and this folder is $want"; exit 1; }

# one <name> <what the last line of a good run says> <command...>: a run that says nothing is a bad one.
one() {
    local name=$1 good=$2; shift 2
    local out code last; out=$("$@" 2>&1); code=$?
    last=$(grep -vE '^\s*$|Warning|--trace-warnings' <<< "$out" | tail -1)
    if [ $code = 0 ] && grep -qE "$good" <<< "$out"; then echo "right  $name: $(grep -cE '^ok ' <<< "$out" | sed 's/^0$//;s/$/ right, /;s/^ right, $//')$last"
    else echo "WRONG  $name (code $code)"; grep -E 'FAIL|BAD|Error|WRONG|^not ' <<< "$out" | head -12; echo "       $last"; bad=1; fi
}
strip="node --experimental-strip-types"
one addresses 'fine$' $strip tests/addresses.mjs
one flags 'fine$' $strip tests/flags.mjs
one words 'fine$' node tests/words.mjs
one menus '.' $strip scripts/check-ways.mjs
one looks '.' $strip scripts/check.mjs
one languages '.' $strip scripts/words.mjs

for file in own-seed.php own.php state.php; do docker cp "tests/$file" "$panel:/tmp/$file" >/dev/null || exit 1; done
docker exec "$panel" php /tmp/own-seed.php || exit 1
docker exec "$panel" php /tmp/state.php keep /tmp/roost-state.json || exit 1
back() { docker exec "$panel" php /tmp/state.php back /tmp/roost-state.json; }
trap back EXIT
set_look() { docker exec "$panel" php /app/artisan tinker --execute="app(Roost\\Look::class)->definition()->update($1);"; }
docker exec "$panel" php /app/artisan tinker --execute="Pterodactyl\\Facades\\Extensions::settings('roost')->setMany(['content' => null, 'guest' => null]); DB::table('extension_settings')->where('extension', 'roost')->where(fn (\$q) => \$q->where('key', 'like', 'theme.%')->orWhereNotNull('user_id'))->delete(); Cache::flush();" >/dev/null
set_look "['serverBar' => true]" >/dev/null
survival=$(docker exec "$panel" php /app/artisan tinker --execute="echo Pterodactyl\\Models\\Server::where('name', 'Survival')->value('uuidShort');" | tr -dc 'a-f0-9')

one panel ' good, 0 bad$' docker exec -u nginx -e PANEL_PASSWORD "$panel" php /tmp/own.php
one own ' good, 0 bad$' node tests/own.mjs "$url"
one moves '^ok .*no page errors' node tests/moves.mjs "$url" "$survival"
one touch '^ok ' node tests/touch.mjs "$url" "$survival"
# Loupe with a panel whose every value was changed, and a design kept from then.
docker cp tests/fill.php "$panel:/tmp/fill.php" >/dev/null; docker exec -u nginx "$panel" php /tmp/fill.php > "$work/filled.json"; mkdir -p "$work/studio"
one studio ' 0 wrong$' node tests/studio.mjs "$url" "$panel" php/settings.json "$work/studio"
echo "pictures and files: $work"
exit $bad
