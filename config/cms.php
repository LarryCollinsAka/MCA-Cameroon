<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Seed publication status
    |--------------------------------------------------------------------------
    |
    | Status given to the placeholder content created by CmsFoundationSeeder.
    | Null means: "published" in local and testing environments so the design
    | can be reviewed, and "draft" everywhere else so that nothing unverified
    | is ever shown on a real site until the institution approves it.
    |
    | Allowed values: draft, in_review, approved, published.
    |
    */

    'seed_status' => env('CMS_SEED_STATUS'),

];
