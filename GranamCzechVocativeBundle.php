<?php
namespace MauticPlugin\GranamCzechVocativeBundle;

use Mautic\PluginBundle\Bundle\PluginBundleBase;

class GranamCzechVocativeBundle extends PluginBundleBase
{
    /** An older Mautic does not load the plugin then; it would break, or mix up names in emails sent in batches. */
    public const MINIMUM_MAUTIC_VERSION = '5.2.0';
}
