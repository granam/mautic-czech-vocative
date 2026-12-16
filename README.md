[![Tests](https://github.com/granam/mautic-czech-vocative/actions/workflows/tests.yml/badge.svg?branch=3.x)](https://github.com/granam/mautic-czech-vocative/actions/workflows/tests.yml?query=branch%3A3.x)

# Czech vocative for Mautic 3

Converts a first name in an email or in Dynamic Web Content to its Czech vocative: *Karel* → *Karle*.

| Plugin | Mautic   | PHP     | Install |
|--------|----------|---------|---------|
| 3.1.x  | 3.0–3.3  | 7.2–7.4 | zip     |

For Mautic 2 see the [2.x branch](https://github.com/granam/mautic-czech-vocative/tree/2.x), for a newer Mautic
the [main branch](https://github.com/granam/mautic-czech-vocative).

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
1. Download `GranamCzechVocativeBundle-<version>.zip` from
[releases](https://github.com/granam/mautic-czech-vocative/releases) and unzip it into the `plugins` directory of your Mautic,
so you get for example `/var/www/mautic/plugins/GranamCzechVocativeBundle`. Nothing else is needed, the zip contains
the [Czech vocative library](https://github.com/granam/czech-vocative) as well.
2. Delete the `var/cache/prod` directory.
3. Log in to your Mautic as an admin, open the cogwheel menu in the right top corner and choose *Plugins*.
4. Click *Install/Upgrade Plugins*. You should see a new plugin *Czech vocative*.

## Upgrade from Mautic 2
The plugin for Mautic 2 stops Mautic 3 with a fatal error, so change it together with Mautic:
1. Still on Mautic 2, replace `{leadfield=…}` by `{contactfield=…}` in your emails and Dynamic Web Content. Mautic 2
knows both, Mautic 3 only the new one. The `[…|vocative]` shortcode itself stays the same.
2. Until the last step people would see the shortcodes as they are. Pause the Mautic cron jobs, and also unpublish forms
sending an email and Dynamic Web Content with the shortcode, those do not wait for cron.
3. Delete `plugins/GranamCzechVocativeBundle`, or `plugins/MauticVocativeBundle` of plugin 2.0 and older, and right
after it delete `app/cache/prod` by hand. `app/console cache:clear` is not enough: it starts with the old cache, looks
for the deleted plugin and ends with a *ClassNotFoundException*.
4. Upgrade Mautic to version 3.
5. Follow the install steps above, test an email, then start the cron jobs and publish again what you unpublished.

## Upgrade from plugin 3.0
It was written for Mautic 4 and its directory has another name. Delete `plugins/GranamVocativeBundle`, then follow the
install steps.

## Uninstall
1. Remove the `[…|vocative]` shortcodes from your emails and Dynamic Web Content, otherwise people will see them as they are.
2. Delete `plugins/GranamCzechVocativeBundle` and then the `var/cache/prod` directory.
3. Click *Install/Upgrade Plugins* in *Plugins*, Mautic then stops listing the plugin.

## Troubleshooting
If any error happens, first of all, have you **deleted the cache**?

Otherwise check the logs for what happened:
1. they are in the `var/logs` directory of your Mautic, like `/var/www/mautic/var/logs/mautic_prod-2021-02-19.php`
2. or, if they are more fatal or Mautic just does not catch them (error 500), see your web-server logs, like `/var/log/apache2/error.log`

# Development
You need only Docker, git, unzip and `make`.
- `make ci` runs everything: unit tests and PHPStan on the lowest and highest supported versions, and a real email
and Dynamic Web Content from a real Mautic 3.0 and 3.3 with the plugin installed from the zip
- `make help` lists the single steps

# Credits
The plugin has been created thanks to sponsor [svetandroida.cz](https://www.svetandroida.cz/)
and thanks to the author of free czech vocative library [`bigit/vokativ`](https://bitbucket.org/bigit/vokativ.git) Petr Joachim.

Additional thanks to [vietnamisa.cz](http://www.vietnamisa.cz/) for their help with bug-fixes and improvements.

# Hint for mautic Twig plugin
If you are going to create a Mautic plugin for [Twig](https://twig.symfony.com/doc/2.x/), a good start can be [mautic-twig-plugin-skeleton](https://github.com/dongilbert/mautic-twig-plugin-skeleton).
