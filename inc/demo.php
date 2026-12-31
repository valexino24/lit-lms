<?php
/** Two sample courses with an instructor and students, and a way to remove them again. */
if ( ! defined( 'ABSPATH' ) ) { exit; }

function lit_demo_courses() {
	$one = array(
		'title'       => 'Foundations of Servant Leadership',
		'summary'     => 'Two weeks on the character, habits and choices that make a leader worth following.',
		'description' => '<p>Before you lead a team, a department or a meeting, you lead yourself. This course starts there. In week one you look at character and what Jesus showed his disciples with a towel and a basin. In week two you put it to work with real people: correcting well, sharing the load and finishing what you start.</p><p>Plan for about two hours a week.</p>',
		'week_days'   => 7,
		'in_order'      => true,
		'weeks'       => array(
			array(
				'title' => 'Character before position',
				'intro' => 'Who you are when nobody is checking is what people end up following.',
				'items' => array(
					array( 'type' => 'lesson', 'title' => 'Wisdom is something you practise', 'minutes' => 15, 'video' => 'https://www.youtube.com/watch?v=Gab04dPs_uA', 'body' => '<p>Watch the video, then read Proverbs 4 slowly.</p><h3>What to look for</h3><p>Proverbs treats wisdom as a skill. You get it the way a tailor or a driver gets better: by doing the thing, being corrected, and doing it again. That is good news for a new leader, because it means you are not waiting to be born wise.</p><ul><li><strong>Listen first.</strong> Proverbs 4 is a father talking to a son. Wisdom usually reaches us through someone else.</li><li><strong>Guard your heart.</strong> Verse 23 says everything you do flows from it.</li><li><strong>Watch your path.</strong> Small daily choices decide where you end up.</li></ul><blockquote>Write down one person whose correction you listen to. If you cannot think of anyone, that is this week’s work.</blockquote>', 'questions' => array(
						array( 'type' => 'blank', 'q' => 'Proverbs 4:23 tells us to guard our ____.', 'accept' => array( 'heart', 'hearts' ), 'why' => 'Everything you do flows from it.' ),
					) ),
					array( 'type' => 'lesson', 'title' => 'The towel and the basin', 'minutes' => 20, 'body' => '<p>Read John 13:1 to 17.</p><p>On the night before he died, Jesus got up from the meal, tied a towel around his waist and washed his disciples’ feet. It was a servant’s job, and nobody else in the room had offered to do it.</p><h3>Three things to notice</h3><ol><li><strong>He knew who he was.</strong> John says Jesus knew the Father had put all things under his power, and so he got up to serve. Service came from security, not from low self-worth.</li><li><strong>Peter objected.</strong> Some people find it harder to be served than to serve. Leaders need to be able to do both.</li><li><strong>He called it an example.</strong> In verse 15 he tells them to do as he has done.</li></ol><p>Ask yourself: what is the job in my church that everyone sees and nobody volunteers for?</p>' ),
					array( 'type' => 'quiz', 'title' => 'Week 1 quiz', 'minutes' => 10, 'pass_mark' => 60, 'attempts' => 2, 'questions' => array(
						array( 'type' => 'single', 'q' => 'In John 13, what did Jesus do for his disciples during the meal?', 'options' => array( 'He gave each of them a title', 'He washed their feet', 'He sent them out in pairs', 'He asked them to serve him' ), 'correct' => array( 1 ) ),
						array( 'type' => 'single', 'q' => 'Which disciple objected at first?', 'options' => array( 'John', 'Andrew', 'Peter', 'Thomas' ), 'correct' => array( 2 ) ),
						array( 'type' => 'single', 'q' => 'How does the lesson describe wisdom in Proverbs?', 'options' => array( 'A gift only a few people are born with', 'A skill that grows with practice and correction', 'The same thing as being educated', 'Something that comes with a position' ), 'correct' => array( 1 ) ),
						array( 'type' => 'multi', 'q' => 'Which of these did we learn from Proverbs 4?', 'options' => array( 'Listen to those who teach you', 'Guard your heart', 'Speak before others do', 'Watch the path you are on' ), 'correct' => array( 0, 1, 3 ), 'points' => 2 ),
						array( 'type' => 'order', 'q' => 'Put these moments from John 13 in order.', 'options' => array( 'Jesus gets up from the meal', 'He ties a towel around his waist', 'He washes his disciples’ feet', 'He tells them to follow his example' ), 'why' => 'See John 13:4, 5 and 15.' ),
						array( 'type' => 'match', 'q' => 'Match each word to what the lessons said about it.', 'pairs' => array( array( 'Wisdom', 'Grows with practice' ), array( 'Service', 'Comes from security' ), array( 'Correction', 'Reaches us through others' ) ) ),
					) ),
					array( 'type' => 'assignment', 'title' => 'A leader who shaped you', 'minutes' => 30, 'pass_mark' => 50, 'body' => '<p>Write 200 to 300 words about one person whose leadership changed you.</p><ul><li>What did they do that others did not?</li><li>What did it cost them?</li><li>What is one thing you will copy, starting this week?</li></ul><p>You can type your answer, attach a document or record yourself and attach the audio.</p>' ),
				),
			),
			array(
				'title' => 'Serving the people in front of you',
				'intro' => 'Correction, delegation and follow-through: the ordinary work of leading people well.',
				'items' => array(
					array( 'type' => 'lesson', 'title' => 'When to speak and when to wait', 'minutes' => 15, 'video' => 'https://www.youtube.com/watch?v=PqEiqCuIsvw', 'body' => '<p>Watch the video, then read Matthew 7:1 to 6.</p><p>Correcting someone is one of the hardest parts of leading. Before you do it, run through three questions:</p><ol><li>Have I dealt with the same thing in myself?</li><li>Does this person know I am for them?</li><li>Is this the right time and place, or just the time that suits me?</li></ol><p>If you cannot answer yes to all three, wait and pray. If you can, speak plainly and privately.</p>' ),
					array( 'type' => 'lesson', 'title' => 'Sharing the load', 'minutes' => 15, 'body' => '<p>Read Exodus 18:13 to 27.</p><p>Moses was settling disputes from morning till evening while the people stood and waited. His father-in-law, Jethro, watched for a day and told him it was not good: he would wear himself out, and the people too.</p><h3>Jethro’s advice</h3><ul><li>Teach the people so they can handle more themselves.</li><li>Choose capable, trustworthy people who fear God and hate dishonest gain.</li><li>Give them real responsibility over thousands, hundreds, fifties and tens.</li><li>Keep only the hardest cases.</li></ul><p>Delegating is not dumping work you dislike. It is trusting someone with something that matters.</p>' ),
					array( 'type' => 'assignment', 'title' => 'Hand something over', 'minutes' => 30, 'pass_mark' => 50, 'body' => '<p>Choose one responsibility you carry in church, at work or at home that someone else could grow by doing.</p><p>Write a short plan: who you will ask, what you will hand over, how you will prepare them, and when you will check in.</p>' ),
					array( 'type' => 'exam', 'title' => 'Final exam', 'minutes' => 20, 'pass_mark' => 60, 'attempts' => 1, 'time_limit' => 20, 'questions' => array(
						array( 'type' => 'single', 'q' => 'Who advised Moses to share the work of judging the people?', 'options' => array( 'Aaron', 'Joshua', 'Jethro', 'Caleb' ), 'correct' => array( 2 ) ),
						array( 'type' => 'single', 'q' => 'What did he say would happen if Moses carried on alone?', 'options' => array( 'The people would choose another leader', 'Moses and the people would both be worn out', 'The journey would take longer', 'Aaron would take over' ), 'correct' => array( 1 ) ),
						array( 'type' => 'multi', 'q' => 'What kind of people was Moses told to choose?', 'options' => array( 'Capable', 'Wealthy', 'Trustworthy', 'God-fearing' ), 'correct' => array( 0, 2, 3 ), 'points' => 2 ),
						array( 'type' => 'single', 'q' => 'Before correcting someone, what comes first?', 'options' => array( 'Telling other leaders about it', 'Dealing with the same thing in yourself', 'Waiting for them to notice', 'Correcting them in front of the group' ), 'correct' => array( 1 ) ),
						array( 'type' => 'text', 'q' => 'Describe a time you should have shared the load and did not. What would you do differently now?', 'points' => 5 ),
					) ),
				),
			),
		),
	);
	$two = array(
		'title'       => 'Leading a Small Group',
		'summary'     => 'How to prepare, host and care for a home group that people want to come back to.',
		'description' => '<p>For anyone who leads, or is about to lead, a house fellowship, cell or study group.</p>',
		'week_days'   => 7,
		'weeks'       => array(
			array( 'title' => 'Before they arrive', 'intro' => 'Good meetings are mostly decided before anyone sits down.', 'items' => array(
				array( 'type' => 'lesson', 'title' => 'Preparing yourself', 'minutes' => 15, 'video' => 'https://www.youtube.com/watch?v=E7k01kfBx6Y', 'body' => '<p>Watch the video and read Psalm 1.</p><p>You cannot pour from an empty jug. Read the passage for yourself early in the week, before you think about what to say to anyone else.</p>' ),
				array( 'type' => 'lesson', 'title' => 'Questions that open people up', 'minutes' => 10, 'body' => '<p>A good question has more than one honest answer. Try these three, in order:</p><ol><li>What stands out to you here?</li><li>Where does this meet your life right now?</li><li>What will you do about it before we meet again?</li></ol><p>After you ask, wait. Ten seconds of silence feels long to you and short to them.</p>' ),
				array( 'type' => 'quiz', 'title' => 'Week 1 quiz', 'minutes' => 5, 'pass_mark' => 50, 'attempts' => 2, 'questions' => array(
					array( 'type' => 'single', 'q' => 'What makes a good discussion question?', 'options' => array( 'It has one right answer', 'It has more than one honest answer', 'Only the leader can answer it', 'It can be answered yes or no' ), 'correct' => array( 1 ) ),
					array( 'type' => 'single', 'q' => 'What should you do straight after asking a question?', 'options' => array( 'Answer it yourself', 'Ask another one', 'Wait', 'Pick someone to answer' ), 'correct' => array( 2 ) ),
				) ),
			) ),
			array( 'title' => 'After they leave', 'intro' => 'Care happens between meetings.', 'items' => array(
				array( 'type' => 'lesson', 'title' => 'The midweek message', 'minutes' => 10, 'body' => '<p>One short, personal message in the week does more than a perfect meeting. Mention something they told you. Ask one question. Do not send the same text to everyone.</p>' ),
				array( 'type' => 'assignment', 'title' => 'Plan your next meeting', 'minutes' => 30, 'pass_mark' => 50, 'body' => '<p>Plan one full meeting: the passage, your three questions, who will host and how you will follow up.</p>' ),
				array( 'type' => 'exam', 'title' => 'Final exam', 'minutes' => 10, 'pass_mark' => 50, 'attempts' => 1, 'time_limit' => 10, 'questions' => array(
					array( 'type' => 'single', 'q' => 'When should you first read the passage?', 'options' => array( 'Early in the week', 'On the way there', 'During worship', 'After the meeting' ), 'correct' => array( 0 ) ),
					array( 'type' => 'multi', 'q' => 'What makes a midweek message useful?', 'options' => array( 'It mentions something they told you', 'It goes to everyone in the same words', 'It asks one question' ), 'correct' => array( 0, 2 ) ),
				) ),
			) ),
		),
	);
	return array( $one, $two );
}

/** Fill in a quiz for a demo student. $wrong is how many questions they get wrong. */
function lit_demo_quiz( $item, $uid, $wrong, $when, $text = '' ) {
	$qs    = lit_paper( $item, 'demo' );
	$given = array();
	foreach ( $qs as $n => $q ) { if ( 'order' === $q['type'] ) { $given[ $n ] = array_map( function ( $t ) { return $t + 1; }, $q['show'] ); continue; }
		if ( 'match' === $q['type'] ) { $given[ $n ] = array(); foreach ( $q['pairs'] as $k => $p ) { $given[ $n ][ $k ] = array_search( $k, $q['show'], true ) + 1; } continue; }
		$given[ $n ] = 'text' === $q['type'] ? $text : ( $n < $wrong ? array( ( $q['correct'][0] + 1 ) % count( $q['options'] ) ) : $q['correct'] ); }
	$marks = lit_mark( $qs, $given );
	$wait  = in_array( null, $marks, true );
	lit_insert( 'submissions', array( 'course_id' => $item->course_id, 'item_id' => $item->id, 'user_id' => $uid, 'attempt' => 1, 'status' => $wait ? 'submitted' : 'graded', 'answers' => wp_json_encode( array( 'questions' => $qs, 'given' => $given ) ), 'content' => '', 'marks' => wp_json_encode( $marks ), 'feedback' => '', 'started_at' => $when - 400, 'submitted_at' => $when, 'graded_at' => $wait ? 0 : $when ) + ( $wait ? array() : array( 'score' => lit_marks_to_score( $qs, $marks ) ) ) );
}

function lit_demo_essay( $item, $uid, $text, $when, $score = null, $feedback = '', $by = 0 ) {
	lit_insert( 'submissions', array( 'course_id' => $item->course_id, 'item_id' => $item->id, 'user_id' => $uid, 'attempt' => 1, 'status' => null === $score ? 'submitted' : 'graded', 'answers' => '', 'content' => $text, 'marks' => '', 'feedback' => $feedback, 'graded_by' => $by, 'started_at' => $when, 'submitted_at' => $when, 'graded_at' => null === $score ? 0 : $when + 7200 ) + ( null === $score ? array() : array( 'score' => $score ) ) );
}

function lit_demo_load() {
	if ( get_option( 'lit_demo' ) ) { return; }
	$today  = lit_day_start( wp_date( 'Y-m-d' ) );
	$people = array();
	$logins = array();
	foreach ( array(
		'teacher' => array( 'Grace Demo', 'lit_instructor', 'Instructor' ),
		'ada'     => array( 'Ada Demo', 'lit_student', 'Student, part way through' ),
		'daniel'  => array( 'Daniel Demo', 'lit_student', 'Student, finished a course' ),
		'tobi'    => array( 'Tobi Demo', 'lit_student', '' ),
		'ngozi'   => array( 'Ngozi Demo', 'lit_student', '' ),
		'musa'    => array( 'Musa Demo', 'lit_student', '' ),
		'chidi'   => array( 'Chidi Demo', 'lit_student', 'New student, waiting for approval' ),
		'bisi'    => array( 'Bisi Demo', 'lit_student', '' ),
	) as $k => $p ) {
		$email = 'demo-' . $k . '@example.com';
		$old   = get_user_by( 'email', $email );
		$pass  = wp_generate_password( 10, false );
		if ( $old ) { wp_set_password( $pass, $old->ID ); $people[ $k ] = $old->ID; }
		else { $people[ $k ] = (int) lit_make_user( $p[0], $email, $pass, $p[1] ); }
		if ( $p[2] ) { $logins[] = array( $p[2], $email, $pass ); }
	}

	$ids = array();
	foreach ( lit_demo_courses() as $n => $d ) {
		$d['start_date'] = wp_date( 'Y-m-d', lit_add_days( $today, $n ? -17 : -3 ) );
		$d['is_demo']    = 1;
		$ids[ $n ]       = lit_import_course( $d, 'published' );
	}
	$groups = array();
	foreach ( $ids as $n => $id ) { $groups[ $n ] = lit_insert( 'groups', array( 'course_id' => $id, 'name' => $n ? 'Lagos group' : 'Grace’s group', 'instructor_id' => $people['teacher'] ) ); }
	foreach ( array( array( 'ada', 'daniel', 'tobi', 'ngozi', 'musa' ), array( 'ada', 'daniel', 'ngozi' ) ) as $n => $who ) {
		$c = lit_row( 'courses', $ids[ $n ] );
		foreach ( $who as $k ) { lit_enrol( $c, $people[ $k ] ); lit_update( 'enrolments', array( 'enrolled_at' => $c->starts_at - DAY_IN_SECONDS ), array( 'course_id' => $c->id, 'user_id' => $people[ $k ] ) ); }
	}
	foreach ( array( 'chidi', 'bisi' ) as $k ) { update_user_meta( $people[ $k ], 'lit_waiting', 1 ); }
	lit_request( $ids[0], $people['chidi'] );
	$done = function ( $item, $uid, $when ) { lit_insert( 'progress', array( 'user_id' => $uid, 'course_id' => $item->course_id, 'item_id' => $item->id, 'done_at' => $when ) ); };
	$ago  = function ( $hours ) { return time() - $hours * HOUR_IN_SECONDS; };

	// The running course: week 1 is open, week 2 is locked.
	$a = lit_items( $ids[0] );
	$done( $a[0], $people['ada'], $ago( 40 ) );
	foreach ( array( 'daniel' => 50, 'tobi' => 45, 'ngozi' => 30 ) as $k => $h ) { $done( $a[0], $people[ $k ], $ago( $h ) ); $done( $a[1], $people[ $k ], $ago( $h - 1 ) ); }
	lit_demo_quiz( $a[2], $people['daniel'], 0, $ago( 48 ) );
	lit_demo_quiz( $a[2], $people['tobi'], 1, $ago( 43 ) );
	lit_demo_quiz( $a[2], $people['ngozi'], 3, $ago( 28 ) );
	lit_demo_essay( $a[3], $people['daniel'], "The person who shaped me most is my secondary school principal. She arrived before the cleaners and left after us, and in six years I never heard her raise her voice to be obeyed.\n\nWhat she did differently was learn names. All of them. It cost her evenings and weekends, and I only understood that when I became a prefect and found out how hard it was to know even forty people.\n\nThis week I am going to learn the names of everyone in the ushering team, including the ones who only serve once a month.", $ago( 30 ) );
	lit_demo_essay( $a[3], $people['tobi'], "My uncle led our family after my father travelled. He never announced anything. He would just start doing it, and we would join him.\n\nIt cost him his Saturdays for about four years. The thing I want to copy is starting before I ask others to.", $ago( 20 ) );

	// The finished course: Daniel completed it, Ada and Ngozi ran out of time.
	$b  = lit_items( $ids[1] );
	$d0 = time() - 14 * DAY_IN_SECONDS;
	foreach ( array( 0, 1, 3 ) as $x ) { $done( $b[ $x ], $people['daniel'], $d0 ); }
	lit_demo_quiz( $b[2], $people['daniel'], 0, $d0 );
	lit_demo_essay( $b[4], $people['daniel'], 'Passage: Psalm 1. Questions: what stands out, where does it meet your week, what will you do before Thursday. Tunde will host. I will message each person on Tuesday.', $d0 + 5 * DAY_IN_SECONDS, 85, 'Clear and realistic, and I like that someone else is hosting. Next time, add how you will welcome a first-time visitor.', $people['teacher'] );
	lit_demo_quiz( $b[5], $people['daniel'], 0, $d0 + 8 * DAY_IN_SECONDS );
	$done( $b[0], $people['ada'], $d0 );
	$done( $b[1], $people['ada'], $d0 );
	lit_demo_quiz( $b[2], $people['ada'], 0, $d0 );
	$done( $b[0], $people['ngozi'], $d0 );
	lit_recount( $ids[1], $people['daniel'] );
	lit_update( 'enrolments', array( 'completed_at' => $d0 + 8 * DAY_IN_SECONDS ), array( 'course_id' => $ids[1], 'user_id' => $people['daniel'] ) );
	lit_insert( 'posts', array( 'course_id' => $ids[0], 'item_id' => $a[1]->id, 'user_id' => $people['ngozi'], 'group_id' => $groups[0], 'body' => 'How do I serve a team that takes it for granted? I have been setting up chairs alone for two months.', 'created_at' => $ago( 29 ) ) );

	update_option( 'lit_demo', array( 'logins' => $logins, 'users' => array_values( $people ) ), false );
}

function lit_demo_remove() {
	$demo = get_option( 'lit_demo' );
	foreach ( lit_rows( 'SELECT id FROM {courses} WHERE is_demo = 1' ) as $c ) { lit_delete_course( $c->id ); }
	require_once ABSPATH . 'wp-admin/includes/user.php';
	foreach ( $demo ? $demo['users'] : array() as $id ) {
		$u = get_userdata( $id );
		// Only ever delete the accounts the demo made.
		if ( $u && preg_match( '/^demo-[a-z]+@example\.com$/', $u->user_email ) ) { wp_delete_user( $id ); }
	}
	delete_option( 'lit_demo' );
}
