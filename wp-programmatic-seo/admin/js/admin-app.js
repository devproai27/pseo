( function () {
	const root = document.getElementById( 'wp-pseo-admin-app' );
	if ( ! root || ! window.wpPseoAdmin ) {
		return;
	}

	const view = root.dataset.view || 'dashboard';

	function renderDashboard() {
		root.innerHTML = `
			<div class="wp-pseo-dashboard-stats">
				<div class="wp-pseo-stat-card">
					<h3>Templates</h3>
					<div class="stat-value" id="stat-templates">—</div>
				</div>
				<div class="wp-pseo-stat-card">
					<h3>Generated Pages</h3>
					<div class="stat-value" id="stat-pages">—</div>
				</div>
				<div class="wp-pseo-stat-card">
					<h3>Active Jobs</h3>
					<div class="stat-value" id="stat-jobs">—</div>
				</div>
			</div>
		`;

		fetch( wpPseoAdmin.apiUrl + '/templates', {
			headers: { 'X-WP-Nonce': wpPseoAdmin.nonce },
		} )
			.then( ( r ) => r.json() )
			.then( ( data ) => {
				const el = document.getElementById( 'stat-templates' );
				if ( el ) {
					el.textContent = Array.isArray( data ) ? data.length : 0;
				}
			} );
	}

	function renderQueue() {
		root.innerHTML = `
			<h2>Generation Queue</h2>
			<p>Monitor bulk generation jobs. Jobs process ${25} rows per batch via WP-Cron / Action Scheduler.</p>
			<div id="wp-pseo-queue-list"><em>Loading...</em></div>
		`;
	}

	function renderTemplates() {
		root.innerHTML = `
			<h2>Template Builder</h2>
			<p>Use token syntax like <code>{{city}}</code>, <code>{{#if price_range}}...{{/if}}</code>, and <code>{{#each faqs}}...{{/each}}</code>.</p>
			<p><a href="${ wpPseoAdmin.apiUrl.replace( '/wp-pseo/v1', '' ) }" target="_blank">REST API</a> available for headless integrations.</p>
		`;
	}

	function renderSources() {
		root.innerHTML = `
			<h2>Data Sources</h2>
			<p>Connect CSV/XLSX uploads, Google Sheets, REST APIs, or WP custom tables.</p>
		`;
	}

	function renderAudit() {
		root.innerHTML = `
			<h2>SEO Audit Dashboard</h2>
			<p>Review thin content, duplicates, and orphan pages before mass publish.</p>
		`;
	}

	const views = {
		dashboard: renderDashboard,
		queue: renderQueue,
		templates: renderTemplates,
		sources: renderSources,
		audit: renderAudit,
	};

	( views[ view ] || renderDashboard )();
} )();
