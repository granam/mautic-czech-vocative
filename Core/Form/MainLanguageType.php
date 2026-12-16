<?php
namespace MauticPlugin\GranamCzechVocativeBundle\Core\Form;

use MauticPlugin\GranamCzechVocativeBundle\Core\EventListener\ConfigSubscriber;
use MauticPlugin\GranamCzechVocativeBundle\Core\Language\LanguageResolver;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\ChoiceType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\Intl\Languages;

class MainLanguageType extends AbstractType
{
    public function __construct(private readonly LanguageResolver $languageResolver)
    {
    }

    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $choices = [];
        foreach ($this->languageResolver->getInstalledLanguages() as $language) {
            $choices[Languages::exists($language) ? Languages::getName($language) : $language] = $language;
        }
        $builder->add(LanguageResolver::MAIN_LANGUAGE_SETTING, ChoiceType::class, [
            'choices' => $choices,
            'choice_translation_domain' => false,
            'label' => 'mautic.vocative.main_language',
            'placeholder' => 'mautic.vocative.main_language.default',
            'required' => false,
            'label_attr' => ['class' => 'control-label'],
            'attr' => ['class' => 'form-control', 'tooltip' => 'mautic.vocative.main_language.tooltip'],
        ]);
    }

    public function getBlockPrefix(): string
    {
        return ConfigSubscriber::FORM_ALIAS;
    }
}
