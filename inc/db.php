<?php
if ( ! defined( 'ABSPATH' ) ) { exit; }

/** Full table name for one of the platform's tables. */
function lit_t( $name ) {
	global $wpdb;
	return $wpdb->prefix . 'lit_' . $name;
}

function lit_install_tables() {
	global $wpdb;
	require_once ABSPATH . 'wp-admin/includes/upgrade.php';
	$c = $wpdb->get_charset_collate();

	// All times are Unix timestamps. They are shown in the site's time zone.
	dbDelta( 'CREATE TABLE ' . lit_t( 'courses' ) . " (
  id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  slug varchar(120) NOT NULL,
  title varchar(200) NOT NULL,
  summary text NOT NULL,
  description longtext NOT NULL,
  status varchar(20) NOT NULL DEFAULT 'draft',
  schedule varchar(20) NOT NULL DEFAULT 'cohort',
  starts_at bigint(20) NOT NULL DEFAULT 0,
  week_days int(11) NOT NULL DEFAULT 7,
  grace_days int(11) NOT NULL DEFAULT 0,
  late_rule varchar(20) NOT NULL DEFAULT 'course',
  after_end varchar(20) NOT NULL DEFAULT 'read',
  enrol_open tinyint(1) NOT NULL DEFAULT 1,
  image varchar(500) NOT NULL DEFAULT '',
  in_order tinyint(1) NOT NULL DEFAULT 0,
  prereq bigint(20) unsigned NOT NULL DEFAULT 0,
  certificate tinyint(1) NOT NULL DEFAULT 0,
  is_demo tinyint(1) NOT NULL DEFAULT 0,
  created_at bigint(20) NOT NULL DEFAULT 0,
  PRIMARY KEY  (id),
  UNIQUE KEY slug (slug)
) $c;" );
	dbDelta( 'CREATE TABLE ' . lit_t( 'weeks' ) . " (
  id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  course_id bigint(20) unsigned NOT NULL,
  position int(11) NOT NULL DEFAULT 1,
  title varchar(200) NOT NULL,
  intro text NOT NULL,
  lock_mode varchar(20) NOT NULL DEFAULT 'auto',
  PRIMARY KEY  (id),
  KEY course_id (course_id)
) $c;" );
	dbDelta( 'CREATE TABLE ' . lit_t( 'items' ) . " (
  id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  course_id bigint(20) unsigned NOT NULL,
  week_id bigint(20) unsigned NOT NULL,
  position int(11) NOT NULL DEFAULT 1,
  type varchar(20) NOT NULL DEFAULT 'lesson',
  title varchar(200) NOT NULL,
  body longtext NOT NULL,
  video varchar(300) NOT NULL DEFAULT '',
  minutes int(11) NOT NULL DEFAULT 0,
  pass_mark int(11) NOT NULL DEFAULT 60,
  attempts int(11) NOT NULL DEFAULT 1,
  time_limit int(11) NOT NULL DEFAULT 0,
  draw int(11) NOT NULL DEFAULT 0,
  shuffle tinyint(1) NOT NULL DEFAULT 1,
  questions longtext NOT NULL,
  PRIMARY KEY  (id),
  KEY course_id (course_id),
  KEY week_id (week_id)
) $c;" );
	dbDelta( 'CREATE TABLE ' . lit_t( 'groups' ) . " (
  id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  course_id bigint(20) unsigned NOT NULL,
  name varchar(120) NOT NULL,
  instructor_id bigint(20) unsigned NOT NULL DEFAULT 0,
  path_id bigint(20) unsigned NOT NULL DEFAULT 0,
  PRIMARY KEY  (id),
  KEY course_id (course_id),
  KEY instructor_id (instructor_id)
) $c;" );
	dbDelta( 'CREATE TABLE ' . lit_t( 'enrolments' ) . " (
  id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  course_id bigint(20) unsigned NOT NULL,
  user_id bigint(20) unsigned NOT NULL,
  group_id bigint(20) unsigned NOT NULL DEFAULT 0,
  starts_at bigint(20) NOT NULL DEFAULT 0,
  extended_until bigint(20) NOT NULL DEFAULT 0,
  enrolled_at bigint(20) NOT NULL DEFAULT 0,
  completed_at bigint(20) NOT NULL DEFAULT 0,
  paused_at bigint(20) NOT NULL DEFAULT 0,
  cert_code varchar(20) NOT NULL DEFAULT '',
  path_id bigint(20) unsigned NOT NULL DEFAULT 0,
  PRIMARY KEY  (id),
  UNIQUE KEY course_user (course_id,user_id),
  KEY user_id (user_id),
  KEY group_id (group_id)
) $c;" );
	dbDelta( 'CREATE TABLE ' . lit_t( 'paths' ) . " (
  id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  slug varchar(120) NOT NULL,
  title varchar(200) NOT NULL,
  summary text NOT NULL,
  description longtext NOT NULL,
  course_ids text NOT NULL,
  status varchar(20) NOT NULL DEFAULT 'draft',
  schedule varchar(20) NOT NULL DEFAULT 'cohort',
  starts_at bigint(20) NOT NULL DEFAULT 0,
  ends_at bigint(20) NOT NULL DEFAULT 0,
  days int(11) NOT NULL DEFAULT 60,
  pace varchar(20) NOT NULL DEFAULT 'finish',
  after_end varchar(20) NOT NULL DEFAULT 'read',
  enrol_open tinyint(1) NOT NULL DEFAULT 1,
  joining varchar(20) NOT NULL DEFAULT 'approve',
  instructor_ids text NOT NULL,
  placing varchar(20) NOT NULL DEFAULT 'even',
  image varchar(500) NOT NULL DEFAULT '',
  certificate tinyint(1) NOT NULL DEFAULT 1,
  cert_text varchar(500) NOT NULL DEFAULT '',
  created_at bigint(20) NOT NULL DEFAULT 0,
  PRIMARY KEY  (id),
  UNIQUE KEY slug (slug)
) $c;" );
	dbDelta( 'CREATE TABLE ' . lit_t( 'path_members' ) . " (
  id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  path_id bigint(20) unsigned NOT NULL,
  user_id bigint(20) unsigned NOT NULL,
  instructor_id bigint(20) unsigned NOT NULL DEFAULT 0,
  asked_at bigint(20) NOT NULL DEFAULT 0,
  joined_at bigint(20) NOT NULL DEFAULT 0,
  starts_at bigint(20) NOT NULL DEFAULT 0,
  extended_until bigint(20) NOT NULL DEFAULT 0,
  completed_at bigint(20) NOT NULL DEFAULT 0,
  cert_code varchar(20) NOT NULL DEFAULT '',
  PRIMARY KEY  (id),
  UNIQUE KEY path_user (path_id,user_id),
  KEY user_id (user_id)
) $c;" );
	// Instructors an admin lets edit one course, or a learning path and every course on it.
	dbDelta( 'CREATE TABLE ' . lit_t( 'editors' ) . " (
  id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  user_id bigint(20) unsigned NOT NULL,
  kind varchar(10) NOT NULL,
  ref_id bigint(20) unsigned NOT NULL,
  PRIMARY KEY  (id),
  UNIQUE KEY one (user_id,kind,ref_id),
  KEY ref (kind,ref_id)
) $c;" );
	dbDelta( 'CREATE TABLE ' . lit_t( 'progress' ) . " (
  id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  user_id bigint(20) unsigned NOT NULL,
  course_id bigint(20) unsigned NOT NULL,
  item_id bigint(20) unsigned NOT NULL,
  done_at bigint(20) NOT NULL DEFAULT 0,
  PRIMARY KEY  (id),
  UNIQUE KEY user_item (user_id,item_id),
  KEY course_id (course_id)
) $c;" );
	dbDelta( 'CREATE TABLE ' . lit_t( 'submissions' ) . " (
  id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  course_id bigint(20) unsigned NOT NULL,
  item_id bigint(20) unsigned NOT NULL,
  user_id bigint(20) unsigned NOT NULL,
  attempt int(11) NOT NULL DEFAULT 1,
  status varchar(20) NOT NULL DEFAULT 'started',
  answers longtext NOT NULL,
  content longtext NOT NULL,
  link varchar(500) NOT NULL DEFAULT '',
  file_name varchar(200) NOT NULL DEFAULT '',
  file_path varchar(300) NOT NULL DEFAULT '',
  marks longtext NOT NULL,
  score decimal(6,2) DEFAULT NULL,
  feedback text NOT NULL,
  graded_by bigint(20) unsigned NOT NULL DEFAULT 0,
  started_at bigint(20) NOT NULL DEFAULT 0,
  submitted_at bigint(20) NOT NULL DEFAULT 0,
  graded_at bigint(20) NOT NULL DEFAULT 0,
  PRIMARY KEY  (id),
  UNIQUE KEY one_attempt (user_id,item_id,attempt),
  KEY course_status (course_id,status),
  KEY item_id (item_id)
) $c;" );
	dbDelta( 'CREATE TABLE ' . lit_t( 'requests' ) . " (
  id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  user_id bigint(20) unsigned NOT NULL,
  course_id bigint(20) unsigned NOT NULL,
  created_at bigint(20) NOT NULL DEFAULT 0,
  PRIMARY KEY  (id),
  UNIQUE KEY user_course (user_id,course_id),
  KEY course_id (course_id)
) $c;" );
	dbDelta( 'CREATE TABLE ' . lit_t( 'notices' ) . " (
  id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  user_id bigint(20) unsigned NOT NULL,
  kind varchar(20) NOT NULL DEFAULT '',
  dedupe varchar(80) NOT NULL DEFAULT '',
  subject varchar(200) NOT NULL DEFAULT '',
  body text NOT NULL,
  url varchar(300) NOT NULL DEFAULT '',
  reply_to bigint(20) unsigned NOT NULL DEFAULT 0,
  created_at bigint(20) NOT NULL DEFAULT 0,
  read_at bigint(20) NOT NULL DEFAULT 0,
  mail tinyint(1) NOT NULL DEFAULT 0,
  tries tinyint(3) NOT NULL DEFAULT 0,
  PRIMARY KEY  (id),
  UNIQUE KEY once (user_id,dedupe),
  KEY mail (mail)
) $c;" );
	dbDelta( 'CREATE TABLE ' . lit_t( 'messages' ) . " (
  id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  sender_id bigint(20) unsigned NOT NULL,
  audience varchar(200) NOT NULL DEFAULT '',
  subject varchar(200) NOT NULL DEFAULT '',
  body text NOT NULL,
  people int(11) NOT NULL DEFAULT 0,
  created_at bigint(20) NOT NULL DEFAULT 0,
  PRIMARY KEY  (id),
  KEY sender_id (sender_id)
) $c;" );
	dbDelta( 'CREATE TABLE ' . lit_t( 'posts' ) . " (
  id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  course_id bigint(20) unsigned NOT NULL,
  item_id bigint(20) unsigned NOT NULL,
  user_id bigint(20) unsigned NOT NULL,
  group_id bigint(20) unsigned NOT NULL DEFAULT 0,
  parent_id bigint(20) unsigned NOT NULL DEFAULT 0,
  body text NOT NULL,
  answered tinyint(1) NOT NULL DEFAULT 0,
  created_at bigint(20) NOT NULL DEFAULT 0,
  PRIMARY KEY  (id),
  KEY item_group (item_id,group_id),
  KEY course_id (course_id)
) $c;" );
	dbDelta( 'CREATE TABLE ' . lit_t( 'notes' ) . " (
  id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  user_id bigint(20) unsigned NOT NULL,
  course_id bigint(20) unsigned NOT NULL,
  item_id bigint(20) unsigned NOT NULL,
  body text NOT NULL,
  updated_at bigint(20) NOT NULL DEFAULT 0,
  PRIMARY KEY  (id),
  UNIQUE KEY user_item (user_id,item_id)
) $c;" );
	dbDelta( 'CREATE TABLE ' . lit_t( 'history' ) . " (
  id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  made_at bigint(20) NOT NULL DEFAULT 0,
  user_id bigint(20) unsigned NOT NULL DEFAULT 0,
  via varchar(10) NOT NULL DEFAULT 'site',
  what varchar(200) NOT NULL DEFAULT '',
  kind varchar(20) NOT NULL DEFAULT '',
  ref bigint(20) unsigned NOT NULL DEFAULT 0,
  before_state longtext NOT NULL,
  undone tinyint(1) NOT NULL DEFAULT 0,
  PRIMARY KEY  (id)
) $c;" );
	// Version 1 had a simple "students can sign up" switch.
	$s = get_option( 'lit_settings' );
	if ( is_array( $s ) && ! isset( $s['access'] ) ) {
		$s['access'] = isset( $s['signup'] ) && ! $s['signup'] ? 'private' : 'approval';
		// Pick up the new wording unless someone had written their own.
		if ( 0 === strpos( $s['intro'] ?? '', 'A church leadership programme you can follow' ) ) { unset( $s['intro'], $s['about'], $s['faqs'] ); }
		update_option( 'lit_settings', $s );
	}
	lit_site_setup();
	lit_site_refresh( get_option( 'lit_db_version' ) );
	lit_refresh_34( get_option( 'lit_db_version' ) );
	// Version 3.6: groups made for a path carry its name alone.
	if ( get_option( 'lit_db_version' ) && version_compare( get_option( 'lit_db_version' ), '3.6.0', '<' ) ) { foreach ( lit_rows( 'SELECT * FROM {paths}' ) as $p ) { lit_update( 'groups', array( 'name' => mb_substr( $p->title, 0, 120 ) ), array( 'path_id' => $p->id ) ); } }
	update_option( 'lit_db_version', LIT_VERSION );
}

function lit_install_roles() {
	remove_role( 'lit_student' );
	remove_role( 'lit_instructor' );
	remove_role( 'lit_admin' );
	add_role( 'lit_student', 'LIT Student', array( 'read' => true, 'lit_learn' => true ) );
	add_role( 'lit_instructor', 'LIT Instructor', array( 'read' => true, 'lit_learn' => true, 'lit_teach' => true ) );
	add_role( 'lit_admin', 'LIT Admin', array( 'read' => true, 'lit_learn' => true, 'lit_teach' => true, 'lit_manage' => true ) );
	$admin = get_role( 'administrator' );
	if ( $admin ) {
		foreach ( array( 'lit_learn', 'lit_teach', 'lit_manage' ) as $cap ) { $admin->add_cap( $cap ); }
	}
}

function lit_activate() {
	lit_install_tables();
	lit_install_roles();
	if ( ! get_option( 'permalink_structure' ) ) {
		update_option( 'permalink_structure', '/%postname%/' );
		$GLOBALS['wp_rewrite']->init();
	}
	add_option( 'lit_settings', lit_default_settings() );
	flush_rewrite_rules();
	set_transient( 'lit_just_activated', 1, 60 );
}

add_action( 'plugins_loaded', function () {
	if ( get_option( 'lit_db_version' ) && get_option( 'lit_db_version' ) !== LIT_VERSION ) {
		lit_install_tables();
		lit_install_roles();
	}
} );

/* ---------- Small query helpers ---------- */

function lit_row( $table, $id ) {
	global $wpdb;
	return $wpdb->get_row( $wpdb->prepare( 'SELECT * FROM ' . lit_t( $table ) . ' WHERE id = %d', $id ) );
}

function lit_rows( $sql, ...$args ) {
	global $wpdb;
	$sql = preg_replace_callback( '/\{(\w+)\}/', function ( $m ) { return lit_t( $m[1] ); }, $sql );
	return $wpdb->get_results( $args ? $wpdb->prepare( $sql, ...$args ) : $sql );
}

function lit_val( $sql, ...$args ) {
	global $wpdb;
	$sql = preg_replace_callback( '/\{(\w+)\}/', function ( $m ) { return lit_t( $m[1] ); }, $sql );
	return $wpdb->get_var( $args ? $wpdb->prepare( $sql, ...$args ) : $sql );
}

function lit_insert( $table, $data ) {
	global $wpdb;
	$ok = $wpdb->insert( lit_t( $table ), $data );
	return $ok ? (int) $wpdb->insert_id : 0;
}

function lit_update( $table, $data, $where ) {
	global $wpdb;
	return $wpdb->update( lit_t( $table ), $data, is_array( $where ) ? $where : array( 'id' => (int) $where ) );
}

function lit_delete( $table, $where ) {
	global $wpdb;
	return $wpdb->delete( lit_t( $table ), $where );
}
