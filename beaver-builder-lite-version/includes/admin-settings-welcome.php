<?php

function fl_welcome_utm( $campaign ) {
	return array(
		'utm_medium'   => true === FL_BUILDER_LITE ? 'bb-lite' : 'bb-pro',
		'utm_source'   => 'welcome-settings-page',
		'utm_campaign' => $campaign,
	);
}
$blog_post_url   = FLBuilderModel::get_store_url( 'beaver-builder-2-12', fl_welcome_utm( 'settings-welcome-blog-post' ) );
$change_logs_url = FLBuilderModel::get_store_url( 'change-logs', fl_welcome_utm( 'settings-welcome-change-logs' ) );
$upgrade_url     = FLBuilderModel::get_upgrade_url( fl_welcome_utm( 'settings-welcome-upgrade' ) );
$support_url     = FLBuilderModel::get_store_url( 'beaver-builder-support', fl_welcome_utm( 'settings-welcome-support' ) );
$faqs_url        = FLBuilderModel::get_store_url( 'frequently-asked-questions', fl_welcome_utm( 'settings-welcome-faqs' ) );
$forums_url      = FLBuilderModel::get_store_url( 'go/forum', fl_welcome_utm( 'settings-welcome-forums' ) );
$docs_url        = FLBuilderModel::get_store_url( 'go/docs', fl_welcome_utm( 'settings-welcome-docs' ) );
$fb_url          = 'https://www.facebook.com/groups/beaverbuilders/';
$release_ver     = '2.12';
$release_name    = '&#8220;Tarbela&#8221;';
$video_url       = 'https://youtu.be/J3P2KXyYs80';
$video_thumb     = FLBuilder::plugin_url() . 'img/welcome-video_thumb--2.12.png';

// Lite shares this page, so Pro-only highlights carry an upgrade badge there.
$pro_badge = '';
if ( true === FL_BUILDER_LITE ) {
	$pro_badge_url = FLBuilderModel::get_upgrade_url( fl_welcome_utm( 'settings-welcome-pro-badge' ) );
	$pro_badge     = '<a href="' . esc_url( $pro_badge_url ) . '" target="_blank" class="fl-welcome-wn-tag fl-welcome-wn-tag--pro">' . esc_html__( 'Pro', 'fl-builder' ) . '</a>';
}

// Tone picks the brand color of the card's icon tile; the first highlight renders as the wide lead card, with its illustration if it has one.
$highlights = array(
	array(
		'icon'  => 'filter',
		'tone'  => 'teal',
		'new'   => true,
		'pro'   => true,
		'image' => 'img/welcome-wn-filter.svg',
		'title' => __( 'Filter Module', 'fl-builder' ),
		'text'  => __( 'Let visitors filter and sort a Posts or Loop module by category, tag, search, or sort order, with instant results and shareable URLs.', 'fl-builder' ),
	),
	array(
		'icon'  => 'editor-code',
		'tone'  => 'orange',
		'new'   => true,
		'pro'   => true,
		'title' => __( 'Design and Code Tabs', 'fl-builder' ),
		'text'  => __( 'Style rows, columns and modules visually, including hover states and breakpoints, or write CSS and JS with live preview. Turn them on under Settings → Advanced.', 'fl-builder' ),
	),
	array(
		'icon'  => 'layout',
		'tone'  => 'gold',
		'new'   => false,
		'pro'   => true,
		'title' => __( 'Design System Core', 'fl-builder' ),
		'text'  => __( 'Custom modules and design system styling now work without the Beaver Builder AI plugin installed.', 'fl-builder' ),
	),
	array(
		'icon'  => 'star-filled',
		'tone'  => 'teal',
		'new'   => false,
		'pro'   => false,
		'title' => __( 'Rebuilt Icon Picker', 'fl-builder' ),
		'text'  => __( 'Categories, search, and grid/list views, plus Font Awesome 7 with the new Sharp and Sharp Duotone styles.', 'fl-builder' ),
	),
	array(
		'icon'  => 'database',
		'tone'  => 'orange',
		'new'   => false,
		'pro'   => true,
		'title' => __( 'Dynamic Backgrounds', 'fl-builder' ),
		'text'  => __( 'With Beaver Themer, connect background color and image layers to field connections, like the featured image or an ACF field.', 'fl-builder' ),
	),
);
?>
<div id="fl-welcome-form" class="fl-settings-form">

	<h2 class="fl-settings-form-header"><?php _e( 'Welcome to Beaver Builder!', 'fl-builder' ); ?></h2>

	<div class="fl-settings-form-content fl-welcome-page-content">

		<p class="welcome-intro"><?php _e( 'Thank you for choosing Beaver Builder and welcome to the colony! Find some helpful information below.', 'fl-builder' ); ?>

			<?php if ( true === FL_BUILDER_LITE ) : ?>
				<?php /* translators: %s: upgrade url */ ?>
				<?php printf( __( 'For more time-saving features and access to our expert support team, <a href="%s" target="_blank">upgrade today</a>.', 'fl-builder' ), $upgrade_url ); ?>
			<?php else : ?>
				<?php _e( 'Be sure to add your license key for access to updates and new features.', 'fl-builder' ); ?>
			<?php endif; ?>

		</p>

		<!-- Getting Started -->
		<div class="fl-welcome-section">
			<div class="fl-welcome-section-header">
				<h3><?php _e( 'Getting Started', 'fl-builder' ); ?></h3>
				<p><?php _e( 'Build your first page in minutes.', 'fl-builder' ); ?></p>
			</div>
			<div class="fl-welcome-cols">
				<div class="fl-welcome-col">
					<h4><?php _e( 'Building Your First Page', 'fl-builder' ); ?></h4>
					<p><?php _e( 'Ready to start building? Add a new page and jump into Beaver Builder by clicking the Launch Beaver Builder button.', 'fl-builder' ); ?></p>
					<a href="<?php echo admin_url(); ?>post-new.php?post_type=page" class="fl-button"><?php _e( 'Create a New Page', 'fl-builder' ); ?></a>
				</div>
				<div class="fl-welcome-col">
					<img role="presentation" class="fl-welcome-img" src="<?php echo FLBuilder::plugin_url(); ?>img/welcome-add_new.jpg" alt="" />
				</div>
			</div>
		</div>

		<!-- What's New -->
		<div class="fl-welcome-section fl-welcome-whats-new">
			<div class="fl-welcome-wn-hero">
				<div class="fl-welcome-wn-summary">
					<p class="fl-welcome-wn-eyebrow"><?php _e( "What's New", 'fl-builder' ); ?></p>
					<?php /* translators: %s: version number */ ?>
					<h3 class="fl-welcome-wn-title"><?php printf( esc_html__( 'Beaver Builder %s', 'fl-builder' ), esc_html( $release_ver ) ); ?></h3>
					<p class="fl-welcome-wn-name"><?php echo $release_name; ?></p>
					<p class="fl-welcome-wn-intro"><?php _e( 'A new Filter module, Design and Code tabs, and a rebuilt Icon Picker, plus Design System Core built right in.', 'fl-builder' ); ?></p>
					<div class="fl-welcome-wn-actions">
						<a href="<?php echo esc_url( $blog_post_url ); ?>" target="_blank" class="fl-button"><?php _e( 'Read the Update Post', 'fl-builder' ); ?></a>
						<a href="<?php echo esc_url( $change_logs_url ); ?>" target="_blank" class="fl-welcome-wn-link"><?php _e( 'View the change logs', 'fl-builder' ); ?></a>
					</div>
				</div>
				<a href="<?php echo esc_url( $video_url ); ?>" target="_blank" class="fl-welcome-wn-video"><img src="<?php echo esc_url( $video_thumb ); ?>" alt="<?php esc_attr_e( 'Watch the release video', 'fl-builder' ); ?>" /></a>
			</div>
			<div class="fl-welcome-wn-grid">
				<?php foreach ( $highlights as $i => $highlight ) : ?>
					<?php $is_lead = 0 === $i; ?>
					<div class="fl-welcome-wn-card<?php echo $is_lead ? ' fl-welcome-wn-card--lead' : ''; ?>">
						<div class="fl-welcome-wn-card-body">
							<span class="fl-welcome-wn-icon fl-welcome-wn-icon--<?php echo esc_attr( $highlight['tone'] ); ?>"><span class="dashicons dashicons-<?php echo esc_attr( $highlight['icon'] ); ?>"></span></span>
							<h4>
								<?php echo esc_html( $highlight['title'] ); ?>
								<?php if ( $highlight['new'] ) : ?>
									<span class="fl-welcome-wn-tag fl-welcome-wn-tag--new"><?php _e( 'New', 'fl-builder' ); ?></span>
								<?php endif; ?>
								<?php echo $highlight['pro'] ? $pro_badge : ''; ?>
							</h4>
							<p><?php echo esc_html( $highlight['text'] ); ?></p>
						</div>
						<?php if ( $is_lead && ! empty( $highlight['image'] ) ) : ?>
							<img class="fl-welcome-wn-card-img" src="<?php echo esc_url( FLBuilder::plugin_url() . $highlight['image'] ); ?>" alt="" />
						<?php endif; ?>
					</div>
				<?php endforeach; ?>
			</div>
		</div>

		<!-- Products -->
		<div class="fl-welcome-section">
			<div class="fl-welcome-section-header">
				<h3><?php _e( 'Even More Power', 'fl-builder' ); ?></h3>
				<p><?php _e( 'Extend Beaver Builder with our companion products.', 'fl-builder' ); ?></p>
			</div>
			<div class="fl-welcome-products">
				<div class="fl-welcome-product">
					<a href="https://www.youtube.com/watch?v=KNpGTrCguEA" target="_blank"><img class="fl-welcome-img" src="<?php echo FLBuilder::plugin_url(); ?>img/video-beaver_themer.jpg" alt="" /></a>
					<h4><?php _e( 'Beaver Themer', 'fl-builder' ); ?></h4>
					<p><?php _e( 'Take full control of your entire website &mdash; headers, footers, archives, and more.', 'fl-builder' ); ?></p>
					<a href="https://www.wpbeaverbuilder.com/beaver-themer/" target="_blank" class="fl-button"><?php _e( 'Learn More', 'fl-builder' ); ?> <span class="dashicons dashicons-external"></span></a>
				</div>
				<div class="fl-welcome-product">
					<a href="https://www.youtube.com/watch?v=JtPeN_9Ns9o" target="_blank"><img class="fl-welcome-img" src="<?php echo FLBuilder::plugin_url(); ?>img/video-assistant.jpg" alt="" /></a>
					<h4><?php _e( 'Assistant', 'fl-builder' ); ?></h4>
					<p><?php _e( 'Access your design assets across all sites from a single dashboard.', 'fl-builder' ); ?></p>
					<a href="https://assistant.pro" target="_blank" class="fl-button"><?php _e( 'Learn More', 'fl-builder' ); ?> <span class="dashicons dashicons-external"></span></a>
				</div>
			</div>
		</div>

		<!-- Community & Help -->
		<div class="fl-welcome-section">
			<div class="fl-welcome-section-header">
				<h3><?php _e( 'Community & Support', 'fl-builder' ); ?></h3>
				<p><?php _e( 'Connect with other Beaver Builders and get help when you need it.', 'fl-builder' ); ?></p>
			</div>
			<div class="fl-welcome-cols">
				<div class="fl-welcome-col">
					<h4><?php _e( 'Join the Community', 'fl-builder' ); ?></h4>
					<p><?php _e( 'There\'s a wonderful community of Beaver Builders out there and we\'d love it if you joined us!', 'fl-builder' ); ?></p>
					<div class="fl-welcome-community-links">
						<a href="https://www.wpbeaverbuilder.com/go/bb-facebook" target="_blank" class="fl-welcome-community-link">
							<span class="dashicons dashicons-facebook"></span>
							<?php _e( 'Facebook', 'fl-builder' ); ?>
						</a>
						<a href="https://www.wpbeaverbuilder.com/go/bb-slack" target="_blank" class="fl-welcome-community-link">
							<span class="dashicons dashicons-format-chat"></span>
							<?php _e( 'Slack', 'fl-builder' ); ?>
						</a>
						<a href="<?php echo $forums_url; ?>" target="_blank" class="fl-welcome-community-link">
							<span class="dashicons dashicons-admin-comments"></span>
							<?php _e( 'Forums', 'fl-builder' ); ?>
						</a>
						<a href="https://www.wpbeaverbuilder.com/discord" target="_blank" class="fl-welcome-community-link">
							<span class="dashicons dashicons-groups"></span>
							<?php _e( 'Discord', 'fl-builder' ); ?>
						</a>
					</div>
				</div>
				<div class="fl-welcome-col">
					<h4><?php _e( 'Need Some Help?', 'fl-builder' ); ?></h4>
					<p><?php _e( 'We take pride in offering outstanding support. The fastest way to find an answer is to check our knowledge base.', 'fl-builder' ); ?></p>
					<div class="fl-welcome-help-links">
						<a href="<?php echo $docs_url; ?>" target="_blank"><span class="dashicons dashicons-book-alt"></span> <?php _e( 'Knowledge Base', 'fl-builder' ); ?></a>
						<?php if ( true === FL_BUILDER_LITE ) : ?>
							<a href="<?php echo $upgrade_url; ?>" target="_blank"><span class="dashicons dashicons-star-filled"></span> <?php _e( 'Upgrade for Support', 'fl-builder' ); ?></a>
						<?php else : ?>
							<a href="<?php echo $support_url; ?>" target="_blank"><span class="dashicons dashicons-sos"></span> <?php _e( 'Contact Support', 'fl-builder' ); ?></a>
						<?php endif; ?>
					</div>
				</div>
			</div>
		</div>

	</div>
</div>
