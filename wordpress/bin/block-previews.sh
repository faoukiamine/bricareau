#!/usr/bin/env bash
# Screenshots of the Bricareau blocks for the editor's block library
# (themes/bricareau/assets/block-previews/<block>.webp, see inc/block-previews.php).
#
# Needs the local site running and seeded (docker compose up -d; wp bricareau seed),
# Google Chrome or Chromium, and Python 3 with Pillow.
# Usage: bin/block-previews.sh [block ...]   (all blocks by default)
set -euo pipefail

root="$(cd "$(dirname "$0")/.." && pwd)"
out="$root/themes/bricareau/assets/block-previews"
shots="$(mktemp -d)"
trap 'rm -rf "$shots"' EXIT
chrome="$(command -v google-chrome || command -v chromium || command -v chromium-browser)"

mkdir -p "$out"
(cd "$root" && docker compose run --rm -T wpcli wp bricareau block-preview-urls 2>/dev/null) | while read -r block url; do
	if [ "$#" -gt 0 ] && [[ ! " $* " =~ " $block " ]]; then
		continue
	fi
	case "$url" in *\?*) sep='&' ;; *) sep='?' ;; esac
	echo "$block <- $url"
	# Transparent page background: the empty space under the block is cropped below.
	"$chrome" --headless=new --disable-gpu --hide-scrollbars --no-first-run \
		--window-size=1280,1100 --default-background-color=00000000 \
		--screenshot="$shots/$block.png" "${url}${sep}bricareau_block_preview=${block}" >/dev/null 2>&1
done

python3 - "$shots" "$out" <<'PY'
import sys, pathlib
from PIL import Image

shots, out = map(pathlib.Path, sys.argv[1:])
for png in sorted(shots.glob('*.png')):
    image = Image.open(png).convert('RGBA')
    box = image.getchannel('A').getbbox()
    if not box:
        print(f'{png.stem}: page vide, ignoré')
        continue
    image = image.crop((0, box[1], image.width, box[3]))
    image = image.resize((640, round(image.height * 640 / image.width)), Image.LANCZOS)
    background = Image.new('RGB', image.size, 'white')
    background.paste(image, mask=image.getchannel('A'))
    background.save(out / f'{png.stem}.webp', 'WEBP', quality=80)
    print(f'{png.stem}.webp {background.width}x{background.height}')
PY
