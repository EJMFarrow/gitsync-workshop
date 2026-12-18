#!/usr/bin/env php
<?php
// Creates a small course in three distinct Moodle question-bank contexts:
// course, Linear equations quiz, and Differentiation quiz. The source XML is
// shipped by STACK in its upstream question library.
define('CLI_SCRIPT', true);

require('/var/www/html/config.php');
require_once($CFG->dirroot . '/course/lib.php');
require_once($CFG->dirroot . '/course/modlib.php');
require_once($CFG->dirroot . '/mod/quiz/locallib.php');
require_once($CFG->dirroot . '/question/format/xml/format.php');

$admin = get_admin();
\core\session\manager::set_user($admin);

if ($DB->record_exists('course', ['shortname' => 'GITSYNC-STACK-EXERCISE'])) {
    throw new moodle_exception('Workshop course exists but the seed marker is missing. Reset the workshop volumes before retrying.');
}

$course = create_course((object)[
    'fullname' => 'GitSync STACK Workshop',
    'shortname' => 'GITSYNC-STACK-EXERCISE',
    'category' => 1,
    'format' => 'topics',
    'numsections' => 2,
    'visible' => 1,
    'summary' => 'A local workshop course for exporting, editing, and importing STACK questions with GitSync.',
    'summaryformat' => FORMAT_HTML,
]);

/** Import a single question-library XML file into a category. */
function workshop_import_question(string $relativefile, stdClass $category, stdClass $course): array {
    global $CFG;
    $file = $CFG->dirroot . '/question/type/stack/samplequestions/stacklibrary/' . $relativefile;
    if (!is_readable($file)) {
        throw new moodle_exception('cannotreadfile', 'error', '', $file);
    }
    $format = new qformat_xml();
    $format->setCategory($category);
    $format->setCourse($course);
    $format->setFilename($file);
    $format->setRealfilename(basename($file));
    $format->set_display_progress(true);
    if (!$format->importpreprocess() || !$format->importprocess() || !$format->importpostprocess()) {
        throw new moodle_exception('cannotimport', 'question', '', $file);
    }
    return $format->questionids;
}

/** Import several question-library XML files into one category. */
function workshop_import_questions(array $relativefiles, stdClass $category, stdClass $course): array {
    $questionids = [];
    foreach ($relativefiles as $relativefile) {
        $questionids = array_merge($questionids, workshop_import_question($relativefile, $category, $course));
    }
    return $questionids;
}

/** Retrieve or create the top-level category in a Moodle context. */
function workshop_default_category(context $context): stdClass {
    $category = question_get_default_category($context->id, true);
    if (!$category) {
        $category = question_make_default_categories([$context]);
    }
    return $category;
}

/** Create a visible quiz module using Moodle's normal module API. */
function workshop_create_quiz(stdClass $course, string $name, string $intro): stdClass {
    global $DB;
    $moduleinfo = (object)[
        'modulename' => 'quiz',
        'module' => $DB->get_field('modules', 'id', ['name' => 'quiz'], MUST_EXIST),
        'course' => $course->id,
        'section' => 0,
        'name' => $name,
        'intro' => $intro,
        'introformat' => FORMAT_HTML,
        'visible' => 1,
        'grade' => 10,
        'questionsperpage' => 1,
        'preferredbehaviour' => 'deferredfeedback',
        'attempts' => 0,
        'attemptonlast' => 0,
        'grademethod' => 1,
        'decimalpoints' => 2,
        'questiondecimalpoints' => -1,
        'shuffleanswers' => 1,
        'shufflequestions' => 0,
        'navmethod' => 'free',
        'overduehandling' => 'autoabandon',
        'graceperiod' => 0,
        'canredoquestions' => 0,
        'timeopen' => 0,
        'timeclose' => 0,
        'timelimit' => 0,
        'password' => '',
        'quizpassword' => '',
        'subnet' => '',
        'browsersecurity' => '',
        'delay1' => 0,
        'delay2' => 0,
        'showuserpicture' => 0,
        'showblocks' => 0,
        'completionattemptsexhausted' => 0,
        'completionminattempts' => 0,
        'allowofflineattempts' => 0,
    ];
    $moduleinfo = add_moduleinfo($moduleinfo, $course);
    return get_coursemodule_from_id('quiz', $moduleinfo->coursemodule, 0, false, MUST_EXIST);
}

// The course-context bank is deliberately separate from both quizzes.
$coursecontext = context_course::instance($course->id);
$coursecategory = workshop_default_category($coursecontext);
workshop_import_questions([
    'Algebra-Refresher/09-Linear-equations/AlgMap-9-1.xml',
    'Algebra-Refresher/09-Linear-equations/AlgMap-9-4.xml',
    'Algebra-Refresher/09-Linear-equations/AlgMap-9-6.xml',
], $coursecategory, $course);

$linearcm = workshop_create_quiz($course, 'Quiz 1: Linear equations', "Questions live in this quiz's own question bank.");
$linearquiz = $DB->get_record('quiz', ['id' => $linearcm->instance], '*', MUST_EXIST);
$linearcontext = context_module::instance($linearcm->id);
$linearcategory = workshop_default_category($linearcontext);
$linearquestionids = workshop_import_questions([
    'Algebra-Refresher/09-Linear-equations/AlgMap-9-2.xml',
    'Algebra-Refresher/09-Linear-equations/AlgMap-9-3.xml',
    'Algebra-Refresher/09-Linear-equations/AlgMap-9-5.xml',
], $linearcategory, $course);
foreach ($linearquestionids as $questionid) {
    quiz_add_quiz_question($questionid, $linearquiz, 0);
}

$diffcm = workshop_create_quiz($course, 'Quiz 2: Differentiation', "Questions live in this quiz's own question bank.");
$diffquiz = $DB->get_record('quiz', ['id' => $diffcm->instance], '*', MUST_EXIST);
$diffcontext = context_module::instance($diffcm->id);
$diffcategory = workshop_default_category($diffcontext);
$diffquestionids = workshop_import_questions([
    'Calculus-Refresher/CR_Diff_01/CR-Diff-01-basic-1-b.xml',
    'Calculus-Refresher/CR_Diff_01/CR-Diff-01-basic-2-d.xml',
    'Calculus-Refresher/CR_Diff_01/CR-Diff-01-basic-3-e.xml',
], $diffcategory, $course);
foreach ($diffquestionids as $questionid) {
    quiz_add_quiz_question($questionid, $diffquiz, 0);
}

rebuild_course_cache($course->id, true);
echo "Workshop course seeded.\n";
