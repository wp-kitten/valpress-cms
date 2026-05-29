<?php

use App\Http\Controllers\Admin\CategoryController;
use App\Http\Controllers\Admin\CommentController;
use App\Http\Controllers\Admin\DashboardController;
use App\Http\Controllers\Admin\MediaController;
use App\Http\Controllers\Admin\MenuController;
use App\Http\Controllers\Admin\PluginController;
use App\Http\Controllers\Admin\PostController;
use App\Http\Controllers\Admin\RoleController;
use App\Http\Controllers\Admin\SecuritySettingsController;
use App\Http\Controllers\Admin\SiteHealthController;
use App\Http\Controllers\Admin\SettingsController;
use App\Http\Controllers\Admin\SettingsImportExportController;
use App\Http\Controllers\Admin\TagController;
use App\Http\Controllers\Admin\ThemeController;
use App\Http\Controllers\Admin\UpdateController;
use App\Http\Controllers\Admin\UpdateLogController;
use App\Http\Controllers\Admin\UserController;
use App\Http\Controllers\Auth\ForgotPasswordController;
use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\Auth\RegisterController;
use App\Http\Controllers\Auth\ResetPasswordController;
use App\Http\Controllers\Frontend\CommentController as FrontendCommentController;
use App\Http\Controllers\Frontend\UnderMaintenanceController;
use Illuminate\Support\Facades\Route;

//#! Under Maintenance route
Route::any( "maintenance", [ UnderMaintenanceController::class, "maintenance" ] )
    ->withoutMiddleware( [ App\Http\Middleware\CheckForMaintenance::class ] )
    ->name( "app.maintenance" );

// Frontend Comment Route
Route::post( 'comments/{post}', [ FrontendCommentController::class, 'store' ] )->name( 'comments.store' );

// Authentication Routes
Route::get( 'login', [ LoginController::class, 'showLoginForm' ] )->name( 'login' );
Route::post( 'login', [ LoginController::class, 'login' ] );
Route::post( 'logout', [ LoginController::class, 'logout' ] )->name( 'logout' );

Route::get( 'register', [ RegisterController::class, 'showRegistrationForm' ] )->name( 'register' );
Route::post( 'register', [ RegisterController::class, 'register' ] );

Route::get( 'password/reset', [ ForgotPasswordController::class, 'showLinkRequestForm' ] )->name( 'password.request' );
Route::post( 'password/email', [ ForgotPasswordController::class, 'sendResetLinkEmail' ] )->name( 'password.email' );
Route::get( 'password/reset/{token}', [ ResetPasswordController::class, 'showResetForm' ] )->name( 'password.reset' );
Route::post( 'password/reset', [ ResetPasswordController::class, 'reset' ] )->name( 'password.update' );

Route::prefix( 'admin' )->middleware( [ 'auth' ] )->group( function () {
    Route::get( '/', [ DashboardController::class, 'index' ] )->name( 'admin.dashboard' );
    Route::post( '/dashboard/save-widgets-order', [ DashboardController::class, 'saveWidgetsOrder' ] )->name( 'admin.dashboard.save_widgets_order' );
    Route::get( '/render-menu', [ DashboardController::class, 'renderMenu' ] )->name( 'admin.render_menu' );

    Route::prefix( 'site-health' )->middleware( 'administrator' )->name( 'admin.site_health.' )->group( function () {
        Route::get( '/', [ SiteHealthController::class, 'index' ] )->name( 'index' );
        Route::post( '/run', [ SiteHealthController::class, 'run' ] )->name( 'run' );
        Route::delete( '/issues/{issue}', [ SiteHealthController::class, 'markFixed' ] )->name( 'mark_fixed' );
    } );

    Route::prefix( 'posts' )->middleware( 'permission:edit_posts' )->group( function () {
        Route::get( '/', [ PostController::class, 'index' ] )->name( 'admin.posts.index' );
        Route::get( '/create', [ PostController::class, 'create' ] )->name( 'admin.posts.create' );
        Route::get( '/edit/{id}', [ PostController::class, 'edit' ] )->name( 'admin.posts.edit' );
        Route::post( '/store', [ PostController::class, 'store' ] )->name( 'admin.posts.store' );
        Route::post( '/autosave', [ PostController::class, 'autosave' ] )->name( 'admin.posts.autosave' );
        Route::post( '/bulk', [ PostController::class, 'bulk' ] )->name( 'admin.posts.bulk' );
        Route::delete( '/bulk', [ PostController::class, 'bulk' ] ); // Support DELETE method for bulk too
        Route::delete( '/{id}', [ PostController::class, 'destroy' ] )->name( 'admin.posts.destroy' );
    } );

    Route::prefix( 'updates' )->middleware( 'permission:manage_options' )->group( function () {
        Route::get( '/', [ UpdateController::class, 'index' ] )->name( 'admin.updates.index' );
        Route::get( '/check', [ UpdateController::class, 'check' ] )->name( 'admin.updates.check' );
        Route::post( '/dismiss', [ UpdateController::class, 'dismiss' ] )->name( 'admin.updates.dismiss' );
        Route::post( '/run', [ UpdateController::class, 'runUpdate' ] )->name( 'admin.updates.run' );
    } );

    Route::prefix( 'categories' )->middleware( 'permission:manage_categories' )->group( function () {
        Route::get( '/', [ CategoryController::class, 'index' ] )->name( 'admin.categories.index' );
        Route::post( '/', [ CategoryController::class, 'store' ] )->name( 'admin.categories.store' );
        Route::post( '/ajax', [ CategoryController::class, 'ajaxStore' ] )->name( 'admin.categories.ajaxStore' );
        Route::put( '/ajax/{category}', [ CategoryController::class, 'ajaxUpdate' ] )->name( 'admin.categories.ajaxUpdate' );
        Route::delete( '/ajax/{category}', [ CategoryController::class, 'ajaxDestroy' ] )->name( 'admin.categories.ajaxDestroy' );
        Route::get( '/check-slug', [ CategoryController::class, 'checkSlug' ] )->name( 'admin.categories.checkSlug' );
        Route::get( '/{category}/edit', [ CategoryController::class, 'edit' ] )->name( 'admin.categories.edit' );
        Route::put( '/{category}', [ CategoryController::class, 'update' ] )->name( 'admin.categories.update' );
        Route::delete( '/{category}', [ CategoryController::class, 'destroy' ] )->name( 'admin.categories.destroy' );
    } );

    Route::prefix( 'tags' )->middleware( 'permission:manage_categories' )->group( function () {
        Route::get( '/', [ TagController::class, 'index' ] )->name( 'admin.tags.index' );
        Route::post( '/', [ TagController::class, 'store' ] )->name( 'admin.tags.store' );
        Route::post( '/ajax', [ TagController::class, 'ajaxStore' ] )->name( 'admin.tags.ajaxStore' );
        Route::put( '/ajax/{tag}', [ TagController::class, 'ajaxUpdate' ] )->name( 'admin.tags.ajaxUpdate' );
        Route::delete( '/ajax/{tag}', [ TagController::class, 'ajaxDestroy' ] )->name( 'admin.tags.ajaxDestroy' );
        Route::get( '/check-slug', [ TagController::class, 'checkSlug' ] )->name( 'admin.tags.checkSlug' );
        Route::get( '/suggest', [ TagController::class, 'suggest' ] )->name( 'admin.tags.suggest' );
        Route::get( '/{tag}/edit', [ TagController::class, 'edit' ] )->name( 'admin.tags.edit' );
        Route::put( '/{tag}', [ TagController::class, 'update' ] )->name( 'admin.tags.update' );
        Route::delete( '/{tag}', [ TagController::class, 'destroy' ] )->name( 'admin.tags.destroy' );
    } );

    Route::prefix( 'comments' )->middleware( 'permission:edit_posts' )->group( function () {
        Route::get( '/', [ CommentController::class, 'index' ] )->name( 'admin.comments.index' );
        Route::get( '/edit/{id}', [ CommentController::class, 'edit' ] )->name( 'admin.comments.edit' );
        Route::post( '/update/{id}', [ CommentController::class, 'update' ] )->name( 'admin.comments.update' );
        Route::post( '/bulk', [ CommentController::class, 'bulk' ] )->name( 'admin.comments.bulk' );
        Route::delete( '/destroy/{id}', [ CommentController::class, 'destroy' ] )->name( 'admin.comments.destroy' );
    } );

    Route::prefix( 'media' )->middleware( 'permission:upload_files' )->group( function () {
        Route::get( '/', [ MediaController::class, 'index' ] )->name( 'admin.media.index' );
        Route::post( '/upload', [ MediaController::class, 'upload' ] )->name( 'admin.media.upload' );
        Route::get( '/list', [ MediaController::class, 'list' ] )->name( 'admin.media.list' );
        Route::post( '/migrate', [ MediaController::class, 'migrate' ] )->name( 'admin.media.migrate' );
        Route::delete( '/{id}', [ MediaController::class, 'destroy' ] )->name( 'admin.media.destroy' );
    } );

    Route::prefix( 'menus' )->middleware( 'permission:manage_themes' )->group( function () {
        Route::get( '/', [ MenuController::class, 'index' ] )->name( 'admin.menus.index' );
        Route::post( '/', [ MenuController::class, 'store' ] )->name( 'admin.menus.store' );
        Route::get( '/{menu}/edit', [ MenuController::class, 'edit' ] )->name( 'admin.menus.edit' );
        Route::put( '/{menu}', [ MenuController::class, 'update' ] )->name( 'admin.menus.update' );
        Route::put( '/{menu}/items', [ MenuController::class, 'updateItems' ] )->name( 'admin.menus.updateItems' );
        Route::delete( '/{menu}', [ MenuController::class, 'destroy' ] )->name( 'admin.menus.destroy' );
        Route::post( '/{menu}/items', [ MenuController::class, 'addItem' ] )->name( 'admin.menus.addItem' );
    } );

    Route::prefix( 'plugins' )->middleware( 'permission:manage_plugins' )->group( function () {
        Route::get( '/', [ PluginController::class, 'index' ] )->name( 'admin.plugins.index' );
        Route::post( '/upload', [ PluginController::class, 'upload' ] )->name( 'admin.plugins.upload' );
        Route::post( '/{slug}/activate', [ PluginController::class, 'activate' ] )->name( 'admin.plugins.activate' );
        Route::post( '/{slug}/deactivate', [ PluginController::class, 'deactivate' ] )->name( 'admin.plugins.deactivate' );
        Route::post( '/{slug}/settings', [ PluginController::class, 'updateSettings' ] )->name( 'admin.plugins.settings' );
        Route::delete( '/{slug}', [ PluginController::class, 'destroy' ] )->name( 'admin.plugins.destroy' );
    } );

    Route::prefix( 'themes' )->middleware( 'permission:manage_themes' )->group( function () {
        Route::get( '/', [ ThemeController::class, 'index' ] )->name( 'admin.themes.index' );
        Route::post( '/upload', [ ThemeController::class, 'upload' ] )->name( 'admin.themes.upload' );
        Route::post( '/{slug}/activate', [ ThemeController::class, 'activate' ] )->name( 'admin.themes.activate' );
        Route::delete( '/{slug}', [ ThemeController::class, 'destroy' ] )->name( 'admin.themes.destroy' );
    } );

    Route::prefix( 'users' )->middleware( 'permission:manage_users' )->group( function () {
        Route::get( '/', [ UserController::class, 'index' ] )->name( 'admin.users.index' );
        Route::get( '/create', [ UserController::class, 'create' ] )->name( 'admin.users.create' );
        Route::post( '/store', [ UserController::class, 'store' ] )->name( 'admin.users.store' );
        Route::get( '/edit/{id}', [ UserController::class, 'edit' ] )->name( 'admin.users.edit' );
        Route::post( '/update/{id}', [ UserController::class, 'update' ] )->name( 'admin.users.update' );
        Route::delete( '/{id}', [ UserController::class, 'destroy' ] )->name( 'admin.users.destroy' );
    } );

    Route::prefix( 'roles' )->middleware( 'permission:manage_roles' )->group( function () {
        Route::get( '/', [ RoleController::class, 'index' ] )->name( 'admin.roles.index' );
        Route::get( '/create', [ RoleController::class, 'create' ] )->name( 'admin.roles.create' );
        Route::post( '/store', [ RoleController::class, 'store' ] )->name( 'admin.roles.store' );
        Route::get( '/edit/{id}', [ RoleController::class, 'edit' ] )->name( 'admin.roles.edit' );
        Route::put( '/update/{id}', [ RoleController::class, 'update' ] )->name( 'admin.roles.update' );
        Route::delete( '/{id}', [ RoleController::class, 'destroy' ] )->name( 'admin.roles.destroy' );
    } );

    Route::prefix( 'settings' )->middleware( 'permission:manage_options' )->group( function () {
        Route::get( '/security', [ SecuritySettingsController::class, 'index' ] )->name( 'admin.settings.security' );
        Route::post( '/security', [ SecuritySettingsController::class, 'save' ] )->name( 'admin.settings.security.save' );
        Route::get( '/update-log', [ UpdateLogController::class, 'index' ] )->name( 'admin.settings.update_log' );
        Route::get( '/update-log/export', [ UpdateLogController::class, 'export' ] )->name( 'admin.settings.update_log.export' );
        // Settings import/export
        Route::get( '/export', [ SettingsImportExportController::class, 'export' ] )->name( 'admin.settings.export' );
        Route::post( '/import', [ SettingsImportExportController::class, 'import' ] )->name( 'admin.settings.import' );
        Route::get( '/preview-format', [ SettingsController::class, 'previewFormat' ] )->name( 'admin.settings.preview_format' );
        Route::post( '/test-db-connection', [ SettingsController::class, 'testDbConnection' ] )->name( 'admin.settings.test_db_connection' );
        Route::get( '/{tab?}', [ SettingsController::class, 'index' ] )->name( 'admin.settings.index' );
        Route::post( '/{tab?}', [ SettingsController::class, 'update' ] )->name( 'admin.settings.update' );
    } );
} );
