<?php

return [
    'routes' => [
        ['name' => 'page#index', 'url' => '/', 'verb' => 'GET'],

        ['name' => 'api#state', 'url' => '/api/state', 'verb' => 'GET'],
        ['name' => 'api#updateSettings', 'url' => '/api/settings', 'verb' => 'POST'],
        ['name' => 'api#legislature', 'url' => '/api/legislature', 'verb' => 'GET'],
        ['name' => 'api#saveLegislature', 'url' => '/api/legislature', 'verb' => 'POST'],
        ['name' => 'api#activateLegislature', 'url' => '/api/legislature/{legislatureId}/activate', 'verb' => 'POST'],
        ['name' => 'api#absenceSuggestions', 'url' => '/api/meetings/{meetingId}/absences', 'verb' => 'GET'],
        ['name' => 'api#monatsgespraech', 'url' => '/api/meetings/{meetingId}/monatsgespraech', 'verb' => 'GET'],
        ['name' => 'api#monatsgespraechMog', 'url' => '/api/meetings/{meetingId}/monatsgespraech/mog', 'verb' => 'POST'],
        ['name' => 'api#saveConfirmedAbsences', 'url' => '/api/meetings/{meetingId}/absences', 'verb' => 'POST'],
        ['name' => 'api#createMeeting', 'url' => '/api/meetings', 'verb' => 'POST'],
        ['name' => 'api#planNextRegularMeeting', 'url' => '/api/meetings/next-regular', 'verb' => 'POST'],
        ['name' => 'api#deleteMeeting', 'url' => '/api/meetings/{meetingId}/delete', 'verb' => 'POST'],
        ['name' => 'api#addTop', 'url' => '/api/meetings/{meetingId}/tops', 'verb' => 'POST'],
        ['name' => 'api#moveTop', 'url' => '/api/meetings/{meetingId}/tops/{topId}/move', 'verb' => 'POST'],
        ['name' => 'api#changeTopDepth', 'url' => '/api/meetings/{meetingId}/tops/{topId}/depth', 'verb' => 'POST'],
        ['name' => 'api#updateTopSubject', 'url' => '/api/meetings/{meetingId}/tops/{topId}/subject', 'verb' => 'POST'],
        ['name' => 'api#deleteTop', 'url' => '/api/meetings/{meetingId}/tops/{topId}/delete', 'verb' => 'POST'],
        ['name' => 'api#addProtocolBlock', 'url' => '/api/meetings/{meetingId}/tops/{topId}/protocol-blocks', 'verb' => 'POST'],
        ['name' => 'api#updateProtocolBlock', 'url' => '/api/meetings/{meetingId}/tops/{topId}/protocol-blocks/{blockId}', 'verb' => 'POST'],

        ['name' => 'api#generateInvitation', 'url' => '/api/meetings/{meetingId}/invitation', 'verb' => 'POST'],
        ['name' => 'api#prepareProtocol', 'url' => '/api/meetings/{meetingId}/protocol/prepare', 'verb' => 'POST'],
        ['name' => 'api#generateProtocol', 'url' => '/api/meetings/{meetingId}/protocol', 'verb' => 'POST'],
        ['name' => 'api#generateResolutions', 'url' => '/api/meetings/{meetingId}/resolutions', 'verb' => 'POST'],

        ['name' => 'api#seedDemo', 'url' => '/api/demo', 'verb' => 'POST'],

        ['name' => 'demo_admin#install', 'url' => '/api/admin/demo-pack/install', 'verb' => 'POST'],
        ['name' => 'demo_admin#cleanup', 'url' => '/api/admin/demo-pack/cleanup', 'verb' => 'POST'],
        ['name' => 'temporary_admin_access#status', 'url' => '/api/admin/full-access', 'verb' => 'GET'],
        ['name' => 'temporary_admin_access#activate', 'url' => '/api/admin/full-access', 'verb' => 'POST'],
        ['name' => 'temporary_admin_access#revoke', 'url' => '/api/admin/full-access/{targetUid}', 'verb' => 'DELETE'],
        ['name' => 'br_dpo_assignment#state', 'url' => '/api/permissions/br-dpo', 'verb' => 'GET'],
        ['name' => 'br_dpo_assignment#save', 'url' => '/api/permissions/br-dpo', 'verb' => 'POST'],
        ['name' => 'document_configuration#state', 'url' => '/api/admin/document-configuration', 'verb' => 'GET'],
        ['name' => 'document_configuration#template', 'url' => '/api/admin/document-configuration/templates/{templateKey}/{version}', 'verb' => 'GET'],
        ['name' => 'document_configuration#saveOrganization', 'url' => '/api/admin/document-configuration/organization', 'verb' => 'POST'],
        ['name' => 'document_configuration#saveDraft', 'url' => '/api/admin/document-configuration/templates/{templateKey}/draft', 'verb' => 'POST'],
        ['name' => 'document_configuration#preview', 'url' => '/api/admin/document-configuration/templates/{templateKey}/preview', 'verb' => 'POST'],
        ['name' => 'document_configuration#approve', 'url' => '/api/admin/document-configuration/templates/{templateKey}/{version}/approve', 'verb' => 'POST'],
    ],
];
