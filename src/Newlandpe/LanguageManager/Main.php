<?php

declare(strict_types=1);

namespace Newlandpe\LanguageManager;

use Newlandpe\Language\LanguageLoader;
use Newlandpe\Language\LocaleProvider;
use Newlandpe\Language\LocaleResolverInterface;
use Newlandpe\Language\PluginTranslator;
use Newlandpe\Language\TranslatorInterface;
use Newlandpe\LanguageManager\command\LangManagerCommand;
use Newlandpe\LanguageManager\command\ListLangsCommand;
use Newlandpe\LanguageManager\command\MyLangCommand;
use Newlandpe\LanguageManager\command\SetLangCommand;
use pocketmine\player\Player;
use pocketmine\plugin\PluginBase;
use pocketmine\utils\Config;
use function array_map;
use function in_array;
use function strcasecmp;
use function strtolower;

class Main extends PluginBase implements LocaleProvider {

    private Config $playerLanguageConfig;
    private ManagedLocaleResolver $localeResolver;
    private PluginTranslator $translator;

    public function onEnable(): void {
        $this->saveDefaultConfig();
        $this->saveResource("languages/en_US.yml");
        $this->saveResource("languages/uk_UA.yml");

        $this->playerLanguageConfig = new Config($this->getDataFolder() . "player_languages.yml", Config::YAML, []);
        $this->localeResolver = new ManagedLocaleResolver($this->playerLanguageConfig);

        if (!$this->reload()) {
            $this->getLogger()->critical("No languages loaded. Plugin disabled.");
            $this->getServer()->getPluginManager()->disablePlugin($this);
            return;
        }

        $this->getServer()->getCommandMap()->registerAll($this->getName(), [
            new SetLangCommand($this),
            new MyLangCommand($this),
            new ListLangsCommand($this),
            new LangManagerCommand($this)
        ]);

        $this->getLogger()->info($this->translator->translateFor(null, "plugin.enabled"));
    }

    public function reload(): bool {
        $this->reloadConfig();
        $this->playerLanguageConfig->reload();

        $languages = LanguageLoader::loadFromDirectory($this->getDataFolder() . "languages");
        if ($languages === []) {
            return false;
        }

        $loadedLocales = array_map(static fn($language): string => $language->getLocale(), $languages);
        $configDefault = (string) $this->getConfig()->get("default-language", "en_US");

        $missingDefault = false;
        $fallbackKey = null;
        if (in_array($configDefault, $loadedLocales, true)) {
            $effectiveDefault = $configDefault;
        } else {
            $missingDefault = true;
            if (in_array("en_US", $loadedLocales, true)) {
                $effectiveDefault = "en_US";
                $fallbackKey = "plugin.default_language_fallback_en_us";
            } else {
                $effectiveDefault = $loadedLocales[0];
                $fallbackKey = "plugin.default_language_fallback_first_loaded";
            }
        }

        $this->translator = new PluginTranslator($this, $languages, $this->localeResolver, $effectiveDefault);

        if ($missingDefault) {
            $this->getLogger()->warning($this->translator->translateFor(null, "plugin.default_language_not_found", ["locale" => $configDefault]));
            $this->getLogger()->info($this->translator->translateFor(null, $fallbackKey, ["locale" => $effectiveDefault]));
        }

        return true;
    }

    public function getTranslator(): TranslatorInterface {
        return $this->translator;
    }

    public function getLocaleResolver(): LocaleResolverInterface {
        return $this->localeResolver;
    }

    public function getPlayerLocale(Player $player): string {
        return $this->localeResolver->resolve($player);
    }

    public function setPlayerLocale(Player $player, string $locale): bool {
        $canonical = $this->resolveLocaleName($locale);
        if ($canonical === null) {
            return false;
        }

        $originalKey = $player->getName();
        $lowerKey = strtolower($originalKey);
        if ($originalKey !== $lowerKey && $this->playerLanguageConfig->exists($originalKey)) {
            $this->playerLanguageConfig->remove($originalKey);
        }

        $this->playerLanguageConfig->set($lowerKey, $canonical);
        $this->playerLanguageConfig->save();
        return true;
    }

    public function resolveLocaleName(string $locale): ?string {
        foreach ($this->translator->getLocales() as $available) {
            if (strcasecmp($available, $locale) === 0) {
                return $available;
            }
        }

        return null;
    }

    /**
     * @return string[]
     */
    public function getAvailableLocales(): array {
        return $this->translator->getLocales();
    }

    public function hasLocale(string $locale): bool {
        return $this->resolveLocaleName($locale) !== null;
    }

    public function getDefaultLocale(): string {
        return $this->translator->getDefaultLocale();
    }

    public function setDefaultLocale(string $locale): bool {
        $canonical = $this->resolveLocaleName($locale);
        if ($canonical === null) {
            return false;
        }

        $this->getConfig()->set("default-language", $canonical);
        $this->getConfig()->save();
        $this->reload();
        return true;
    }

    public function getPlayerLanguageConfig(): Config {
        return $this->playerLanguageConfig;
    }
}
