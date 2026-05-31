# wp.org Plugin Directory Assets

This directory holds the visual assets the WordPress.org Plugin Directory uses
on the plugin's listing page. The `10up/action-wordpress-plugin-deploy` GitHub
Action syncs this directory to the `assets/` subdirectory of the plugin's SVN
repository on every tagged release.

## Required files (before submission to wp.org or before first tagged release)

| File | Dimensions | Purpose |
|---|---|---|
| `banner-772x250.png` | 772×250 | Plugin page banner (1x) |
| `banner-1544x500.png` | 1544×500 | Plugin page banner (2x, retina) |
| `icon-128x128.png` | 128×128 | Plugin listing thumbnail (1x) |
| `icon-256x256.png` | 256×256 | Plugin listing thumbnail (2x, retina) |
| `screenshot-1.png` | flexible | Maps to "1." in the readme.txt Screenshots section |
| `screenshot-2.png` | flexible | Maps to "2." in the readme.txt Screenshots section |
| `screenshot-3.png` | flexible | etc. |
| `screenshot-4.png` | flexible | etc. |

## Status

**None of these are yet committed.** They require a design pass and are not
blocking the initial plugin code submission to wp.org — wp.org accepts a
plugin without banner/icon/screenshots, and you can add them via SVN later.

However, having them in place at submission makes the plugin look serious from
day one and improves wp.org search rankings.

## Brand consistency

Match the Shopify listing's visual identity at
https://apps.shopify.com/pixel-for-openai-ads for cross-platform brand
recognition. Same icon, same color palette, same general layout.

## Screenshots to capture (suggested)

1. Settings page with Pixel ID + CAPI key filled in
2. Test Connection button showing "✓ Connection successful"
3. Recent Activity panel with delivered + failed events
4. Storefront page-source view showing the corrected snippet (NO `registration_completed`)
5. OpenAI Ads Manager showing events flowing in
