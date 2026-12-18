<?php

declare(strict_types=1);

return [
    'title' => 'Role Management',
    'create_title' => 'Create Role',
    'edit_title' => 'Edit Role',
    'permissions_title' => 'Role Permissions',

    'list' => [
        'title' => 'Roles',
        'create_button' => 'Create Role',
        'search_placeholder' => 'Search roles...',
        'no_results' => 'No roles found matching ":search".',
        'no_roles' => 'No roles found. Create your first role to get started.',
    ],

    'table' => [
        'role_name' => 'Role Name',
        'slug' => 'Slug',
        'level' => 'Level',
        'users' => 'Users',
        'description' => 'Description',
        'actions' => 'Actions',
    ],

    'actions' => [
        'permissions' => 'Permissions',
        'edit' => 'Edit',
        'delete' => 'Delete',
    ],

    'form' => [
        'role_information' => 'Role Information',
        'name' => 'Role Name',
        'name_placeholder' => 'Enter role name (e.g., Administrator)',
        'slug' => 'Slug',
        'slug_placeholder' => 'role-slug',
        'slug_help' => 'Lowercase letters, numbers, and dashes only. Used in code and URLs.',
        'slug_auto' => 'Auto',
        'level' => 'Level',
        'level_help' => 'Lower levels have more access. Level 0 is reserved for dev/superuser role. Recommended: 1-10 for admin roles, 11-50 for user roles.',
        'based_on' => 'Based On (Inherit Permissions)',
        'based_on_none' => 'None (Start from scratch)',
        'based_on_help' => 'Optional: Copy all permissions from an existing role as a starting point.',
        'description' => 'Description',
        'description_placeholder' => 'Enter role description (optional)',
        'access_control' => 'Access Control',
        'can_access_frontend' => 'Frontend Access',
        'can_access_frontend_help' => 'Allow users with this role to access the gamification frontend.',
        'can_access_backend' => 'Backend Access',
        'can_access_backend_help' => 'Allow users with this role to access the admin backend (/admin/).',
    ],

    'info' => [
        'hierarchy_title' => 'Role Hierarchy & Permissions',
        'hierarchy_1' => 'After creating the role, you can assign specific permissions in the permissions page',
        'hierarchy_2' => 'If you select a parent role, all its permissions will be copied to this new role',
        'hierarchy_3' => 'Lower level numbers have higher priority in the hierarchy',
        'hierarchy_4' => 'Level 0 is reserved for the dev/superuser role with full access',
        'dev_role_warning_title' => 'Dev/Superuser Role',
        'dev_role_warning_message' => 'This is a protected dev role. Only the description can be modified. The name, slug, and level are locked for security.',
        'active_role_title' => 'Active Role',
        'active_role_message' => 'This role is currently assigned to :count user(s). Changes to permissions will affect all users with this role.',
        'role_info' => 'Assigned to :count user(s).',
        'role_info_none' => 'Not assigned to any users yet.',
        'dev_access_locked' => 'The dev role always has full access. These flags are enforced by code.',
    ],

    'buttons' => [
        'create' => 'Create Role',
        'creating' => 'Creating...',
        'save' => 'Save Changes',
        'saving' => 'Saving...',
        'save_permissions' => 'Save Permissions',
        'cancel' => 'Cancel',
        'manage_permissions' => 'Manage Permissions',
    ],

    'delete' => [
        'title' => 'Delete Role',
        'message' => 'Are you sure you want to delete the role ":name"?',
        'message_with_users' => 'Are you sure you want to delete the role ":name"? This role is assigned to :count user(s).',
        'confirm' => 'Yes, Delete',
        'cancel' => 'Cancel',
    ],

    'permissions' => [
        'title' => 'Role Permissions: :name',
        'assigned_to' => 'Assigned to <strong>:count</strong> user(s).',
        'not_assigned' => 'Not assigned to any users yet.',
        'module_title' => ':module Module',
        'feature' => 'Feature',
        'select_all' => 'Select All',
        'deselect_all' => 'Deselect All',
        'create' => 'Create',
        'read' => 'Read',
        'update' => 'Update',
        'delete' => 'Delete',
        'no_modules' => 'No modules with ACL definitions found. Please add ACL definitions to your modules.',
    ],

    'messages' => [
        'created' => 'Role ":name" has been created successfully.',
        'updated' => 'Role ":name" has been updated successfully.',
        'deleted' => 'Role ":name" has been deleted successfully.',
        'permissions_updated' => 'Permissions for role ":name" have been updated successfully.',
        'error' => 'An error occurred. Please try again.',
        'permission_denied' => 'You do not have permission to :action.',
        'no_permission_manage' => 'You do not have permission to manage roles.',
        'no_permission_create' => 'You do not have permission to create roles.',
        'no_permission_edit' => 'You do not have permission to edit this role.',
        'no_permission_delete' => 'You do not have permission to delete this role.',
        'no_permission_permissions' => 'You do not have permission to manage permissions for this role.',
        'invalid_delete_token' => 'Invalid delete token. Please refresh the page.',
    ],

    'validation' => [
        'slug_regex' => 'The slug may only contain lowercase letters, numbers, and dashes.',
        'slug_unique' => 'This slug is already in use.',
        'level_min' => 'Level must be at least 1 (level 0 is reserved for dev role).',
        'level_dev' => 'Cannot change level of dev/superuser role.',
        'based_on_self' => 'A role cannot be based on itself.',
    ],

    'errors' => [
        'cannot_delete_dev' => 'Dev/superuser role cannot be deleted.',
        'cannot_delete_has_users' => 'Cannot delete role with :count assigned user(s). Please reassign users first.',
        'cannot_delete_has_dependents' => 'Cannot delete role that :count other role(s) are based on.',
        'role_not_found' => 'Role not found.',
        'user_not_found' => 'User not found.',
    ],
];
