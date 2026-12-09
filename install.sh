#!/usr/bin/env bash
set -Eeuo pipefail

usage() {
    printf 'Usage: %s [--dry-run] [Rebecca template directory]\n' "${0##*/}"
}

dry_run=false
if [[ ${1:-} == --dry-run ]]; then
    dry_run=true
    shift
fi
if [[ ${1:-} == --help || ${1:-} == -h ]]; then
    usage
    exit 0
fi
if [[ $# -gt 1 || ${1:-} == -* ]]; then
    usage >&2
    exit 2
fi

url='https://github.com/Alfred-1313/rebeka-subscription-template/releases/latest/download/index.html'
directory=${1:-/var/lib/rebecca/templates/subscription}
target="$directory/index.html"

if [[ $dry_run == true ]]; then
    printf 'Would install %s to %s\n' "$url" "$target"
    exit 0
fi

mkdir -p -- "$directory"
if [[ -L $target || ( -e $target && ! -f $target ) ]]; then
    printf 'Expected a regular file at %s\n' "$target" >&2
    exit 1
fi

staged=$(mktemp -- "$directory/.index.html.XXXXXX")
trap 'rm -f -- "$staged"' EXIT
curl --fail --silent --show-error --location --proto '=https' --proto-redir '=https' \
    --connect-timeout 10 --max-time 60 --output "$staged" "$url"
if ! grep -qi '<!doctype html>' "$staged" || ! grep -qi '</html>' "$staged"; then
    printf 'The downloaded template is incomplete or invalid.\n' >&2
    exit 1
fi

if [[ -f $target ]]; then
    if cmp -s -- "$target" "$staged"; then
        printf 'The template is already current at %s\n' "$target"
        exit 0
    fi
    backup=$(mktemp -- "$directory/index.html.backup.XXXXXX")
    cp -p -- "$target" "$backup"
    printf 'Saved the previous template to %s\n' "$backup"
fi

chmod 0644 -- "$staged"
mv -fT -- "$staged" "$target"
printf 'Installed the template at %s\n' "$target"
