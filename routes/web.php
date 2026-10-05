<?php

/*
|--------------------------------------------------------------------------
| Web Routes Master Registry
|--------------------------------------------------------------------------
|
| The application routes have been reorganized into 4 clean, intuitive sections.
| See routes/README.md for details on what each section controls.
|
| 1. Domain & Routing      -> routes/sections/domain_and_routing.php
| 2. Customer Portal       -> routes/sections/customer_portal.php
| 3. Business & Workspace  -> routes/sections/business_settings.php
| 4. Core & Root Platform  -> routes/sections/core_and_root.php
|
*/

// 1. Host resolution, custom domains, and public storefront
require __DIR__ . '/sections/domain_and_routing.php';

// 2. Customer booking engine & client self-service portal
require __DIR__ . '/sections/customer_portal.php';

// 3. Daily shop operations, staff portal, and business settings
require __DIR__ . '/sections/business_settings.php';

// 4. Platform root admin controls, health, and system configuration
require __DIR__ . '/sections/core_and_root.php';
