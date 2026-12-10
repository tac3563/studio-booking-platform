<?php

return [

    /*
    | One-click logins as the seeded demo owner, instructor and member. Only for a public
    | demo: anyone can then sign in as those accounts without a password.
    */
    'logins' => (bool) env('DEMO_LOGINS', false),

];
