<?php

return ['routes' => [
    ['name' => 'page#index', 'url' => '/', 'verb' => 'GET'],
    ['name' => 'api#week', 'url' => '/api/week', 'verb' => 'GET'],
    ['name' => 'api#teams', 'url' => '/api/teams', 'verb' => 'GET'],
    ['name' => 'api#year', 'url' => '/api/teams/{teamId}/years/{year}', 'verb' => 'GET'],
    ['name' => 'api#setDayStatus', 'url' => '/api/teams/{teamId}/years/{year}/status', 'verb' => 'POST'],
    ['name' => 'api#create', 'url' => '/api/vacations', 'verb' => 'POST'],
    ['name' => 'api#update', 'url' => '/api/vacations/{id}', 'verb' => 'PUT'],
    ['name' => 'api#delete', 'url' => '/api/vacations/{id}', 'verb' => 'DELETE'],
    ['name' => 'api#export', 'url' => '/api/export/{format}', 'verb' => 'GET'],
    ['name' => 'demo_admin#install', 'url' => '/api/admin/demo-pack/install', 'verb' => 'POST'],
    ['name' => 'demo_admin#cleanup', 'url' => '/api/admin/demo-pack/cleanup', 'verb' => 'POST'],
    ['name' => 'admin_settings#get', 'url' => '/api/admin/settings', 'verb' => 'GET'],
    ['name' => 'admin_settings#save', 'url' => '/api/admin/settings', 'verb' => 'POST'],
    ['name' => 'temporary_admin_access#status', 'url' => '/api/admin/full-access', 'verb' => 'GET'],
    ['name' => 'temporary_admin_access#activate', 'url' => '/api/admin/full-access', 'verb' => 'POST'],
    ['name' => 'temporary_admin_access#revoke', 'url' => '/api/admin/full-access/{targetUid}', 'verb' => 'DELETE'],
]];
