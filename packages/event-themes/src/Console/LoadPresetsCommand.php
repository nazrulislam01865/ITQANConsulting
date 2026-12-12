<?php

namespace Itqan\EventThemes\Console;

use Illuminate\Console\Command;
use Itqan\EventThemes\PresetLoader;

class LoadPresetsCommand extends Command
{
    protected $signature = 'event-themes:presets {--replace : Reset presets that already exist to the colours in the config file (their images are kept)}';

    protected $description = 'Load the ready-made event theme presets from config/event-themes.php';

    public function handle(PresetLoader $loader): int
    {
        $result = $loader->load((bool) $this->option('replace'));
        $this->info(sprintf('Presets: %d added, %d reset.', $result['added'], $result['updated']));

        return self::SUCCESS;
    }
}
