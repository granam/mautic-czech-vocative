<?php
namespace MauticPlugin\GranamCzechVocativeBundle\Core\Shortcode;

use MauticPlugin\GranamCzechVocativeBundle\Core\Language\Gender;
use MauticPlugin\GranamCzechVocativeBundle\Core\Language\Language;
use MauticPlugin\GranamCzechVocativeBundle\Core\Language\LanguageResolver;

class ShortcodeConverter
{
    /** Older HTML does not know &lstrok; and other letters out of Western Europe. */
    private const ANY_ENTITY = \ENT_QUOTES | \ENT_HTML5;

    public function __construct(
        private readonly Language $language,
        private readonly LanguageResolver $languageResolver,
        private readonly ShortcodeParser $shortcodeParser,
    ) {
    }

    /**
     * Shortcodes of other vocative plugins are left out.
     *
     * @return array<string, string> vocatives by their shortcodes
     */
    public function findAndReplace(string $text): array
    {
        $vocatives = [];
        foreach ($this->shortcodeParser->findShortcodes($text) as $shortcode) {
            if ($this->languageResolver->isOwn($shortcode->language)) {
                $vocatives[$shortcode->text] = $this->languageResolver->isInstalled($shortcode->language)
                    ? $this->convert($shortcode, $shortcode->name)
                    : ($shortcode->name !== '' ? $shortcode->name : (string)$shortcode->emptyNameAlias);
            }
        }

        return $vocatives;
    }

    /**
     * Shortcodes in a text shared by more contacts, so with {contactfield=firstname} instead of a name. Those with the
     * language given by a token belong to every vocative plugin, as each contact can have another language.
     *
     * @return list<string>
     */
    public function findShared(string $text): array
    {
        $shortcodes = [];
        foreach ($this->shortcodeParser->findShortcodes($text) as $shortcode) {
            if ($this->languageResolver->isToken($shortcode->language) || $this->languageResolver->isOwn($shortcode->language)) {
                $shortcodes[] = $shortcode->text;
            }
        }

        return \array_values(\array_unique($shortcodes));
    }

    private function convert(Shortcode $shortcode, string $name): string
    {
        if (\preg_match('~\{[^{}]+}~', $name) === 1) { // a token without a value, in a preview for example
            return $name;
        }
        $decodedName = \html_entity_decode($name, self::ANY_ENTITY);
        $alias = $name === ''
            ? $shortcode->emptyNameAlias
            : match ($this->language->getGender($decodedName)) {
                Gender::Male => $shortcode->maleAlias,
                Gender::Female => $shortcode->femaleAlias,
                null => null,
            };
        if ($alias !== null) {
            return $this->convertAlias($alias);
        }
        if ($name === '') {
            return '';
        }
        $vocative = $this->language->toVocative($decodedName);
        if ($vocative === '') {
            return $this->convert($shortcode, '');
        }

        return $decodedName === $name ? $vocative : \htmlentities($vocative);
    }

    private function convertAlias(string $alias): string
    {
        $decodedAlias = \html_entity_decode($alias, self::ANY_ENTITY);
        if (\preg_match('~[^\p{L}\p{M}]$~u', $decodedAlias) === 1) { // a sentence, not a name
            return $alias;
        }
        $vocative = $this->language->toVocative($decodedAlias);

        return $decodedAlias === $alias ? $vocative : \htmlentities($vocative);
    }
}
