<?php

namespace App\Cms;

/**
 * Catalogue of page-builder components.
 *
 * Each type describes the fields an editor sees. Wording lives in "fields"
 * and is stored per language; "settings" are language-neutral options.
 *
 * Field types: text, textarea, markdown, url, number, boolean,
 * media (one file), media_list (several files), repeater (list of rows).
 */
final class BlockTypes
{
    /** @return array<string, array<string, mixed>> */
    public static function all(): array
    {
        return [
            'hero' => [
                'label' => 'Hero banner',
                'description' => 'Large opening banner with headline, buttons and an image.',
                'settings' => [
                    ['key' => 'image_media_id', 'type' => 'media', 'kinds' => ['image'], 'label' => 'Banner image'],
                ],
                'fields' => [
                    ['key' => 'kicker', 'type' => 'text', 'label' => 'Kicker (small text above the title)'],
                    ['key' => 'title', 'type' => 'text', 'label' => 'Title'],
                    ['key' => 'intro', 'type' => 'textarea', 'label' => 'Introduction'],
                    ['key' => 'primary_label', 'type' => 'text', 'label' => 'Main button label'],
                    ['key' => 'primary_url', 'type' => 'url', 'label' => 'Main button link'],
                    ['key' => 'secondary_label', 'type' => 'text', 'label' => 'Second button label'],
                    ['key' => 'secondary_url', 'type' => 'url', 'label' => 'Second button link'],
                    ['key' => 'image_alt', 'type' => 'text', 'label' => 'Image description (alt text)'],
                    ['key' => 'image_placeholder', 'type' => 'text', 'label' => 'Text shown while no image is set'],
                ],
            ],
            'indicators' => [
                'label' => 'Key indicators',
                'description' => 'A row of verified figures. Mark unverified values as placeholders.',
                'settings' => [],
                'fields' => [
                    ['key' => 'title', 'type' => 'text', 'label' => 'Section title (for screen readers)'],
                    ['key' => 'items', 'type' => 'repeater', 'label' => 'Indicators', 'fields' => [
                        ['key' => 'label', 'type' => 'text', 'label' => 'Label'],
                        ['key' => 'value', 'type' => 'text', 'label' => 'Value'],
                        ['key' => 'source', 'type' => 'text', 'label' => 'Source'],
                        ['key' => 'is_placeholder', 'type' => 'boolean', 'label' => 'This is a placeholder, not a verified value'],
                    ]],
                ],
            ],
            'about' => [
                'label' => 'About / mandate',
                'description' => 'Short introduction with a list of key points.',
                'settings' => [],
                'fields' => [
                    ['key' => 'kicker', 'type' => 'text', 'label' => 'Kicker'],
                    ['key' => 'title', 'type' => 'text', 'label' => 'Title'],
                    ['key' => 'body', 'type' => 'textarea', 'label' => 'Text'],
                    ['key' => 'link_label', 'type' => 'text', 'label' => 'Link label'],
                    ['key' => 'link_url', 'type' => 'url', 'label' => 'Link'],
                    ['key' => 'items', 'type' => 'repeater', 'label' => 'Key points', 'fields' => [
                        ['key' => 'title', 'type' => 'text', 'label' => 'Title'],
                        ['key' => 'description', 'type' => 'textarea', 'label' => 'Description'],
                    ]],
                ],
            ],
            'news_panel' => [
                'label' => 'News panel',
                'description' => 'Latest published news, press releases and events, filled automatically.',
                'settings' => [
                    ['key' => 'limit', 'type' => 'number', 'label' => 'Number of items', 'min' => 1, 'max' => 8],
                ],
                'fields' => [
                    ['key' => 'title', 'type' => 'text', 'label' => 'Title'],
                    ['key' => 'view_all_label', 'type' => 'text', 'label' => '"View all" link label'],
                ],
            ],
            'rich_text' => [
                'label' => 'Text',
                'description' => 'A heading and formatted text (Markdown).',
                'settings' => [],
                'fields' => [
                    ['key' => 'title', 'type' => 'text', 'label' => 'Title'],
                    ['key' => 'body', 'type' => 'markdown', 'label' => 'Text (Markdown)'],
                ],
            ],
            'cta' => [
                'label' => 'Call to action',
                'description' => 'A coloured strip with a message and one button.',
                'settings' => [],
                'fields' => [
                    ['key' => 'title', 'type' => 'text', 'label' => 'Title'],
                    ['key' => 'text', 'type' => 'textarea', 'label' => 'Text'],
                    ['key' => 'label', 'type' => 'text', 'label' => 'Button label'],
                    ['key' => 'url', 'type' => 'url', 'label' => 'Button link'],
                ],
            ],
            'faq' => [
                'label' => 'FAQ',
                'description' => 'Questions and answers in an accordion.',
                'settings' => [],
                'fields' => [
                    ['key' => 'title', 'type' => 'text', 'label' => 'Title'],
                    ['key' => 'items', 'type' => 'repeater', 'label' => 'Questions', 'fields' => [
                        ['key' => 'question', 'type' => 'text', 'label' => 'Question'],
                        ['key' => 'answer', 'type' => 'markdown', 'label' => 'Answer (Markdown)'],
                    ]],
                ],
            ],
            'document_list' => [
                'label' => 'Document list',
                'description' => 'Downloadable documents chosen from the media library. Pick the files for each language.',
                'settings' => [],
                'fields' => [
                    ['key' => 'title', 'type' => 'text', 'label' => 'Title'],
                    ['key' => 'media_ids', 'type' => 'media_list', 'kinds' => ['document'], 'label' => 'Documents'],
                ],
            ],
            'media_embed' => [
                'label' => 'Video or audio',
                'description' => 'A video or podcast from the media library, with a player.',
                'settings' => [],
                'fields' => [
                    ['key' => 'title', 'type' => 'text', 'label' => 'Title'],
                    ['key' => 'media_id', 'type' => 'media', 'kinds' => ['video', 'audio'], 'label' => 'File'],
                    ['key' => 'caption', 'type' => 'textarea', 'label' => 'Description'],
                ],
            ],
        ];
    }

    /** @return list<string> */
    public static function keys(): array
    {
        return array_keys(self::all());
    }

    public static function exists(string $type): bool
    {
        return array_key_exists($type, self::all());
    }

    /** @return array<string, mixed>|null */
    public static function get(string $type): ?array
    {
        return self::all()[$type] ?? null;
    }

    /**
     * Empty content for a new block of this type.
     *
     * @return array<string, mixed>
     */
    public static function blankContent(string $type): array
    {
        $content = [];

        foreach (self::get($type)['fields'] ?? [] as $field) {
            $content[$field['key']] = match ($field['type']) {
                'repeater', 'media_list' => [],
                'boolean' => false,
                default => '',
            };
        }

        return $content;
    }

    /**
     * Empty row for a repeater field.
     *
     * @param  array<string, mixed>  $field
     * @return array<string, mixed>
     */
    public static function blankRow(array $field): array
    {
        $row = [];

        foreach ($field['fields'] ?? [] as $sub) {
            $row[$sub['key']] = $sub['type'] === 'boolean' ? false : '';
        }

        return $row;
    }

    /** @return array<string, mixed> */
    public static function blankSettings(string $type): array
    {
        $settings = [];

        foreach (self::get($type)['settings'] ?? [] as $field) {
            $settings[$field['key']] = $field['type'] === 'number' ? ($field['min'] ?? 3) : '';
        }

        if ($type === 'news_panel') {
            $settings['limit'] = 3;
        }

        return $settings;
    }

    /** Does this content hold anything an editor typed? */
    public static function hasContent(array $content): bool
    {
        foreach ($content as $value) {
            if (is_array($value)) {
                if (self::hasContent($value)) {
                    return true;
                }
            } elseif (is_string($value) && trim($value) !== '') {
                return true;
            }
        }

        return false;
    }
}
