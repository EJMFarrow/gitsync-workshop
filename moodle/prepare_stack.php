#!/usr/bin/env php
<?php
// Initialise STACK's generated Maxima configuration before importing question
// library XML. A fresh Maxima process can be slow on a workshop laptop, so the
// initialisation timeout is intentionally generous.
define('CLI_SCRIPT', true);

require('/var/www/html/config.php');
require_once($CFG->dirroot . '/question/type/stack/locallib.php');
require_once($CFG->dirroot . '/question/type/stack/stack/cas/installhelper.class.php');

set_config('castimeout', 100, 'qtype_stack');
stack_cas_configuration::create_maximalocal();
echo "STACK Maxima configuration created.\n";
