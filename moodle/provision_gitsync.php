#!/usr/bin/env php
<?php
// Provisions a workshop-only web-service identity for the client-side GitSync
// scripts. It is deliberately idempotent.
define('CLI_SCRIPT', true);

require('/var/www/html/config.php');
require_once($CFG->dirroot . '/user/lib.php');
require_once($CFG->dirroot . '/webservice/lib.php');
require_once($CFG->libdir . '/externallib.php');

$systemcontext = context_system::instance();
$admin = get_admin();
\core\session\manager::set_user($admin);

set_config('enablewebservices', true);
$protocols = (string)get_config('core', 'webserviceprotocols');
if (!in_array('rest', array_filter(explode(',', $protocols)), true)) {
    set_config('webserviceprotocols', trim($protocols . ',rest', ','));
}

$user = $DB->get_record('user', ['username' => 'ws-gitsync-user']);
if (!$user) {
    $user = (object)[
        'username' => 'ws-gitsync-user',
        'firstname' => 'Workshop',
        'lastname' => 'GitSync service',
        'email' => 'ws-gitsync@example.test',
        'auth' => 'manual',
        'confirmed' => 1,
        'mnethostid' => $CFG->mnet_localhost_id,
    ];
    $user->id = user_create_user($user, false, false);
}

$role = $DB->get_record('role', ['shortname' => 'ws-gitsync-role']);
if (!$role) {
    $roleid = create_role('GitSync workshop web service', 'ws-gitsync-role', 'Workshop-only GitSync API role.');
    set_role_contextlevels($roleid, [CONTEXT_SYSTEM]);
} else {
    $roleid = $role->id;
}
foreach ([
    'webservice/rest:use',
    'qbank/gitsync:exportquestions',
    'qbank/gitsync:importquestions',
    'qbank/gitsync:deletequestions',
    'qbank/gitsync:listquestions',
] as $capability) {
    assign_capability($capability, CAP_ALLOW, $roleid, $systemcontext->id, true);
}
role_assign($roleid, $user->id, $systemcontext->id);

// The workshop demonstrates all seeded contexts. This is not a production
// permission model and must not be exposed outside the local stack.
$managerroleid = $DB->get_field('role', 'id', ['shortname' => 'manager']);
if ($managerroleid) {
    role_assign($managerroleid, $user->id, $systemcontext->id);
}

$service = $DB->get_record('external_services', ['shortname' => 'qbank_gitsync_ws'], '*', MUST_EXIST);
$service->enabled = 1;
$service->uploadfiles = 1;
$DB->update_record('external_services', $service);
if (!$DB->record_exists('external_services_users', ['externalserviceid' => $service->id, 'userid' => $user->id])) {
    $DB->insert_record('external_services_users', (object)[
        'externalserviceid' => $service->id,
        'userid' => $user->id,
        'iprestriction' => null,
        'validuntil' => null,
    ]);
}

$token = $DB->get_record('external_tokens', ['externalserviceid' => $service->id, 'userid' => $user->id]);
if (!$token) {
    $tokenvalue = external_generate_token(EXTERNAL_TOKEN_PERMANENT, $service->id, $user->id, $systemcontext, 0, '');
    $token = $DB->get_record('external_tokens', ['token' => $tokenvalue], '*', MUST_EXIST);
}
file_put_contents($CFG->dataroot . '/gitsync-workshop-token', $token->token . PHP_EOL);
chmod($CFG->dataroot . '/gitsync-workshop-token', 0640);

echo "GitSync workshop web service provisioned.\n";
