[![Tests](https://github.com/granam/mautic-czech-vocative/actions/workflows/tests.yml/badge.svg?branch=4.x)](https://github.com/granam/mautic-czech-vocative/actions/workflows/tests.yml?query=branch%3A4.x)

# Czech vocative for Mautic 4

Converts a first name in an email or in Dynamic Web Content to its Czech vocative: *Karel* → *Karle*.

| Plugin | Mautic  | PHP     | Install       |
|--------|---------|---------|---------------|
| 4.1.x  | 4.0–4.4 | 7.4–8.0 | Composer, zip |

For an older Mautic see the [3.x branch](https://github.com/granam/mautic-czech-vocative/tree/3.x) and
the [2.x branch](https://github.com/granam/mautic-czech-vocative/tree/2.x).

# Usage
Insert this shortcode around *some name* into an email template in your Mautic:
`[some name|vocative]`
- for example `[Karel|vocative]` = `Karle`
- or better example `[{contactfield=firstname}|vocative]`  
hint: use `CTRL+SHIFT+V` to insert copied text without formatting, also check the source code of your email template
for unwanted formatting
- also foreign and non-human names are converted to Czech form `[Cassandra|vocative]` = `Cassandro`, `[android|vocative]` = `Androide`
- you can use it even in the subject of your email
- it works also with mail services which take a whole batch of emails at once, such as Mandrill, SparkPost or SendGrid
- do not use it in the address of a link if Mautic tracks clicks, the link would lead to an address without the name
- **always test your email before sending it to real people**

### Aliases
You can also set aliases to be used (and vocalized) instead of the name.
- `[{contactfield=firstname}|vocative(sirius,andromeda,fill your name please!)]` leads to
    - `Sirie` if `firstname` is male, let's say Roman
    - `Andromedo` if `firstname` is female, for example Gloria
    - `fill your name please!` if `firstname` is empty or has white characters only
- if you omit one of the gender-dependent aliases, the original name is used
    - `[richard|vocative(,For gentlemen only!)]` = `Richarde`
    - `[monika|vocative(,For gentlemen only!)]` = `For gentlemen only!` (a text ending with a non-letter is left untouched)
    - `[  |vocative(Karel,Monika)]` = an empty string
    - `[  |vocative(Karel,Monika,Batman)]` = `Batmane`

### Dynamic Web Content support
Thanks to [Zdeno Kuzmany](https://github.com/kuzmany/) the shortcode works in Dynamic Web Content too.

# Install
The plugin contains the [Czech vocative library](https://github.com/granam/czech-vocative), nothing else is needed.

1. Add the plugin to your Mautic:
    - if you installed Mautic by Composer, run `composer require granam/mautic-czech-vocative-bundle:^4.1` in its directory
    - otherwise download `GranamCzechVocativeBundle-<version>.zip` from
    [releases](https://github.com/granam/mautic-czech-vocative/releases) and unzip it into the `plugins` directory of
    your Mautic, so you get for example `/var/www/mautic/plugins/GranamCzechVocativeBundle`
2. Clear the cache right after that by `php bin/console cache:clear`.
3. Log in to your Mautic as an admin, open the cogwheel menu in the right top corner and choose *Plugins*.
4. Click *Install/Upgrade Plugins*. You should see a new plugin *Czech vocative*.

If you installed Mautic by `mautic/recommended-project`, the directories `plugins` and `var` mentioned here are inside
its `docroot`.

## Upgrade from plugin 4.0
Follow the install steps. If you use the zip, delete the old `plugins/GranamCzechVocativeBundle` directory first.
Your emails need no change.

## Upgrade from plugin 3.0
It has another name and Mautic can not run both. Remove it by `composer remove granam/mautic-vocative-bundle`, or delete
`plugins/GranamVocativeBundle`, then follow the install steps. Your emails need no change.

## Upgrade from Mautic 3
Plugin 3.1 works on Mautic 4 too, so upgrade Mautic first. Then delete `plugins/GranamCzechVocativeBundle` and follow
the install steps. Plugin 2.1 and older stops Mautic 3 and 4 with a fatal error, delete it before you upgrade Mautic.

## Uninstall
1. Remove the `[…|vocative]` shortcodes from your emails and Dynamic Web Content, otherwise people will see them as they are.
2. Run `composer remove granam/mautic-czech-vocative-bundle`, or delete `plugins/GranamCzechVocativeBundle` if you used
the zip.
3. Clear the cache by `php bin/console cache:clear`.
4. Click *Install/Upgrade Plugins* in *Plugins*, Mautic then stops listing the plugin.

## Troubleshooting
If any error happens, first of all, have you **deleted the cache**?

Otherwise check the logs for what happened:
1. they are in the `var/logs` directory of your Mautic, like `/var/www/mautic/var/logs/mautic_prod-2021-02-19.php`
2. or, if they are more fatal or Mautic just does not catch them (error 500), see your web-server logs, like `/var/log/apache2/error.log`

# Development
You need only Docker, git, unzip and `make`.
- `make ci` runs everything: unit tests and PHPStan on the lowest and highest supported versions, and a real email
and Dynamic Web Content from a real Mautic 4.0 and 4.4 with the plugin installed from the zip
- `make help` lists the single steps

# Credits
The plugin has been created thanks to sponsor [svetandroida.cz](https://www.svetandroida.cz/)
and thanks to the author of free czech vocative library [`bigit/vokativ`](https://bitbucket.org/bigit/vokativ.git) Petr Joachim.

Additional thanks to [vietnamisa.cz](http://www.vietnamisa.cz/) for their help with bug-fixes and improvements.

# Hint for mautic Twig plugin
If you are going to create a Mautic plugin for [Twig](https://twig.symfony.com/doc/2.x/), a good start can be [mautic-twig-plugin-skeleton](https://github.com/dongilbert/mautic-twig-plugin-skeleton).
