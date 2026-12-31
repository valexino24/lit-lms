# LIT Learning Platform (WordPress plugin)

For whoever looks after this next, including a Claude account that has never seen it.

- Everything runs on the website itself. Data is in the WordPress database (tables starting `wp_lit_`), uploads in `wp-content/uploads/lit-private`. No outside service, no build step.
- Screens live under `/lit/`. People run it from `/lit/manage/`. The WordPress dashboard only has the setup page.
- Handing over: give the new person an Admin role under People (or a WordPress administrator account), then Settings, Manage with Claude, "Make a new address". The old Claude loses access at once.
- Wording, pages, menu, footer, colour, labels, styling and courses are data. Change them under Website and Courses, or through the Claude connector. History has an undo for each change.
- New features need new code. Raise the version in both places in `lit-lms.php`. Then either upload the zipped folder under Plugins, or push the files to the main branch of the public GitHub repository named on the LIT page of the WordPress dashboard, and the site installs it within the hour. A version that crashes is rolled back.

| File | What it does |
| --- | --- |
| `inc/access.php` | The locking rules: when weeks open, when work closes, who sees what |
| `inc/approval.php` | Who gets in: sign-up, waiting list, approving onto courses |
| `inc/content.php` | Creating and changing courses, marking quizzes, uploads |
| `inc/guard.php` | Allowed emails, email codes, login limits, switched-off accounts, page headers |
| `inc/questions.php` | Question types, papers and marking |
| `inc/notify.php` | Notices, the email queue, reminders and messages |
| `inc/site.php` | Editable pages, menu, footer, wording, history and undo |
| `inc/extras.php` | Learning in order, certificates, lesson questions, reports |
| `inc/updates.php` | Self-update from GitHub |
| `data/` | Lists of throwaway and personal email providers |
| `inc/actions.php` | What each form does, with its permission check |
| `inc/router.php` | Which address shows which screen |
| `inc/mcp.php` | The Claude connector |
| `inc/demo.php` | Demo courses and accounts |
| `views/` | One file per screen |
| `assets/lit.css`, `assets/lit.js` | Look and small interactions |

Rules to keep: being on a course (a row in `enrolments`) is the only thing that lets a student learn, and only `lit_enrol()` adds one. Check `lit_week_state()` before showing or accepting anything from a week, call `lit_blocked_by()` for courses taken in order, check a nonce and a capability in every handler, and never send right answers to the browser before a quiz is handed in.

## Added in 3.2
- `lit_home_default()` in `inc/site.php` holds the photo home page. Upgrading from an older version replaces the home page once; the old one stays in History.
- Words between *stars* in a heading are shown in colour. Section backgrounds include `dark`; `facts` is a new section kind.
- Photos in `assets/photos` are from Pexels (free licence) and are written `photo:name` in the data. Pexels numbers: worship 8815064, study 6860826, coach 9159042, cafe 30690399, group 6684503, choir 30550589, reading 6860490, friends 30689107, prayer 16274229.
- Admin > Website has a show/hide switch for each home page section.
- `views/course-public.php` shows only week and lesson titles until someone is enrolled. Lessons can play part of a video (3.1).

## Added in 3.3
- Parts of a video really stop. YouTube ignores `end` in some cases, so `assets/lit.js` listens to the player's clock over postMessage (no YouTube script is loaded, so the page's security policy is unchanged) and closes the player at the stop time.
- `add_picture` on the connector also takes the picture as base64 text (`content`), because some hosting cannot fetch from other websites. Before 3.3 this tool crashed on every picture (an array was passed straight to `wp_handle_sideload`, which needs a variable).

## Added in 3.4
- **Learning paths** (`inc/paths.php`, tables `paths` and `path_members`). A path is an ordered list of course ids (`course_ids`, comma separated) with its own dates. An enrolment with a `path_id` follows the path: `lit_week_state()` returns early for it and ignores the course's dates, locks and closing rule. The same course can also run by itself. `pace` is `finish` (next course opens when the one before is done) or `spread` (also shared evenly over the dates). Work waiting to be marked never holds a student back.
- **Certificates come only from paths** (`lit_path_check()`, called from `lit_recount()`). Old course certificates stay valid at their address. Settings has the signer, title, signature picture and ministry logo.
- Lesson: `views/part-nextbar.php` is the bar at the foot. It holds the page's one main button, tied to its form with `form="..."`. `[data-go]` marks it, and the video's end screen uses it.
- `ask()` in `assets/lit.js` is the only message window. Do not use `alert`, `confirm` or `prompt`. Put `data-problem="Title"` on a server message to show it in that window, and `data-confirm` on a form to ask first.
- Lesson checks are mixed up per student with `lit_check_seed()`; quizzes per attempt. `lit_deal()` is the fair shuffle.
- Photos hall, teaching, notes, together, listening, women, crew, writer, speaker, word and forth are the church's own. `assets/spiritbreed.webp` is the ministry logo from its YouTube page.

## Added in 3.5
- **Instructors on learning paths.** `paths.instructor_ids`, `paths.placing` (even or choose) and `path_members.instructor_id`. `lit_path_team()` keeps one group per instructor per course with `groups.path_id` set, so marking, questions and messages work without knowing about paths. Anything that lists a course's own groups must filter `path_id = 0`.
- `paths.joining`: approve, auto or everyone. `lit_auto_paths()` runs when a new account is confirmed.
- **Staff do not enroll** (`lit_is_staff()`). They open any published course through `lit_can_see()`; `lit_can_preview()` still means "teaches it".
- **Edit privilege** (`editors` table; `lit_can_edit()`, `lit_can_edit_path()`). Every action that changes course content checks `lit_need_edit()`. Editors change content only: `lit_only()` drops dates, locks, publishing and joining from what they send, and `lit_need_unused()` stops them deleting anything with student work on it. Only admins add courses to a path, because a path editor can edit every course on it.
- **Certificate design.** `assets/cert-bg.webp` is the artwork from the church's own Photoshop file with its sample text removed and its blue changed to wine red; `views/certificate.php` places the words at the same coordinates (2480 by 3508). The file's script font (Renata) needs a paid web licence, so Allura is used. `paths.cert_text` is the sentence about the path; `manage/certificate/{path id}` shows a sample.

## Added in 3.6
- **Learning groups** (`views/teach-students.php`): each path once with its courses under it; groups made on single courses are gathered by name. Path groups are named after the path alone.
- **How students join**: `lit_join_rule( $path )` returns self, ask or manual. The `access` setting gained `manual`; `paths.joining` is approve (follow the setting), ask, auto, everyone or manual.
- **Questions** (`views/questions.php`, `views/part-thread.php`): the questions under lessons, gathered by course and lesson. Staff answer and delete here, students see replies; `lit_q_last` marks what a student has read. A student writing back reopens the question. Broadcast messages are for admins only.

## Added in 3.7
- **Students** (`/students`, `/students/{id}`), **Instructors** (`/manage/instructors`) and **Certificates** (`/manage/certificates`). The sums are in `inc/people.php`: missed means the time to hand in has passed, late means a later week has opened. Instructors see only their own students.
- Certificate words, signature and logos are settings, edited with a live preview; `views/part-certificate.php` is the certificate itself.
- Email goes out from `from_email`, or hello@ the site's domain, with the same envelope sender (so SPF and DKIM line up), a plain text copy and one-click unsubscribe.

## Added in 3.8
- Each certificate carries a QR code (`inc/qr.php`, no outside service) that opens `/verify/{number}`, which says whether it is genuine. `sign_text` is the signature in the handwriting font, used when no signature picture is uploaded.

**Logo (3.8.1).** `assets/logo.webp` is the mark, `icon-64/180/512.png` the tab and phone icons, `email-logo.png` the mark with LIT for emails. Replace all of them together.

## 3.9.0
- `inc/images.php`: `lit_pic()` prints every picture with light WebP copies (480, 960, up to 1600 wide) kept in uploads/lit-img. Copies are made after a page has been sent, the first time a picture is seen. Originals are untouched. Bundled photos have a `-480.webp` beside them.
- `inc/empty.php`: `lit_empty( drawing, title, text, links )` for any page with nothing on it. Drawings are in `lit_art()` and follow the main colour.

## 3.10.0
- Only admins approve or decline (`lit_do_approve`, `lit_do_decline`, field `one` = path-1 / course-3). `lit_pending()` shows the list on Students, Requests, the path, Learning groups and Overview. Instructors see it without buttons.
- `lit_goback()` replaces breadcrumbs. `data-back` in lit.js goes to the previous page, or to the given address after a save.
- `lit_do_delete_person`: admins delete students and instructors. An instructor's answers and uploaded pictures are kept.

## 3.12.0
- `inc/signin.php`: forgiving account lookup (`lit_find_person`), our own /lit/forgot and /lit/reset, one device for students and instructors and three for admins (`lit_device_limit`), suspend. `inc/faces.php`: eight illustrated avatars.

## 3.11.0
- No learning groups and no adding students by hand. Students enroll, admins approve.
- Instructors are set on the course (`lit_save_course_team`), on the path, or on the instructor's own page (`manage/instructor/ID`, `lit_do_teach_list`). {groups} is only the hidden link between an instructor and their students.
