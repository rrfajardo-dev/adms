<?php

/*
|--------------------------------------------------------------------------
| Sidebar navigation
|--------------------------------------------------------------------------
| The single definition of every menu in the application. App\Support\Navigation\MenuBuilder reads it,
| hides what the signed-in person may not use, works out the active item from the current URL and opens
| its parents; resources/views/components/sidebar.blade.php only renders the result.
|
| To add a page, add an entry here. Nothing else needs to change.
|
| Keys of an item
|   label     Text shown in the menu (required, except for headings)
|   icon      FontAwesome classes, e.g. 'fas fa-users'        | image: path under public/ (for SVG/PNG icons)
|   route     Named route (+ optional 'params')                | url: plain URL, when there is no route
|   children  Nested items (any depth). A parent without a route only expands.
|   can       Permission name, or list of names (any one is enough)   [HR only]
|   role      Role name, or list of names (any one is enough)         [HR only]
|   active    Extra route-name patterns that also mark this item active, e.g. ['hr.positions.*']
|   heading   A section title instead of a link: ['heading' => 'Recruitment']
|   provider  Class with a static items(): array method that supplies menu items at runtime
|
| Active highlighting needs no configuration: the most specific item whose URL matches the current
| URL (exactly, or as a parent path such as /hr/applicants/5 for /hr/applicants) wins.
*/

return [

    'hr' => [
        ['label' => 'Dashboard', 'icon' => 'fas fa-tachometer-alt', 'route' => 'home'],

        ['heading' => 'Recruitment'],
        [
            'label' => 'Job Positions',
            'icon' => 'fas fa-briefcase',
            'can' => ['view job positions', 'create job positions'],
            'children' => [
                ['label' => 'All Positions', 'route' => 'hr.positions.index', 'can' => 'view job positions'],
                ['label' => 'New Position', 'route' => 'hr.positions.create', 'can' => 'create job positions'],
            ],
        ],
        ['label' => 'Applicants', 'icon' => 'fas fa-user-friends', 'route' => 'hr.applicants.index', 'can' => 'view applicants'],
        ['label' => 'Stations', 'icon' => 'fas fa-map-marker-alt', 'route' => 'hr.stations.index', 'can' => 'view stations', 'active' => ['hr.stations.*']],

        ['heading' => 'Administration'],
        [
            'label' => 'Users',
            'icon' => 'fas fa-user-shield',
            'can' => ['view user', 'create user'],
            'children' => [
                ['label' => 'New User', 'route' => 'user/new', 'can' => 'create user'],
                ['label' => 'Users List', 'route' => 'user/list', 'can' => 'view user'],
            ],
        ],
        ['label' => 'Audit Logs', 'icon' => 'fas fa-clipboard-list', 'route' => 'hr.audit-logs.index', 'can' => 'view audit logs', 'feature' => 'audit_logs', 'active' => ['hr.audit-logs.*']],
    ],

    'applicant' => [
        ['label' => 'Dashboard', 'icon' => 'fas fa-tachometer-alt', 'route' => 'applicant.dashboard'],
        ['label' => 'Personal Information', 'icon' => 'fas fa-id-card', 'route' => 'applicant.profile'],
        ['label' => 'Available Positions', 'icon' => 'fas fa-briefcase', 'route' => 'applicant.jobs.index'],
        ['label' => 'My Application', 'icon' => 'fas fa-file-signature', 'route' => 'applicant.applications.index'],
        ['label' => 'My Documents', 'icon' => 'fas fa-folder-open', 'route' => 'applicant.documents.index'],
        ['label' => 'Account Settings', 'icon' => 'fas fa-user-cog', 'route' => 'applicant.settings'],
    ],

];
