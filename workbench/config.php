<?php
// Workshop client configuration. The token never enters the participant Git
// repository; it is supplied from the private Moodle data volume.
$moodleinstances = [
    'workshop' => getenv('GITSYNC_MOODLE_URL') ?: 'http://localhost:8080',
];
$tokenfile = '/var/moodledata/gitsync-workshop-token';
$token = [
    'workshop' => trim(file_get_contents($tokenfile)),
];
$instance = 'workshop';
$rootdirectory = '/workspace';
$manifestpath = null;
$usegit = true;
$ignorecat = null;
$useyaml = false;
$usefragments = false;
$maxcatlength = 200;
$maxqlength = 230;
$usecontinue = true;
