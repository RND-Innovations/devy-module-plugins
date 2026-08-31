# DeVy Plugins Module

Plugin and configuration management module for the **DeVy Framework**.

The Plugins module provides functionality for discovering, managing, configuring, and integrating plugins within DeVy applications.

## Requirements

* PHP 8.3+
* DeVy Core `^1.0`

## Installation

The Plugins module is installed by the **DeVy Installer**.

It is placed in the application's modules directory:

```text
modules/
└── Plugins/
```

Manual installation is not recommended unless you are developing or testing the module.

## Module Structure

The module follows the standard DeVy module structure:

```text
Plugins/
├── src/
│   ├── Controllers/
│   └── Services/
├── assets/
│   └── ...
├── views/
│   └── ...
├── module.php
├── composer.json
├── README.md
└── LICENSE
```

## Namespace

The module uses the following PHP namespace:

```php
DeVy\Modules\Plugins
```

The physical module directory is:

```text
modules/Plugins/
```

The directory name and PHP namespace are intentionally separate.

## Features

The Plugins module provides functionality for:

* Discovering installed plugins
* Managing plugin configuration
* Enabling and disabling plugins
* Plugin administration interface
* Plugin metadata management
* Integration with the DeVy module system
* Plugin configuration management
* Providing plugin-related services to DeVy applications

The module is designed to provide a centralized management layer for plugins while allowing individual plugins to remain independent from the core framework.

## Plugin Integration

Plugins can integrate with DeVy through the framework's module and hook systems.

This allows plugins to extend application functionality without modifying DeVy Core or existing modules directly.

## Development

Clone the DeVy framework and place this module in:

```text
modules/Plugins/
```

After making changes to PHP classes, regenerate Composer's autoloader if necessary:

```bash
composer dump-autoload
```

## Compatibility

| DeVy Core | Plugins Module |
| --------- | -------------- |
| 1.x       | 1.x            |

## License

This module is released under the MIT License.

See [LICENSE](LICENSE) for the full license text.

---

**DeVy Framework**
Developed by **RND Innovations**
