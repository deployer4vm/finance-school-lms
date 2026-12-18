<?php

declare(strict_types=1);

return [
    // Common
    'add' => 'Add',
    'edit' => 'Edit',
    'delete' => 'Delete',
    'save' => 'Save',
    'cancel' => 'Cancel',
    'search' => 'Search',
    'filter' => 'Filter',
    'actions' => 'Actions',
    'status' => 'Status',
    'active' => 'Active',
    'inactive' => 'Inactive',
    'all' => 'All',
    'no' => 'No.',
    'advanced_filter' => 'Advanced Filter',
    'success' => 'Success',
    'error' => 'Error',

    // Route list / form
    'fallback_routes' => 'Fallback Routes',
    'add_route' => 'Add Route',
    'edit_route' => 'Edit Route',

    // Fields
    'slug' => 'Slug',
    'handler' => 'Handler',
    'handler_type' => 'Handler Type',
    'module' => 'Module',
    'params' => 'Extra Params (JSON)',
    'is_active' => 'Active',
    'no_routes' => 'No fallback routes registered.',

    // Help text
    'slug_help' => 'URL path without leading slash, e.g. "about-us" or "blog/my-post". Use only lowercase letters, numbers, hyphens, underscores, and slashes.',
    'params_help' => 'Optional JSON object of extra parameters to inject as route parameters. Leave blank if not needed.',
    'params_invalid_json' => 'The params field must be a valid JSON object.',

    // Placeholders
    'search_placeholder' => 'Search by slug, handler, or module…',

    // Messages
    'route_created' => 'Fallback route created successfully.',
    'route_updated' => 'Fallback route updated successfully.',
    'route_deleted' => 'Fallback route deleted successfully.',
    'route_not_found' => 'Fallback route not found.',
    'status_updated' => 'Route status updated.',
    'toggle_status' => 'Toggle active status',

    // Confirmation
    'delete_route_title' => 'Delete Fallback Route',
    'delete_route_message' => 'Are you sure you want to delete the fallback route for ":slug"? This action cannot be undone.',
    'yes_delete' => 'Yes, Delete',
    'invalid_delete_token' => 'Invalid delete token.',
];
