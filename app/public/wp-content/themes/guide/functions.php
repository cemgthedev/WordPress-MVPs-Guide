<?php

add_action(
	'wp_enqueue_scripts',
	static function () {
		wp_enqueue_style(
			'guide-theme',
			get_stylesheet_uri(),
			array(),
			wp_get_theme()->get( 'Version' )
		);
	}
);

add_action(
	'after_setup_theme',
	static function () {
		add_theme_support( 'editor-styles' );
		add_editor_style( 'style.css' );
	}
);
