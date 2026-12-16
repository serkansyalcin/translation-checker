<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Default language
    |--------------------------------------------------------------------------
    | Every other language is compared against this one.
    */
    'default_language' => 'en',

    /*
    |--------------------------------------------------------------------------
    | Lang directory
    |--------------------------------------------------------------------------
    | Leave null to use the application's lang path.
    */
    'lang_path' => null,

    /*
    |--------------------------------------------------------------------------
    | Checks
    |--------------------------------------------------------------------------
    | Checks run by default: missing, extra, empty, untranslated, placeholders,
    | unused or all (every check except "unused").
    */
    'checks' => ['missing'],

    /*
    |--------------------------------------------------------------------------
    | Languages
    |--------------------------------------------------------------------------
    | Only check these languages. Leave empty to check all of them.
    */
    'languages' => [],

    /*
    |--------------------------------------------------------------------------
    | Package overrides
    |--------------------------------------------------------------------------
    | Also check lang/vendor/{package} files.
    */
    'vendor' => true,

    /*
    |--------------------------------------------------------------------------
    | Unused keys
    |--------------------------------------------------------------------------
    | "scan" lists the directories searched for translation calls (relative to
    | the project root). "ignore" lists key patterns the unused check skips,
    | e.g. 'messages.*'. They are added to the framework groups that are always
    | skipped (validation, auth, passwords, pagination).
    */
    'scan' => ['app', 'resources', 'routes', 'config', 'modules'],

    'ignore' => [],

];
