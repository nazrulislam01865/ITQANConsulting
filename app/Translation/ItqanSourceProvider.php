<?php

namespace App\Translation;

use App\Models\HomeSection;
use App\Models\HomeSectionItem;
use App\Models\Insight;
use App\Models\SiteSetting;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Itqan\TranslationEngine\Contracts\SourceProvider;
use Itqan\TranslationEngine\TranslatableField;

/**
 * This website's content for the translation engine (config/translation.php
 * 'sources'): home page sections and their items, site settings and Insights
 * stories. The header and footer menus are described on their models
 * (#[Translatable]); the page wording comes from config/ui_text.php.
 *
 * Home page sections and items follow config/landing.php: every field of
 * type text, textarea, html, lines or pairs is translated, unless it is
 * marked 'translate' => false. Links, images, icons, choices, numbers and
 * personal data are never sent to the translator.
 */
class ItqanSourceProvider implements SourceProvider
{
    public const TYPE_SECTION = 'home_section';
    public const TYPE_ITEM = 'home_section_item';
    public const TYPE_SITE = 'site_setting';
    public const TYPE_INSIGHT = 'insight';

    /** Field types from config/landing.php that hold words. */
    private const TEXT_TYPES = ['text', 'textarea', 'html', 'lines', 'pairs'];

    /** Site settings shown to visitors as words (not the name, email or files). */
    private const SITE_FIELDS = [
        'tagline' => 'Footer tagline',
        'description' => 'Site description',
        'address' => 'Address',
        'primary_cta_text' => 'Main button text',
        'copyright' => 'Copyright line',
    ];

    public function types(): array
    {
        return [
            self::TYPE_SECTION => HomeSection::class,
            self::TYPE_ITEM => HomeSectionItem::class,
            self::TYPE_SITE => SiteSetting::class,
            self::TYPE_INSIGHT => Insight::class,
        ];
    }

    public function all(): iterable
    {
        $fields = [];

        foreach (HomeSection::query()->landing()->ordered()->with('items')->get() as $section) {
            array_push($fields, ...$this->sectionFields($section));

            foreach ($section->items as $item) {
                $item->setRelation('section', $section);
                array_push($fields, ...$this->itemFields($item));
            }
        }

        if ($site = SiteSetting::current()) {
            array_push($fields, ...$this->siteFields($site));
        }

        if (Schema::hasTable('insights')) {
            foreach (Insight::query()->orderBy('id')->get() as $insight) {
                array_push($fields, ...$this->insightFields($insight));
            }
        }

        return $fields;
    }

    public function fieldsFor(Model $model): array
    {
        return match (true) {
            $model instanceof HomeSection => $this->sectionFields($model),
            $model instanceof HomeSectionItem => $this->itemFields($model),
            $model instanceof SiteSetting => $this->siteFields($model),
            $model instanceof Insight => $this->insightFields($model),
            default => [],
        };
    }

    /** Hiding or showing a section also hides or shows the words of its items. */
    public function dependents(Model $model): iterable
    {
        if (! $model instanceof HomeSection) {
            return [];
        }

        return $model->items()->get()->each(fn (HomeSectionItem $item) => $item->setRelation('section', $model));
    }

    public function groups(): array
    {
        $groups = [
            'site_settings' => ['label' => 'Site settings', 'url' => $this->url('admin.site-settings.edit')],
            'insights' => ['label' => 'Insights', 'list_label' => 'Insights stories', 'url' => $this->url('admin.insights.index')],
        ];

        if (Schema::hasTable('home_sections')) {
            foreach (HomeSection::query()->get(['id', 'section_key', 'admin_title']) as $section) {
                $groups[$section->section_key] = [
                    'label' => (string) $section->admin_title,
                    'list_label' => 'Home › ' . $section->admin_title,
                    'url' => Route::has('admin.home.sections.edit') ? route('admin.home.sections.edit', $section) : null,
                ];
            }
        }

        return $groups;
    }

    /** @return list<TranslatableField> */
    private function sectionFields(HomeSection $section): array
    {
        $definition = config('landing.sections.' . $section->section_key);

        if (! is_array($definition)) {
            return [];
        }

        $fields = [];

        foreach ($definition['fields'] ?? [] as $key => $field) {
            if (! $this->isTranslatable($field)) {
                continue;
            }

            $fields[] = TranslatableField::make(
                self::TYPE_SECTION,
                (string) $section->id,
                $key,
                $this->read($section, $key),
                (string) ($field['type'] ?? 'text'),
                $field['context'] ?? null,
                (bool) $section->is_active,
                $section->section_key,
                $section->admin_title . ' › ' . ($field['label'] ?? $key),
            );
        }

        return $fields;
    }

    /** @return list<TranslatableField> */
    private function itemFields(HomeSectionItem $item): array
    {
        $section = $item->section;
        $definition = $section ? config('landing.sections.' . $section->section_key . '.items.' . $item->item_type) : null;

        if (! is_array($definition)) {
            return [];
        }

        $name = trim(strip_tags((string) ($item->title ?: $item->badge ?: $item->text)));
        $itemLabel = ($definition['label'] ?? $item->item_type) . ($name !== '' ? ' “' . Str::limit($name, 40) . '”' : ' #' . $item->id);

        $fields = [];

        foreach ($definition['fields'] ?? [] as $key => $field) {
            if (! $this->isTranslatable($field)) {
                continue;
            }

            $fields[] = TranslatableField::make(
                self::TYPE_ITEM,
                (string) $item->id,
                $key,
                $this->read($item, $key),
                (string) ($field['type'] ?? 'text'),
                $field['context'] ?? null,
                (bool) $item->is_active && (bool) $section->is_active,
                $section->section_key,
                $section->admin_title . ' › ' . $itemLabel . ' › ' . ($field['label'] ?? $key),
            );
        }

        return $fields;
    }

    /** @return list<TranslatableField> */
    private function siteFields(SiteSetting $site): array
    {
        $fields = [];

        foreach (self::SITE_FIELDS as $key => $label) {
            $fields[] = TranslatableField::make(self::TYPE_SITE, (string) $site->id, $key, (string) $site->{$key}, 'text', 'site_' . $key, true, 'site_settings', 'Site settings › ' . $label);
        }

        return $fields;
    }

    /**
     * An Insights story. Hidden stories are kept but not translated. The body
     * is sent one paragraph per line (blank lines left out); lines starting
     * with "## " are headings and must keep that mark.
     *
     * @return list<TranslatableField>
     */
    private function insightFields(Insight $insight): array
    {
        $title = (string) $insight->getOriginal('title') ?: (string) $insight->title;
        $where = 'Insights › ' . Str::limit($title, 60) . ' › ';
        $body = implode("\n", array_values(array_filter(
            array_map('trim', preg_split('/\r\n|\r|\n/', (string) $insight->body) ?: []),
            fn (string $line) => $line !== ''
        )));
        $id = (string) $insight->id;
        $active = (bool) $insight->is_active;

        return [
            TranslatableField::make(self::TYPE_INSIGHT, $id, 'title', (string) $insight->title, 'text', 'article_title', $active, 'insights', $where . 'Title'),
            TranslatableField::make(self::TYPE_INSIGHT, $id, 'topic', (string) $insight->topic, 'text', 'tag_label', $active, 'insights', $where . 'Topic'),
            TranslatableField::make(self::TYPE_INSIGHT, $id, 'excerpt', (string) $insight->excerpt, 'textarea', 'article_summary', $active, 'insights', $where . 'Summary'),
            TranslatableField::make(self::TYPE_INSIGHT, $id, 'body', $body, 'lines', 'article_body: one paragraph per line; keep "## " at the start of heading lines', $active, 'insights', $where . 'Story text'),
        ];
    }

    /** @param array<string,mixed> $definition */
    private function isTranslatable(array $definition): bool
    {
        return in_array($definition['type'] ?? null, self::TEXT_TYPES, true)
            && ($definition['translate'] ?? true) !== false;
    }

    private function read(Model $model, string $key): string
    {
        if (str_starts_with($key, 'settings.')) {
            $value = ($model->settings ?? [])[substr($key, strlen('settings.'))] ?? '';
        } else {
            $value = $model->getAttribute($key);
        }

        if (is_array($value)) {
            $value = implode("\n", array_map('strval', $value));
        }

        return (string) ($value ?? '');
    }

    private function url(string $route): ?string
    {
        return Route::has($route) ? route($route) : null;
    }
}
