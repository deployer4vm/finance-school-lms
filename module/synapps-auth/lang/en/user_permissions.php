<?php

declare(strict_types=1);

return [
    'title' => 'Direct Permissions: :name',

    'permissions' => [
        'assigned_note' => 'These permissions apply directly to :name, in addition to any roles assigned.',
        'module_title' => ':module Module',
        'feature' => 'Feature',
        'mode' => 'Mode',
        'expires' => 'Expires',
        'allow' => 'Allow',
        'deny' => 'Deny',
        'create' => 'Create',
        'read' => 'Read',
        'update' => 'Update',
        'delete' => 'Delete',
        'no_modules' => 'No modules with ACL definitions found. Please add ACL definitions to your modules.',
    ],

    'buttons' => [
        'save' => 'Save Permissions',
        'saving' => 'Saving...',
        'cancel' => 'Cancel',
        'manage_permissions' => 'Direct Permissions',
    ],

    'messages' => [
        'updated' => 'Direct permissions for ":name" have been updated successfully.',
        'no_permission' => 'You do not have permission to manage direct permissions for this user.',
    ],
];
