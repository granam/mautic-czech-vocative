[![Tests](https://github.com/granam/mautic-czech-vocative/actions/workflows/tests.yml/badge.svg?branch=main)](https://github.com/granam/mautic-czech-vocative/actions/workflows/tests.yml?query=branch%3Amain)

# Czech vocative for Mautic 5, 6 and 7

Converts a first name in an email or in Dynamic Web Content to its Czech vocative: *Karel* → *Karle*.

| Plugin                                                               | Mautic        | PHP     | Install       |
|----------------------------------------------------------------------|---------------|---------|---------------|
| 5.1.x                                                                | 5.2, 6.0, 7.x | 8.2–8.5 | Composer, zip |
| [5.0.x](https://github.com/granam/mautic-czech-vocative/tree/5.0.1)  | 5.2, 6.0      | 8.1     | Composer, zip |
| [4.1.x](https://github.com/granam/mautic-czech-vocative/tree/4.x)    | 4.0–4.4       | 7.4–8.0 | Composer, zip |
| [3.1.x](https://github.com/granam/mautic-czech-vocative/tree/3.x)    | 3.0–3.3       | 7.2–7.4 | zip           |
| [2.1.x](https://github.com/granam/mautic-czech-vocative/tree/2.x)    | 2.7–2.16      | 7.0–7.3 | zip           |

Only the first line gets new versions. The major version is the oldest Mautic it supports, the same in every vocative plugin.

# Usage
Insert this shortcode around *some name* into an email template in your Mautic:
`[some name|vocative]`
- for example `[Karel|vocative]` = `Karle`
- or better example `[{contactfield=firstname}|vocative]`  
hint: use `CTRL+SHIFT+V` to insert copied text without formatting, also check the source code of your email template
for unwanted formatting
- also foreign and non-human names are converted to Czech form `[Cassandra|vocative]` = `Cassandro`, `[android|vocative]` = `Androide`
- a note in brackets is left out, `[Karel (VIP)|vocative]` = `Karle`, and so is one in square brackets
- formatting stays, `[<b>Karel</b>|vocative]` = `<b>Karle</b>`, but an alias replaces the name with its formatting
- you can use it even in the subject of your email
- it works also if Mautic sends emails in batches, as it does with Amazon SES, SparkPost or Mailjet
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
- a name in another script, such as *Оксана*, gets no gender-dependent alias, it is left as it is
- an alias can not contain a comma, parentheses or square brackets

### More languages
Every vocative plugin based on the same [core](https://github.com/granam/mautic-vocative-core) understands
`vocative`, and also a shortcode with its own language. So you can use this one for example together with
[Polish vocative](https://github.com/granam/mautic-polish-vocative):
- `[Karel|vocative_cs]` or `[Karel|vocative(lang=cs)]` is always Czech
- `[{contactfield=firstname}|vocative(lang={contactfield=preferred_locale})]` uses the language of the contact. Put aliases
before or after it, `vocative(pane,paní,lang=cs)`
- `[Karel|vocative]` uses the main language. Choose it in *Configuration* → *Vocative*, which you see only if you have more
than one vocative plugin. If you choose nothing, it is the default language of your Mautic. Without a plugin for it,
it is Czech, or else the first language by its code
- if you have no plugin for the language, the name is left as it is

### Dynamic Web Content support
Thanks to [Zdeno Kuzmany](https://github.com/kuzmany/) the shortcode works in Dynamic Web Content too.

# Install
The plugin contains the [Czech vocative library](https://github.com/granam/czech-vocative), nothing else is needed.

1. Add the plugin to your Mautic:
    - if you installed Mautic by Composer, run `composer require granam/mautic-czech-vocative-bundle:^5.0` in its directory
    - otherwise download `GranamCzechVocativeBundle-<version>.zip` from
    [releases](https://github.com/granam/mautic-czech-vocative/releases) and unzip it into the `plugins` directory of
    your Mautic, so you get for example `/var/www/mautic/plugins/GranamCzechVocativeBundle`
2. Clear the cache right after that by `php bin/console cache:clear`.
3. Log in to your Mautic as an admin, open the cogwheel menu in the right top corner and choose *Plugins*.
4. Click *Install/Upgrade Plugins*. You should see a new plugin *Czech vocative*.

If you installed Mautic by `mautic/recommended-project` or use its official Docker image, the directory `plugins`
mentioned here is inside `docroot`.

## Upgrade from 5.0
Your emails need no change. On PHP 8.1 stay with 5.0.
1. Stop sending emails and the cron jobs of your Mautic, they would fail until the cache is cleared.
2. Change the plugin:
    - installed by Composer: run `composer update granam/mautic-czech-vocative-bundle`
    - installed from the zip: delete `plugins/GranamCzechVocativeBundle` and unzip the new version
3. Clear the cache right after that by `php bin/console cache:clear`, then turn the sending on again.

## Upgrade from Mautic 4
Plugin 4 stops Mautic 5 and newer with an error, plugin 5 does nothing in a Mautic older than 5.2. So change the plugin
together with Mautic:
1. Stop sending emails and the cron jobs of your Mautic. Without the plugin people would get the shortcode as it is.
2. Remove the old plugin:
    - installed by Composer: `composer remove granam/mautic-czech-vocative-bundle`, or
    `composer remove granam/mautic-vocative-bundle` if you have plugin 3.0
    - installed from the zip: delete `plugins/GranamCzechVocativeBundle`, or `plugins/GranamVocativeBundle`
3. Clear the cache right after that by `php bin/console cache:clear`.
4. Upgrade Mautic, at least to 5.2.
5. Follow the install steps, then turn the sending on again. Your emails need no change.

If you already have plugin 4 in Mautic 5 or newer, do the same. Skip step 4 if your Mautic is 5.2 or newer.

## Uninstall
1. Remove the `[…|vocative]` shortcodes from your emails and Dynamic Web Content, otherwise people will see them as they are.
2. Run `composer remove granam/mautic-czech-vocative-bundle`, or delete `plugins/GranamCzechVocativeBundle` if you used
the zip.
3. Clear the cache by `php bin/console cache:clear`.
4. Click *Install/Upgrade Plugins* in *Plugins*, Mautic then stops listing the plugin.

## Troubleshooting
### Composer or the Marketplace ends with an error
`php bin/console mautic:marketplace:install` may end with `Error while installing this plugin.`, and `composer require` or
`composer remove` with `Script npm ci … returned with error code …`. This happens with any plugin, for example in the
official Docker images. The plugin is already installed or removed, only the `npm` step which Mautic runs after it failed.

- After an install run `composer require granam/mautic-czech-vocative-bundle:^5.0 --no-scripts`, which skips that step. After
the Marketplace it also replaces the version `*` in `composer.json`, which would let in any future version of the plugin.
If this command fails too, the problem is a different one.
- After a removal check that the directory of the plugin is gone from `plugins`.

Then go on with the next step, which is clearing the cache.

### Other errors
If any error happens, first of all, have you **deleted the cache**?

Otherwise check the logs for what happened:
1. they are in the `var/logs` directory of your Mautic, like `/var/www/mautic/var/logs/mautic_prod-2021-02-19.php`
2. or, if they are more fatal or Mautic just does not catch them (error 500), see your web-server logs, like `/var/log/apache2/error.log`

# Development
You need only Docker, git, unzip and `make`.
- `make ci` runs everything: unit tests and PHPStan on the lowest and highest supported versions, and real emails
and Dynamic Web Content from a real Mautic 5.2, 6 and 7 with the plugin installed from the zip and by Composer
- `make help` lists the single steps
- `Core`, `Library` and `Translations` are copies made by `make library`, change their sources instead

# Credits
The plugin has been created thanks to sponsor [svetandroida.cz](https://www.svetandroida.cz/)
and thanks to the author of free czech vocative library [`bigit/vokativ`](https://bitbucket.org/bigit/vokativ.git) Petr Joachim.

Additional thanks to [vietnamisa.cz](http://www.vietnamisa.cz/) for their help with bug-fixes and improvements.

# Hint for mautic Twig plugin
If you are going to create a Mautic plugin for [Twig](https://twig.symfony.com/doc/2.x/), a good start can be [mautic-twig-plugin-skeleton](https://github.com/dongilbert/mautic-twig-plugin-skeleton).
