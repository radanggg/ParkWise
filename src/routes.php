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
    // A business's full details as a profile, fetched into a pop-up on Find Parking (no page change).
    'lot/profile' => ['GET', 'public', 'lot_profile'],
    'login' => ['GET', 'guest', 'page_login'],
    'login/submit' => ['POST', 'guest', 'do_login'],
    // Owners start as customers (Become an Owner); the old Register Your Business address leads to sign-up.
    'register' => ['GET', 'public', 'page_register'],
    // Guards sign in at the gate with the business and their name.
    'gate/signin' => ['POST', 'guest', 'do_guard_login'],
    'signup' => ['GET', 'guest', 'page_signup'],
    'signup/submit' => ['POST', 'guest', 'do_signup'],
    // Email codes: confirming a new account's email, and resetting a forgotten password.
    'verify' => ['GET', 'guest', 'page_verify'],
    'verify/submit' => ['POST', 'guest', 'do_verify'],
    'verify/resend' => ['POST', 'guest', 'do_verify_resend'],
    'password/forgot' => ['GET', 'guest', 'page_forgot'],
    'password/forgot/send' => ['POST', 'guest', 'do_forgot'],
    'password/reset' => ['GET', 'guest', 'page_reset'],
    'password/reset/submit' => ['POST', 'guest', 'do_reset'],
    'lot/report' => ['POST', 'public', 'do_lot_report'],
    'review' => ['POST', 'public', 'do_review'],
    'receipt/find' => ['GET', 'public', 'page_receipt_find'],
    'terms' => ['GET', 'public', 'page_terms'],
    'api/occupancy' => ['GET', 'public', 'api_occupancy'],

    'logout' => ['POST', 'auth', 'do_logout'],
    'role/switch' => ['POST', 'auth', 'do_switch_role'],
    // View Profile (account menu) shows the account; Settings (sidebar) changes it.
    'profile' => ['GET', 'auth', 'page_profile'],
    'settings' => ['GET', 'auth', 'page_settings'],
    'profile/save' => ['POST', 'auth', 'do_profile_save'],
    'profile/password' => ['POST', 'auth', 'do_password'],
    'profile/deactivate' => ['POST', 'auth', 'do_deactivate'],
    'profile/name-request' => ['POST', 'auth', 'do_name_request'],
    'profile/name-request/cancel' => ['POST', 'auth', 'do_name_request_cancel'],
    'profile/notifications' => ['POST', 'auth', 'do_notification_prefs'],
    'profile/identity' => ['POST', 'auth', 'do_identity_save'],
    'password/change' => ['GET', 'auth', 'page_password_change'],
    'notifications/open' => ['POST', 'auth', 'do_notification_open'],
    'notifications/read' => ['POST', 'auth', 'do_notifications_read'],
    'receipt' => ['GET', 'auth', 'page_receipt'],
    'document' => ['GET', 'auth', 'download_document'],
    'photo' => ['GET', 'auth', 'person_photo'],

    // Saved parking of a customer account; JSON for the heart buttons. Guests keep saved parking in the browser.
    'api/saved' => ['POST', 'auth', 'api_saved'],
    'api/saved/import' => ['POST', 'auth', 'api_saved_import'],

    'customer/dashboard' => ['GET', 'customer', 'customer_dashboard'],
    'customer/favorites' => ['GET', 'customer', 'customer_favorites'],
    'customer/vehicles' => ['GET', 'customer', 'customer_vehicles_page'],
    'customer/vehicle/add' => ['POST', 'customer', 'customer_vehicle_add'],
    'customer/vehicle/register' => ['POST', 'customer', 'customer_vehicle_register'],
    'customer/vehicle/default' => ['POST', 'customer', 'customer_vehicle_default'],
    'customer/vehicle/delete' => ['POST', 'customer', 'customer_vehicle_delete'],
    // Parking History is part of My Vehicles; old links lead there.
    'customer/history' => ['GET', 'customer', 'customer_history'],
    'customer/reviews' => ['GET', 'customer', 'customer_reviews'],
    'customer/review' => ['POST', 'customer', 'customer_review_save'],
    'reserve' => ['GET', 'customer', 'page_reserve'],
    'reserve/submit' => ['POST', 'customer', 'do_reserve'],
    'customer/reservations' => ['GET', 'customer', 'customer_reservations'],
    'customer/reservation' => ['GET', 'customer', 'customer_reservation'],
    'customer/reservation/cancel' => ['POST', 'customer', 'customer_reservation_cancel'],
    'customer/reservation/extend' => ['POST', 'customer', 'customer_reservation_extend'],

    // Applicants (Register Your Business) and customers (Become an Owner). The handler checks the role.
    'apply' => ['GET', 'auth', 'page_apply'],
    'apply/submit' => ['POST', 'auth', 'do_apply_submit'],

    'owner/businesses' => ['GET', 'owner', 'owner_businesses'],
    'owner/business' => ['GET', 'owner', 'owner_business'],
    'owner/business/new' => ['GET', 'owner', 'owner_business_new'],
    'owner/business/create' => ['POST', 'owner', 'owner_business_create'],
    'owner/business/update' => ['POST', 'owner', 'owner_business_update'],
    'owner/business/photos' => ['POST', 'owner', 'owner_photos_add'],
    'owner/business/photo' => ['POST', 'owner', 'owner_photo_action'],
    'owner/business/toggle' => ['POST', 'owner', 'owner_business_toggle'],
    'owner/business/resubmit' => ['POST', 'owner', 'owner_business_resubmit'],
    'owner/business/document' => ['POST', 'owner', 'owner_document_upload'],
    'owner/guard/assign' => ['POST', 'owner', 'owner_guard_assign'],
    'owner/guard/update' => ['POST', 'owner', 'owner_guard_update'],
    'owner/session/void' => ['POST', 'owner', 'owner_session_void'],
    'owner/export' => ['GET', 'owner', 'owner_export'],

    'guard/dashboard' => ['GET', 'guard', 'guard_dashboard'],
    'guard/photo' => ['GET', 'guard', 'guard_photo'],
    'guard/photo/save' => ['POST', 'guard', 'guard_photo_save'],
    'guard/entry' => ['POST', 'guard', 'guard_entry'],
    'guard/exit' => ['POST', 'guard', 'guard_exit'],
    'guard/payment' => ['POST', 'guard', 'guard_payment'],
    'guard/reservation/confirm' => ['POST', 'guard', 'guard_reservation_confirm'],
    'guard/records' => ['GET', 'guard', 'guard_records'],

    'admin/dashboard' => ['GET', 'superadmin', 'admin_dashboard'],
    'admin/accounts' => ['GET', 'superadmin', 'admin_accounts'],
    'admin/account' => ['GET', 'superadmin', 'admin_account'],
    'admin/account/status' => ['POST', 'superadmin', 'admin_account_status'],
    'admin/account/password' => ['POST', 'superadmin', 'admin_account_password'],
    'admin/account/identity' => ['POST', 'superadmin', 'admin_identity_decide'],
    'admin/vehicles' => ['GET', 'superadmin', 'admin_vehicles'],
    'admin/vehicle/decide' => ['POST', 'superadmin', 'admin_vehicle_decide'],
    'admin/names' => ['GET', 'superadmin', 'admin_names'],
    'admin/name/decide' => ['POST', 'superadmin', 'admin_name_decide'],
    'admin/applications' => ['GET', 'superadmin', 'admin_applications'],
    'admin/application' => ['GET', 'superadmin', 'admin_application'],
    'admin/application/decide' => ['POST', 'superadmin', 'admin_application_decide'],
    'admin/businesses' => ['GET', 'superadmin', 'admin_businesses'],
    'admin/business' => ['GET', 'superadmin', 'admin_business'],
    'admin/business/decide' => ['POST', 'superadmin', 'admin_business_decide'],
    'admin/business/document' => ['POST', 'superadmin', 'admin_lot_document_decide'],
    'admin/reports' => ['GET', 'superadmin', 'admin_reports'],
    'admin/report/resolve' => ['POST', 'superadmin', 'admin_report_resolve'],
    'admin/monitoring' => ['GET', 'superadmin', 'admin_monitoring'],
];
