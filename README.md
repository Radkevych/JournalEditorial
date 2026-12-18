# Journal Editorial — an editorial-style theme for OJS 3.5

[Українська версія нижче](#journal-editorial--тема-в-редакційному-стилі-для-ojs-35)

![license GPL-3.0](https://img.shields.io/badge/license-GPL--3.0-blue) ![OJS 3.5](https://img.shields.io/badge/OJS-3.5-0b5394) ![locales uk | en](https://img.shields.io/badge/locales-uk%20%7C%20en-green) ![version 1.1.0](https://img.shields.io/badge/version-1.1.0-b45309)

![Journal Editorial: the home page in English](docs/preview-en.png)

*The preview is rendered from the real templates with sample data and without web fonts; on a site the theme loads Source Serif 4 and Inter.*

## Why this theme exists

A scholarly journal is judged within seconds: by its name, its cover, its publisher, its indexing and the order of its editorial process. The standard OJS look hides most of this behind menus and a sidebar. Journal Editorial was created for the journal *Professional Pedagogics* to put it in front of the reader in the manner of the source pages of Scopus and Web of Science: the cover first, then the name, a strip of key facts and numbers, and the contents of the current issue. It is a child theme of the OJS 3.5 default theme, so every OJS page keeps working and only the look and the home page change.

## What the theme offers

- **Journal profile.** The home page opens with a dark band: the issue cover first (the uploaded image or a generated cover with the journal name, ISSN, volume and publisher), then the journal name, the current issue and two buttons ("Current issue" and "Instructions for authors"). The heading is always the journal, never a single article.
- **Facts strip.** Under the band: the numbers of published issues and articles, ISSN (online and print), publisher, languages and access type, all read from the journal settings. Four more facts are typed in the theme options: field of knowledge, frequency, type of peer review, indexing. An empty fact is not shown.
- **Contents of the issue.** Numbered articles with section labels, authors, pages and DOI; HTML, PDF and "Cite" buttons; a filter by section; an optional short summary (the first 40 words of the abstract) and optional view counters.
- **Citations without extra plugins.** The "Cite" button opens APA 7, BibTeX and RIS records built from the article metadata, with a "Copy citation" button.
- **Editorial process.** The line "From submission to publication" shows the term of each stage and the current stage marker. An author sees the stage of their own manuscript; other visitors see only the stage of the latest manuscript, never its title or author. The numbers of manuscripts at each stage are optional and cached.
- **Call for papers.** The latest announcement as a band with the "Submit manuscript" button.
- **Top bar and header.** A dark bar with a line about the journal and ISSN, text size buttons, a light/dark/automatic colour mode, a one-click language switch and the user menu; below it the journal name in a large serif and a centred menu.
- **Order of the blocks.** Choose a ready-made order or set your own, with six positions under the journal profile.
- **Replaceable texts.** Nine fields replace the headings, introductory lines and notes of the home page blocks and the label of the submit button; each field is per language.
- **For search engines.** Canonical links and schema.org JSON-LD for the home page and the articles.
- **Safe and light.** The theme only reads data: it adds no forms, uploads or routes of its own. Heavy queries are cached. The only external resource is Google Fonts. Data is escaped or sanitised on output, and the filter and citation panels are progressive enhancements added by a small script.

## Requirements

OJS 3.5. The theme is a child of the default theme and needs no other plugins.

## Installation

1. Copy the folder `journalEditorial` to `plugins/themes/` of your OJS. If you download the repository as an archive, rename the extracted folder to `journalEditorial`.
2. Go to Settings → Website → Plugins → Theme plugins and enable "Journal Editorial theme".
3. Go to Settings → Website → Appearance → Theme, choose the theme and set the options.

If the plugin does not appear after the files are in place, run `php tools/upgrade.php upgrade` or use Administration → Upgrade.

## Theme options

| Group | Options |
|---|---|
| Colours | accent colour, main colour |
| Home page | top bar text; text and addresses of the two buttons (current issue, instructions for authors); order of the blocks (ready-made or own, six positions); additional content (show, hide on screen but keep in the page source, off) |
| Journal facts | the facts strip (show or hide); field of knowledge; frequency; type of peer review; indexing |
| Issue contents | contents list, topic filter, citation, short summary, views |
| Editorial process | the line; current stage marker and who sees it; days and type of days (working or calendar) of each stage; numbers of manuscripts per stage |
| Other blocks | most read articles (with medals); call for papers (and how much of its text) |
| Texts of the blocks | 9 fields for headings, introductory lines, notes and the label of the submit button; an empty field keeps the default text |
| Display | text size buttons, light/dark switch, default mode, night hours, delay of the user menu |

## Languages

The theme ships Ukrainian and English texts. For another language, add a folder with its locale file or replace the texts in the theme options.

## Known limits

- Facts that OJS does not store (field of knowledge, frequency, type of peer review, indexing) are typed by the editor.
- The numbers of issues and articles are cached for one hour; the numbers of manuscripts in the editorial process for ten minutes.
- The theme has been checked by rendering its templates with sample data; test it on a staging copy of your site before switching the production site.

## Changelog

**1.1.0** — The lead article is removed from the heading: the home page opens with the journal profile (cover first, name, facts strip). The "Tools for readers" block is removed. Four fields for the journal facts are added.

**1.0.0** — First release, with replaceable texts of all home page blocks. Built on the code of the Journal Metrics theme (editorial process, stage marker, language switch, display settings, order of blocks, search-engine markup) with a new editorial design, cover, topic filter and APA 7 / BibTeX / RIS citations.

## Author and licence

Oleksandr Radkevych, ORCID 0000-0002-2648-5726. GNU GPL v3. Related theme: [Journal Metrics](https://github.com/Radkevych/JournalMetrics).

---

# Journal Editorial — тема в редакційному стилі для OJS 3.5

![Journal Editorial: головна сторінка українською](docs/preview-uk.png)

*Знімок зроблено з реальних шаблонів на прикладних даних і без вебшрифтів; на сайті тема завантажує Source Serif 4 та Inter.*

## Навіщо потрібна ця тема

Науковий журнал оцінюють за лічені секунди: за назвою, обкладинкою, видавцем, індексацією та впорядкованістю редакційного процесу. Стандартне оформлення OJS ховає більшість цього за меню та бічною панеллю. Тему Journal Editorial створено для журналу «Професійна педагогіка», щоб показати все це читачеві одразу, в манері сторінок джерел Scopus і Web of Science: спочатку обкладинка, далі назва, рядок ключових фактів і цифр та зміст поточного випуску. Це дочірня тема до теми за замовчуванням в OJS 3.5, тому всі сторінки OJS працюють як і раніше, а змінюються лише вигляд і головна сторінка.

## Можливості

- **Профіль журналу.** Головна сторінка починається з темної смуги: спочатку обкладинка випуску (завантажене зображення або згенерована обкладинка з назвою журналу, ISSN, томом і видавцем), далі назва журналу, поточний випуск і дві кнопки («Поточний випуск» та «Інструкції для авторів»). У заголовку завжди журнал, а не окрема стаття.
- **Рядок фактів.** Під смугою: кількість опублікованих випусків і статей, ISSN (онлайн і друк), видавець, мови та вид доступу; усе це береться з налаштувань журналу. Ще чотири факти вводяться в параметрах теми: галузь знань, періодичність, вид рецензування, індексація. Порожній факт не виводиться.
- **Зміст випуску.** Нумеровані статті з позначкою рубрики, авторами, сторінками та DOI; кнопки HTML, PDF і «Цитувати»; фільтр за рубрикою; необов’язкова коротка анотація (перші 40 слів анотації) і необов’язкові лічильники переглядів.
- **Цитування без додаткових плагінів.** Кнопка «Цитувати» відкриває записи APA 7, BibTeX і RIS, сформовані з метаданих статті, та кнопку «Копіювати цитату».
- **Редакційний процес.** Лінія «Від подання до публікації» показує термін кожного етапу та позначку поточного етапу. Автор бачить етап власної рукописі; інші відвідувачі бачать лише етап останньої рукописі журналу, без назви й автора. Кількість рукописів на кожному етапі показується за бажанням і кешується.
- **Прийом статей.** Останнє оголошення смугою з кнопкою «Подати рукопис».
- **Верхня смуга й шапка.** Темна смуга з рядком про журнал і ISSN, кнопками розміру тексту, режимом кольору (світлий, темний, автоматичний), перемикачем мови в один клік і меню користувача; нижче назва журналу великим серифним шрифтом і центроване меню.
- **Порядок блоків.** Оберіть готовий порядок або задайте власний: під профілем журналу шість позицій.
- **Замінні тексти.** Дев’ять полів замінюють заголовки, вступні рядки й примітки блоків головної сторінки та напис на кнопці подання рукопису; кожне поле заповнюється окремо для кожної мови.
- **Для пошукових систем.** Канонічні посилання та розмітка schema.org JSON-LD для головної сторінки й статей.
- **Безпека й швидкодія.** Тема лише читає дані: власних форм, завантажень і маршрутів вона не додає. Важкі запити кешуються. Єдиний зовнішній ресурс — Google Fonts. Дані екрануються або очищуються під час виведення, а фільтр і панель цитування додає невеликий скрипт як поступове вдосконалення.

## Вимоги

OJS 3.5. Тема є дочірньою до теми за замовчуванням і не потребує інших плагінів.

## Встановлення

1. Скопіюйте теку `journalEditorial` до `plugins/themes/` вашого OJS. Якщо ви завантажуєте репозиторій архівом, перейменуйте розпаковану теку на `journalEditorial`.
2. Перейдіть до розділу «Налаштування → Вебсайт → Плагіни → Теми» й увімкніть «Тема Journal Editorial».
3. Перейдіть до розділу «Налаштування → Вебсайт → Вигляд → Тема», оберіть тему та задайте параметри.

Якщо після копіювання файлів плагін не з’явився, виконайте `php tools/upgrade.php upgrade` або скористайтеся розділом «Адміністрування → Оновити».

## Параметри теми

| Група | Параметри |
|---|---|
| Кольори | акцентний колір, основний колір |
| Головна сторінка | текст верхньої смуги; текст і адреси двох кнопок («Поточний випуск», «Інструкції для авторів»); порядок блоків (готовий або власний, шість позицій); додатковий вміст (показувати, не показувати на екрані, але лишити в коді, не виводити) |
| Факти про журнал | рядок фактів (показувати чи ні); галузь знань; періодичність; вид рецензування; індексація |
| Зміст випуску | список статей, фільтр за темою, цитування, коротка анотація, перегляди |
| Редакційний процес | лінія; позначка поточного етапу й кому її показувати; кількість днів і тип днів (робочі чи календарні) кожного етапу; кількість рукописів на етапах |
| Інші блоки | найчитаніші статті (з нагородами); прийом статей (і скільки тексту оголошення виводити) |
| Тексти блоків | 9 полів для заголовків, вступних рядків, приміток і напису на кнопці подання рукопису; порожнє поле залишає стандартний текст |
| Відображення | кнопки розміру тексту, перемикач світлої й темної теми, режим за замовчуванням, години ночі, затримка закриття меню користувача |

## Мови

Тема містить тексти українською та англійською. Для іншої мови додайте теку з файлом локалі або замініть тексти в параметрах теми.

## Відомі обмеження

- Відомості, яких OJS не зберігає (галузь знань, періодичність, вид рецензування, індексація), редактор вводить самостійно.
- Кількість випусків і статей кешується на одну годину, кількість рукописів у редакційному процесі — на десять хвилин.
- Тему перевірено відтворенням її шаблонів на прикладних даних; перш ніж вмикати її на робочому сайті, перевірте її на тестовій копії.

## Журнал змін

**1.1.0** — Головну статтю прибрано із заголовка: головна сторінка починається з профілю журналу (спочатку обкладинка, назва, рядок фактів). Блок «Інструменти читача» прибрано. Додано чотири поля для фактів про журнал.

**1.0.0** — Перший випуск із замінними текстами всіх блоків головної сторінки. Створено на основі коду теми Journal Metrics (редакційний процес, позначка етапу, перемикач мови, параметри відображення, порядок блоків, розмітка для пошукових систем) з новим редакційним дизайном, обкладинкою, фільтром за темою й цитуваннями APA 7 / BibTeX / RIS.

## Автор і ліцензія

Олександр Радкевич, ORCID 0000-0002-2648-5726. GNU GPL v3. Пов’язана тема: [Journal Metrics](https://github.com/Radkevych/JournalMetrics).
