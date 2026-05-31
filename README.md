# Pixel for OpenAI Ads — WooCommerce

WordPress / WooCommerce plugin that installs a corrected OpenAI Ads pixel and forwards conversion events server-side via OpenAI's Conversions API.

**Sibling to** [reach-pixel](https://github.com/joinreach-ai/reach-pixel) — the Shopify version of the same product.

## What it does

- Injects the corrected OpenAI Ads pixel in your storefront `<head>` (no `registration_completed`-on-every-page-load bug)
- Listens for WooCommerce events and forwards them server-side via OpenAI's Conversions API
- Dual-fire (browser + server) with shared `event_id` for OpenAI dedup
- Uses Action Scheduler (WC-bundled) for retry-on-failure event delivery
- PHP 8.0+, WordPress 6.0+, WooCommerce 7.0+

## Install (end users)

From the WordPress.org Plugin Directory: [`pixel-for-openai-ads`](https://wordpress.org/plugins/pixel-for-openai-ads/) (pending review at first ship).

## Architecture

Designed in [`../PLAN-woocommerce-v1.md`](../PLAN-woocommerce-v1.md) via `/plan-eng-review`. Key decisions:

- **V1 routing:** direct-to-OpenAI from merchant's PHP (no Reach backend)
- **Async delivery:** Action Scheduler queue with retry
- **CAPI key storage:** `wp_options` + `PIXEL_OPENAI_CAPI_KEY` constant override
- **Event firing:** dual (browser JS + PHP hooks) with shared event_id
- **Test coverage:** PHPUnit + Playwright + regression test for the registration_completed bug

V2 (later) adds an opt-in "send through Reach backend" mode for the data flywheel.

## Develop

```bash
composer install
composer run phpcs       # WordPress Coding Standards
composer run phpunit     # Requires WP test scaffolding (see tests/bootstrap.php)
```

To set up the WP test environment locally, run the standard WP scaffold once:

```bash
# Get the helper script
curl -O https://raw.githubusercontent.com/wp-cli/scaffold-command/main/templates/install-wp-tests.sh
mkdir -p bin
mv install-wp-tests.sh bin/
chmod +x bin/install-wp-tests.sh

# Set up DB + WP test suite
bash bin/install-wp-tests.sh wordpress_test root '' localhost latest
```

## Release

Tagging a release on `main` triggers a GitHub Action that deploys to wordpress.org SVN.

```bash
git tag 1.0.0
git push origin 1.0.0
```

Required secrets:
- `WPORG_SVN_USERNAME`
- `WPORG_SVN_PASSWORD`

## File map

```
pixel-for-openai-ads.php          # Main plugin file + headers + bootstrap
uninstall.php                      # Cleanup on plugin delete
readme.txt                         # wp.org-format readme
includes/
  class-plugin.php                 # Bootstrap singleton + activation/deactivation + migrations
  class-settings.php               # Admin page + getters (with PIXEL_OPENAI_CAPI_KEY override)
  class-pixel-injector.php         # wp_head client-side snippet (no registration_completed bug)
  class-event-forwarder.php        # WC hooks → Action Scheduler → CAPI POST
tests/
  bootstrap.php                    # WP test environment loader
  unit/                            # PHPUnit tests
  e2e/                             # Playwright E2E (TBD)
```

## License

GPL-2.0-or-later. See [LICENSE](LICENSE).
