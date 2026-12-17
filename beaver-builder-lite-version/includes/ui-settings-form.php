<script type="text/html" id="tmpl-fl-builder-settings">
	<form class="fl-builder-settings {{data.className}}" {{{data.attrs}}} data-instance-id="{{data.lightboxId}}" data-form-id="{{data.id}}" data-form-group="{{data.type}}" onsubmit="return false;">
		<div class="fl-lightbox-header-wrap">
			<div class="fl-builder-panel-drag-handle">
				<svg width="4" height="20">
					<use href="#fl-v-panel-drag-handle" />
				</svg>
			</div>
			<div class="fl-lightbox-header">
				<# var showLabelEditor = 'undefined' !== typeof data.settings.node_label && ! FLBuilderConfig.node_labels_disabled; #>
				<h1<# if ( showLabelEditor ) { #> class="fl-lightbox-title-editable"<# } #>>
					<# var showNodeLabel = data.settings.node_label && ! FLBuilderConfig.node_labels_disabled; #>
					<span class="fl-lightbox-title">
						<span class="fl-lightbox-title-text"<# if ( showNodeLabel ) { #> style="display:none;"<# } #>>{{{data.title}}}</span>
						<span class="fl-lightbox-title-label"<# if ( ! showNodeLabel ) { #> style="display:none;"<# } #>>{{data.settings.node_label}}</span>
					</span>
					<# if ( showLabelEditor ) { #>
					<span class="fl-lightbox-label-form" style="display:none;">
						<input type="text" class="fl-lightbox-label-input" value="" placeholder="{{data.title}}" />
						<button type="button" class="fl-lightbox-label-accept" aria-label="<?php esc_attr_e( 'Apply Label', 'fl-builder' ); ?>">
							<svg width="12" height="12" viewBox="0 0 448 512" xmlns="http://www.w3.org/2000/svg" aria-hidden="true" focusable="false">
								<path fill="currentColor" d="M438.6 105.4c12.5 12.5 12.5 32.8 0 45.3l-256 256c-12.5 12.5-32.8 12.5-45.3 0l-128-128c-12.5-12.5-12.5-32.8 0-45.3s32.8-12.5 45.3 0L160 338.7 393.4 105.4c12.5-12.5 32.8-12.5 45.3 0z"/>
							</svg>
						</button>
					</span>
					<button type="button" class="fl-lightbox-edit-label" aria-label="<?php esc_attr_e( 'Edit Label', 'fl-builder' ); ?>">
						<svg width="14" height="14" viewBox="0 0 512 512" xmlns="http://www.w3.org/2000/svg" aria-hidden="true" focusable="false">
							<path fill="currentColor" d="M441 58.9L453.1 71c9.4 9.4 9.4 24.6 0 33.9L424 134.1 377.9 88 407 58.9c9.4-9.4 24.6-9.4 33.9 0zM209.8 256.2L344 121.9 390.1 168 255.8 302.2c-2.9 2.9-6.5 5-10.4 6.1l-58.5 16.7 16.7-58.5c1.1-3.9 3.2-7.5 6.1-10.4zM373.1 25L175.8 222.2c-8.7 8.7-15 19.4-18.3 31.1l-28.6 100c-2.4 8.4-.1 17.4 6.1 23.6s15.2 8.5 23.6 6.1l100-28.6c11.6-3.3 22.3-9.6 31.1-18.3L487 138.9c28.1-28.1 28.1-73.7 0-101.8L474.9 25C446.8-3.1 401.2-3.1 373.1 25zM88 64C39.4 64 0 103.4 0 152V424c0 48.6 39.4 88 88 88H360c48.6 0 88-39.4 88-88V312c0-13.3-10.7-24-24-24s-24 10.7-24 24V424c0 22.1-17.9 40-40 40H88c-22.1 0-40-17.9-40-40V152c0-22.1 17.9-40 40-40H200c13.3 0 24-10.7 24-24s-10.7-24-24-24H88z"/>
						</svg>
					</button>
					<# } #>
					<# for ( var i = 0; i < data.badges.length; i++ ) { #>
					<span class="fl-builder-badge fl-builder-badge-{{data.badges[ i ]}}">{{data.badges[ i ]}}</span>
					<# } #>
				</h1>
				<div class="fl-lightbox-controls">
					<i class="fl-lightbox-resize-toggle <# var className = FLLightbox.getResizableControlClass(); #>{{className}}"></i>
				</div>
			</div>
			<# if ( ! data.notice && data.tabs && Object.keys( data.tabs ).length > 1 ) { #>
			<div class="fl-builder-settings-tabs">
				<# var i = 0; for ( var tabId in data.tabs ) { #>
				<# var tab = data.tabs[ tabId ]; #>
				<a href="#fl-builder-settings-tab-{{tabId}}"<# if ( tabId === data.activeTab ) { #> class="fl-active"<# } #>>{{{tab.title}}}</a>
				<# i++; } #>
				<button type="button" class="fl-builder-settings-tabs-more" aria-label="<?php esc_attr_e( 'More tabs', 'fl-builder' ); ?>" aria-haspopup="true" aria-expanded="false">
					<svg viewBox="0 0 18 4" aria-hidden="true" focusable="false">
						<g stroke="none" stroke-width="1" fill="none" fill-rule="evenodd">
							<g transform="translate(-520.000000, -108.000000)">
								<path d="M524,110 C524,111.1 523.1,112 522,112 C520.9,112 520,111.1 520,110 C520,108.9 520.9,108 522,108 C523.1,108 524,108.9 524,110 Z M536,108 C534.9,108 534,108.9 534,110 C534,111.1 534.9,112 536,112 C537.1,112 538,111.1 538,110 C538,108.9 537.1,108 536,108 Z M529,108 C527.9,108 527,108.9 527,110 C527,111.1 527.9,112 529,112 C530.1,112 531,111.1 531,110 C531,108.9 530.1,108 529,108 Z"></path>
							</g>
						</g>
					</svg>
				</button>
			</div>
			<div class="fl-builder-settings-tabs-overflow-click-mask"></div>
			<div class="fl-builder-settings-tabs-overflow-menu"></div>
			<# } else if ( data.notice ) { #>
				<div class="fl-builder-settings-notice">
					{{{data.notice}}}	
				</div>
			<# } #>
		</div>

		<div class="fl-lightbox-content-wrap">
			<div class="fl-builder-settings-fields fl-nanoscroller">
				<div class="fl-nanoscroller-content">
					<# if ( ! data.notice && data.tabs && Object.keys( data.tabs ).length > 0 ) { #>
						<# var i = 0; for ( var tabId in data.tabs ) { #>
						<# var tab = data.tabs[ tabId ]; #>
						<div id="fl-builder-settings-tab-{{tabId}}" class="fl-builder-settings-tab<# if ( tabId === data.activeTab ) { #> fl-active<# } #>">
							<# if ( ! FL?.Builder?.settingsForms.canDeferTab( tabId ) ) { #>
								<# if ( tab.file ) { #>
									<div class="fl-legacy-settings-tab" data-tab="{{tabId}}"></div>
								<# } else if ( tab.template ) { #>
									<# tab = FLBuilderSettingsForms.renderTabTemplate( tab, data.settings ); #>
									{{{tab}}}
								<# } else { #>

									<# if ( tab.description ) { #>
									<p class="fl-builder-settings-tab-description">{{{tab.description}}}</p>
									<# } #>

									<# for ( var sectionId in tab.sections ) { #>
									<# var section = tab.sections[ sectionId ]; #>
									<#
										var isCollapsed = false;
										if ( typeof section.collapsed !== 'undefined' ) {
											isCollapsed = section.collapsed
										} else if ( typeof section.title !== 'undefined' && true === FLBuilderConfig.collapseSectionsDefault && section.title && '' !== section.title ) {
											isCollapsed = true;
										}
										var collapsedClass = isCollapsed ? 'fl-builder-settings-section-collapsed' : '';

									#>
									<div id="fl-builder-settings-section-{{sectionId}}" class="fl-builder-settings-section {{collapsedClass}}">
								
										<# if ( section.file ) { #>
											<div class="fl-legacy-settings-section" data-section="{{sectionId}}" data-tab="{{tabId}}"></div>
										<# } else if ( section.template ) { #>
											<# section = FLBuilderSettingsForms.renderSectionTemplate( section, data.settings ); #>
											{{{section}}}
										<# } else { #>

											<# if ( section.title ) { #>
											<div class="fl-builder-settings-section-header">
												<button class="fl-builder-settings-title">
													<svg width="20" height="20">
														<use href="#fl-builder-forms-down-caret" />
													</svg>
													{{{section.title}}}
												</button>
											</div>
											<# } #>

											<div class="fl-builder-settings-section-content">
												<# if ( section.description ) { #>
												<p class="fl-builder-settings-description">{{{section.description}}}</p>
												<# } #>

												<table class="fl-form-table">
												<#
													var node = { type: data.id };
													const dynamicOptions = {
														global:          data.global, 
														dynamicEditing:  data.dynamicEditing, 
														rootNodeEditing: data.rootNodeEditing
													};

													var fields = FLBuilderSettingsForms.renderFields( section.fields, data.settings, node, null, null, dynamicOptions );
													#>
												{{{fields}}}
												</table>
											</div>
										<# } #>

									</div>
									<# } #>

								<# } #>
							<# } #>
						</div>
						<# i++; } #>
					<# } #>
				</div>
			</div>
			<div class="fl-lightbox-footer">
				<#
				let hideSaveButton = false;

				if ( ( data.type === 'dynamic' || data.type === 'module' ) && data.notice ) {
					hideSaveButton = ! data.isNewNode
				}
				
				#>
				<# if ( ! hideSaveButton ) { #>
				<button class="fl-builder-settings-save fl-builder-button fl-builder-button-large" href="javascript:void(0);" onclick="return false;">{{FLBuilderStrings.save}}</button>
				<# } #>
				<# if ( jQuery.inArray( 'save-as', data.buttons ) > -1 ) { #>
				<button class="fl-builder-settings-save-as fl-builder-button fl-builder-button-large" href="javascript:void(0);" onclick="return false;">{{FLBuilderStrings.saveAs}}</button>
				<# } #>
				<# if ( data.reset ) { #>
				<button class="fl-builder-settings-reset fl-builder-button fl-builder-button-large" href="javascript:void(0);" onclick="return false;">{{FLBuilderStrings.reset}}</button>
				<# } #>
				<button class="fl-builder-settings-cancel fl-builder-button fl-builder-button-large" href="javascript:void(0);" onclick="return false;">{{FLBuilderStrings.cancel}}</button>
			</div>
		</div>
		<# var settings = FLBuilder._getSettingsJSONForHTML( data.settings ); #>
		<input class="fl-builder-settings-json" type="hidden" value='{{settings}}' />
		<#
		var isEditingGlobalNode = data.global && ( data.dynamicEditing || data.rootNodeEditing );

		if ( isEditingGlobalNode ) {
			let dynamicFieldsValue = data.settings.dynamic_fields ? data.settings.dynamic_fields : '';
			let dynamicFields = '';

			if ( 'object' === typeof dynamicFieldsValue ) {
				dynamicFields = JSON.stringify( dynamicFieldsValue );
			}
			#>
			<input class="active-dynamic-fields" type="hidden" name="dynamic_fields" value='{{dynamicFields}}' />
		<# } #>
		<# if ( data.id === 'dynamic_node_form' ) { #>
			<input class="fl-builder-dynamic-settings-json" type="hidden" name="dynamic_node_settings" value='{{data.dynamicNodeSettings}}' />
		<# } #>
	</form>
</script>
