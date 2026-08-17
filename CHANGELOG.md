# Changelog

## 0.4.0

- Added SMM HID as a third provider.
- Kept Master SMM and SMMX Spark mappings compatible with the same provider/service/multiplier model.
- Added provider-specific connection tests.
- Kept Safe Test Mode enabled by default.
- Hardened provider HTTP requests with HTTPS validation and redirects disabled.
- API keys remain server-side and are not rendered back into admin HTML.

## 0.3.0

- Added SMMX Spark as a second provider.
- Preserved Master SMM mappings and order flow.
- Added provider selection to WooCommerce product mapping.

## 0.2.x

- Added Safe Test Mode.
- Added product-level provider/service/quantity mapping.
- Added automatic WooCommerce order forwarding.
- Added provider order ID recording in WooCommerce order item metadata.
