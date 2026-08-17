# Shohelrana SMM API Manager

A provider-agnostic WordPress/WooCommerce plugin that automatically forwards paid WooCommerce SMM orders to configured SMM providers.

## Providers

- Master SMM
- SMMX Spark
- SMM HID

## Requirements

- WordPress 6.4+
- WooCommerce
- PHP 8.0+
- HTTPS-enabled WordPress site

## What it does

The plugin maps individual WooCommerce products to a provider service ID and quantity multiplier. When a WooCommerce payment is completed, the plugin can submit the mapped order to the selected provider automatically.

Each product can store:

- Provider slug
- Provider-specific service ID
- Quantity multiplier
- Optional target field meta key

If the target meta key is left blank, the plugin attempts to detect a URL from the order item metadata.

## Safe Test Mode

Safe Test Mode is enabled by default. While enabled, paid orders are inspected and logged in the WooCommerce order, but no provider order is submitted.

Keep Safe Test Mode enabled while adding or changing providers and product mappings. Disable it only after the mapping has been verified.

## Configuration

Open:

**WordPress Admin → SMM API Manager**

For each provider, enter its API key and confirm the API endpoint. API keys are stored server-side in WordPress options and are not printed back into the admin page source.

Then configure products from:

**Products → Edit Product → SMM API Mapping**

Example:

```text
Provider: Master SMM
Service ID: 12345
Quantity Multiplier: 1000
Target Field Meta Key: blank
```

A WooCommerce quantity of `1` becomes an API quantity of `1000`.

## Security notes

- API keys are not committed to this repository.
- API keys are stored in WordPress options on the site where the plugin runs.
- Provider requests use WordPress HTTP APIs.
- Provider requests require HTTPS.
- HTTP redirects are disabled for provider requests.
- Admin settings and product mappings use WordPress capability checks, nonces, sanitization, and output escaping.
- Safe Test Mode defaults to ON.

## Provider endpoints

Default endpoints configured by the plugin:

- Master SMM: `https://api.mastersmmprovider.com`
- SMMX Spark: `https://smmxspark.com/api/v2`
- SMM HID: `https://smmhid.com/api/v2`

## Repository safety

Never commit:

- WordPress database exports containing API keys
- screenshots containing API keys
- `.env` files
- server backups
- copied production configuration
- provider credentials

## Development

Validate PHP syntax before committing:

```bash
find . -name '*.php' -print0 | xargs -0 -n1 php -l
```

## License

GPL-2.0-or-later. See [LICENSE](LICENSE).
