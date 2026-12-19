<?php
namespace MauticPlugin\GranamCzechVocativeBundle\Core\Shortcode;

/**
 * A name as it is in an email. HTML tags around it and notes in brackets, Petr (VIP), are no part of the name.
 */
class Name
{
    /** Older HTML does not know &lstrok; and other letters out of Western Europe. */
    public const ANY_ENTITY = \ENT_QUOTES | \ENT_HTML5;

    // These characters stand for tags in the text, so notes and words are searched across them.
    private const TAG_MARK = "\x01";
    private const LINE_BREAK_MARK = "\x02";
    private const MARKS = '\x01\x02';

    private const TAG = '~
        <!--(?:[^-]++|-(?!->))*+-->
        | \[https?://[^\[\]\s]++\]                                # Mautic writes a link so in a generated plain text
        | </?(?:
            a|abbr|acronym|b|bdi|bdo|big|blockquote|br|center|cite|code|data|dd|del|dfn|div|dl|dt|em|font|h[1-6]|hr|i|img
            |ins|kbd|label|li|mark|o:p|ol|p|pre|q|s|samp|small|span|strike|strong|sub|sup|table|tbody|td|th|time|tr|tt|u|ul
            |var|wbr
        )(?=[\s/>])(?:[^<>"\']++|"[^"]*+"|\'[^\']*+\')*+>
    ~xiu';
    private const TAG_BREAKING_LINE = '~^</?(?:blockquote|br|center|dd|div|dl|dt|h[1-6]|hr|li|ol|p|pre|table|tbody|td|th|tr|ul)\b~i';
    private const TAGS_WITHOUT_PAIR = ['br', 'hr', 'img', 'wbr'];
    private const NOTE = '~
        (?<space>(?<!\s)\s++|)                               # from its beginning only, a long one would take ages
        (?:\[(?<square>[^\[\]]*+)\]|\((?<round>(?:[^()]++|\([^()]*+\))*+)\))
        (?<nextWord>(?=[' . self::MARKS . ']*+[\p{L}\p{N}]))?
    ~xu';

    /** @var list<string> */
    private array $tags = [];
    private string $markedText;
    private bool $hasEntities;

    public function __construct(string $source)
    {
        $markedSource = $this->replace(
            self::TAG,
            function (array $match): string {
                $this->tags[] = $match[0];

                return \preg_match(self::TAG_BREAKING_LINE, $match[0]) === 1 ? self::LINE_BREAK_MARK : self::TAG_MARK;
            },
            \str_replace([self::TAG_MARK, self::LINE_BREAK_MARK], '', $source)
        );
        $decodedText = \html_entity_decode($markedSource, self::ANY_ENTITY);
        $this->hasEntities = $decodedText !== $markedSource;
        $this->markedText = $this->withoutNotes($decodedText);
        $this->markUnderscores();
    }

    private function withoutNotes(string $markedText): string
    {
        $withoutNotes = $this->replace(
            self::NOTE,
            static function (array $match): string {
                $space = $match['space'] !== '' ? $match['space'] : ' ';

                return \preg_replace('~[^' . self::MARKS . ']++~', '', $match['square'] ?? $match['round'])
                    . (isset($match['nextWord']) ? $space : '');
            },
            $markedText
        );
        if ($withoutNotes === $markedText) {
            return $markedText;
        }
        if (\preg_match('~[^\s_' . self::MARKS . ']~u', $withoutNotes) !== 1) { // the name itself is in brackets
            $withoutNotes = \str_replace(['[', ']', '(', ')'], '', $markedText);
        } elseif (\preg_match('~\p{L}~u', $withoutNotes) !== 1) {
            return $markedText;
        }

        if (\preg_match('~^[' . self::MARKS . ']*+\s~u', $markedText) !== 1) {
            $withoutNotes = $this->replace('~^([' . self::MARKS . ']*+)\s++~u', static fn (array $match): string => $match[1], $withoutNotes);
        }
        if (\preg_match('~\s[' . self::MARKS . ']*+$~u', $markedText) !== 1) {
            $withoutNotes = $this->replace('~(?<!\s)\s++([' . self::MARKS . ']*+)$~u', static fn (array $match): string => $match[1], $withoutNotes);
        }

        return $withoutNotes;
    }

    /** Mautic makes _x_ of <em>x</em> in a generated plain text. */
    private function markUnderscores(): void
    {
        $tags = [];
        $index = 0;
        $this->markedText = $this->replace(
            '~[' . self::MARKS . ']|^_|_(?=[\s' . self::MARKS . ']*+$)~u', // a link can follow
            function (array $match) use (&$tags, &$index): string {
                if ($match[0] === '_') {
                    $tags[] = '_';

                    return self::TAG_MARK;
                }
                $tags[] = $this->tags[$index++] ?? '';

                return $match[0];
            },
            $this->markedText
        );
        $this->tags = $tags;
    }

    public function getText(): string
    {
        return $this->trim($this->withoutMarks($this->markedText));
    }

    public function withText(string $text): string
    {
        if (\count($this->tags) === 0) {
            $before = $this->match('~^\s*+~u', $this->markedText);
            $after = $this->match('~(?<!\s)\s*+$~u', $this->markedText);

            return $this->toHtml($before . $text . $after);
        }

        return $this->toHtml($this->replaceWords($text) ?? $this->replaceFirstWord($text));
    }

    /** Each word stays in its tag, if the new text differs only in words. */
    private function replaceWords(string $text): ?string
    {
        $word = '[\p{L}\p{M}\p{N}]++';
        $words = [];
        $textBetweenWords = $this->replace(
            "~$word~u",
            static function (array $match) use (&$words): string {
                $words[] = $match[0];

                return 'a';
            },
            $this->trim($text)
        );
        $wordCount = \preg_match_all("~$word~u", $this->markedText);
        $withSingleSpaces = fn (string $text): string => $this->replace('~\s++~u', static fn (): string => ' ', $text);
        if ($wordCount !== \count($words)
            || $withSingleSpaces($textBetweenWords)
                !== $withSingleSpaces($this->replace("~$word~u", static fn (): string => 'a', $this->getText()))
        ) {
            return null;
        }
        $index = 0;

        return $this->replace(
            "~$word~u",
            static function () use ($words, &$index): string {
                return $words[$index++];
            },
            $this->markedText
        );
    }

    private function replaceFirstWord(string $text): string
    {
        $hasLetter = \preg_match('~\p{L}~u', $this->markedText) === 1;
        $isReplaced = false;
        $isFirst = true;

        return $this->replace(
            '~((?<!\s)\s++|)([' . self::MARKS . ']*+)([^\s' . self::MARKS . ']++)~u',
            static function (array $match) use ($text, $hasLetter, &$isReplaced, &$isFirst): string {
                $space = $isFirst ? $match[1] : '';
                $isFirst = false;
                if ($isReplaced || ($hasLetter && \preg_match('~\p{L}~u', $match[3]) !== 1)) {
                    return $match[2];
                }
                $isReplaced = true;

                return $space . $match[2] . $text;
            },
            $this->markedText
        );
    }

    /** Tags without their counterpart in the name stay, the rest of the email needs them. */
    public function replacedBy(string $html): string
    {
        $beforeName = $this->match('~^[\s' . self::MARKS . ']*+~u', $this->markedText);
        $tagsBeforeName = (int)\preg_match_all('~[' . self::MARKS . ']~', $beforeName);
        $replaced = ['', ''];
        foreach ($this->getUnpairedTags() as $index => $tag) {
            $replaced[$index < $tagsBeforeName ? 0 : 1] .= $tag;
        }

        return $replaced[0] . $html . $replaced[1];
    }

    /** @return array<int, string> */
    private function getUnpairedTags(): array
    {
        $unpaired = [];
        $names = [];
        foreach ($this->tags as $index => $tag) {
            if (\preg_match('~^<(?<slash>/?)(?<name>[a-z0-9:]++)~i', $tag, $match) !== 1
                || \in_array($name = \strtolower($match['name']), self::TAGS_WITHOUT_PAIR, true)
            ) {
                continue;
            }
            $lastIndex = \array_key_last($unpaired);
            if ($match['slash'] === '/' && $lastIndex !== null && $names[$lastIndex] === $name) {
                unset($unpaired[$lastIndex]);
                continue;
            }
            $unpaired[$index] = $tag;
            $names[$index] = $match['slash'] . $name;
        }

        return $unpaired;
    }

    private function toHtml(string $markedText): string
    {
        $parts = \preg_split('~[' . self::MARKS . ']~', $this->hasEntities ? \htmlentities($markedText) : $markedText) ?: [];
        $html = (string)\array_shift($parts);
        foreach ($parts as $index => $part) {
            $html .= ($this->tags[$index] ?? '') . $part;
        }

        return $html;
    }

    private function withoutMarks(string $markedText): string
    {
        return \strtr($markedText, [self::TAG_MARK => '', self::LINE_BREAK_MARK => ' ']);
    }

    private function trim(string $text): string
    {
        return $this->replace('~^\s++|(?<!\s)\s++$~u', static fn (): string => '', $text);
    }

    private function match(string $pattern, string $text): string
    {
        if (\preg_match($pattern, $text, $match) === false) {
            throw $this->createException();
        }

        return $match[0] ?? '';
    }

    private function replace(string $pattern, callable $replacement, string $text): string
    {
        return \preg_replace_callback($pattern, $replacement, $text, flags: \PREG_UNMATCHED_AS_NULL)
            ?? throw $this->createException();
    }

    private function createException(): \RuntimeException
    {
        return new \RuntimeException('Can not read a name in a shortcode: ' . \preg_last_error_msg());
    }
}
