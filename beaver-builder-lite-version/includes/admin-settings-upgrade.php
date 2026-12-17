<?php

global $wpdb;

$fl_upgrade_utm = array(
	'utm_medium' => 'bb-lite',
	'utm_source' => 'upgrade-settings-page',
);

$upgrade_url = FLBuilderModel::get_upgrade_url( array_merge( $fl_upgrade_utm, array( 'utm_campaign' => 'settings-upgrade-2026' ) ) );
$demo_url    = FLBuilderModel::get_store_url( 'go/demo', array_merge( $fl_upgrade_utm, array( 'utm_campaign' => 'settings-upgrade-2026-demo' ) ) );

// Pages, posts, and templates the user has already built with the builder.
$fl_built_count = (int) $wpdb->get_var( "SELECT COUNT(DISTINCT post_id) FROM {$wpdb->postmeta} WHERE meta_key = '_fl_builder_enabled' AND meta_value = '1'" );

$fl_upgrade_features = array(
	array(
		'title' => __( 'Beaver Builder AI', 'fl-builder' ),
		'icon'  => FLBuilder::plugin_url() . 'img/beaver-builder-ai.svg',
		'text'  => __( 'Describe what you need and let AI create layouts, custom modules, and a design system for your site that you keep editing in the builder. Included with the Plus plan and above.', 'fl-builder' ),
	),
	array(
		'title' => __( '26 more modules', 'fl-builder' ),
		'text'  => __( 'Contact and subscribe forms, sliders, tabs, accordions, pricing tables, galleries, popups, post grids, maps, and WooCommerce.', 'fl-builder' ),
	),
	array(
		'title' => __( 'Design faster', 'fl-builder' ),
		'text'  => __( 'Start from pre-made templates, save and reuse rows and modules, and set global colors and styles once for the whole site.', 'fl-builder' ),
	),
	array(
		'title' => __( 'Build the whole site, with help', 'fl-builder' ),
		'text'  => __( 'Design headers, footers, and archives with Beaver Themer and the Beaver Builder Theme, backed by our expert support team.', 'fl-builder' ),
	),
);
?>
<div id="fl-upgrade-form" class="fl-settings-form fl-upgrade-page-content">

	<h3 class="fl-settings-form-header"><?php _e( 'Build faster with a Beaver Builder subscription', 'fl-builder' ); ?></h3>

	<p class="fl-upgrade-intro">
		<?php
		if ( $fl_built_count > 0 ) {
			/* translators: %s: number of layouts built with Beaver Builder */
			printf( esc_html( _n( 'You have built %s layout with Beaver Builder Lite.', 'You have built %s layouts with Beaver Builder Lite.', $fl_built_count, 'fl-builder' ) ), number_format_i18n( $fl_built_count ) );
			echo ' ';
		}
		_e( 'Premium versions add more modules, site-wide design tools, and AI on the Plus plan and above, so the next one takes a fraction of the time.', 'fl-builder' );
		?>
	</p>

	<div class="fl-upgrade-features">
		<?php foreach ( $fl_upgrade_features as $feature ) : ?>
			<div class="fl-upgrade-feature">
				<h4>
					<?php if ( ! empty( $feature['icon'] ) ) : ?>
						<img class="fl-upgrade-feature-icon" src="<?php echo esc_url( $feature['icon'] ); ?>" alt="" width="32" height="32" />
					<?php endif; ?>
					<?php echo esc_html( $feature['title'] ); ?>
				</h4>
				<p><?php echo esc_html( $feature['text'] ); ?></p>
			</div>
		<?php endforeach; ?>
	</div>

	<p class="fl-upgrade-actions">
		<a class="button button-primary" href="<?php echo esc_url( $upgrade_url ); ?>" target="_blank" rel="noopener"><?php _e( 'Upgrade now', 'fl-builder' ); ?></a>
		<a class="button" href="<?php echo esc_url( $demo_url ); ?>" target="_blank" rel="noopener"><?php _e( 'Try the live demo', 'fl-builder' ); ?></a>
	</p>

	<p class="fl-upgrade-reassurance"><?php _e( 'Every plan includes a 30-day money-back guarantee.', 'fl-builder' ); ?></p>

</div>
