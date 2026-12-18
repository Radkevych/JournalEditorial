{**
 * templates/frontend/pages/indexJournal.tpl
 *
 * Journal Editorial theme. Home page of a journal: profile of the journal (cover, name, facts),
 * contents of the current issue with topic filter and citations, the editorial
 * process line, most read articles and the latest announcement.
 *
 * @uses $currentJournal Journal This journal
 * @uses $announcements array List of announcements
 * @uses $issue Issue Current issue
 * @uses $publishedSubmissions array Articles of the current issue, by section
 *
 * @hook Templates::Index::journal []
 *}
{include file="frontend/components/header.tpl" pageTitleTranslated=$currentJournal->getLocalizedName()}

<div class="page_index_journal je_home">

	{call_hook name="Templates::Index::journal"}

	{if $issue && $activeTheme->getOption('showArticleViews')}
		{assign var="jeStats" value=$activeTheme->getIssueStats($publishedSubmissions)}
	{/if}
	{assign var="jeIssn" value=$currentJournal->getData('onlineIssn')|default:$currentJournal->getData('printIssn')}
	{assign var="jeLinks" value=$activeTheme->getUnifiedLinks()}
	{assign var="jeLinkIssue" value=$jeLinks.issue}
	{assign var="jeLinkAuthors" value=$jeLinks.authors}

	{* ---------- Journal profile (as on the source pages of Scopus and Web of Science): cover first, then name, facts; the only <h1> of the page ---------- *}
	{assign var="jeFacts" value=$activeTheme->getJournalFacts()}
	{assign var="jeIntro" value=$activeTheme->getPlainText($currentJournal->getLocalizedData('description'))}
	<section class="je_hero" aria-labelledby="je-hero-title">
		<div class="je_hero_band">
			<div class="je_wrap je_hero_grid{if !$issue} je_hero_solo{/if}">
				{if $issue}
					<div class="je_hero_cover">
						{if $issue->getLocalizedCoverImage()}
							{capture assign="jeCoverAlt"}{translate|escape key="plugins.themes.journalEditorial.cover.alt"}{/capture}
							<a href="{url page="issue" op="view" path=$issue->getBestIssueId()}" class="je_cover_link">
								<img class="je_cover_img" src="{$issue->getLocalizedCoverImageUrl()|escape}" alt="{$issue->getLocalizedCoverImageAltText()|escape|default:$jeCoverAlt}">
							</a>
						{else}
							{assign var="jeCover" value=$activeTheme->getCoverTitle()}
							<div class="je_cover">
								<p class="je_cover_issn">{if $jeIssn}ISSN {$jeIssn|escape}{/if}</p>
								<div class="je_cover_title">
									<span class="je_cover_bar" aria-hidden="true"></span>
									{if $jeCover.first}<span class="je_cover_first">{$jeCover.first|escape}</span>{/if}
									<span class="je_cover_last">{$jeCover.last|escape}</span>
									{if $jeCover.other}<span class="je_cover_other">{$jeCover.other|escape}</span>{/if}
								</div>
								<div class="je_cover_foot">
									<p class="je_cover_issue">{$issue->getIssueIdentification()|escape}</p>
									{if $currentJournal->getData('publisherInstitution')}<p class="je_cover_publisher">{$currentJournal->getData('publisherInstitution')|escape}</p>{/if}
								</div>
							</div>
						{/if}
					</div>
				{/if}

				<div class="je_hero_text">
					<p class="je_eyebrow">
						{if $activeTheme->isOpenAccess()}{translate key="plugins.themes.journalEditorial.facts.accessOpen"}{else}{translate key="plugins.themes.journalEditorial.hero.journal"}{/if}{if $jeIssn} · ISSN {$jeIssn|escape}{/if}
					</p>
					<h1 id="je-hero-title">{$currentJournal->getLocalizedName()|escape}</h1>
					{if $issue}
						<p class="je_hero_issue">
							<a href="{url page="issue" op="view" path=$issue->getBestIssueId()}">{translate key="journal.currentIssue"}: {$issue->getIssueIdentification()|escape}</a>{if $issue->getDatePublished()} · <time datetime="{$issue->getDatePublished()|date_format:"%Y-%m-%d"}">{$issue->getDatePublished()|date_format:$dateFormatShort}</time>{/if}
						</p>
					{/if}
					{if $jeIntro}<p class="je_hero_intro">{$jeIntro|truncate:360:"…":true|escape}</p>{/if}
					<p class="je_hero_actions">
						<a class="je_btn je_btn_light" href="{$jeLinkIssue.url|escape}"{if $jeLinkIssue.external} target="_blank" rel="noopener"{/if}>{$jeLinkIssue.label|escape}</a>
						<a class="je_btn je_btn_light_outline" href="{$jeLinkAuthors.url|escape}"{if $jeLinkAuthors.external} target="_blank" rel="noopener"{/if}>{$jeLinkAuthors.label|escape}</a>
					</p>
				</div>
			</div>
		</div>

		{if $activeTheme->getOption('showFacts') && ($jeFacts.numbers|@count || $jeFacts.details|@count)}
			<div class="je_wrap">
				<div class="je_jfacts" role="group" aria-label="{translate|escape key="plugins.themes.journalEditorial.facts.title"}">
					{foreach from=$jeFacts.numbers item=jeFact}
						<div class="je_jfact je_jfact_number">
							<span class="je_jfact_value">{$jeFact.value|escape}</span>
							<span class="je_jfact_label">{$jeFact.label|escape}</span>
						</div>
					{/foreach}
					<dl class="je_jfact_list">
						{foreach from=$jeFacts.details item=jeFact}
							<div class="je_jfact">
								<dt class="je_jfact_label">{$jeFact.label|escape}</dt>
								<dd class="je_jfact_value">{$jeFact.value|escape}</dd>
							</div>
						{/foreach}
					</dl>
				</div>
			</div>
		{/if}
	</section>

	{if $highlights->count()}
		<div class="je_wrap">
			{include file="frontend/components/highlights.tpl" highlights=$highlights}
		</div>
	{/if}

	{if $activeTheme && !$activeTheme->getOption('useHomepageImageAsHeader') && $homepageImage}
		<div class="je_wrap">
			<div class="homepage_image">
				<img src="{$publicFilesDir}/{$homepageImage.uploadName|escape:"url"}"{if $homepageImage.altText} alt="{$homepageImage.altText|escape}"{/if}>
			</div>
		</div>
	{/if}

	{capture assign="jeBlock_description"}
	{* Journal Description (optional, as in the default theme) *}
	{if $activeTheme && $activeTheme->getOption('showDescriptionInJournalIndex')}
		<section class="homepage_about je_wrap je_block">
			<a id="homepageAbout"></a>
			<h2>{translate key="about.aboutContext"}</h2>
			{$currentContext->getLocalizedData('description')}
		</section>
	{/if}
	{/capture}

	{capture assign="jeBlock_workflow"}
	{* ---------- Editorial workflow line with the stage of the latest submission ---------- *}
	{assign var="jeShowCounts" value=$activeTheme->showStageCounts()}
	{if $activeTheme->getOption('showWorkflowStrip') || $jeShowCounts}
		{assign var="jeShowStrip" value=$activeTheme->getOption('showWorkflowStrip')}
		{assign var="jeStage" value=null}
		{if $jeShowStrip && $activeTheme->getOption('showWorkflowCurrent')}
			{assign var="jeStage" value=$activeTheme->getCurrentStage()}
		{/if}
		<section class="je_band je_workflow" aria-labelledby="je-workflow-title">
			<div class="je_wrap">
				<div class="je_band_head">
					<div>
						<p class="je_eyebrow je_eyebrow_muted">{$activeTheme->getText('textWorkflowEyebrow')|escape}</p>
						<h2 id="je-workflow-title">{$activeTheme->getText('textWorkflowTitle')|escape}</h2>
					</div>
					<p class="je_band_lead">{$activeTheme->getText('textWorkflowLead')|escape}</p>
				</div>

				{if $jeShowStrip}
				<ol class="je_flow{if $jeStage} je_flow_tracked{/if}">
					{foreach from=$activeTheme->getWorkflowStages() key=jeKey item=jeStageDef name=jeFlow}
						{assign var="jeIdx" value=$smarty.foreach.jeFlow.index}
						<li style="flex-grow:{$jeStageDef.days|intval}"{if $jeStage && $jeStage.index == $jeIdx} class="is_current" aria-current="step"{elseif $jeStage && $jeStage.index > $jeIdx} class="is_done"{/if}>
							<span class="je_flow_bar"{if $jeStage && $jeStage.index == $jeIdx} style="--je-p:{$jeStage.percent|intval}"{/if}>{if $jeStage && $jeStage.index == $jeIdx}<span class="je_flow_fill" aria-hidden="true"></span><span class="je_flow_dot" aria-hidden="true"></span>{/if}</span>
							<span class="je_flow_name">{translate key="plugins.themes.journalEditorial.workflow.`$jeKey`"}</span>
							<span class="je_flow_term">{$jeStageDef.term|escape}</span>
						</li>
					{/foreach}
				</ol>
				{if $jeStage}
					<p class="je_flow_status" role="status">
						<span class="je_flow_now">{if $jeStage.mine}{translate key="plugins.themes.journalEditorial.workflow.currentMine"}{elseif $isUserLoggedIn}{translate key="plugins.themes.journalEditorial.workflow.currentOther"}{else}{translate key="plugins.themes.journalEditorial.workflow.current"}{/if}</span>
						<span class="je_flow_status_stage">{translate key="plugins.themes.journalEditorial.workflow.`$jeStage.key`"}</span>
						<span class="je_flow_progress" title="{translate|escape key="plugins.themes.journalEditorial.workflow.progressHint" total=$jeStage.total}">{if $jeStage.over}{translate key="plugins.themes.journalEditorial.workflow.progressOver" day=$jeStage.day total=$jeStage.total}{else}{translate key="plugins.themes.journalEditorial.workflow.progress" day=$jeStage.day total=$jeStage.total percent=$jeStage.percent}{/if}</span>
					</p>
				{/if}
				{if $activeTheme->getOption('showWorkflowCurrent') && !$jeStage && $activeTheme->getWorkflowMarkerMode() == 'own_only'}
					<p class="je_flow_hint">
						{if $isUserLoggedIn}{translate key="plugins.themes.journalEditorial.workflow.hintNone"}{else}<a href="{url page="login"}">{translate key="plugins.themes.journalEditorial.workflow.hintGuest"}</a>{/if}
					</p>
				{/if}
				<p class="je_source">{$activeTheme->getText('textWorkflowNote')|escape}</p>
				{/if}

				{* Numbers of manuscripts at each stage of the editorial process right now *}
				{if $jeShowCounts}
					{assign var="jeCounts" value=$activeTheme->getStageCounts()}
					<div class="je_counts{if !$jeShowStrip} je_counts_solo{/if}">
						<h3 class="je_counts_title" id="je-counts-title">{$activeTheme->getText('textCountsTitle')|escape}</h3>
						<ul class="je_counts_list" aria-labelledby="je-counts-title">
							{foreach from=$jeCounts key=jeCountKey item=jeCount}
								<li class="je_count je_count_{$jeCountKey|escape}">
									<span class="je_count_dot" aria-hidden="true"></span>
									<span class="je_count_label">{translate key="plugins.themes.journalEditorial.counts.`$jeCountKey`"}:</span>
									<strong class="je_count_value">{$jeCount|intval}</strong>
								</li>
							{/foreach}
						</ul>
						<p class="je_source">{translate key="plugins.themes.journalEditorial.counts.note"}</p>
					</div>
				{/if}
			</div>
		</section>
	{/if}
	{/capture}

	{capture assign="jeBlock_mostread"}
	{* ---------- Most read articles of the two latest issues ---------- *}
	{assign var="jeMostRead" value=null}
	{if $activeTheme->getOption('showMostRead')}{assign var="jeMostRead" value=$activeTheme->getMostRead(3, 2)}{/if}
	{if $jeMostRead}
		<section class="je_wrap je_block je_mostread" aria-labelledby="je-mostread-title">
			<p class="je_eyebrow je_eyebrow_muted">{translate key="plugins.themes.journalEditorial.mostRead.eyebrow"}</p>
			<h2 id="je-mostread-title">{$activeTheme->getText('textMostReadTitle')|escape}</h2>
			{assign var="jeAwards" value=$activeTheme->showMostReadAwards()}
			<ol class="je_mostread_list{if $jeAwards} je_awards{/if}">
				{foreach from=$jeMostRead item=jeItem name=jeMost}
					{assign var="jePlace" value=$smarty.foreach.jeMost.iteration}
					<li class="je_mostread_item{if $jeAwards && $jePlace <= 3} je_place_{$jePlace}{/if}">
						{if $jeAwards && $jePlace <= 3}
							<span class="je_rank je_medal">
								<span class="je_medal_disc" aria-hidden="true">{$jePlace}</span>
								<span class="je_screen_reader">{translate key="plugins.themes.journalEditorial.mostRead.placeSr" place=$jePlace}: </span>
								<span class="je_medal_label">{translate key="plugins.themes.journalEditorial.mostRead.place`$jePlace`"}</span>
							</span>
						{else}
							<span class="je_rank">{$jePlace}</span>
						{/if}
						<h3><a href="{$jeItem.url|escape}">{$jeItem.title|escape}</a></h3>
						<p class="je_mostread_authors">{$jeItem.authors|escape}</p>
						<p class="je_mostread_numbers">
							<span><strong>{$jeItem.views|escape}</strong> {translate key="plugins.themes.journalEditorial.list.views"}</span>
							{if $jeItem.pdfUrl}<a href="{$jeItem.pdfUrl|escape}">{translate key="plugins.themes.journalEditorial.list.viewPdf"} ({$jeItem.pdf|escape})<span class="je_screen_reader">: {$jeItem.title|escape}</span></a>{/if}
						</p>
					</li>
				{/foreach}
			</ol>
		</section>
	{/if}
	{/capture}

	{capture assign="jeBlock_announcement"}
	{* ---------- Latest announcement as a call for papers ---------- *}
	{if $activeTheme->getOption('showAnnouncementBand') && $numAnnouncementsHomepage && $announcements|@count}
		{foreach from=$announcements item=jeAnnouncement name=jeAnn}
			{if $smarty.foreach.jeAnn.first}
				<section class="je_cta_band" aria-labelledby="je-announcement-title">
					<a id="homepageAnnouncements"></a>
					<div class="je_wrap je_cta_grid">
						<div class="je_cta_main">
							<p class="je_eyebrow">{$activeTheme->getText('textCtaEyebrow')|escape} · {$jeAnnouncement->datePosted->format($dateFormatShort)}</p>
							<h2 id="je-announcement-title">{$jeAnnouncement->getLocalizedData('title')|escape}</h2>
							{assign var="jeAnnMode" value=$activeTheme->getAnnouncementTextMode()}
							{if $jeAnnMode == 'full'}
								<div class="je_cta_text">{$jeAnnouncement->getLocalizedData('descriptionShort')|strip_unsafe_html}</div>
							{elseif $jeAnnMode == 'short'}
								<div class="je_cta_text"><p>{$activeTheme->getPlainText($jeAnnouncement->getLocalizedData('descriptionShort'))|truncate:200:"…":true|escape}</p></div>
							{/if}
						</div>
						<p class="je_cta_actions">
							<a class="je_btn je_btn_primary" href="{url page="submission"}">{$activeTheme->getText('textSubmitLabel')|escape}</a>
							<a class="je_btn je_btn_ghost" href="{$jeLinkAuthors.url|escape}"{if $jeLinkAuthors.external} target="_blank" rel="noopener"{/if}>{$jeLinkAuthors.label|escape}</a>
						</p>
					</div>
				</section>
			{/if}
		{/foreach}
	{/if}
	{/capture}

	{capture assign="jeBlock_issue"}
	{* ---------- Contents of the current issue: topic filter, articles, citations ---------- *}
	{if $issue && $activeTheme->getOption('showIssueArticles')}
		{assign var="jeCount" value=$activeTheme->countArticles($publishedSubmissions)}
		<section class="je_wrap je_block je_issue current_issue" aria-labelledby="je-issue-title">
			<a id="homepageIssue"></a>
			<div class="je_issue_head">
				<h2 id="je-issue-title">{$activeTheme->getText('textIssueTitle')|escape}</h2>
				<div class="je_issue_tools">
					<span class="je_issue_count">{translate key="plugins.themes.journalEditorial.list.count" count=$jeCount}</span>
					{if $activeTheme->getOption('showTopicFilter') && $publishedSubmissions|@count > 1}
						<div class="je_filter" data-je-filter role="group" aria-label="{translate|escape key="plugins.themes.journalEditorial.list.filter"}">
							<span class="je_filter_label" aria-hidden="true">{translate key="plugins.themes.journalEditorial.list.filter"}</span>
							<button type="button" class="je_chip" data-je-topic-btn="all" aria-pressed="true">{translate key="plugins.themes.journalEditorial.list.filterAll"}</button>
							{foreach from=$publishedSubmissions item=jeFSection name=jeFSec}
								{if $jeFSection.title && $jeFSection.articles|@count}
									<button type="button" class="je_chip" data-je-topic-btn="{$smarty.foreach.jeFSec.index}" aria-pressed="false">{$jeFSection.title|escape}</button>
								{/if}
							{/foreach}
						</div>
					{/if}
				</div>
			</div>

			{assign var="jeN" value=0}
			<ol class="je_articles">
				{foreach from=$publishedSubmissions item=section name=jeSec}
					{foreach from=$section.articles item=article}
						{assign var="jeN" value=$jeN+1}
						{assign var="publication" value=$article->getCurrentPublication()}
						{assign var="articlePath" value=$publication->getData('urlPath')|default:$article->getId()}
						{assign var="jeId" value=$article->getId()}
						{assign var="jeDoi" value=$publication->getData('doiObject')}
						<li class="je_article" data-je-topic="{$smarty.foreach.jeSec.index}">
							<article class="je_article_row">
								<span class="je_article_num" aria-hidden="true">{if $jeN < 10}0{/if}{$jeN}</span>
								<div class="je_article_main">
									{if $section.title}<span class="je_tag">{$section.title|escape}</span>{/if}
									<h3 class="je_article_title">
										<a href="{url page="article" op="view" path=$articlePath}">{$publication->getLocalizedTitle(null, 'html')|strip_unsafe_html}</a>
									</h3>
									{if (!$section.hideAuthor && $publication->getData('hideAuthor') == APP\submission\Submission::AUTHOR_TOC_DEFAULT) || $publication->getData('hideAuthor') == APP\submission\Submission::AUTHOR_TOC_SHOW}
										<p class="je_article_authors">{$publication->getAuthorString($authorUserGroups)|escape}</p>
									{/if}
									{if $publication->getData('pages') || $jeDoi}
										<p class="je_article_meta">
											{if $publication->getData('pages')}{translate key="plugins.themes.journalEditorial.hero.pages"} {$publication->getData('pages')|escape}{/if}
											{if $publication->getData('pages') && $jeDoi} · {/if}
											{if $jeDoi}{assign var="jeDoiUrl" value=$jeDoi->getData('resolvingUrl')}<a href="{$jeDoiUrl|escape}">{$jeDoiUrl|escape}</a>{/if}
										</p>
									{/if}
									{if $activeTheme->getOption('articleSummary')}
										{assign var="jeSummary" value=$activeTheme->getWords($publication->getLocalizedData('abstract'), 40)}
										{if $jeSummary}
											<div class="je_summary">
												<p class="je_summary_label">{translate key="plugins.themes.journalEditorial.list.summary"}</p>
												<p class="je_summary_text">{$jeSummary|escape}</p>
											</div>
										{/if}
									{/if}
									{if $activeTheme->getOption('showCite')}
										{assign var="jeCite" value=$activeTheme->getCitationFormats($article, $publication, $issue)}
										<div class="je_citebox" id="je-cite-{$jeId}" data-je-cite hidden>
											<div class="je_citebox_tabs" role="tablist" aria-label="{translate|escape key="plugins.themes.journalEditorial.cite.formats"}">
												<button type="button" role="tab" class="je_citebox_tab" data-je-cite-tab="apa" aria-selected="true">{translate key="plugins.themes.journalEditorial.cite.apa"}</button>
												<button type="button" role="tab" class="je_citebox_tab" data-je-cite-tab="bibtex" aria-selected="false" tabindex="-1">{translate key="plugins.themes.journalEditorial.cite.bibtex"}</button>
												<button type="button" role="tab" class="je_citebox_tab" data-je-cite-tab="ris" aria-selected="false" tabindex="-1">{translate key="plugins.themes.journalEditorial.cite.ris"}</button>
											</div>
											<div class="je_citebox_body" role="tabpanel" data-je-cite-panel="apa" data-je-copy="{$jeCite.apaText|escape}">{$jeCite.apa nofilter}</div>
											<pre class="je_citebox_body je_citebox_code" role="tabpanel" data-je-cite-panel="bibtex" hidden>{$jeCite.bibtex|escape}</pre>
											<pre class="je_citebox_body je_citebox_code" role="tabpanel" data-je-cite-panel="ris" hidden>{$jeCite.ris|escape}</pre>
											<p class="je_citebox_actions">
												<button type="button" class="je_btn je_btn_outline" data-je-cite-copy data-je-copied="{translate|escape key="plugins.themes.journalEditorial.cite.copied"}">{translate key="plugins.themes.journalEditorial.cite.copy"}</button>
												<span class="je_citebox_status" role="status" aria-live="polite"></span>
											</p>
										</div>
									{/if}
								</div>
								<div class="je_article_actions">
									<div class="je_article_buttons">
										{assign var="jeHtmlDone" value=false}
										{foreach from=$publication->getData('galleys') item=galley}
											{if !$galley->isPdfGalley() && !$jeHtmlDone}
												{assign var="jeHtmlPath" value=$articlePath|to_array:$galley->getBestGalleyId()}
												<a class="je_btn je_btn_primary je_btn_small" href="{url page="article" op="view" path=$jeHtmlPath}">{$galley->getGalleyLabel()|escape}<span class="je_screen_reader">: {$publication->getLocalizedTitle(null, 'text')|escape}</span></a>
												{assign var="jeHtmlDone" value=true}
											{/if}
										{/foreach}
										{if !$jeHtmlDone}
											<a class="je_btn je_btn_primary je_btn_small" href="{url page="article" op="view" path=$articlePath}">{translate key="plugins.themes.journalEditorial.list.article"}<span class="je_screen_reader">: {$publication->getLocalizedTitle(null, 'text')|escape}</span></a>
										{/if}
										{foreach from=$publication->getData('galleys') item=galley}
											{if $galley->isPdfGalley()}
												{assign var="jePdfPath" value=$articlePath|to_array:$galley->getBestGalleyId()}
												<a class="je_btn je_btn_outline je_btn_small" href="{url page="article" op="view" path=$jePdfPath}">{translate key="plugins.themes.journalEditorial.list.pdf"}<span class="je_screen_reader">: {$publication->getLocalizedTitle(null, 'text')|escape}</span></a>
												{break}
											{/if}
										{/foreach}
										{if $activeTheme->getOption('showCite')}
											<a class="je_btn je_btn_outline je_btn_small" href="{url page="article" op="view" path=$articlePath}#je-cite-info" data-je-cite-toggle="je-cite-{$jeId}" aria-controls="je-cite-{$jeId}">{translate key="plugins.themes.journalEditorial.list.cite"}<span class="je_screen_reader">: {$publication->getLocalizedTitle(null, 'text')|escape}</span></a>
										{/if}
									</div>
									{if $activeTheme->getOption('showArticleViews')}
										{assign var="jeRow" value=$jeStats.articles[$jeId]}
										<p class="je_article_views"><strong>{$jeRow.views|escape}</strong> {translate key="plugins.themes.journalEditorial.list.views"}</p>
									{/if}
								</div>
							</article>
						</li>
					{/foreach}
				{/foreach}
			</ol>

			<p class="je_issue_links">
				<a href="{url page="issue" op="view" path=$issue->getBestIssueId()}" class="je_link_arrow">{translate key="plugins.themes.journalEditorial.hero.currentIssue"}: {$issue->getIssueIdentification()|escape}</a>
				<a href="{url router=PKP\core\PKPApplication::ROUTE_PAGE page="issue" op="archive"}" class="je_link_arrow">{translate key="journal.viewAllIssues"}</a>
			</p>
		</section>
	{/if}
	{/capture}

	{capture assign="jeBlock_additional"}
	{* Additional Homepage Content *}
	{if $additionalHomeContent}
		{assign var="jeAddMode" value=$activeTheme->getAdditionalContentMode()}
		{if $jeAddMode == 'show'}
			<div class="additional_content je_wrap je_block">
				{$additionalHomeContent}
			</div>
		{elseif $jeAddMode == 'hidden'}
			{* Not drawn on screen, but present in the page source and read by screen readers *}
			<div class="additional_content je_visually_hidden">
				{$additionalHomeContent}
			</div>
		{/if}
	{/if}
	{/capture}

	{* ---------- Blocks in the order chosen in the theme options ---------- *}
	{foreach from=$activeTheme->getHomeBlockOrder() item=jeBlockKey}
		{if $jeBlockKey == 'issue'}{$jeBlock_issue nofilter}
		{elseif $jeBlockKey == 'workflow'}{$jeBlock_workflow nofilter}
		{elseif $jeBlockKey == 'mostread'}{$jeBlock_mostread nofilter}
		{elseif $jeBlockKey == 'announcement'}{$jeBlock_announcement nofilter}
		{elseif $jeBlockKey == 'description'}{$jeBlock_description nofilter}
		{elseif $jeBlockKey == 'additional'}{$jeBlock_additional nofilter}
		{/if}
	{/foreach}

</div><!-- .page -->

{include file="frontend/components/footer.tpl"}
