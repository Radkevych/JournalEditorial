{**
 * templates/frontend/components/footer.tpl
 *
 * Journal Editorial theme. Based on lib/pkp/templates/frontend/components/footer.tpl.
 * Adds a dark footer with journal identity and the main navigation links.
 *
 *
 * @hook Templates::Common::Footer::PageFooter []
 *}

			</main><!-- pkp_structure_main -->

</div><!-- pkp_structure_content -->

<div class="pkp_structure_footer_wrapper" role="contentinfo">
	<a id="pkp_content_footer"></a>

	<div class="pkp_structure_footer">

		{if $currentContext}
			{assign var="jeFooterLinks" value=$activeTheme->getUnifiedLinks()}
			<div class="je_footer_grid">
				<div class="je_footer_id">
					<p class="je_footer_name">{$currentContext->getLocalizedName()|escape}</p>
					{assign var="jeFooterIssn" value=$currentContext->getData('onlineIssn')|default:$currentContext->getData('printIssn')}
					{if $jeFooterIssn}<p class="je_footer_meta">{translate key="plugins.themes.journalEditorial.footer.issn" issn=$jeFooterIssn|escape}</p>{/if}
					{if $currentContext->getData('publisherInstitution')}<p class="je_footer_meta">{$currentContext->getData('publisherInstitution')|escape}</p>{/if}
				</div>
				<nav class="je_footer_nav" aria-label="{translate|escape key="common.navigation.site"}">
					<ul>
						<li><a href="{$jeFooterLinks.issue.url|escape}"{if $jeFooterLinks.issue.external} target="_blank" rel="noopener"{/if}>{$jeFooterLinks.issue.label|escape}</a></li>
						<li><a href="{url page="issue" op="archive"}">{translate key="navigation.archives"}</a></li>
						<li><a href="{$jeFooterLinks.authors.url|escape}"{if $jeFooterLinks.authors.external} target="_blank" rel="noopener"{/if}>{$jeFooterLinks.authors.label|escape}</a></li>
						<li><a href="{url page="about" op="editorialMasthead"}">{translate key="common.editorialMasthead"}</a></li>
						<li><a href="{url page="about" op="contact"}">{translate key="about.contact"}</a></li>
						{if $currentContext->getLocalizedData('readerInformation')}<li><a href="{url page="information" op="readers"}">{translate key="navigation.infoForReaders"}</a></li>{/if}
						{if $currentContext->getLocalizedData('authorInformation')}<li><a href="{url page="information" op="authors"}">{translate key="navigation.infoForAuthors"}</a></li>{/if}
						{if $currentContext->getLocalizedData('librarianInformation')}<li><a href="{url page="information" op="librarians"}">{translate key="navigation.infoForLibrarians"}</a></li>{/if}
					</ul>
				</nav>
			</div>
		{/if}

		{if $pageFooter}
			<div class="pkp_footer_content">
				{$pageFooter}
			</div>
		{/if}

		<div class="je_footer_bottom">
			<div class="pkp_brand_footer">
				<a href="{url page="about" op="aboutThisPublishingSystem"}">
					<img alt="{translate key="about.aboutThisPublishingSystem"}" src="{$baseUrl}/{$brandImage}">
				</a>
			</div>
			<p class="je_footer_credit">
				{translate key="plugins.themes.journalEditorial.footer.developedBy"}
				<a href="https://orcid.org/0000-0002-2648-5726" target="_blank" rel="noopener author"><span class="je_orcid_icon" aria-hidden="true">iD</span>Oleksandr Radkevych</a>
			</p>
		</div>
	</div>
</div><!-- pkp_structure_footer_wrapper -->

</div><!-- pkp_structure_page -->

{load_script context="frontend"}

{call_hook name="Templates::Common::Footer::PageFooter"}
</body>
</html>
