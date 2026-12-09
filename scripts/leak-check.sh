#!/usr/bin/env bash
# Leak check before publishing: looks for secrets, personal data, private URLs and old vendor names.
#   scripts/leak-check.sh            the committed tree (git grep); exits 1 on any hit
#   scripts/leak-check.sh --history  also every commit on every ref (git log -G), listed per pattern with the files;
#                                    history hits are a report only (history is never rewritten here), plus the
#                                    commit author and committer identities and refs other than branches and tags
# The owner's public brand (Zawdam, zawdam.dev) is the copyright holder and plugin author, so it is allowed.
# Lock files are skipped: they hold third-party package metadata (public author emails of PHP packages).
set -euo pipefail
cd "$(dirname "$0")/.."

# name|extended regex
patterns=(
  'secret: API key or token|AKIA[0-9A-Z]{16}|gh[pousr]_[A-Za-z0-9]{30,}|sk_(live|test)_[A-Za-z0-9]{10,}|xox[abpr]-[A-Za-z0-9-]{10,}|api[_-]?key["'"'"']?[[:space:]]*[:=][[:space:]]*["'"'"'][A-Za-z0-9_-]{16,}'
  'secret: private key|BEGIN [A-Z ]*PRIVATE KEY'
  'secret: .env or credentials file content|^(DB_PASSWORD|AWS_SECRET_ACCESS_KEY|STRIPE_SECRET)='
  'personal: home directory path|/Users/[A-Za-z]|/home/[a-z][a-z0-9_-]*/'
  'personal: private email address|[A-Za-z0-9._%+-]+@(gmail|googlemail|outlook|hotmail|live|yahoo|icloud|proton|protonmail|zawdam)\.'
  'personal: phone number|\+[0-9]{2}[ -]?[0-9]{3}[ -]?[0-9]{3}[ -]?[0-9]{3}'
  'private URL: staging, local or internal host|https?://[a-z0-9.-]*(staging|\.stage\.|\.local([:/]|$)|\.internal([:/]|$)|\.lan([:/]|$))|192\.168\.[0-9]+\.[0-9]+'
  'vendor: old brand or licence store|FCG|Easy Digital Downloads|\bEDD\b|edd_action|zavyn/license/'
)
exclude=(':!scripts/leak-check.sh' ':!composer.lock' ':!pnpm-lock.yaml')

hits=0
echo "== working tree"
for entry in "${patterns[@]}"; do
  name=${entry%%|*}
  re=${entry#*|}
  # The uninstall legacy list (T-78) names the old licence options on purpose.
  out=$(git grep -I -n -E "$re" -- . "${exclude[@]}" | grep -v -E '^packages/core/uninstall\.php:|^scripts/uninstall-selftest\.php:' || true)
  if [[ -n $out ]]; then
    echo "FAIL $name"
    echo "$out" | sed 's/^/     /' | cut -c1-200
    hits=$((hits + 1))
  else
    echo "ok   $name"
  fi
done

if [[ " $* " == *" --history "* ]]; then
  echo
  echo "== history (report only: every commit on every ref)"
  for entry in "${patterns[@]}"; do
    name=${entry%%|*}
    re=${entry#*|}
    commits=$(git log --all --format=%h -G"$re" -- . "${exclude[@]}" || true)
    if [[ -z $commits ]]; then
      echo "ok   $name"
      continue
    fi
    echo "HIT  $name"
    for c in $commits; do
      files=$(for f in $(git show "$c" --format= --name-only -- . "${exclude[@]}"); do
        git show "$c" --format= -U0 -- "$f" | grep -E '^[-+]' | grep -v -E '^(\+\+\+|---) ' | grep -q -E "$re" && printf '%s ' "$f"
      done || true)
      echo "     $(git log -1 --format='%h %ad' --date=short "$c") ${files}"
    done
  done
  echo
  echo "== commit identities (author and committer names and emails are public once pushed)"
  git log --all --format='%an <%ae>%n%cn <%ce>' | sort | uniq -c | sort -rn | sed 's/^/     /'
  echo
  echo "== refs other than branches, tags and remotes (pushed only with --all or --mirror)"
  git for-each-ref --format='%(refname)' | grep -v -E '^refs/(heads|tags|remotes)/' | sed 's|/[^/]*$||' | sort | uniq -c | sed 's/^/     /' || true
fi

[[ $hits -eq 0 ]] && echo "leak check: working tree clean." || echo "leak check: $hits pattern(s) found in the working tree."
exit $(( hits > 0 ? 1 : 0 ))
