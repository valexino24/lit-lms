<?php if ( ! defined( 'ABSPATH' ) ) { exit; } lit_set( 'Emails', 'account' ); ?>
<div class="door panel"><h1><?php echo $done ? 'Emails are off' : 'Stop these emails?'; ?></h1>
<?php if ( $done ) : ?><p>You will not get reminders or messages by email. They still appear when you log in. You can turn them back on in your profile.</p>
<?php else : ?><p>This stops reminders and messages. You will still be told when your work is marked.</p><form method="post"><input type="hidden" name="yes" value="1"><button class="btn wide">Stop these emails</button></form><?php endif; ?></div>
