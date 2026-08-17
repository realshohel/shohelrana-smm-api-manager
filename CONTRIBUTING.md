# Contributing

Thanks for helping improve Shohelrana SMM API Manager.

Before opening a pull request:

1. Run the PHP syntax check.
2. Do not include API keys or production credentials.
3. Test provider connection changes with Safe Test Mode enabled.
4. Do not change existing provider mappings unless the change is intentional and documented.

```bash
find . -name '*.php' -print0 | xargs -0 -n1 php -l
```
