<?php if ( ! defined( 'ABSPATH' ) ) { exit; } ?>
	<details class="wset panel"><summary><?php echo lit_icon( 'plus' ); // phpcs:ignore ?> Add an instructor or admin</summary>
		<form method="post" class="bar"><?php echo lit_nonce( 'add_person' ); // phpcs:ignore ?>
			<label>Full name<input name="name" required></label><label>Email<input type="email" name="email" required></label>
			<label>Role<select name="role"><option value="lit_instructor">Instructor</option><option value="lit_admin">Admin</option></select></label><button class="btn">Add person</button>
		</form>
	</details>
