<?php

declare(strict_types=1);

namespace Newlandpe\LanguageManager;

use Newlandpe\Language\LocaleResolverInterface;
use pocketmine\player\Player;
use pocketmine\utils\Config;
use function is_string;
use function strtolower;

class ManagedLocaleResolver implements LocaleResolverInterface {

    public function __construct(private Config $playerLanguageConfig) {}

    public function resolve(Player $player): string {
        $lowerKey = strtolower($player->getName());
        $saved = $this->playerLanguageConfig->get($lowerKey);
        if (!is_string($saved) || $saved === "") {
            $saved = $this->playerLanguageConfig->get($player->getName());
        }

        if (is_string($saved) && $saved !== "") {
            return $saved;
        }

        return $player->getLocale();
    }
}
