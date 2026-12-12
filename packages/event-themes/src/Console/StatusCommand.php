<?php

namespace Itqan\EventThemes\Console;

use Illuminate\Console\Command;
use Itqan\EventThemes\Models\ThemeEvent;
use Itqan\EventThemes\Models\ThemeSetting;
use Itqan\EventThemes\ThemeResolver;

class StatusCommand extends Command
{
    protected $signature = 'event-themes:status';

    protected $description = 'Show which event theme is live and which are coming up';

    public function handle(ThemeResolver $resolver): int
    {
        $this->line('Master switch (EVENT_THEMES): ' . (config('event-themes.enabled', true) ? 'on' : 'off'));
        $this->line('Paused in the admin: ' . (ThemeSetting::paused() ? 'yes' : 'no'));
        $this->line('Timezone: ' . ThemeEvent::timezone());

        $resolver->forget();
        $live = $resolver->live();
        $this->line('Live now: ' . ($live ? $live->name : 'none (normal design)'));

        $rows = ThemeEvent::query()->orderBy('starts_at')->get()->map(fn (ThemeEvent $event) => [
            $event->name,
            $event->localStart()->format('Y-m-d H:i'),
            $event->localEnd()->format('Y-m-d H:i'),
            $event->status(),
        ]);

        if ($rows->isNotEmpty()) {
            $this->table(['Event', 'Starts', 'Ends', 'Status'], $rows->all());
        }

        return self::SUCCESS;
    }
}
