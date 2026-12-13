# Translating ts-website

You do not need to know how to program. You need a text editor and some patience.

## Where the texts are

Every language has a folder in `src/private/locales/`, for example `en`, `de` or `fr`. Each folder holds three files:

| File | Contains | Translate it |
|---|---|---|
| `frontend.po` | Everything visitors see | first |
| `admin.po` | The admin panel | if your admins need it |
| `installer.po` | The installer | rarely needed |

**English (`en`) is the master.** It is complete and commented. A text which is missing in your language appears in English, so you can translate step by step.

## Add a new language

Run this in the project folder. The example adds Finnish: the language code, the name in that language, the name in English.

```bash
php tsw.phar lang:add fi Suomi Finnish
```

The command copies the English files to `src/private/locales/fi/` and adds the language to the menu of the website. It never overwrites an existing translation.

Then translate `src/private/locales/fi/frontend.po` and clear the cache:

```bash
php tsw.phar cache:clear
```

## How a text looks

```
msgid "NAV_RULES"
msgstr "Rules"
```

Change only the second line, the one with `msgstr`. In Finnish it becomes:

```
msgid "NAV_RULES"
msgstr "Säännöt"
```

## Five rules

1. Never change a `msgid`. It is the name under which the website finds the text.
2. Keep `{0}` and `{1}`. The website puts a name, number or date there. You may move them within the sentence.
3. Keep tags such as `<b>…</b>`, `<a href="…">…</a>` and `[b]…[/b]` around the matching words.
4. A quotation mark inside a text needs a backslash: `\"`. Typographic quotes like „these“ or “these” need none.
5. Save the file as UTF-8.

Three entries in `frontend.po` are settings rather than text: `DATE_FORMAT`, `TIME_FORMAT` and `DAYJS_LANG`. The comments above them explain the values.

## Improve an existing language

Many of the older languages do not have all texts yet. Compare the file with the English one, copy the missing entries into yours and translate them. A pull request with your changes is welcome.

## Texts which are not in these files

News, FAQ, rules, imprint and games are content of your community. You write them in the admin panel, in your own language. Game texts can additionally be translated there: open a game and pick a language under "Translations". News, FAQ, rules and imprint have one language only. The privacy policy is the file `src/private/sql/datenschutz.html`.
