<?php
declare(strict_types=1);

/**
 * route => [method, access, handler]
 * access: 'public' (anyone), 'guest' (signed out only), 'auth' (any signed-in user), or a role name.
 * Anything not listed here does not exist. Roles are checked in public/index.php before the handler runs.
 */
return [
    '' => ['GET', 'public', 'page_landing'],
    'find' => ['GET', 'public', 'page_find'],
    'lot' => ['GET', 'public', 'page_lot'],
    'login' => ['GET', 'guest', 'page_login'],
    'login/submit' => ['POST', 'guest', 'do_login'],
    'register' => ['GET', 'guest', 'page_register'],
    'register/submit' => ['POST', 'guest', 'do_register'],
    'lot/report' => ['POST', 'public', 'do_lot_report'],
    'review' => ['POST', 'public', 'do_review'],
    'receipt/find' => ['GET', 'public', 'page_receipt_find'],
    'api/occupancy' => ['GET', 'public', 'api_occupancy'],

    'logout' => ['POST', 'auth', 'do_logout'],
    'role/switch' => ['POST', 'auth', 'do_switch_role'],
    'profile' => ['GET', 'auth', 'page_profile'],
    'profile/save' => ['POST', 'auth', 'do_profile_save'],
    'profile/password' => ['POST', 'auth', 'do_password'],
    'profile/notifications' => ['POST', 'auth', 'do_notification_prefs'],
    'password/change' => ['GET', 'auth', 'page_password_change'],
    'notifications' => ['GET', 'auth', 'page_notifications'],
    'notifications/open' => ['POST', 'auth', 'do_notification_open'],
    'notifications/read' => ['POST', 'auth', 'do_notifications_read'],
    'receipt' => ['GET', 'auth', 'page_receipt'],
    'document' => ['GET', 'auth', 'download_document'],

    'apply' => ['GET', 'applicant', 'page_apply'],
    'apply/submit' => ['POST', 'applicant', 'do_apply_submit'],

    'owner/businesses' => ['GET', 'owner', 'owner_businesses'],
    'owner/business' => ['GET', 'owner', 'owner_business'],
    'owner/business/new' => ['GET', 'owner', 'owner_business_new'],
    'owner/business/create' => ['POST', 'owner', 'owner_business_create'],
    'owner/business/update' => ['POST', 'owner', 'owner_business_update'],
    'owner/business/photos' => ['POST', 'owner', 'owner_photos_add'],
    'owner/business/photo' => ['POST', 'owner', 'owner_photo_action'],
    'owner/business/toggle' => ['POST', 'owner', 'owner_business_toggle'],
    'owner/business/resubmit' => ['POST', 'owner', 'owner_business_resubmit'],
    'owner/guard/assign' => ['POST', 'owner', 'owner_guard_assign'],
    'owner/guard/update' => ['POST', 'owner', 'owner_guard_update'],
    'owner/session/void' => ['POST', 'owner', 'owner_session_void'],
    'owner/export' => ['GET', 'owner', 'owner_export'],

    'guard/dashboard' => ['GET', 'guard', 'guard_dashboard'],
    'guard/entry' => ['POST', 'guard', 'guard_entry'],
    'guard/exit' => ['POST', 'guard', 'guard_exit'],
    'guard/payment' => ['POST', 'guard', 'guard_payment'],
    'guard/records' => ['GET', 'guard', 'guard_records'],

    'admin/dashboard' => ['GET', 'superadmin', 'admin_dashboard'],
    'admin/accounts' => ['GET', 'superadmin', 'admin_accounts'],
    'admin/account' => ['GET', 'superadmin', 'admin_account'],
    'admin/account/status' => ['POST', 'superadmin', 'admin_account_status'],
    'admin/account/password' => ['POST', 'superadmin', 'admin_account_password'],
    'admin/applications' => ['GET', 'superadmin', 'admin_applications'],
    'admin/application' => ['GET', 'superadmin', 'admin_application'],
    'admin/document' => ['POST', 'superadmin', 'admin_document_decide'],
    'admin/application/decide' => ['POST', 'superadmin', 'admin_application_decide'],
    'admin/businesses' => ['GET', 'superadmin', 'admin_businesses'],
    'admin/business' => ['GET', 'superadmin', 'admin_business'],
    'admin/business/decide' => ['POST', 'superadmin', 'admin_business_decide'],
    'admin/reports' => ['GET', 'superadmin', 'admin_reports'],
    'admin/report/resolve' => ['POST', 'superadmin', 'admin_report_resolve'],
    'admin/monitoring' => ['GET', 'superadmin', 'admin_monitoring'],
];
