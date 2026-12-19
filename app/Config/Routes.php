<?php
use CodeIgniter\Router\RouteCollection;
/** @var RouteCollection $routes */
// ==========================================
// Landing Page
// ==========================================
$routes->get('/', 'Pages\LandingPageController::index');
// ==========================================
// Authentication Routes
// ==========================================
$routes->group('auth', static function ($routes) {
    $routes->get('login', 'AuthController::loginPage');
    $routes->post('login', 'AuthController::login');
    $routes->get('forgot-password', 'AuthController::forgotPasswordPage');
    $routes->post('forgot-password', 'AuthController::sendPasswordResetLink', ['filter' => 'csrf']);
    $routes->get('reset-password', 'AuthController::resetPasswordPage');
    $routes->post('reset-password', 'AuthController::resetPassword', ['filter' => 'csrf']);
    $routes->get('register', 'AuthController::registerPage');
    $routes->post('register', 'AuthController::register');
    $routes->get('username-available', 'AuthController::usernameAvailable');
    $routes->get('logout', 'AuthController::logout');
});
// ==========================================
// User Routes (Logged-in user)
// ==========================================
$routes->group('user', ['filter' => 'auth'], static function ($routes) {
    $routes->get('dashboard', 'UserController::dashboard');
    $routes->get('history', 'UserController::history');
    $routes->get('profile', 'UserController::profile');
    $routes->put('profile', 'UserController::updateProfile');
});
// ==========================================
// Cafe Routes
// ==========================================
$routes->group('cafe', static function ($routes) {
    $routes->get('register', 'CafeController::registerPage');
    $routes->post('register', 'CafeController::register');
    $routes->get('list', 'CafeController::getActiveCafes');
    $routes->get('detail/(:num)', 'CafeController::getCafeDetail/$1');
    $routes->put('update/(:num)', 'CafeController::updateCafe/$1');
});
// ==========================================
// Song Request Routes
// ==========================================
$routes->group('song-request', static function ($routes) {
    $routes->get('request', 'SongRequestController::requestPage');
    $routes->post('create', 'SongRequestController::createRequest');
    $routes->get('search', 'SongRequestController::searchSongs');
    $routes->get('queue/(:num)', 'SongRequestController::getQueue/$1');
    $routes->get('history', 'SongRequestController::getUserHistory');
    $routes->get('detail/(:num)', 'SongRequestController::getRequestDetails/$1');
    $routes->delete('cancel/(:num)', 'SongRequestController::cancelRequest/$1');
    $routes->get('api/v1/spotify/search', '\App\Controllers\API\SongController::searchSpotify');
    // Queue Webhooks (Real-time)
    $routes->get('webhook/queue/(:num)', 'SongRequestController::queueWebhook/$1');
    $routes->get('webhook/next-to-play/(:num)', 'SongRequestController::getNextToPlay/$1');
    $routes->post('webhook/mark-playing/(:num)', 'SongRequestController::markAsPlaying/$1');
    $routes->post('webhook/mark-done/(:num)', 'SongRequestController::markAsDone/$1');
});
// ==========================================
// Payment Routes
// ==========================================
$routes->group('payment', static function ($routes) {
    $routes->get('checkout', 'PaymentController::paymentPage');
    $routes->post('create', 'PaymentController::createPayment');
    $routes->get('finish', 'PaymentController::finish');
    $routes->post('finish', 'PaymentController::finish', ['filter' => 'csrf']);
    $routes->get('pending', 'PaymentController::pending');
    $routes->get('error', 'PaymentController::error');
    $routes->post('webhook', 'PaymentController::webhook');
    $routes->post('demo-success', 'PaymentController::demoSuccess');
    $routes->get('status/(:num)', 'PaymentController::getPaymentStatus/$1');
    $routes->get('history/cafe/(:num)', 'PaymentController::getCafePaymentHistory/$1');
    $routes->get('daily-income/(:num)', 'PaymentController::getDailyIncome/$1');
});
// ==========================================
// Spotify OAuth Routes (Web Playback SDK)
// ==========================================
$routes->get('spotify/connect', 'SpotifyAuthController::connect');
$routes->get('spotify/callback', 'SpotifyAuthController::callback');
$routes->get('spotify/token', 'SpotifyAuthController::getToken');
$routes->get('spotify/disconnect', 'SpotifyAuthController::disconnect');
// ==========================================
// Admin Routes (Admin Cafe)
// ==========================================
$routes->group('admin', static function ($routes) {
    $routes->get('dashboard', 'AdminController::dashboard');
    $routes->get('queue', 'AdminController::getQueue');
    $routes->post('play-next', 'AdminController::playNextSong');
    $routes->post('mark-done', 'AdminController::markSongDone');
    $routes->get('withdrawals', 'AdminController::getWithdrawalHistory');
    $routes->post('withdrawals/request', 'AdminController::createWithdrawalRequest');
    $routes->get('payments', 'AdminController::getPayments');
    $routes->get('requests', 'AdminController::getRequestHistory');
    $routes->get('dashboard-stats', 'AdminController::getDashboardStats');
    $routes->get('finance/summary', 'AdminController::getFinanceSummary');
});
$routes->get('(:segment)/admin', 'AdminController::dashboard/$1');
// ==========================================
// Superadmin Device Verification (no device-trust filter needed)
// Hanya butuh session login superadmin, bukan device trust
// ==========================================
$routes->get('superadmin/verify-device', 'SuperadminDeviceController::verifyDevicePage', ['filter' => 'auth']);
$routes->post('superadmin/send-otp',      'SuperadminDeviceController::sendOtp',         ['filter' => 'auth']);
$routes->post('superadmin/verify-otp',    'SuperadminDeviceController::verifyOtp',       ['filter' => 'auth']);
$routes->post('superadmin/revoke-devices','SuperadminDeviceController::revokeAllDevices',['filter' => 'superadmin']);
// ==========================================
// Superadmin Routes (dilindungi SuperadminFilter: cek login + role + device trust)
// ==========================================
$routes->group('superadmin', ['filter' => 'superadmin'], static function ($routes) {
    $routes->get('dashboard', 'SuperadminController::dashboard');
    $routes->get('cafes-pending', 'SuperadminController::getPendingCafes');
    $routes->post('cafe-approve', 'SuperadminController::approveCafe');
    $routes->post('cafe-reject', 'SuperadminController::rejectCafe');
    $routes->get('withdrawals-pending', 'SuperadminController::getPendingWithdrawals');
    $routes->get('withdrawals', 'SuperadminController::getWithdrawals');
    $routes->get('withdrawals/(:num)', 'SuperadminController::getWithdrawalDetail/$1');
    $routes->post('withdrawal-approve', 'SuperadminController::approveWithdrawal');
    $routes->post('withdrawal-reject', 'SuperadminController::rejectWithdrawal');
    $routes->post('withdrawal-process', 'SuperadminController::markWithdrawalProcessing');
    $routes->post('withdrawal-complete', 'SuperadminController::completeWithdrawal');
    $routes->post('withdrawal-fail', 'SuperadminController::failWithdrawal');
    $routes->post('withdrawal-paid', 'SuperadminController::markWithdrawalPaid'); // deprecated
    $routes->get('transactions', 'SuperadminController::getAllTransactions');
    $routes->get('cafes', 'SuperadminController::getAllCafes');
    $routes->get('available-admins', 'SuperadminController::getAvailableAdmins');
    $routes->post('cafe-create', 'SuperadminController::createCafe');
    $routes->post('cafe-toggle-active', 'SuperadminController::toggleCafeActive');
    // Edit & hapus kafe
    $routes->get('cafes/(:num)', 'SuperadminController::getCafeDetail/$1');
    $routes->post('cafe-update/(:num)', 'SuperadminController::updateCafe/$1');
    $routes->post('cafe-delete', 'SuperadminController::deleteCafe');
    // Kelola User & Kelola Superadmin (khusus Grant Superadmin ID 1, dicek di controller)
    $routes->get('users', 'SuperadminUserController::index');
    $routes->post('user-delete', 'SuperadminUserController::delete');
    $routes->get('superadmins', 'SuperadminUserController::superadmins');
    $routes->post('superadmin-create', 'SuperadminUserController::createSuperadmin');
    $routes->post('superadmin-delete', 'SuperadminUserController::deleteSuperadmin');
});
// ==========================================
// API Routes (untuk mobile app, future)
// ==========================================
$routes->group('api', static function ($routes) {
    $routes->group('v1', static function ($routes) {
        // Auth endpoints
        $routes->post('auth/register', 'API\AuthController::register');
        $routes->post('auth/login', 'API\AuthController::login');
        $routes->get('auth/username-available', 'AuthController::usernameAvailable');
        $routes->post('fcm/token', 'API\FcmDeviceController::register');
        // Public endpoints - Spotify
        $routes->get('songs/search', 'API\SongController::search');
        $routes->get('songs/popular', 'API\SongController::popular');
        $routes->get('songs/(:num)', 'API\SongController::show/$1');
        $routes->get('spotify/track/(:segment)', 'API\SongController::getTrackDetail/$1');
        // Public endpoints - Cafes
        $routes->get('cafes', 'API\CafeController::index');
        $routes->get('cafes/(:num)', 'API\CafeController::show/$1');
        $routes->post('cafes/(:num)/aggregate', 'API\CafeController::toggleAggregate/$1');
        $routes->put('cafes/(:num)/aggregate', 'API\CafeController::toggleAggregate/$1');
        // Protected endpoints (require auth token)
        $routes->post('song-request/create', 'API\SongRequestController::create');
        $routes->get('user/requests', 'API\SongRequestController::getUserRequests');
        // Superadmin endpoints (require auth token)
        $routes->get('superadmin/cafes/pending', 'API\CafeController::getPendingCafes');
        $routes->post('superadmin/cafes/approve', 'API\CafeController::approveCafe');
        $routes->post('superadmin/cafes/reject', 'API\CafeController::rejectCafe');
    });
});
$routes->get('(:segment)', 'SongRequestController::requestPage/$1');
