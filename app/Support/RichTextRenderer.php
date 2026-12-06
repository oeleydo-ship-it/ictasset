<?php

namespace App\Support;

use Illuminate\Support\Str;

class RichTextRenderer
{
    /**
     * Render lightweight markdown-like text safely into HTML and extract a table of contents.
     *
     * @return array{html: string, toc: array<int, array{id: string, title: string}>}
     */
    public static function render(?string $text): array
    {
        $content = str_replace(["\r\n", "\r"], "\n", (string) $text);
        $lines = explode("\n", $content);

        $htmlParts = [];
        $toc = [];
        $usedIds = [];
        $paragraphBuffer = [];
        $inList = false;

        $flushParagraph = static function () use (&$paragraphBuffer, &$htmlParts): void {
            if ($paragraphBuffer === []) {
                return;
            }

            $joined = implode(' ', array_map('trim', $paragraphBuffer));
            if ($joined !== '') {
                $htmlParts[] = '<p>'.self::formatInline($joined).'</p>';
            }

            $paragraphBuffer = [];
        };

        $closeList = static function () use (&$inList, &$htmlParts): void {
            if (! $inList) {
                return;
            }

            $htmlParts[] = '</ul>';
            $inList = false;
        };

        foreach ($lines as $rawLine) {
            $trimmed = trim($rawLine);

            if ($trimmed === '') {
                $flushParagraph();
                $closeList();

                continue;
            }

            if (str_starts_with($trimmed, '## ')) {
                $flushParagraph();
                $closeList();

                $title = trim(substr($trimmed, 3));
                $baseId = Str::slug($title) ?: 'section';
                $id = $baseId;
                $counter = 2;
                while (in_array($id, $usedIds, true)) {
                    $id = $baseId.'-'.$counter;
                    $counter++;
                }
                $usedIds[] = $id;

                $toc[] = [
                    'id' => $id,
                    'title' => $title,
                ];

                $htmlParts[] = '<h2 id="'.e($id).'">'.self::formatInline($title).'</h2>';

                continue;
            }

            if (str_starts_with($trimmed, '### ')) {
                $flushParagraph();
                $closeList();

                $title = trim(substr($trimmed, 4));
                $htmlParts[] = '<h3>'.self::formatInline($title).'</h3>';

                continue;
            }

            if (str_starts_with($trimmed, '- ') || str_starts_with($trimmed, '* ')) {
                $flushParagraph();

                if (! $inList) {
                    $htmlParts[] = '<ul>';
                    $inList = true;
                }

                $itemText = trim(substr($trimmed, 2));
                $htmlParts[] = '<li>'.self::formatInline($itemText).'</li>';

                continue;
            }

            $closeList();
            $paragraphBuffer[] = $trimmed;
        }

        $flushParagraph();
        $closeList();

        return [
            'html' => implode("\n", $htmlParts),
            'toc' => $toc,
        ];
    }

    private static function formatInline(string $text): string
    {
        $escaped = e($text);

        return (string) preg_replace('/\*\*(.+?)\*\*/', '<strong>$1</strong>', $escaped);
    }
}
