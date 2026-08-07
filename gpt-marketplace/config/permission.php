<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Permission Models
    |--------------------------------------------------------------------------
    |
    | When using the "Spatie" permission package, you may need to customize
    | the models used for permissions and roles.
    |
    */

    'models' => [

        'permission' => Spatie\Permission\Models\Permission::class,
        'role' => Spatie\Permission\Models\Role::class,

    ],

    /*
    |--------------------------------------------------------------------------
    | Permission Table Names
    |--------------------------------------------------------------------------
    */

    'table_names' => [

        'roles' => 'roles',
        'permissions' => 'permissions',
        'model_has_permissions' => 'model_has_permissions',
        'model_has_roles' => 'model_has_roles',
        'role_has_permissions' => 'role_has_permissions',
    ],

    /*
    |--------------------------------------------------------------------------
    | Cache Settings
    |--------------------------------------------------------------------------
    | Crucial for Hostinger Shared Hosting performance
    */

    'cache' => [
        'expiration_time' => \DateInterval::createFromDateString('24 hours'),
        'key' => 'spatie.permission.cache',
        'store' => 'default',
    ],

    /*
    |--------------------------------------------------------------------------
    | Register Permissions Check
    |--------------------------------------------------------------------------
    */

    'register_permission_check_method' => true,

    /*
    |--------------------------------------------------------------------------
    | Display Name in Route
    |--------------------------------------------------------------------------
    */

    'display_name_in_route' => false,

    /*
    |--------------------------------------------------------------------------
    | Use Class Based Permissions
    |--------------------------------------------------------------------------
    */

    'use_class_based_permissions' => false,

    /*
    |--------------------------------------------------------------------------
    | Team Mode
    |--------------------------------------------------------------------------
    */

    'teams' => false,

    /*
    |--------------------------------------------------------------------------
    | Passport Client Credentials Grant
    |--------------------------------------------------------------------------
    */

    'enable_wildcard_permission' => false,

];
