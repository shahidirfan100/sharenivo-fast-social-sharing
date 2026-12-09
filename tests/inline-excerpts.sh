#!/usr/bin/env bash
set -euo pipefail

wp option update permalink_structure ''
wp option patch update sharenivo_settings locations inline enabled true --format=json
wp option patch update sharenivo_settings locations inline position both
wp option patch update sharenivo_settings social_meta enabled true --format=json

auto=$(wp post create --post_title='Automatic excerpt' --post_status=publish \
  --post_content='Automatic content remains visible.' --porcelain)
manual=$(wp post create --post_title='Manual excerpt' --post_status=publish \
  --post_content='Manual content remains visible.' --post_excerpt='Manual excerpt remains selected.' --porcelain)
override=$(wp post create --post_title='Sharing override' --post_status=publish \
  --post_content='Custom sharing content remains visible.' --porcelain)
wp post meta update "$override" _sharenivo_share_meta \
  '{"description":"Custom sharing description remains selected."}' --format=json

scratch=$(mktemp -d)
php -S 127.0.0.1:8080 > "$scratch/php.log" 2>&1 &
server=$!
trap 'kill "$server" 2>/dev/null || true; rm -rf "$scratch"' EXIT
curl --retry 10 --retry-connrefused --retry-delay 1 --max-time 15 -fsS \
  http://127.0.0.1:8080/wp-login.php -o /dev/null

check_post() {
  local id=$1 content=$2 description=$3
  local html="$scratch/post.html"
  curl --max-time 15 -fsS "http://127.0.0.1:8080/?p=$id" -o "$html"
  grep -Fq "$content" "$html"
  grep -Fq "<meta property=\"og:description\" content=\"$description\"" "$html"
  test "$(grep -o 'sharenivo-share--inline' "$html" | wc -l)" -eq 2
}

check_post "$auto" 'Automatic content remains visible.' 'Automatic content remains visible.'
check_post "$manual" 'Manual content remains visible.' 'Manual excerpt remains selected.'
check_post "$override" 'Custom sharing content remains visible.' 'Custom sharing description remains selected.'
