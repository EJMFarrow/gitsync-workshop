#!/usr/bin/env php
<?php
// Recreate Moodle's non-secret connection configuration when a Compose
// container is replaced while its MariaDB volume is retained.
$required = [
    'MOODLE_WWWROOT', 'MOODLE_DB_HOST', 'MOODLE_DB_NAME', 'MOODLE_DB_USER',
    'MOODLE_DB_PASSWORD',
];
foreach ($required as $name) {
    if (getenv($name) === false || getenv($name) === '') {
        fwrite(STDERR, "Missing $name\n");
        exit(1);
    }
}
$config = "<?php\n\n";
$config .= "unset(\$CFG);\nglobal \$CFG;\n\$CFG = new stdClass();\n\n";
foreach ([
    'dbtype' => 'mariadb',
    'dblibrary' => 'native',
    'dbhost' => getenv('MOODLE_DB_HOST'),
    'dbname' => getenv('MOODLE_DB_NAME'),
    'dbuser' => getenv('MOODLE_DB_USER'),
    'dbpass' => getenv('MOODLE_DB_PASSWORD'),
    'prefix' => 'mdl_',
] as $key => $value) {
    $config .= "\$CFG->$key = " . var_export($value, true) . ";\n";
}
$config .= "\$CFG->dboptions = ['dbpersist' => 0, 'dbport' => '', 'dbsocket' => '', 'dbcollation' => 'utf8mb4_unicode_ci'];\n";
$config .= "\$CFG->wwwroot = " . var_export(getenv('MOODLE_WWWROOT'), true) . ";\n";
$config .= "\$CFG->dataroot = '/var/moodledata';\n\$CFG->admin = 'admin';\n";
$config .= "\$CFG->directorypermissions = 02777;\n\nrequire_once(__DIR__ . '/lib/setup.php');\n";
file_put_contents('/var/www/html/config.php', $config);
chmod('/var/www/html/config.php', 0644);
