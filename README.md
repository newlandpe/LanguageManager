<img src=".github/logo.png" align="right" width="128" alt="LanguageManager logo">

# LanguageManager

[![Build](https://github.com/newlandpe/LanguageManager/actions/workflows/build.yml/badge.svg?branch=main)](https://github.com/newlandpe/LanguageManager/actions/workflows/build.yml)

A comprehensive language management plugin for PocketMine-MP, built upon the [libLanguage](https://github.com/newlandpe/libLanguage) virion, designed to provide a centralized and extensible solution for handling multi-language support across your server. This plugin allows other plugins to easily integrate and utilize a unified language system.

## Features

- **Centralized Language Management:** Manage all server languages from a single, unified system.
- **Player-Specific Language Preferences:** Allows players to set and save their preferred language, which is then used for all localized messages.
- **Flexible Translation:** Leverages `libLanguage`'s `PluginTranslator` for efficient and flexible message translation, supporting placeholders and fallback mechanisms.
- **Command-Based Management:** Provides a suite of commands for server administrators and players to manage languages.
- **Automatic Language Fallback:** Handles default server language fallback if the configured language is not found.
- **Easy Configuration:** Simple `config.yml` for managing default language and other settings.

## Installation

Follow these quick steps to install LanguageManager on your PocketMine-MP server:

1. Download `LanguageManager.phar` from the [Build workflow artifacts](https://github.com/newlandpe/LanguageManager/actions/workflows/build.yml) or the [Releases page](https://github.com/newlandpe/LanguageManager/releases).
2. Place `LanguageManager.phar` into the `plugins/` folder of your PocketMine-MP server.
3. Restart your server.

## Configuration

The plugin generates a `config.yml` file in `plugin_data/LanguageManager/` upon first run. You can customize various settings there, including:

- Default server language
- Fallback language settings

Language files are located in `plugin_data/LanguageManager/languages/`. You can modify existing language files or add new ones.

## Commands & Permissions

| Command | Permission | Default | Description |
| --- | --- | --- | --- |
| `/setlang <locale>` | `languagemanager.command.setlang` | `true` | Set your preferred language. |
| `/mylang` | `languagemanager.command.mylang` | `true` | Show your current language. |
| `/listlangs` | `languagemanager.command.listlangs` | `true` | List all available languages. |
| `/langmanager` | `languagemanager.command.base` | `true` | Main command for LanguageManager (shows help when no subcommand is given). |
| `/langmanager help` | `languagemanager.command.help` | `true` | Show the LanguageManager help guide. |
| `/langmanager reload` | `languagemanager.command.reload` | `op` | Reload the plugin's configuration and language files. |
| `/langmanager set <player> <locale>` | `languagemanager.command.set` | `op` | Set a specific player's preferred language. |
| `/langmanager setdefault <locale>` | `languagemanager.command.setdefault` | `op` | Set the default server language. |

## Adding a New Language

LanguageManager makes it easy to add new languages without needing to modify any code.

1. **Create a Language File:** Create a new `.yml` file for your language. The filename **must** be a valid [Minecraft: Bedrock Edition locale code](https://wiki.bedrock.dev/text/text-intro#vanilla-languages) (e.g., `de_DE.yml` for German, `fr_FR.yml` for French).
2. **Translate Messages:** Copy the contents from an existing language file (like `en_US.yml`) into your new file and translate all the messages.
3. **Upload the File:** Place your new language file in the `plugin_data/LanguageManager/languages/` directory on your server.
4. **Reload and Use:** Restart your server or use the `/langmanager reload` command. The new language will be automatically detected and made available for players to use with `/setlang <your_new_locale>`.

If you use an invalid locale for the filename, the server will not crash. Instead, you will see a warning in the console, and the file will be skipped.

## Integration with Other Plugins

Because virions are shaded per PHAR, each plugin keeps its own isolated translations (there is no global translation hub or cross-plugin translation fallback).

### Automatic Integration (`libLanguage`)

Plugins built with `libLanguage` that use the default locale resolver (`DefaultLocaleResolver`, i.e. passing `null` as `$localeResolver` to `PluginTranslator`) automatically respect each player's `/setlang` preference whenever `LanguageManager` is installed and enabled. No extra code or dependency declaration is required.

### Explicit Shading-Safe API

When you need to integrate directly with `LanguageManager` from another plugin (for example, with a custom locale resolver or to query available locales), use its shading-safe methods on `Newlandpe\LanguageManager\Main` — they only accept and return standard PHP / PocketMine-MP types:

- `getPlayerLocale(Player $player): string` — returns the player's saved locale, or falls back to `$player->getLocale()`.
- `setPlayerLocale(Player $player, string $locale): bool` — saves a player's locale if it matches a loaded locale (case-insensitive).
- `getAvailableLocales(): string[]` — returns the list of locales loaded by `LanguageManager`.
- `getDefaultLocale(): string` — returns the active default server locale.
- `setDefaultLocale(string $locale): bool` — updates `default-language` in `config.yml` and reloads translations.
- `hasLocale(string $locale): bool` / `resolveLocaleName(string $locale): ?string` — checks or canonicalizes a locale name.

> [!NOTE]
> `Main` also implements `Newlandpe\Language\LocaleProvider` (`getLocaleResolver()`), but because shaded virion interfaces differ across PHARs, cross-plugin callers should wrap `getPlayerLocale(Player)` in their own `LocaleResolverInterface` implementation rather than passing `getLocaleResolver()` directly.

```php
<?php

namespace YourPlugin;

use Newlandpe\Language\LocaleResolverInterface;
use Newlandpe\Language\PluginTranslator;
use Newlandpe\Language\TranslatorInterface;
use Newlandpe\LanguageManager\Main as LanguageManagerMain;
use pocketmine\event\Listener;
use pocketmine\event\player\PlayerJoinEvent;
use pocketmine\player\Player;
use pocketmine\plugin\PluginBase;

class YourPlugin extends PluginBase implements Listener {

    private TranslatorInterface $translator;

    public function onEnable(): void {
        $this->getServer()->getPluginManager()->registerEvents($this, $this);
        $this->saveResource("languages/en_US.yml");

        $manager = $this->getServer()->getPluginManager()->getPlugin("LanguageManager");
        $resolver = ($manager instanceof LanguageManagerMain && $manager->isEnabled())
            ? new class($manager) implements LocaleResolverInterface {
                public function __construct(private LanguageManagerMain $manager) {}

                public function resolve(Player $player): string {
                    return $this->manager->getPlayerLocale($player);
                }
            }
            : null;

        $this->translator = PluginTranslator::fromDirectory(
            $this,
            $this->getDataFolder() . "languages",
            $resolver,
            "en_US"
        );
    }

    public function onPlayerJoin(PlayerJoinEvent $event): void {
        $player = $event->getPlayer();
        $player->sendMessage($this->translator->translateFor(
            $player,
            "myplugin.welcome.message",
            ["player" => $player->getName()]
        ));
    }
}
```

## Contributing

Contributions are welcome and appreciated! Here's how you can contribute:

1. Fork the project
2. Create your feature branch (`git checkout -b feature/AmazingFeature`)
3. Commit your changes (`git commit -m 'Add some AmazingFeature'`)
4. Push to the branch (`git push origin feature/AmazingFeature`)
5. Open a Pull Request

Please make sure to update tests as appropriate and adhere to the existing coding style.

## License

This project is licensed under the CSSM Unlimited License v2.0 (CSSM-ULv2). Please note that this is a custom license. See the [LICENSE](LICENSE) file for details.
