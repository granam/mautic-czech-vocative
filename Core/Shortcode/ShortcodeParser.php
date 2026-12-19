<?php
namespace MauticPlugin\GranamCzechVocativeBundle\Core\Shortcode;

class ShortcodeParser
{
    /**
     * x = white characters and comments are ignored, i = Mautic writes headings in a generated plain text in upper case.
     * Everything is possessive, so that a bracket before a long text, an embedded image for example, takes no time.
     */
    private const SHORTCODE = '~
        (?:\[|%5B)                                      # opening bracket, native or URL encoded
            (?:
                \s*+\[(?<bracketedName>[^\[\]]*+)\]\s*+    # the email preview has [First Name]
                | (?<name>(?:
                    [^\[\]|%]++|%(?!5[BD])|\|(?!\s*+vocative)
                    | \[(?:[^\[\]|]++|\|(?!\s*+vocative))*+\]    # a note in the name of a contact, Petr [VIP]
                )*+)
            )
            \|\s*+vocative(?:_(?<language>[a-z]{2,3}(?:[_-][a-z]{2,4})?))?\s*+
            (?:\(+(?<options>(?:(?!%5D)[^)\]])*+)\)*+)?              # the closing parenthesis can be missing
            \s*+
        (?:\]|%5D)
    ~xiu';

    /** @return list<Shortcode> */
    public function findShortcodes(string $text): array
    {
        if (\stripos($text, 'vocative') === false) {
            return [];
        }
        $text = \mb_scrub($text, 'UTF-8'); // a single invalid character would stop the search, and so the whole sending
        $matchCount = \preg_match_all(self::SHORTCODE, $text, $matches, \PREG_SET_ORDER | \PREG_UNMATCHED_AS_NULL);
        if ($matchCount === false) {
            throw new \RuntimeException('Can not search for vocative shortcodes: ' . \preg_last_error_msg());
        }

        return \array_map(
            fn (array $match): Shortcode => $this->createShortcode(
                $match[0],
                $this->trim($match['bracketedName'] ?? $match['name'] ?? ''),
                $match['language'] ?? '',
                $match['options'] ?? ''
            ),
            $matches
        );
    }

    private function createShortcode(string $text, string $name, string $language, string $options): Shortcode
    {
        $aliases = [];
        foreach (\explode(',', $options) as $option) {
            $option = $this->trim($option);
            if (\preg_match('~^lang\s*=\s*(?<language>.*)$~isu', $option, $matches) === 1) {
                $language = $language !== '' ? $language : $matches['language'];
            } else {
                $aliases[] = $option !== '' ? $option : null;
            }
        }

        return new Shortcode($text, $name, $language, $aliases[0] ?? null, $aliases[1] ?? null, $aliases[2] ?? null);
    }

    /** Unlike the native function it removes also a non-breaking space. */
    private function trim(string $text): string
    {
        return (string)\preg_replace('~^\s++|\s++$~u', '', $text);
    }
}
