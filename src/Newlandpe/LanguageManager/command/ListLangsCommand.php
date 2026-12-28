<?php

declare(strict_types=1);

namespace Newlandpe\LanguageManager\command;

use Newlandpe\LanguageManager\Main;
use pocketmine\command\Command;
use pocketmine\command\CommandSender;
use pocketmine\plugin\PluginOwned;
use pocketmine\utils\TextFormat as TF;

class ListLangsCommand extends Command implements PluginOwned {

    private Main $plugin;

    public function __construct(Main $plugin) {
        parent::__construct("listlangs", "List available languages.", "/listlangs");
        $this->setPermission("languagemanager.command.listlangs");
        $this->plugin = $plugin;
    }

    public function execute(CommandSender $sender, string $commandLabel, array $args): bool {
        if (!$this->testPermission($sender)) {
            return true;
        }

        $sender->sendMessage(TF::GREEN . $this->plugin->getTranslator()->translateFor($sender, "command.listlangs.header"));
        foreach ($this->plugin->getAvailableLocales() as $locale) {
            $sender->sendMessage(TF::GREEN . "- " . $locale);
        }
        return true;
    }

    public function getOwningPlugin(): Main {
        return $this->plugin;
    }
}
