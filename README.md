[![Tests](https://github.com/granam/mautic-czech-vocative/actions/workflows/tests.yml/badge.svg?branch=2.x)](https://github.com/granam/mautic-czech-vocative/actions/workflows/tests.yml?query=branch%3A2.x)

# Czech vocative for Mautic 2

Converts a first name in an email or in Dynamic Web Content to its Czech vocative: *Karel* → *Karle*.

| Plugin | Mautic   | PHP     | Install |
|--------|----------|---------|---------|
| 2.1.x  | 2.7–2.16 | 7.0–7.3 | zip     |

For a newer Mautic see the [main branch](https://github.com/granam/mautic-czech-vocative).

# Usage
Insert this shortcode around *some name* into an email template in your Mautic:
`[some name|vocative]`
- for example `[Karel|vocative]` = `Karle`
- or better example `[{leadfield=firstname}|vocative]`  
hint: use `CTRL+SHIFT+V` to insert copied text without formatting, also check the source code of your email template
for unwanted formatting
- also foreign and non-human names are converted to Czech form `[Cassandra|vocative]` = `Cassandro`, `[android|vocative]` = `Androide`
- you can use it even in the subject of your email
- it works also with mail services which take a whole batch of emails at once, such as Mandrill, SparkPost or SendGrid
- do not use it in the address of a link if Mautic tracks clicks, the link would lead to an address without the name
- **always test your email before sending it to real people**

### Aliases
You can also set aliases to be used (and vocalized) instead of the name.
- `[{leadfield=firstname}|vocative(sirius,andromeda,fill your name please!)]` leads to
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
2. Delete the `app/cache/prod` directory.
3. Log in to your Mautic as an admin, open the cogwheel menu in the right top corner and choose *Plugins*.
4. Click *Install/Upgrade Plugins*. You should see a new plugin *Czech vocative*.

## Upgrade from 2.0 and older
The plugin directory has a new name. Delete the old `plugins/MauticVocativeBundle`, then follow the install steps.
Your emails need no change, the shortcode is the same.

Delete `app/cache/prod` by hand, `app/console cache:clear` is not enough: it starts with the old cache, looks for the
deleted plugin and ends with a *ClassNotFoundException*.

## Uninstall
1. Remove the `[…|vocative]` shortcodes from your emails and Dynamic Web Content, otherwise people will see them as they are.
2. Delete `plugins/GranamCzechVocativeBundle` and then the `app/cache/prod` directory.
3. Click *Install/Upgrade Plugins* in *Plugins*, Mautic then stops listing the plugin.

## Troubleshooting
If any error happens, first of all, have you **deleted the cache**?

Otherwise check the logs for what happened:
1. they are in the `app/logs` directory of your Mautic, like `/var/www/mautic/app/logs/mautic_prod-2016-02-19.php`
2. or, if they are more fatal or Mautic just does not catch them (error 500), see your web-server logs, like `/var/log/apache2/error.log`

# Development
You need only Docker, git, unzip and `make`.
- `make ci` runs everything: unit tests and PHPStan on the lowest and highest supported versions, and a real email sent
by a real Mautic 2.7 and 2.16 with the plugin installed from the zip
- `make help` lists the single steps

# Credits
The plugin has been created thanks to sponsor [svetandroida.cz](https://www.svetandroida.cz/)
and thanks to the author of free czech vocative library [`bigit/vokativ`](https://bitbucket.org/bigit/vokativ.git) Petr Joachim.

Additional thanks to [vietnamisa.cz](http://www.vietnamisa.cz/) for their help with bug-fixes and improvements.

# Hint for mautic Twig plugin
If you are going to create a Mautic plugin for [Twig](https://twig.symfony.com/doc/2.x/), a good start can be [mautic-twig-plugin-skeleton](https://github.com/dongilbert/mautic-twig-plugin-skeleton).
