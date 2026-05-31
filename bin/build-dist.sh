#!/usr/bin/env bash
# Build a wp.org-ready zip of the plugin.
# Excludes development files (vendor, tests, .github, .git, node_modules, etc.).
#
# Usage:
#   bash bin/build-dist.sh
#
# Output:
#   dist/pixel-for-openai-ads.zip — ready to upload to wordpress.org/plugins/developers/add/

set -euo pipefail

SCRIPT_DIR="$(cd "$(dirname "${BASH_SOURCE[0]}")" && pwd)"
PLUGIN_DIR="$(cd "$SCRIPT_DIR/.." && pwd)"
SLUG="pixel-for-openai-ads"
DIST_DIR="$PLUGIN_DIR/dist"
STAGE_DIR="$DIST_DIR/$SLUG"
ZIP_PATH="$DIST_DIR/$SLUG.zip"

echo "Building $SLUG dist zip..."

# Clean previous build.
rm -rf "$DIST_DIR"
mkdir -p "$STAGE_DIR"

# Copy plugin runtime files. NEVER include dev files.
INCLUDE=(
	"pixel-for-openai-ads.php"
	"uninstall.php"
	"readme.txt"
	"LICENSE"
	"includes"
	"languages"
)

for item in "${INCLUDE[@]}"; do
	if [ -e "$PLUGIN_DIR/$item" ]; then
		cp -R "$PLUGIN_DIR/$item" "$STAGE_DIR/"
	fi
done

# Strip macOS metadata.
find "$STAGE_DIR" -name ".DS_Store" -delete 2>/dev/null || true
find "$STAGE_DIR" -name "._*"      -delete 2>/dev/null || true

# Build the zip from the dist dir (so the zip contains a top-level $SLUG/ folder).
cd "$DIST_DIR"
rm -f "$ZIP_PATH"
zip -rq "$ZIP_PATH" "$SLUG"

# Verify size + structure.
SIZE_BYTES=$(stat -f%z "$ZIP_PATH" 2>/dev/null || stat -c%s "$ZIP_PATH")
SIZE_KB=$(( SIZE_BYTES / 1024 ))
MAX_KB=10240  # 10 MB hard cap per wp.org rules.

echo ""
echo "Output: $ZIP_PATH"
echo "Size: ${SIZE_KB} KB (wp.org limit: 10240 KB)"
if [ "$SIZE_KB" -gt "$MAX_KB" ]; then
	echo "ERROR: zip exceeds wp.org's 10 MB upload limit." >&2
	exit 1
fi

echo ""
echo "Zip contents:"
unzip -l "$ZIP_PATH" | tail -20

echo ""
echo "Ready to upload at https://wordpress.org/plugins/developers/add/"
