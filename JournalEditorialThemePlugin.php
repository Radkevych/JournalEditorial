<?php

/**
 * @file plugins/themes/journalEditorial/JournalEditorialThemePlugin.php
 *
 * Distributed under the GNU GPL v3. For full terms see the file docs/COPYING.
 *
 * @class JournalEditorialThemePlugin
 *
 * @brief Child theme of the OJS 3.5 default theme with an editorial look:
 *  a serif masthead, the cover and the lead article of the current issue on the
 *  home page, the issue contents with topic filter and ready-made citations
 *  (APA 7, BibTeX, RIS), the editorial process line, tools for readers,
 *  a usage block on article pages and search-engine markup
 *  (canonical links, schema.org JSON-LD).
 */

namespace APP\plugins\themes\journalEditorial;

use APP\core\Application;
use APP\facades\Repo;
use APP\issue\Collector as IssueCollector;
use APP\journal\Journal;
use APP\submission\Collector as SubmissionCollector;
use APP\submission\Submission;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use PKP\core\PKPApplication;
use PKP\core\PKPSessionGuard;
use PKP\db\DAORegistry;
use PKP\facades\Locale;
use PKP\plugins\Hook;
use PKP\plugins\ThemePlugin;
use PKP\decision\Collector as DecisionCollector;
use PKP\security\Role;

class JournalEditorialThemePlugin extends ThemePlugin
{
    /**
     * Facts about the journal that the editor types in the theme options (Scopus / Web of Science
     * style profile). Option name => key of the label in the locale file. Empty fields are not shown.
     */
    public const FACT_OPTIONS = [
        'factSubjects' => 'subjects',
        'factFrequency' => 'frequency',
        'factPeerReview' => 'peerReview',
        'factIndexed' => 'indexed',
    ];

    /**
     * Texts of the home page that an editor may replace in the theme settings.
     * Option name => locale key of the default text. An empty field keeps the default.
     */
    public const TEXT_OPTIONS = [
        'textIssueTitle' => 'list.title',
        'textWorkflowEyebrow' => 'workflow.eyebrow',
        'textWorkflowTitle' => 'workflow.title',
        'textWorkflowLead' => 'workflow.lead',
        'textWorkflowNote' => 'workflow.note',
        'textCountsTitle' => 'counts.title',
        'textMostReadTitle' => 'mostRead.title',
        'textCtaEyebrow' => 'cta.eyebrow',
        'textSubmitLabel' => 'header.submit',
    ];

    /** Default accent colour (passes WCAG AA contrast with white text) */
    public const DEFAULT_ACCENT = '#B45309';

    /** Default main (brand) colour: masthead bar, buttons, cover, footer */
    public const DEFAULT_BRAND = '#1F2A5C';

    /** Seconds to keep per-article usage numbers in the cache */
    public const STATS_CACHE_TTL = 3600;

    /** Seconds to keep the current editorial stage in the cache */
    public const STAGE_CACHE_TTL = 600;

    /** Typical term of each segment of the workflow line, in days */
    public const STAGE_DAYS = [10, 90, 30, 14, 14];

    /**
     * Segments of the workflow line: key => [default days, default type].
     * The days and the type (working or calendar days) can be changed in the
     * theme options.
     */
    public const STAGES = [
        'screening' => [10, 'working'],
        'review' => [90, 'calendar'],
        'revision' => [30, 'calendar'],
        'copyediting' => [14, 'working'],
        'proofreading' => [14, 'working'],
    ];

    /** Seconds to keep the stage of the logged-in author's own submission in the cache */
    public const OWN_STAGE_CACHE_TTL = 60;

    /** Seconds to keep the numbers of manuscripts per stage in the cache */
    public const COUNTS_CACHE_TTL = 600;

    /** Delay before the user menu closes after the pointer leaves it, in milliseconds */
    public const DEFAULT_MENU_DELAY = 1500;

    /**
     * @copydoc ThemePlugin::isActive()
     */
    public function isActive()
    {
        if (PKPSessionGuard::isSessionDisable()) {
            return true;
        }
        return parent::isActive();
    }

    /**
     * Initialize the theme's styles, scripts and hooks. This is run on the
     * currently active theme and its parent themes.
     */
    public function init()
    {
        $this->setParent('defaultthemeplugin');

        // Theme options (Settings > Website > Appearance)
        $this->addOption('accentColour', 'FieldColor', [
            'label' => __('plugins.themes.journalEditorial.option.accent.label'),
            'description' => __('plugins.themes.journalEditorial.option.accent.description'),
            'default' => self::DEFAULT_ACCENT,
        ]);
        $this->addOption('brandColour', 'FieldColor', [
            'label' => __('plugins.themes.journalEditorial.option.brand.label'),
            'description' => __('plugins.themes.journalEditorial.option.brand.description'),
            'default' => self::DEFAULT_BRAND,
        ]);
        $this->addOption('topbarText', 'FieldText', [
            'label' => __('plugins.themes.journalEditorial.option.topbarText.label'),
            'description' => __('plugins.themes.journalEditorial.option.topbarText.description'),
            'isMultilingual' => true,
            'default' => '',
        ]);
        $this->addOption('showFacts', 'FieldOptions', [
            'label' => __('plugins.themes.journalEditorial.option.showFacts.label'),
            'description' => __('plugins.themes.journalEditorial.option.showFacts.description'),
            'options' => [
                ['value' => true, 'label' => __('plugins.themes.journalEditorial.option.showFacts.option')],
            ],
            'default' => true,
        ]);
        foreach (self::FACT_OPTIONS as $factOption => $factKey) {
            $this->addOption($factOption, 'FieldText', [
                'label' => __('plugins.themes.journalEditorial.option.' . $factOption . '.label'),
                'description' => __('plugins.themes.journalEditorial.option.fact.description'),
                'isMultilingual' => true,
                'default' => '',
            ]);
        }
        $this->addOption('heroIssueLabel', 'FieldText', [
            'label' => __('plugins.themes.journalEditorial.option.heroIssueLabel.label'),
            'description' => __('plugins.themes.journalEditorial.option.heroIssueLabel.description'),
            'isMultilingual' => true,
            'default' => '',
        ]);
        $this->addOption('heroIssueUrl', 'FieldText', [
            'label' => __('plugins.themes.journalEditorial.option.heroIssueUrl.label'),
            'description' => __('plugins.themes.journalEditorial.option.heroIssueUrl.description'),
            'isMultilingual' => true,
            'default' => '',
        ]);
        $this->addOption('heroAuthorsLabel', 'FieldText', [
            'label' => __('plugins.themes.journalEditorial.option.heroAuthorsLabel.label'),
            'description' => __('plugins.themes.journalEditorial.option.heroAuthorsLabel.description'),
            'isMultilingual' => true,
            'default' => '',
        ]);
        $this->addOption('heroAuthorsUrl', 'FieldText', [
            'label' => __('plugins.themes.journalEditorial.option.heroAuthorsUrl.label'),
            'description' => __('plugins.themes.journalEditorial.option.heroAuthorsUrl.description'),
            'isMultilingual' => true,
            'default' => '',
        ]);
        foreach (array_keys(self::TEXT_OPTIONS) as $textOption) {
            $this->addOption($textOption, 'FieldText', [
                'label' => __('plugins.themes.journalEditorial.option.' . $textOption . '.label'),
                'description' => __('plugins.themes.journalEditorial.option.text.description'),
                'isMultilingual' => true,
                'default' => '',
            ]);
        }
        $this->addOption('homeBlockOrder', 'FieldSelect', [
            'label' => __('plugins.themes.journalEditorial.option.blockOrder.label'),
            'description' => __('plugins.themes.journalEditorial.option.blockOrder.description'),
            'options' => [
                ['value' => 'default', 'label' => __('plugins.themes.journalEditorial.option.blockOrder.default')],
                ['value' => 'workflow_first', 'label' => __('plugins.themes.journalEditorial.option.blockOrder.workflowFirst')],
                ['value' => 'custom', 'label' => __('plugins.themes.journalEditorial.option.blockOrder.custom')],
            ],
            'default' => 'default',
        ]);
        foreach (self::HOME_BLOCKS as $index => $block) {
            $this->addOption('homeSlot' . ($index + 1), 'FieldSelect', [
                'label' => __('plugins.themes.journalEditorial.option.slot.label', ['number' => $index + 1]),
                'description' => __('plugins.themes.journalEditorial.option.slot.description'),
                'options' => $this->getHomeBlockChoices(),
                'default' => $block,
            ]);
        }
        $this->addOption('showTopicFilter', 'FieldOptions', [
            'label' => __('plugins.themes.journalEditorial.option.topicFilter.label'),
            'options' => [['value' => true, 'label' => __('plugins.themes.journalEditorial.option.topicFilter.option')]],
            'default' => true,
        ]);
        $this->addOption('showCite', 'FieldOptions', [
            'label' => __('plugins.themes.journalEditorial.option.cite.label'),
            'options' => [['value' => true, 'label' => __('plugins.themes.journalEditorial.option.cite.option')]],
            'default' => true,
        ]);
        $this->addOption('articleSummary', 'FieldOptions', [
            'label' => __('plugins.themes.journalEditorial.option.summary.label'),
            'options' => [['value' => true, 'label' => __('plugins.themes.journalEditorial.option.summary.option')]],
            'default' => false,
        ]);
        $this->addOption('showArticleViews', 'FieldOptions', [
            'label' => __('plugins.themes.journalEditorial.option.articleViews.label'),
            'options' => [['value' => true, 'label' => __('plugins.themes.journalEditorial.option.articleViews.option')]],
            'default' => false,
        ]);
        $this->addOption('showWorkflowStrip', 'FieldOptions', [
            'label' => __('plugins.themes.journalEditorial.option.workflow.label'),
            'options' => [
                [
                    'value' => true,
                    'label' => __('plugins.themes.journalEditorial.option.workflow.option'),
                ],
            ],
            'default' => true,
        ]);

        $this->addOption('showWorkflowCurrent', 'FieldOptions', [
            'label' => __('plugins.themes.journalEditorial.option.workflowCurrent.label'),
            'options' => [
                [
                    'value' => true,
                    'label' => __('plugins.themes.journalEditorial.option.workflowCurrent.option'),
                ],
            ],
            'default' => true,
        ]);

        $this->addOption('workflowMarkerMode', 'FieldSelect', [
            'label' => __('plugins.themes.journalEditorial.option.markerMode.label'),
            'description' => __('plugins.themes.journalEditorial.option.markerMode.description'),
            'options' => [
                ['value' => 'own_or_latest', 'label' => __('plugins.themes.journalEditorial.option.markerMode.ownOrLatest')],
                ['value' => 'own_only', 'label' => __('plugins.themes.journalEditorial.option.markerMode.ownOnly')],
            ],
            'default' => 'own_or_latest',
        ]);

        // Terms of the workflow stages (days and working / calendar days)
        foreach (self::STAGES as $key => [$days, $type]) {
            $ucKey = ucfirst($key);
            $this->addOption("stage{$ucKey}Days", 'FieldText', [
                'label' => __('plugins.themes.journalEditorial.option.stageDays.label', ['stage' => __("plugins.themes.journalEditorial.workflow.{$key}")]),
                'description' => __('plugins.themes.journalEditorial.option.stageDays.description'),
                'size' => 'small',
                'default' => (string) $days,
            ]);
            $this->addOption("stage{$ucKey}Type", 'FieldSelect', [
                'label' => __('plugins.themes.journalEditorial.option.stageType.label', ['stage' => __("plugins.themes.journalEditorial.workflow.{$key}")]),
                'options' => [
                    ['value' => 'working', 'label' => __('plugins.themes.journalEditorial.option.stageType.working')],
                    ['value' => 'calendar', 'label' => __('plugins.themes.journalEditorial.option.stageType.calendar')],
                ],
                'default' => $type,
            ]);
        }

        $this->addOption('showStageCounts', 'FieldOptions', [
            'label' => __('plugins.themes.journalEditorial.option.stageCounts.label'),
            'options' => [['value' => true, 'label' => __('plugins.themes.journalEditorial.option.stageCounts.option')]],
            'default' => true,
        ]);
        $this->addOption('showMostRead', 'FieldOptions', [
            'label' => __('plugins.themes.journalEditorial.option.mostRead.label'),
            'options' => [['value' => true, 'label' => __('plugins.themes.journalEditorial.option.mostRead.option')]],
            'default' => false,
        ]);
        $this->addOption('mostReadAwards', 'FieldOptions', [
            'label' => __('plugins.themes.journalEditorial.option.mostReadAwards.label'),
            'options' => [['value' => true, 'label' => __('plugins.themes.journalEditorial.option.mostReadAwards.option')]],
            'default' => true,
        ]);
        $this->addOption('showIssueArticles', 'FieldOptions', [
            'label' => __('plugins.themes.journalEditorial.option.issueArticles.label'),
            'options' => [['value' => true, 'label' => __('plugins.themes.journalEditorial.option.issueArticles.option')]],
            'default' => true,
        ]);
        $this->addOption('showAnnouncementBand', 'FieldOptions', [
            'label' => __('plugins.themes.journalEditorial.option.announcement.label'),
            'options' => [['value' => true, 'label' => __('plugins.themes.journalEditorial.option.announcement.option')]],
            'default' => true,
        ]);
        $this->addOption('announcementText', 'FieldSelect', [
            'label' => __('plugins.themes.journalEditorial.option.announcementText.label'),
            'description' => __('plugins.themes.journalEditorial.option.announcementText.description'),
            'options' => [
                ['value' => 'full', 'label' => __('plugins.themes.journalEditorial.option.announcementText.full')],
                ['value' => 'short', 'label' => __('plugins.themes.journalEditorial.option.announcementText.short')],
                ['value' => 'none', 'label' => __('plugins.themes.journalEditorial.option.announcementText.none')],
            ],
            'default' => 'full',
        ]);
        $this->addOption('additionalContentMode', 'FieldSelect', [
            'label' => __('plugins.themes.journalEditorial.option.additionalContent.label'),
            'description' => __('plugins.themes.journalEditorial.option.additionalContent.description'),
            'options' => [
                ['value' => 'show', 'label' => __('plugins.themes.journalEditorial.option.additionalContent.show')],
                ['value' => 'hidden', 'label' => __('plugins.themes.journalEditorial.option.additionalContent.hidden')],
                ['value' => 'off', 'label' => __('plugins.themes.journalEditorial.option.additionalContent.off')],
            ],
            'default' => 'show',
        ]);
        $this->addOption('showTextSize', 'FieldOptions', [
            'label' => __('plugins.themes.journalEditorial.option.textSize.label'),
            'options' => [['value' => true, 'label' => __('plugins.themes.journalEditorial.option.textSize.option')]],
            'default' => true,
        ]);
        $this->addOption('showThemeSwitch', 'FieldOptions', [
            'label' => __('plugins.themes.journalEditorial.option.themeSwitch.label'),
            'options' => [['value' => true, 'label' => __('plugins.themes.journalEditorial.option.themeSwitch.option')]],
            'default' => true,
        ]);
        $this->addOption('defaultThemeMode', 'FieldSelect', [
            'label' => __('plugins.themes.journalEditorial.option.themeMode.label'),
            'description' => __('plugins.themes.journalEditorial.option.themeMode.description'),
            'options' => [
                ['value' => 'auto', 'label' => __('plugins.themes.journalEditorial.option.themeMode.auto')],
                ['value' => 'day', 'label' => __('plugins.themes.journalEditorial.option.themeMode.day')],
                ['value' => 'night', 'label' => __('plugins.themes.journalEditorial.option.themeMode.night')],
            ],
            'default' => 'auto',
        ]);
        $this->addOption('userMenuDelay', 'FieldSelect', [
            'label' => __('plugins.themes.journalEditorial.option.menuDelay.label'),
            'description' => __('plugins.themes.journalEditorial.option.menuDelay.description'),
            'options' => array_map(
                fn (int $ms) => ['value' => (string) $ms, 'label' => __('plugins.themes.journalEditorial.option.menuDelay.seconds', ['seconds' => rtrim(rtrim(number_format($ms / 1000, 1, '.', ''), '0'), '.')])],
                [0, 500, 1000, 1500, 2000, 3000]
            ),
            'default' => (string) self::DEFAULT_MENU_DELAY,
        ]);
        $this->addOption('nightFrom', 'FieldText', [
            'label' => __('plugins.themes.journalEditorial.option.nightFrom.label'),
            'description' => __('plugins.themes.journalEditorial.option.nightFrom.description'),
            'size' => 'small',
            'default' => '20',
        ]);
        $this->addOption('nightTo', 'FieldText', [
            'label' => __('plugins.themes.journalEditorial.option.nightTo.label'),
            'description' => __('plugins.themes.journalEditorial.option.nightTo.description'),
            'size' => 'small',
            'default' => '7',
        ]);

        // Re-skin the parent theme through its LESS variables, so that every
        // page (login, search, archive, forms) follows the new look.
        $this->removeStyle('font');
        $accent = $this->getAccentColour();
        $brand = $this->getBrandColour();
        $this->appendParentLessVariables(join("\n", [
            '@bg-base: #FFFFFF;',
            '@text-bg-base: #111827;',
            '@bg-base-border-color: #D9DCE3;',
            '@bg-border-color: #D9DCE3;',
            '@text: rgba(17,24,39,0.94);',
            '@text-light: rgba(17,24,39,0.72);',
            '@primary: ' . $brand . ';',
            '@primary-lift: ' . $accent . ';',
            '@font: "Inter", -apple-system, BlinkMacSystemFont, "Segoe UI", "Roboto", "Helvetica Neue", Arial, sans-serif;',
            '@font-heading: "Source Serif 4", Georgia, "Times New Roman", serif;',
            '@screen-lg-desktop: 1320px;',
            '@screen-lg-desktop-container: 1280px;',
        ]));

        // Fonts, accent colour and the theme stylesheet
        $this->addStyle(
            'journalEditorialFonts',
            'https://fonts.googleapis.com/css2?family=Source+Serif+4:ital,wght@0,400;0,600;0,700;1,400;1,600&family=Inter:wght@400;500;600&display=swap',
            ['baseUrl' => '']
        );
        $this->addStyle('journalEditorialAccent', ':root{--je-accent:' . $accent . ';--je-brand:' . $brand . ';}', ['inline' => true]);
        $this->addStyle('journalEditorial', 'styles/journalEditorial.css');
        $this->addScript('journalEditorialMain', 'js/editorial.js');

        // Search-engine markup (canonical links, JSON-LD)
        Hook::add('TemplateManager::display', $this->onTemplateDisplay(...));
    }

    /**
     * @copydoc Plugin::getDisplayName()
     */
    public function getDisplayName()
    {
        return __('plugins.themes.journalEditorial.name');
    }

    /**
     * @copydoc Plugin::getDescription()
     */
    public function getDescription()
    {
        return __('plugins.themes.journalEditorial.description');
    }

    //
    // Methods used from Smarty templates through $activeTheme
    //

    /**
     * Usage numbers for one article: abstract-page views, PDF views and HTML views.
     * Results are cached for an hour, because they are read for every article
     * in the issue list on the home page.
     */
    public function getArticleStats(int $submissionId): array
    {
        $empty = ['views' => 0, 'pdf' => 0, 'html' => 0];
        $contextId = Application::get()->getRequest()->getContext()?->getId();
        if (!$contextId) {
            return $empty;
        }
        return Cache::remember(
            "je_stats_{$contextId}_{$submissionId}",
            self::STATS_CACHE_TTL,
            function () use ($submissionId, $contextId, $empty): array {
                try {
                    $totals = app('publicationStats')->getTotalsByType($submissionId, $contextId, null, null);
                    return [
                        'views' => (int) ($totals['abstract'] ?? 0),
                        'pdf' => (int) ($totals['pdf'] ?? 0),
                        'html' => (int) ($totals['html'] ?? 0),
                    ];
                } catch (\Throwable $e) {
                    return $empty;
                }
            }
        );
    }

    /**
     * Usage numbers for all articles of an issue ($publishedSubmissions is the
     * list of sections assigned by the issue handler), plus issue totals and
     * the percentage of each article relative to the largest value.
     */
    public function getIssueStats($publishedSubmissions): array
    {
        $rows = [];
        $views = $pdf = $count = $max = 0;
        $firstPage = null;
        $lastPage = null;
        foreach ((array) $publishedSubmissions as $section) {
            foreach (($section['articles'] ?? []) as $submission) {
                $pages = (string) $submission->getCurrentPublication()?->getData('pages');
                if (preg_match('/^\s*(\d+)\s*[-–—]\s*(\d+)\s*$/u', $pages, $m)) {
                    $firstPage = $firstPage === null ? (int) $m[1] : min($firstPage, (int) $m[1]);
                    $lastPage = $lastPage === null ? (int) $m[2] : max($lastPage, (int) $m[2]);
                }
                $stats = $this->getArticleStats((int) $submission->getId());
                $rows[$submission->getId()] = $stats;
                $views += $stats['views'];
                $pdf += $stats['pdf'];
                $max = max($max, $stats['views'], $stats['pdf']);
                $count++;
            }
        }
        foreach ($rows as &$row) {
            $row['viewsPct'] = $max > 0 ? round($row['views'] / $max * 100, 1) : 0;
            $row['pdfPct'] = $max > 0 ? round($row['pdf'] / $max * 100, 1) : 0;
        }
        unset($row);

        $pageCount = ($firstPage !== null && $lastPage >= $firstPage) ? $lastPage - $firstPage + 1 : 0;

        return [
            'articles' => $rows,
            'views' => $views,
            'pdf' => $pdf,
            'count' => $count,
            'max' => $max,
            'pages' => $pageCount,
            'firstPage' => $firstPage,
            'lastPage' => $lastPage,
        ];
    }

    /**
     * The most read articles of the latest published issues. Returns plain
     * arrays (title, authors, url, pdfUrl, views, pdf), cached for an hour.
     */
    public function getMostRead(int $limit = 3, int $issuesCount = 2): array
    {
        $context = Application::get()->getRequest()->getContext();
        if (!$context) {
            return [];
        }
        $contextId = (int) $context->getId();
        $locale = Locale::getLocale();

        return Cache::remember(
            "je_mostread_{$contextId}_{$locale}_{$limit}_{$issuesCount}",
            self::STATS_CACHE_TTL,
            function () use ($contextId, $limit, $issuesCount): array {
                try {
                    $request = Application::get()->getRequest();
                    $dispatcher = $request->getDispatcher();
                    $issues = Repo::issue()->getCollector()
                        ->filterByContextIds([$contextId])
                        ->filterByPublished(true)
                        ->orderBy(IssueCollector::ORDERBY_DATE_PUBLISHED)
                        ->limit($issuesCount)
                        ->getMany();

                    $rows = [];
                    foreach ($issues as $issue) {
                        $submissions = Repo::submission()->getCollector()
                            ->filterByContextIds([$contextId])
                            ->filterByIssueIds([$issue->getId()])
                            ->filterByStatus([Submission::STATUS_PUBLISHED])
                            ->getMany();
                        foreach ($submissions as $submission) {
                            $publication = $submission->getCurrentPublication();
                            if (!$publication) {
                                continue;
                            }
                            $stats = $this->getArticleStats((int) $submission->getId());
                            $path = $publication->getData('urlPath') ?: $submission->getId();
                            $authors = [];
                            foreach ($publication->getData('authors') ?? [] as $author) {
                                $authors[] = $author->getFullName();
                            }
                            $pdfUrl = null;
                            foreach ($publication->getData('galleys') ?? [] as $galley) {
                                if ($galley->isPdfGalley()) {
                                    $pdfUrl = $dispatcher->url($request, PKPApplication::ROUTE_PAGE, null, 'article', 'view', [$path, $galley->getBestGalleyId()]);
                                    break;
                                }
                            }
                            $rows[] = [
                                'title' => trim(strip_tags((string) $publication->getLocalizedTitle(null, 'text'))),
                                'authors' => join(', ', $authors),
                                'issue' => $issue->getIssueIdentification(),
                                'url' => $dispatcher->url($request, PKPApplication::ROUTE_PAGE, null, 'article', 'view', [$path]),
                                'pdfUrl' => $pdfUrl,
                                'views' => $stats['views'],
                                'pdf' => $stats['pdf'],
                            ];
                        }
                    }
                    usort($rows, fn ($a, $b) => [$b['views'], $b['pdf']] <=> [$a['views'], $a['pdf']]);
                    return array_slice(array_values(array_filter($rows, fn ($r) => $r['views'] > 0)), 0, $limit);
                } catch (\Throwable $e) {
                    return [];
                }
            }
        );
    }

    /**
     * Editorial stage shown on the workflow line.
     *
     * The marker is tied to the visitor:
     *  - a logged-in author sees the stage of their OWN latest submission that
     *    is still in progress ('mine' => true);
     *  - everybody else (guests, readers, authors without a submission in
     *    progress) sees the stage of the most recently submitted manuscript of
     *    the journal ('mine' => false), only when the theme option allows it;
     *    only the stage is public, never the title or the author.
     *
     * @return array|null ['index' => 0..4, 'key' => string, 'mine' => bool, ...];
     *  the index follows the five segments of the workflow strip: screening,
     *  review, revision, copyediting, proofreading.
     */
    public function getCurrentStage(): ?array
    {
        $request = Application::get()->getRequest();
        $contextId = $request->getContext()?->getId();
        if (!$contextId) {
            return null;
        }

        // The author's own submission first (not cached: it depends on the user)
        $user = PKPSessionGuard::isSessionDisable() ? null : $request->getUser();
        if ($user) {
            // Cached for one minute per user, so that repeated visits of the home
            // page do not repeat the queries
            $own = Cache::remember(
                "je_stage_{$contextId}_u" . (int) $user->getId(),
                self::OWN_STAGE_CACHE_TTL,
                fn (): array => $this->findStage((int) $contextId, [(int) $user->getId()]) ?? []
            );
            if ($own) {
                return $own + ['mine' => true];
            }
        }

        if ($this->getWorkflowMarkerMode() === 'own_only') {
            return null;
        }

        $stage = Cache::remember(
            "je_stage_{$contextId}",
            self::STAGE_CACHE_TTL,
            fn (): array => $this->findStage((int) $contextId, null) ?? []
        );
        return $stage ? $stage + ['mine' => false] : null;
    }

    /**
     * Stages of the workflow line with the terms set in the theme options.
     *
     * @return array<string, array{key: string, days: int, type: string, term: string}>
     */
    public function getWorkflowStages(): array
    {
        $isUk = str_starts_with((string) Locale::getLocale(), 'uk');
        $stages = [];
        foreach (self::STAGES as $key => [$defaultDays, $defaultType]) {
            $ucKey = ucfirst($key);
            $days = $this->getOption("stage{$ucKey}Days");
            $days = (is_numeric($days) && (int) $days > 0) ? min(999, (int) $days) : $defaultDays;
            $type = (string) $this->getOption("stage{$ucKey}Type");
            $type = in_array($type, ['working', 'calendar'], true) ? $type : $defaultType;
            // Ukrainian: "до 1 / 21 робочого дня", "до 2 / 10 робочих днів"
            $one = $isUk ? ($days % 10 === 1 && $days % 100 !== 11) : $days === 1;
            $stages[$key] = [
                'key' => $key,
                'days' => $days,
                'type' => $type,
                'term' => __("plugins.themes.journalEditorial.workflow.term.{$type}." . ($one ? 'one' : 'many'), ['days' => $days]),
            ];
        }
        return $stages;
    }

    /**
     * Numbers of manuscripts in progress at each stage of the editorial
     * process: submission, review, copyediting, production. Unfinished drafts,
     * declined and published submissions are not counted. Cached for 10 minutes.
     *
     * @return array<string, int> ['submission' => n, 'review' => n, 'copyediting' => n, 'production' => n]
     */
    public function getStageCounts(): array
    {
        $empty = ['submission' => 0, 'review' => 0, 'copyediting' => 0, 'production' => 0];
        $contextId = (int) Application::get()->getRequest()->getContext()?->getId();
        if (!$contextId) {
            return $empty;
        }
        return Cache::remember(
            "je_stagecounts_{$contextId}",
            self::COUNTS_CACHE_TTL,
            function () use ($contextId, $empty): array {
                try {
                    $rows = DB::table('submissions')
                        ->where('context_id', $contextId)
                        ->whereIn('status', [Submission::STATUS_QUEUED, Submission::STATUS_SCHEDULED])
                        ->where(function ($q) {
                            $q->whereNull('submission_progress')->orWhereIn('submission_progress', ['', '0']);
                        })
                        ->groupBy('stage_id')
                        ->select('stage_id', DB::raw('COUNT(*) AS n'))
                        ->get();
                    // OJS stage ids: 1 submission, 2 internal review, 3 external review, 4 copyediting, 5 production
                    $map = [1 => 'submission', 2 => 'review', 3 => 'review', 4 => 'copyediting', 5 => 'production'];
                    $counts = $empty;
                    foreach ($rows as $row) {
                        $key = $map[(int) $row->stage_id] ?? null;
                        if ($key) {
                            $counts[$key] += (int) $row->n;
                        }
                    }
                    return $counts;
                } catch (\Throwable $e) {
                    return $empty;
                }
            }
        );
    }

    /**
     * Delay before the user menu closes, in milliseconds.
     */
    public function getUserMenuDelay(): int
    {
        $value = $this->getOption('userMenuDelay');
        return ($value === null || $value === '' || !is_numeric($value))
            ? self::DEFAULT_MENU_DELAY
            : max(0, min(5000, (int) $value));
    }

    /**
     * Whether the three most read articles get gold, silver and bronze marks.
     */
    public function showMostReadAwards(): bool
    {
        $value = $this->getOption('mostReadAwards');
        return $value === null ? true : (bool) $value;
    }

    /**
     * Whether the numbers of manuscripts per stage are shown on the home page
     * (on by default, also before the theme options are saved for the first time).
     */
    public function showStageCounts(): bool
    {
        $value = $this->getOption('showStageCounts');
        return $value === null ? true : (bool) $value;
    }

    /**
     * 'own_or_latest' (default): authors see their own submission, the others
     * see the latest one of the journal. 'own_only': only authors see a marker.
     */
    public function getWorkflowMarkerMode(): string
    {
        $mode = (string) $this->getOption('workflowMarkerMode');
        return $mode === 'own_only' ? 'own_only' : 'own_or_latest';
    }

    /**
     * Settings of the display panel (text size, day/night) as an array.
     *
     * @return array{textSize: bool, themeSwitch: bool, mode: string, nightFrom: int, nightTo: int}
     */
    public function getDisplayPrefs(): array
    {
        $flag = function (string $name): bool {
            $value = $this->getOption($name);
            return $value === null ? true : (bool) $value;
        };
        $hour = function (string $name, int $default): int {
            $value = $this->getOption($name);
            return ($value === null || $value === '' || !is_numeric($value))
                ? $default
                : max(0, min(23, (int) $value));
        };
        $mode = (string) $this->getOption('defaultThemeMode');
        return [
            'textSize' => $flag('showTextSize'),
            'themeSwitch' => $flag('showThemeSwitch'),
            'mode' => in_array($mode, ['auto', 'day', 'night'], true) ? $mode : 'auto',
            'nightFrom' => $hour('nightFrom', 20),
            'nightTo' => $hour('nightTo', 7),
        ];
    }

    /**
     * The same settings as a JSON string that is safe inside a script element.
     */
    public function getDisplayPrefsJson(): string
    {
        return json_encode(
            $this->getDisplayPrefs(),
            JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT
        );
    }

    /**
     * Stage of the newest complete submission in progress, optionally of the
     * given authors only.
     *
     * @param int[]|null $authorIds
     */
    private function findStage(int $contextId, ?array $authorIds): ?array
    {
        try {
            $collector = Repo::submission()->getCollector()
                ->filterByContextIds([$contextId])
                ->filterByStatus([Submission::STATUS_QUEUED, Submission::STATUS_SCHEDULED])
                ->orderBy(SubmissionCollector::ORDERBY_DATE_SUBMITTED)
                ->limit(30);
            if ($authorIds) {
                $collector->assignedTo($authorIds, [Role::ROLE_ID_AUTHOR]);
            }
            foreach ($collector->getMany() as $submission) {
                // Drafts that the author has not finished sending are not "in progress".
                // filterByIncomplete(false) does not exclude them, so check here.
                if ((string) $submission->getData('submissionProgress') !== '') {
                    continue;
                }
                $stage = $this->resolveStage($submission);
                return $stage ? $stage + $this->stageProgress($submission, $stage['index']) : null;
            }
        } catch (\Throwable $e) {
            // no marker is better than a broken page
        }
        return null;
    }

    /**
     * Where the manuscript is within the typical term of its current stage.
     *
     * The stage starts at the submission date (screening) or at the date of the
     * latest editorial decision (sending to review, requesting revisions,
     * acceptance, sending to production).
     *
     * @return array ['day' => int, 'total' => int, 'percent' => int (1..100), 'over' => bool]
     */
    private function stageProgress(Submission $submission, int $index): array
    {
        $stages = array_values($this->getWorkflowStages());
        $total = $stages[$index]['days'] ?? (self::STAGE_DAYS[$index] ?? 30);
        $working = ($stages[$index]['type'] ?? 'calendar') === 'working';
        $start = $submission->getData('dateSubmitted');
        if ($index > 0) {
            try {
                $decision = Repo::decision()->getCollector()
                    ->filterBySubmissionIds([$submission->getId()])
                    ->orderBy(DecisionCollector::ORDERBY_DATE_DECIDED, DecisionCollector::ORDER_DIR_DESC)
                    ->getMany()
                    ->first();
                if ($decision && $decision->getData('dateDecided')) {
                    $start = $decision->getData('dateDecided');
                }
            } catch (\Throwable $e) {
                // fall back to the submission date
            }
        }
        $startTime = $start ? strtotime((string) $start) : false;
        $elapsed = $startTime ? max(0, (int) floor((time() - $startTime) / 86400)) : 0;
        if ($working && $startTime) {
            $elapsed = $this->countWorkingDays($startTime, time());
        }
        $percent = (int) round($elapsed / $total * 100);
        return [
            'day' => $elapsed + 1,
            'total' => $total,
            'percent' => min(100, max(1, $percent)),
            'over' => $elapsed >= $total,
        ];
    }

    /**
     * Number of full working days (Monday to Friday) between two moments.
     */
    private function countWorkingDays(int $from, int $to): int
    {
        $day = (new \DateTimeImmutable('@' . $from))->setTime(0, 0);
        $end = (new \DateTimeImmutable('@' . $to))->setTime(0, 0);
        $count = 0;
        for ($i = 0; $day < $end && $i < 3660; $i++) {
            $day = $day->modify('+1 day');
            if ((int) $day->format('N') <= 5) {
                $count++;
            }
        }
        return $count;
    }

    private function resolveStage(Submission $submission): ?array
    {
        // Workflow stage ids of OJS: 1 submission, 2 internal review,
        // 3 external review, 4 copyediting, 5 production
        $stageId = (int) $submission->getData('stageId');
        switch ($stageId) {
            case 1:
                return ['index' => 0, 'key' => 'screening'];
            case 2:
            case 3:
                $round = DAORegistry::getDAO('ReviewRoundDAO')->getLastReviewRoundBySubmissionId($submission->getId(), $stageId);
                $status = $round ? (int) $round->getStatus() : 0;
                // 1: revisions requested, 2: resubmit for review
                if (in_array($status, [1, 2], true)) {
                    return ['index' => 2, 'key' => 'revision'];
                }
                return ['index' => 1, 'key' => 'review'];
            case 4:
                return ['index' => 3, 'key' => 'copyediting'];
            case 5:
                return ['index' => 4, 'key' => 'proofreading'];
        }
        return null;
    }

    /**
     * Links for the language switch. They use the core "setLocale" operation
     * (the same one the language block uses): it stores the language in the
     * session and in a cookie and redirects to the same page with the new
     * language in the address, so one click is enough.
     */
    public function getLocaleLinks(): array
    {
        $request = Application::get()->getRequest();
        $locales = $request->getContext()?->getSupportedLocales() ?? [];
        if (count($locales) < 2) {
            return [];
        }

        $router = $request->getRouter();
        $current = Locale::getLocale();
        $source = $request->getCompleteUrl();

        $links = [];
        foreach ($locales as $locale) {
            $code = strtolower((string) strtok($locale, '_'));
            $links[] = [
                'locale' => $locale,
                'label' => ['uk' => 'UA'][$code] ?? strtoupper($code),
                'lang' => str_replace('_', '-', $locale),
                'current' => $locale === $current,
                'url' => $router->url($request, null, 'user', 'setLocale', [$locale], ['source' => $source]),
            ];
        }
        return $links;
    }

    /** Blocks that can be placed on the home page, in the order of the default layout */
    public const HOME_BLOCKS = ['issue', 'workflow', 'mostread', 'announcement', 'description', 'additional'];

    /**
     * Choices for one position of the "own order" (the six position options).
     *
     * @return array<int, array{value: string, label: string}>
     */
    protected function getHomeBlockChoices(): array
    {
        $choices = [['value' => 'none', 'label' => __('plugins.themes.journalEditorial.option.slot.none')]];
        foreach (self::HOME_BLOCKS as $block) {
            $choices[] = ['value' => $block, 'label' => __('plugins.themes.journalEditorial.option.slotBlock.' . $block)];
        }
        return $choices;
    }

    /**
     * Order of the blocks under the home page title. The title block, the
     * highlights and the home page image keep their places.
     *
     * With a ready-made order all blocks are printed. With "custom" only the blocks
     * chosen in the seven positions are printed, each one once and in that order;
     * an empty position is skipped and a block that is not chosen is not printed.
     *
     * @return string[] keys: issue, workflow, mostread, tools, announcement, description, additional
     */
    public function getHomeBlockOrder(): array
    {
        $orders = [
            'default' => ['issue', 'workflow', 'mostread', 'announcement', 'description', 'additional'],
            'workflow_first' => ['workflow', 'issue', 'mostread', 'announcement', 'description', 'additional'],
        ];
        $mode = (string) $this->getOption('homeBlockOrder');
        if ($mode !== 'custom') {
            return $orders[$mode] ?? $orders['default'];
        }

        $order = [];
        for ($i = 1; $i <= count(self::HOME_BLOCKS); $i++) {
            $block = (string) $this->getOption('homeSlot' . $i);
            if (in_array($block, self::HOME_BLOCKS, true) && !in_array($block, $order, true)) {
                $order[] = $block;
            }
        }
        return $order;
    }

    /**
     * The two links used in several places (home page buttons, announcement band,
     * footer): "Current issue" and "Instructions for authors". The text and the
     * address come from the theme options; empty fields give the defaults.
     *
     * @return array{issue: array, authors: array}
     */
    public function getUnifiedLinks(): array
    {
        $request = Application::get()->getRequest();
        return [
            'issue' => $this->getHeroLink(
                'heroIssue',
                __('plugins.themes.journalEditorial.hero.currentIssue'),
                $request->url(null, 'issue', 'current')
            ),
            'authors' => $this->getHeroLink(
                'heroAuthors',
                __('plugins.themes.journalEditorial.hero.forAuthors'),
                $request->url(null, 'about', 'submissions')
            ),
        ];
    }

    /**
     * How much of the announcement text is printed in the announcement band:
     * 'full' (as written), 'short' (about 200 characters) or 'none' (title only).
     */
    public function getAnnouncementTextMode(): string
    {
        $mode = (string) $this->getOption('announcementText');
        return in_array($mode, ['full', 'short', 'none'], true) ? $mode : 'full';
    }

    /**
     * How the "Additional content" of the home page (Settings > Website > Setup)
     * is printed: 'show' (visible), 'hidden' (kept in the page source and for
     * screen readers, but not drawn on screen) or 'off' (not printed at all).
     */
    public function getAdditionalContentMode(): string
    {
        $mode = (string) $this->getOption('additionalContentMode');
        return in_array($mode, ['show', 'hidden', 'off'], true) ? $mode : 'show';
    }

    /**
     * Plain text of an HTML fragment (tags removed, entities decoded, blanks
     * collapsed). The result is not escaped: print it with |escape.
     */
    public function getPlainText($html): string
    {
        $text = str_ireplace(['</p>', '</div>', '</li>', '<br>', '<br/>', '<br />'], ' ', (string) $html);
        $text = html_entity_decode(strip_tags($text), ENT_QUOTES | ENT_HTML5, 'UTF-8');
        return trim((string) preg_replace('/\s+/u', ' ', $text));
    }

    /**
     * Text and address of one of the two buttons under the home page title.
     * A value typed in the theme options (current locale first) wins; an empty
     * field falls back to the default text and the default address.
     *
     * @param string $name 'heroIssue' or 'heroAuthors'
     *
     * @return array{label: string, url: string, external: bool}
     */
    public function getHeroLink(string $name, string $defaultLabel, string $defaultUrl): array
    {
        $pick = function (string $option): string {
            $value = $this->getOption($option);
            if (is_array($value)) {
                $locale = Locale::getLocale();
                $value = $value[$locale] ?? '';
            }
            return trim((string) $value);
        };

        $label = $pick($name . 'Label');
        $url = $pick($name . 'Url');

        // Only web addresses, site-relative paths and page anchors are accepted
        // (no "javascript:" and the like).
        $valid = $url !== ''
            && (preg_match('~^https?://[^\s<>"\']+$~i', $url) || preg_match('~^(?:/(?![/\\\\])|#)[^\s<>"\']*$~', $url));
        if (!$valid) {
            $url = '';
        }

        $external = false;
        if ($url !== '' && preg_match('~^https?://~i', $url)) {
            $request = Application::get()->getRequest();
            $host = parse_url($url, PHP_URL_HOST);
            $external = $host && strcasecmp((string) $host, (string) $request->getServerHost(null, false)) !== 0;
        }

        return [
            'label' => $label !== '' ? $label : $defaultLabel,
            'url' => $url !== '' ? $url : $defaultUrl,
            'external' => $external,
        ];
    }

    /**
     * The accent colour chosen in the theme options (validated hex value).
     */
    public function getAccentColour(): string
    {
        $colour = (string) $this->getOption('accentColour');
        return preg_match('/^#[0-9a-fA-F]{6}$/', $colour) ? $colour : self::DEFAULT_ACCENT;
    }

    /** Main (brand) colour from the theme options, or the default if the value is not a hex colour */
    public function getBrandColour(): string
    {
        $colour = (string) $this->getOption('brandColour');
        return preg_match('/^#[0-9a-fA-F]{6}$/', $colour) ? $colour : self::DEFAULT_BRAND;
    }

    /** Text of the home page: the value from the theme settings or the default from the locale file */
    public function getText(string $name): string
    {
        $value = $this->getOption($name);
        if (is_array($value)) {
            $value = $value[Locale::getLocale()] ?? reset($value) ?: '';
        }
        $text = trim((string) $value);
        if ($text !== '') {
            return $text;
        }
        $key = self::TEXT_OPTIONS[$name] ?? null;
        return $key ? __('plugins.themes.journalEditorial.' . $key) : '';
    }

    /** Text of the top bar (left side); empty field gives the default line */
    public function getTopbarText(): string
    {
        $value = $this->getOption('topbarText');
        if (is_array($value)) {
            $value = $value[Locale::getLocale()] ?? reset($value) ?: '';
        }
        $text = trim((string) $value);
        return $text !== '' ? $text : __('plugins.themes.journalEditorial.topbar.default');
    }

    /** Whether the journal is published in open access */
    public function isOpenAccess(): bool
    {
        return Application::get()->getRequest()->getContext()?->getData('publishingMode') === Journal::PUBLISHING_MODE_OPEN;
    }

    /** Numbers of published issues and articles of the journal (cached) */
    public function getPublishedCounts(): array
    {
        $empty = ['issues' => 0, 'articles' => 0];
        $contextId = (int) Application::get()->getRequest()->getContext()?->getId();
        if (!$contextId) {
            return $empty;
        }
        return Cache::remember(
            "je_pubcounts_{$contextId}",
            self::STATS_CACHE_TTL,
            function () use ($contextId, $empty): array {
                try {
                    return [
                        'issues' => (int) DB::table('issues')->where('journal_id', $contextId)->where('published', 1)->count(),
                        'articles' => (int) DB::table('submissions')
                            ->where('context_id', $contextId)
                            ->where('status', Submission::STATUS_PUBLISHED)
                            ->count(),
                    ];
                } catch (\Throwable $e) {
                    return $empty;
                }
            }
        );
    }

    /**
     * Facts for the strip under the journal name: numbers first, then the details that are
     * known from the journal settings and the ones typed in the theme options.
     *
     * @return array{numbers: array, details: array}
     */
    public function getJournalFacts(): array
    {
        $request = Application::get()->getRequest();
        $journal = $request->getContext();
        $numbers = [];
        $details = [];
        if (!$journal) {
            return ['numbers' => $numbers, 'details' => $details];
        }

        $counts = $this->getPublishedCounts();
        if ($counts['issues'] > 0) {
            $numbers[] = ['label' => __('plugins.themes.journalEditorial.facts.issues'), 'value' => (string) $counts['issues']];
        }
        if ($counts['articles'] > 0) {
            $numbers[] = ['label' => __('plugins.themes.journalEditorial.facts.articles'), 'value' => (string) $counts['articles']];
        }

        $online = trim((string) $journal->getData('onlineIssn'));
        $print = trim((string) $journal->getData('printIssn'));
        if ($online !== '') {
            $details[] = ['label' => __('plugins.themes.journalEditorial.facts.issnOnline'), 'value' => $online];
        }
        if ($print !== '') {
            $details[] = ['label' => __('plugins.themes.journalEditorial.facts.issnPrint'), 'value' => $print];
        }
        $publisher = trim((string) $journal->getData('publisherInstitution'));
        if ($publisher !== '') {
            $details[] = ['label' => __('plugins.themes.journalEditorial.facts.publisher'), 'value' => $publisher];
        }

        foreach (self::FACT_OPTIONS as $option => $key) {
            $value = $this->getText($option);
            if ($value !== '') {
                $details[] = ['label' => __('plugins.themes.journalEditorial.facts.' . $key), 'value' => $value];
            }
        }

        $languages = [];
        foreach ((array) $journal->getSupportedLocales() as $locale) {
            $code = strtolower((string) strtok((string) $locale, '_'));
            $name = __('plugins.themes.journalEditorial.facts.lang.' . $code);
            $languages[] = str_starts_with($name, 'plugins.themes.') || $name === '' ? strtoupper($code) : $name;
        }
        if ($languages) {
            $details[] = ['label' => __('plugins.themes.journalEditorial.facts.languages'), 'value' => implode(', ', $languages)];
        }

        if ($this->isOpenAccess()) {
            $details[] = ['label' => __('plugins.themes.journalEditorial.facts.access'), 'value' => __('plugins.themes.journalEditorial.facts.accessOpen')];
        }

        return ['numbers' => $numbers, 'details' => $details];
    }

    /** Number of articles in the sections of an issue */
    public function countArticles($publishedSubmissions): int
    {
        $count = 0;
        foreach ((array) $publishedSubmissions as $section) {
            $count += count($section['articles'] ?? []);
        }
        return $count;
    }

    /**
     * Parts of the journal name for the generated cover: the first words (italic line),
     * the last word (large capitals) and the journal name in another language, if any.
     *
     * @return array{first: string, last: string, other: string}
     */
    public function getCoverTitle(): array
    {
        $context = Application::get()->getRequest()->getContext();
        $name = $context ? trim((string) $context->getLocalizedName()) : '';
        $words = preg_split('/\s+/u', $name, -1, PREG_SPLIT_NO_EMPTY) ?: [];
        $last = (string) array_pop($words);
        $other = '';
        if ($context) {
            foreach ((array) $context->getSupportedLocales() as $locale) {
                $localeKey = is_array($locale) ? ($locale['key'] ?? '') : $locale;
                if ($localeKey === Locale::getLocale()) {
                    continue;
                }
                $candidate = trim((string) $context->getData('name', $localeKey));
                if ($candidate !== '' && $candidate !== $name) {
                    $other = $candidate;
                    break;
                }
            }
        }
        return ['first' => implode(' ', $words), 'last' => $last, 'other' => $other];
    }

    /** The first $count words of an HTML fragment as plain text, with an ellipsis when cut. Print with |escape. */
    public function getWords($html, int $count = 40): string
    {
        $text = $this->getPlainText($html);
        $words = preg_split('/\s+/u', $text, -1, PREG_SPLIT_NO_EMPTY) ?: [];
        if (count($words) <= $count) {
            return $text;
        }
        return rtrim(implode(' ', array_slice($words, 0, $count)), ',;:.') . '…';
    }

    /**
     * Ready-made citations of one article: APA 7 (HTML with italics and plain
     * text for copying), BibTeX and RIS. They are built from the metadata of the
     * article, so no plugin is needed.
     *
     * @return array{apa: string, apaText: string, bibtex: string, ris: string}
     */
    public function getCitationFormats($article, $publication, $issue): array
    {
        $context = Application::get()->getRequest()->getContext();
        $journal = $context ? (string) $context->getLocalizedName() : '';
        $issn = $context ? (string) ($context->getData('onlineIssn') ?: $context->getData('printIssn')) : '';
        $title = trim(html_entity_decode(strip_tags((string) $publication->getLocalizedTitle(null, 'text')), ENT_QUOTES | ENT_HTML5, 'UTF-8'));
        $title = trim((string) preg_replace('/\s+/u', ' ', $title));

        $year = '';
        $date = (string) ($publication->getData('datePublished') ?: ($issue ? $issue->getDatePublished() : ''));
        if (preg_match('/^(\d{4})/', $date, $m)) {
            $year = $m[1];
        } elseif ($issue && $issue->getYear()) {
            $year = (string) $issue->getYear();
        }
        $volume = $issue ? trim((string) $issue->getVolume()) : '';
        $number = $issue ? trim((string) $issue->getNumber()) : '';
        $pages = trim((string) $publication->getData('pages'));
        $pagesDash = preg_replace('/\s*[-–—]+\s*/u', '–', $pages);
        $doiObject = $publication->getData('doiObject');
        $doi = $doiObject ? trim((string) $doiObject->getData('doi')) : '';
        $doiUrl = $doi !== '' ? 'https://doi.org/' . $doi : '';
        $language = strtolower(substr((string) $publication->getData('locale'), 0, 2));

        $authors = [];
        foreach ($publication->getData('authors') ?? [] as $author) {
            $family = method_exists($author, 'getLocalizedFamilyName') ? (string) $author->getLocalizedFamilyName() : (string) $author->getFamilyName(null);
            $given = method_exists($author, 'getLocalizedGivenName') ? (string) $author->getLocalizedGivenName() : (string) $author->getGivenName(null);
            $family = trim($family);
            $given = trim($given);
            if ($family === '' && $given === '') {
                continue;
            }
            if ($family === '') {
                $family = $given;
                $given = '';
            }
            $authors[] = ['family' => $family, 'given' => $given, 'initials' => $this->getInitials($given)];
        }

        // APA 7
        $apaNames = array_map(fn ($a) => $a['family'] . ($a['initials'] !== '' ? ', ' . $a['initials'] : ''), $authors);
        $count = count($apaNames);
        if ($count > 20) {
            $names = implode(', ', array_slice($apaNames, 0, 19)) . ', … ' . $apaNames[$count - 1];
        } elseif ($count > 2) {
            $names = implode(', ', array_slice($apaNames, 0, -1)) . ', & ' . $apaNames[$count - 1];
        } elseif ($count === 2) {
            $names = $apaNames[0] . ', & ' . $apaNames[1];
        } else {
            $names = $apaNames[0] ?? '';
        }
        $titleEnd = preg_match('/[.?!]$/u', $title) ? '' : '.';
        $parts = [];
        $parts[] = ($names !== '' ? $names . ' ' : '') . '(' . ($year !== '' ? $year : 'n.d.') . ').';
        $parts[] = $title . $titleEnd;
        $source = "\x01" . $journal . "\x02";
        if ($volume !== '') {
            $source .= ', ' . "\x01" . $volume . "\x02" . ($number !== '' ? '(' . $number . ')' : '');
        } elseif ($number !== '') {
            $source .= ', (' . $number . ')';
        }
        if ($pagesDash !== '') {
            $source .= ', ' . $pagesDash;
        }
        $parts[] = $source . '.';
        if ($doiUrl !== '') {
            $parts[] = $doiUrl;
        }
        $apaRaw = implode(' ', $parts);
        $apaRaw = str_replace('..', '.', $apaRaw);
        $apaText = str_replace(["\x01", "\x02"], '', $apaRaw);
        $apaHtml = str_replace(["\x01", "\x02"], ['<i>', '</i>'], htmlspecialchars($apaRaw, ENT_QUOTES, 'UTF-8', false));

        // BibTeX
        $bibEscape = fn (string $v) => str_replace(['{', '}'], '', $v);
        $keyBase = ($authors[0]['family'] ?? 'article') . $year;
        $translit = @iconv('UTF-8', 'ASCII//TRANSLIT//IGNORE', $keyBase);
        $key = strtolower((string) preg_replace('/[^A-Za-z0-9]/', '', (string) $translit));
        if ($key === '' || ctype_digit($key)) {
            $key = 'article' . (int) $article->getId();
        }
        $bib = ['@article{' . $key . ','];
        if ($authors) {
            $bib[] = '  author  = {' . implode(' and ', array_map(fn ($a) => $bibEscape($a['family'] . ($a['given'] !== '' ? ', ' . $a['given'] : '')), $authors)) . '},';
        }
        $bib[] = '  title   = {' . $bibEscape($title) . '},';
        $bib[] = '  journal = {' . $bibEscape($journal) . '},';
        if ($year !== '') {
            $bib[] = '  year    = {' . $year . '},';
        }
        if ($volume !== '') {
            $bib[] = '  volume  = {' . $bibEscape($volume) . '},';
        }
        if ($number !== '') {
            $bib[] = '  number  = {' . $bibEscape($number) . '},';
        }
        if ($pagesDash !== '') {
            $bib[] = '  pages   = {' . str_replace('–', '--', $pagesDash) . '},';
        }
        if ($doi !== '') {
            $bib[] = '  doi     = {' . $doi . '},';
        }
        if ($issn !== '') {
            $bib[] = '  issn    = {' . $issn . '},';
        }
        if ($doiUrl !== '') {
            $bib[] = '  url     = {' . $doiUrl . '}';
        } else {
            $last = array_pop($bib);
            $bib[] = rtrim($last, ',');
        }
        $bib[] = '}';

        // RIS
        $ris = ['TY  - JOUR'];
        foreach ($authors as $a) {
            $ris[] = 'AU  - ' . $a['family'] . ($a['given'] !== '' ? ', ' . $a['given'] : '');
        }
        $ris[] = 'TI  - ' . $title;
        $ris[] = 'JO  - ' . $journal;
        if ($year !== '') {
            $ris[] = 'PY  - ' . $year;
        }
        if ($volume !== '') {
            $ris[] = 'VL  - ' . $volume;
        }
        if ($number !== '') {
            $ris[] = 'IS  - ' . $number;
        }
        if (preg_match('/^(\S+?)\s*[-–—]+\s*(\S+)$/u', $pages, $pm)) {
            $ris[] = 'SP  - ' . $pm[1];
            $ris[] = 'EP  - ' . $pm[2];
        } elseif ($pages !== '') {
            $ris[] = 'SP  - ' . $pages;
        }
        if ($doi !== '') {
            $ris[] = 'DO  - ' . $doi;
        }
        if ($issn !== '') {
            $ris[] = 'SN  - ' . $issn;
        }
        if ($doiUrl !== '') {
            $ris[] = 'UR  - ' . $doiUrl;
        }
        if ($language !== '') {
            $ris[] = 'LA  - ' . $language;
        }
        $ris[] = 'ER  - ';

        return [
            'apa' => $apaHtml,
            'apaText' => $apaText,
            'bibtex' => implode("\n", $bib),
            'ris' => implode("\n", $ris),
        ];
    }

    /** Initials of a given name: "Mykola Petrovych" gives "M. P.", "Anna-Maria" gives "A.-M." */
    private function getInitials(string $given): string
    {
        $out = [];
        foreach (preg_split('/\s+/u', trim($given), -1, PREG_SPLIT_NO_EMPTY) ?: [] as $word) {
            $pieces = [];
            foreach (preg_split('/-/u', $word, -1, PREG_SPLIT_NO_EMPTY) ?: [] as $piece) {
                $pieces[] = mb_strtoupper(mb_substr($piece, 0, 1)) . '.';
            }
            $out[] = implode('-', $pieces);
        }
        return implode(' ', $out);
    }

    //
    // Hooks
    //

    /**
     * Adds canonical links and schema.org markup to the <head> of the home page,
     * issue pages and article pages.
     *
     * @hook TemplateManager::display [[$templateMgr, &$template, &$output]]
     */
    public function onTemplateDisplay(string $hookName, array $args): bool
    {
        $templateMgr = $args[0];
        $template = $args[1];
        $request = Application::get()->getRequest();
        $context = $request->getContext();
        if (!$context || !is_string($template)) {
            return Hook::CONTINUE;
        }
        $dispatcher = $request->getDispatcher();
        $options = ['contexts' => ['frontend']];

        if ($template === 'frontend/pages/indexJournal.tpl') {
            $url = $dispatcher->url($request, PKPApplication::ROUTE_PAGE, null, null);
            $this->addCanonical($templateMgr, $url);
            $templateMgr->addHeader('jeJsonLd', $this->jsonLdScript($this->buildJournalJsonLd($context, $url)), $options);
        } elseif ($template === 'frontend/pages/issue.tpl') {
            $issue = $templateMgr->getTemplateVars('issue');
            if ($issue) {
                $url = $dispatcher->url($request, PKPApplication::ROUTE_PAGE, null, 'issue', 'view', [$issue->getBestIssueId()]);
                $this->addCanonical($templateMgr, $url);
            }
        } elseif ($template === 'frontend/pages/article.tpl') {
            $article = $templateMgr->getTemplateVars('article');
            $publication = $templateMgr->getTemplateVars('publication');
            $issue = $templateMgr->getTemplateVars('issue');
            if ($article && $publication) {
                $url = $dispatcher->url($request, PKPApplication::ROUTE_PAGE, null, 'article', 'view', [$article->getBestId()]);
                $this->addCanonical($templateMgr, $url);
                $templateMgr->addHeader(
                    'jeJsonLd',
                    $this->jsonLdScript($this->buildArticleJsonLd($context, $article, $publication, $issue, $url)),
                    $options
                );
            }
        }
        return Hook::CONTINUE;
    }

    //
    // Helpers
    //

    /**
     * Add the LESS variables to the parent theme's main stylesheet. They are
     * appended, so they win over the variables the parent sets from its options.
     */
    private function appendParentLessVariables(string $variables): void
    {
        $style = &$this->getStyle('stylesheet');
        if (empty($style)) {
            return;
        }
        $existing = $style['addLessVariables'] ?? '';
        if (is_array($existing)) {
            $existing = join("\n", $existing);
        }
        $style['addLessVariables'] = trim($existing . "\n" . $variables);
    }

    private function addCanonical($templateMgr, string $url): void
    {
        $templateMgr->addHeader(
            'jeCanonical',
            '<link rel="canonical" href="' . htmlspecialchars($url, ENT_QUOTES, 'UTF-8') . '" />',
            ['contexts' => ['frontend']]
        );
    }

    private function jsonLdScript(array $data): string
    {
        $flags = JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP;
        return '<script type="application/ld+json">' . json_encode($data, $flags) . '</script>';
    }

    private function buildPeriodical($context): array
    {
        $issn = array_values(array_filter([
            $context->getData('onlineIssn'),
            $context->getData('printIssn'),
        ]));
        $periodical = [
            '@type' => 'Periodical',
            'name' => $context->getLocalizedName(),
        ];
        if ($issn) {
            $periodical['issn'] = count($issn) === 1 ? $issn[0] : $issn;
        }
        return $periodical;
    }

    private function buildPublisher($context): ?array
    {
        $name = $context->getData('publisherInstitution');
        return $name ? ['@type' => 'Organization', 'name' => $name] : null;
    }

    private function buildJournalJsonLd($context, string $url): array
    {
        $data = ['@context' => 'https://schema.org'] + $this->buildPeriodical($context) + ['url' => $url];
        if ($publisher = $this->buildPublisher($context)) {
            $data['publisher'] = $publisher;
        }
        if ($context->getData('publishingMode') == Journal::PUBLISHING_MODE_OPEN) {
            $data['isAccessibleForFree'] = true;
        }
        return $data;
    }

    private function buildArticleJsonLd($context, $article, $publication, $issue, string $url): array
    {
        $authors = [];
        foreach ($publication->getData('authors') ?? [] as $author) {
            $person = ['@type' => 'Person', 'name' => $author->getFullName()];
            if ($affiliation = $author->getLocalizedAffiliationNamesAsString(null, ', ')) {
                $person['affiliation'] = ['@type' => 'Organization', 'name' => $affiliation];
            }
            if ($orcid = $author->getData('orcid')) {
                $person['sameAs'] = $orcid;
            }
            $authors[] = $person;
        }

        $data = [
            '@context' => 'https://schema.org',
            '@type' => 'ScholarlyArticle',
            'headline' => trim(strip_tags((string) $publication->getLocalizedFullTitle(null, 'text'))),
            'url' => $url,
            'mainEntityOfPage' => $url,
        ];
        if ($authors) {
            $data['author'] = $authors;
        }
        if ($datePublished = $publication->getData('datePublished')) {
            $data['datePublished'] = date('Y-m-d', strtotime((string) $datePublished));
        }
        if ($abstract = trim(strip_tags(html_entity_decode((string) $publication->getLocalizedData('abstract'))))) {
            $data['abstract'] = $abstract;
        }
        $keywords = [];
        foreach ((array) $publication->getLocalizedData('keywords') as $keyword) {
            if (!empty($keyword['name'])) {
                $keywords[] = $keyword['name'];
            }
        }
        if ($keywords) {
            $data['keywords'] = join(', ', $keywords);
        }
        if ($locale = $publication->getData('locale')) {
            $data['inLanguage'] = str_replace('_', '-', $locale);
        }
        if ($doiUrl = $publication->getData('doiObject')?->getData('resolvingUrl')) {
            $data['sameAs'] = $doiUrl;
            $data['identifier'] = ['@type' => 'PropertyValue', 'propertyID' => 'DOI', 'value' => preg_replace('#^https?://(dx\.)?doi\.org/#i', '', $doiUrl)];
        }
        if ($pages = trim((string) $publication->getData('pages'))) {
            $parts = preg_split('/\s*[-–—]\s*/u', $pages);
            $data['pageStart'] = $parts[0];
            if (count($parts) > 1 && $parts[1] !== '') {
                $data['pageEnd'] = $parts[1];
            }
        }
        if ($licenseUrl = $publication->getData('licenseUrl')) {
            $data['license'] = $licenseUrl;
        }
        if ($publisher = $this->buildPublisher($context)) {
            $data['publisher'] = $publisher;
        }
        if ($context->getData('publishingMode') == Journal::PUBLISHING_MODE_OPEN) {
            $data['isAccessibleForFree'] = true;
        }

        // Journal > volume > issue > article
        $periodical = $this->buildPeriodical($context);
        $partOf = $periodical;
        if ($issue) {
            if ($issue->getVolume()) {
                $partOf = ['@type' => 'PublicationVolume', 'volumeNumber' => (string) $issue->getVolume(), 'isPartOf' => $periodical];
            }
            $issuePart = ['@type' => 'PublicationIssue', 'isPartOf' => $partOf];
            if ($issue->getNumber()) {
                $issuePart['issueNumber'] = (string) $issue->getNumber();
            }
            if ($issue->getYear()) {
                $issuePart['datePublished'] = (string) $issue->getYear();
            }
            $partOf = $issuePart;
        }
        $data['isPartOf'] = $partOf;

        return $data;
    }
}

if (!PKP_STRICT_MODE) {
    class_alias('\APP\plugins\themes\journalEditorial\JournalEditorialThemePlugin', '\JournalEditorialThemePlugin');
}
