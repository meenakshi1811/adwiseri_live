<?php

namespace App\Support;

/**
 * Shows the key details of an email ("Amount (USD) : 28.00", "Due Date : 13-07-2026", ...) as a two-column
 * table. Templates keep their simple "<strong>Label :</strong> value" lines, which stay easy to edit in the
 * template editor; the table is built when the email is rendered (see web.dynamic_email_template).
 *
 * A run of two or more consecutive detail lines becomes one table. A detail line is a paragraph, or a
 * <br>-separated line inside one, that starts with a short bold label ending in a colon, followed by the
 * value: "<strong>Due Date :</strong> 13-07-2026" or "<strong>Plan Name</strong> : Premium". A bold label
 * with the value on the next line ("<strong>Description:</strong><br>...") takes the rest of the paragraph
 * as its value. Anything else (greetings, headings such as "Have a question?", lists) is left as it is.
 */
final class EmailDetailsTable
{
    private const MIN_ROWS = 2;

    private const MAX_LABEL_LENGTH = 48;

    private const ROW = '/^<(strong|b)\b[^>]*>\s*([^<>]+?)\s*(:?)\s*<\/\1>\s*(:?)\s*(.*)$/is';

    private const BORDER = '#e3e1fb';

    public static function tabulate(?string $html): string
    {
        $html = (string) $html;
        if ($html === '' || !preg_match('/<(strong|b)\b/i', $html)) {
            return $html;
        }

        if (!preg_match_all('/<p\b[^>]*>(.*?)<\/p>/is', $html, $matches, PREG_SET_ORDER | PREG_OFFSET_CAPTURE)) {
            return $html;
        }

        // Group consecutive detail paragraphs (only whitespace between them).
        $groups = [];
        $current = null;
        foreach ($matches as $match) {
            $start = $match[0][1];
            $end = $start + strlen($match[0][0]);
            $rows = self::rows($match[1][0]);

            if ($rows === null) {
                $current = null;
                continue;
            }

            if ($current !== null && trim(substr($html, $groups[$current]['end'], $start - $groups[$current]['end'])) === '') {
                $groups[$current]['end'] = $end;
                $groups[$current]['rows'] = array_merge($groups[$current]['rows'], $rows);
                continue;
            }

            $groups[] = ['start' => $start, 'end' => $end, 'rows' => $rows];
            $current = array_key_last($groups);
        }

        foreach (array_reverse($groups) as $group) {
            if (count($group['rows']) < self::MIN_ROWS) {
                continue;
            }
            $html = substr($html, 0, $group['start']) . self::table($group['rows']) . substr($html, $group['end']);
        }

        return $html;
    }

    /** @param list<array{0: string, 1: string}> $rows */
    public static function table(array $rows): string
    {
        $cell = 'padding:9px 12px;border:1px solid ' . self::BORDER . ';font-family:Arial,Helvetica,sans-serif;'
            . 'font-size:14px;line-height:1.5;color:#1f2937;vertical-align:top;text-align:left;';

        $html = '<table class="email-details" width="100%" cellpadding="0" cellspacing="0" border="0" '
            . 'style="width:100%;max-width:100%;table-layout:fixed;border-collapse:collapse;margin:6px 0 18px 0;border:1px solid ' . self::BORDER . ';">';

        foreach ($rows as [$label, $value]) {
            $html .= '<tr>'
                . '<td width="40%" style="' . $cell . 'width:40%;background:#f5f4ff;font-weight:bold;">' . $label . '</td>'
                . '<td width="60%" style="' . $cell . 'width:60%;background:#ffffff;word-wrap:break-word;overflow-wrap:break-word;word-break:break-word;">' . $value . '</td>'
                . '</tr>';
        }

        return $html . '</table>';
    }

    /**
     * The detail rows of one paragraph, or null when it is not made only of detail lines.
     *
     * @return list<array{0: string, 1: string}>|null
     */
    private static function rows(string $inner): ?array
    {
        $lines = array_values(array_filter(
            array_map(static fn ($line) => self::trim($line), preg_split('/<br\s*\/?>/i', $inner)),
            static fn ($line) => $line !== ''
        ));

        if ($lines === []) {
            return null;
        }

        $rows = [];
        foreach ($lines as $i => $line) {
            if (!preg_match(self::ROW, $line, $m) || ($m[3] === '' && $m[4] === '')) {
                return null;
            }

            $label = trim(html_entity_decode($m[2], ENT_QUOTES | ENT_HTML5, 'UTF-8'));
            if ($label === '' || mb_strlen($label) > self::MAX_LABEL_LENGTH) {
                return null;
            }

            $value = self::trim($m[5]);
            if ($value === '') {
                // "<strong>Description:</strong><br>text": the rest of the paragraph is the value.
                $rest = array_slice($lines, $i + 1);
                if ($rest === []) {
                    return null;
                }
                $rows[] = [e($label), implode('<br>', $rest)];

                return $rows;
            }

            $rows[] = [e($label), $value];
        }

        return $rows;
    }

    private static function trim(string $text): string
    {
        return preg_replace('/^(?:\s|&nbsp;|&#160;)+|(?:\s|&nbsp;|&#160;)+$/u', '', $text) ?? trim($text);
    }
}
