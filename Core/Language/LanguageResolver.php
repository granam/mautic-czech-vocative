<?php
namespace MauticPlugin\GranamCzechVocativeBundle\Core\Language;

use Mautic\CoreBundle\Helper\CoreParametersHelper;
use Symfony\Contracts\Service\ServiceProviderInterface;

/**
 * Every installed vocative plugin has its own copy of this class, maybe of another version, and all of them have to
 * choose the same language for a shortcode. See "What the plugins share" in README before any change.
 */
class LanguageResolver
{
    public const LANGUAGE_TAG = 'granam.vocative.language';
    public const LANGUAGE_TAG_ATTRIBUTE = 'language';
    public const MAIN_LANGUAGE_SETTING = 'vocative_main_language';

    private const COUNTRY_CODES = ['cz' => 'cs', 'ua' => 'uk', 'gr' => 'el'];

    public function __construct(
        private readonly string $ownLanguage,
        private readonly ServiceProviderInterface $installedLanguages, // by their codes
        private readonly CoreParametersHelper $coreParametersHelper,
    ) {
    }

    /** @return list<string> */
    public function getInstalledLanguages(): array
    {
        $languages = \array_map('strval', \array_keys($this->installedLanguages->getProvidedServices()));
        \sort($languages);

        return $languages;
    }

    public function getMainLanguage(): string
    {
        $installedLanguages = $this->getInstalledLanguages();
        $candidates = [
            $this->coreParametersHelper->get(self::MAIN_LANGUAGE_SETTING),
            $this->coreParametersHelper->get('locale'),
            'cs', // the first plugin was Czech, so emails older than the others expect it
        ];
        foreach ($candidates as $candidate) {
            $language = $this->normalize((string)$candidate);
            if (\in_array($language, $installedLanguages, true)) {
                return $language;
            }
        }

        return $installedLanguages[0] ?? $this->ownLanguage;
    }

    public function isInstalled(string $requestedLanguage): bool
    {
        $language = $this->normalize($requestedLanguage);

        return $language === '' || \in_array($language, $this->getInstalledLanguages(), true);
    }

    /** The plugin of the main language answers also for languages without a plugin. */
    public function isOwn(string $requestedLanguage): bool
    {
        $language = $this->normalize($requestedLanguage);
        if ($language === '' || !$this->isInstalled($language)) {
            $language = $this->getMainLanguage();
        }

        return $language === $this->ownLanguage;
    }

    /** @param string $requestedLanguage a code, a locale as pl_PL, or a token of Mautic as {contactfield=preferred_locale} */
    private function normalize(string $requestedLanguage): string
    {
        if ($this->isToken($requestedLanguage)) { // without a value, in a preview for example
            return '';
        }
        $language = \strtolower(\trim(\explode('_', \strtr($requestedLanguage, '-', '_'))[0]));

        return self::COUNTRY_CODES[$language] ?? $language;
    }

    public function isToken(string $requestedLanguage): bool
    {
        return \str_contains($requestedLanguage, '{');
    }
}
