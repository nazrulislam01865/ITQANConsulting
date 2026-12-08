<?php

namespace App\Services\Translation;

use App\Models\FooterMenuItem;
use App\Models\HomeSection;
use App\Models\HomeSectionItem;
use App\Models\Insight;
use App\Models\NavigationMenuItem;
use App\Models\SiteSetting;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

/**
 * Knows which English fields of the site are translated (spec 1.1).
 *
 * Home page sections and their items follow config/landing.php: every field
 * of type text, textarea, html, lines or pairs is translated, unless it is
 * marked 'translate' => false. Links, images, icons, choices, numbers and
 * personal data are never sent to the translator.
 */
class TranslationRegistry
{
    public const TYPE_SECTION = 'home_section';
    public const TYPE_ITEM = 'home_section_item';
    public const TYPE_HEADER = 'navigation_menu_item';
    public const TYPE_FOOTER = 'footer_menu_item';
    public const TYPE_SITE = 'site_setting';
    public const TYPE_INSIGHT = 'insight';
    /** Fixed wording of the page templates (config/ui_text.php): no record, the key is "group.name". */
    public const TYPE_PAGE_TEXT = 'page_text';
    public const PAGE_TEXT_GROUP = 'page_text';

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

    /** @return array<string,string> source type => model class */
    public function types(): array
    {
        return [
            self::TYPE_SECTION => HomeSection::class,
            self::TYPE_ITEM => HomeSectionItem::class,
            self::TYPE_HEADER => NavigationMenuItem::class,
            self::TYPE_FOOTER => FooterMenuItem::class,
            self::TYPE_SITE => SiteSetting::class,
            self::TYPE_INSIGHT => Insight::class,
        ];
    }

    public function typeOf(Model $model): ?string
    {
        $type = array_search($model::class, $this->types(), true);

        return $type === false ? null : $type;
    }

    /** @return list<TranslatableField> every registered field of the whole site */
    public function all(): array
    {
        $fields = [];

        $sections = HomeSection::query()->landing()->ordered()->with('items')->get();

        foreach ($sections as $section) {
            array_push($fields, ...$this->sectionFields($section));

            foreach ($section->items as $item) {
                $item->setRelation('section', $section);
                array_push($fields, ...$this->itemFields($item));
            }
        }

        foreach (NavigationMenuItem::query()->currentSite()->ordered()->get() as $link) {
            array_push($fields, ...$this->headerFields($link));
        }

        foreach (FooterMenuItem::query()->currentSite()->ordered()->get() as $link) {
            array_push($fields, ...$this->footerFields($link));
        }

        if ($site = SiteSetting::current()) {
            array_push($fields, ...$this->siteFields($site));
        }

        if (Schema::hasTable('insights')) {
            foreach (Insight::query()->orderBy('id')->get() as $insight) {
                array_push($fields, ...$this->insightFields($insight));
            }
        }

        array_push($fields, ...$this->pageTextFields());

        return $fields;
    }

    /** @return list<TranslatableField> the fixed wording of the page templates */
    public function pageTextFields(): array
    {
        $fields = [];

        foreach ((array) config('ui_text', []) as $group => $entries) {
            foreach ((array) $entries as $name => [$text, $where]) {
                $fields[] = $this->make(
                    self::TYPE_PAGE_TEXT,
                    $group . '.' . $name,
                    'text',
                    (string) $text,
                    // Tells the translator where it is shown (column holds 80 characters).
                    ['type' => 'text', 'context' => mb_substr('page: ' . $where, 0, 80)],
                    true,
                    self::PAGE_TEXT_GROUP,
                    'Page wording › ' . $where
                );
            }
        }

        return $fields;
    }

    /** @return list<TranslatableField> the registered fields of one record */
    public function fieldsFor(Model $model): array
    {
        return match (true) {
            $model instanceof HomeSection => $this->sectionFields($model),
            $model instanceof HomeSectionItem => $this->itemFields($model),
            $model instanceof NavigationMenuItem => $this->headerFields($model),
            $model instanceof FooterMenuItem => $this->footerFields($model),
            $model instanceof SiteSetting => $this->siteFields($model),
            $model instanceof Insight => $this->insightFields($model),
            default => [],
        };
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

            $fields[] = $this->make(
                self::TYPE_SECTION,
                (string) $section->id,
                $key,
                $this->read($section, $key),
                $field,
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

            $fields[] = $this->make(
                self::TYPE_ITEM,
                (string) $item->id,
                $key,
                $this->read($item, $key),
                $field,
                (bool) $item->is_active && (bool) $section->is_active,
                $section->section_key,
                $section->admin_title . ' › ' . $itemLabel . ' › ' . ($field['label'] ?? $key),
            );
        }

        return $fields;
    }

    /** @return list<TranslatableField> */
    private function headerFields(NavigationMenuItem $link): array
    {
        return [
            $this->make(self::TYPE_HEADER, (string) $link->id, 'label', (string) $link->label, ['type' => 'text', 'context' => 'navigation_label'], (bool) $link->is_active, 'header_menu', 'Header menu › ' . $link->label),
        ];
    }

    /** @return list<TranslatableField> */
    private function footerFields(FooterMenuItem $link): array
    {
        return [
            $this->make(self::TYPE_FOOTER, (string) $link->id, 'label', (string) $link->label, ['type' => 'text', 'context' => 'footer_label'], (bool) $link->is_active, 'footer_menu', 'Footer menu › ' . $link->label),
            $this->make(self::TYPE_FOOTER, (string) $link->id, 'group_title', (string) $link->group_title, ['type' => 'text', 'context' => 'footer_heading'], (bool) $link->is_active, 'footer_menu', 'Footer menu › ' . $link->label . ' › Group title'),
        ];
    }

    /** @return list<TranslatableField> */
    private function siteFields(SiteSetting $site): array
    {
        $fields = [];

        foreach (self::SITE_FIELDS as $key => $label) {
            $fields[] = $this->make(self::TYPE_SITE, (string) $site->id, $key, (string) $site->{$key}, ['type' => 'text', 'context' => 'site_' . $key], true, 'site_settings', 'Site settings › ' . $label);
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

        return [
            $this->make(self::TYPE_INSIGHT, (string) $insight->id, 'title', (string) $insight->title, ['type' => 'text', 'context' => 'article_title'], (bool) $insight->is_active, 'insights', $where . 'Title'),
            $this->make(self::TYPE_INSIGHT, (string) $insight->id, 'topic', (string) $insight->topic, ['type' => 'text', 'context' => 'tag_label'], (bool) $insight->is_active, 'insights', $where . 'Topic'),
            $this->make(self::TYPE_INSIGHT, (string) $insight->id, 'excerpt', (string) $insight->excerpt, ['type' => 'textarea', 'context' => 'article_summary'], (bool) $insight->is_active, 'insights', $where . 'Summary'),
            $this->make(self::TYPE_INSIGHT, (string) $insight->id, 'body', $body, ['type' => 'lines', 'context' => 'article_body: one paragraph per line; keep "## " at the start of heading lines'], (bool) $insight->is_active, 'insights', $where . 'Story text'),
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

    /** @param array<string,mixed> $definition */
    private function make(string $type, string $key, string $field, string $text, array $definition, bool $active, string $group, string $label): TranslatableField
    {
        // Line endings are made the same so a re-save never looks like a change.
        $text = str_replace(["\r\n", "\r"], "\n", $text);
        $fieldType = $definition['type'] ?? 'text';

        $format = match (true) {
            $fieldType === 'lines' => 'lines',
            $fieldType === 'pairs' => 'pairs',
            $fieldType === 'html' || $text !== strip_tags($text) => 'html',
            default => 'text',
        };

        $context = $definition['context'] ?? match (true) {
            $field === 'label' => 'section_label',
            $field === 'button_text' => 'button_label',
            $field === 'badge' => 'tag_label',
            $fieldType === 'html' => 'heading',
            $fieldType === 'lines' => 'list',
            $fieldType === 'pairs' => 'heading_text_list',
            $fieldType === 'textarea' => 'body_text',
            default => 'short_text',
        };

        return new TranslatableField(
            $type,
            $key,
            $field,
            $text,
            $context,
            $format,
            $active && TranslatableField::textHasWords($text),
            $group,
            Str::limit(strip_tags($label), 250, '…'),
        );
    }
}
