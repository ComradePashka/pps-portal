<?php

use App\Http\Controllers\Brand\AuthController;
use App\Http\Controllers\Brand\FormController;
use App\Http\Controllers\Brand\ShopController;
use App\Http\Controllers\Brand\SiteController;
use App\Http\Controllers\Brand\SupportController;
use App\Http\Controllers\Portal\Admin;
use App\Http\Controllers\Portal\ArtistController;
use App\Http\Controllers\Portal\HomeController;
use App\Http\Controllers\Portal\InvitationController;
use App\Http\Controllers\Portal\OrganizationController;
use App\Http\Controllers\Portal\SocialAuthController;
use App\Http\Controllers\Portal\WorkspaceController;
use Illuminate\Support\Facades\Route;

/*
| Central portal. Fortify, Passport and laravel-identity add the login and
| OIDC issuer routes, which also answer only on this host.
*/
Route::domain((string) config('portal.host'))->group(function (): void {
    Route::get('/', HomeController::class)->name('portal.home');

    Route::prefix('auth/social/{provider}')->name('social.')->group(function (): void {
        Route::get('redirect', [SocialAuthController::class, 'redirect'])->middleware('guest')->name('redirect');
        Route::get('callback', [SocialAuthController::class, 'callback'])->middleware('throttle:20,1')->name('callback');
        Route::post('callback', [SocialAuthController::class, 'relayPost'])->whereIn('provider', ['apple'])->middleware('throttle:20,1');
        Route::post('link', [SocialAuthController::class, 'link'])->middleware('auth')->name('link');
        Route::delete('link', [SocialAuthController::class, 'unlink'])->middleware('auth')->name('unlink');
    });

    Route::middleware('auth')->group(function (): void {
        Route::get('invitations/{token}', [InvitationController::class, 'show'])->name('invitations.show');
        Route::post('invitations/{token}', [InvitationController::class, 'accept'])->name('invitations.accept');

        Route::get('artist', [ArtistController::class, 'show'])->name('artist.show');
        Route::put('artist', [ArtistController::class, 'update'])->name('artist.update');
        Route::delete('artist/brands/{brand:slug}', [ArtistController::class, 'leave'])->name('artist.leave');

        Route::delete('brand-media/{use}', [Admin\MediaController::class, 'remove'])->whereNumber('use')->name('brand-media.remove');

        Route::prefix('organizations')->name('organizations.')->controller(OrganizationController::class)->group(function (): void {
            Route::get('/', 'index')->name('index');
            Route::post('/', 'store')->name('store');

            Route::prefix('{organization:slug}')->middleware('can:manage,organization')->scopeBindings()->group(function (): void {
                Route::get('/', 'show')->name('show');
                Route::put('/', 'update')->name('update');
                Route::delete('/', 'destroy')->name('destroy');
                Route::post('owners', 'storeOwner')->middleware('throttle:20,1')->name('owners.store');
                Route::delete('owners/{member}', 'destroyOwner')->name('owners.destroy');
                Route::post('brands', 'storeBrand')->name('brands.store');
                Route::delete('brands/{brand:slug}', 'destroyBrand')->name('brands.destroy');
                Route::post('brands/{brand:slug}/domains', 'storeDomain')->name('domains.store');
                Route::put('brands/{brand:slug}/domains/{domain}/primary', 'makePrimary')->name('domains.primary');
                Route::delete('brands/{brand:slug}/domains/{domain}', 'destroyDomain')->name('domains.destroy');
                Route::post('brands/{brand:slug}/apps', 'storeApp')->name('apps.store');
                Route::delete('brands/{brand:slug}/apps/{app}', 'destroyApp')->whereUuid('app')->name('apps.destroy');
            });
        });

        Route::prefix('workspace/{brand:slug}')->middleware('can:contribute,brand')->scopeBindings()->group(function (): void {
            Route::get('/', [WorkspaceController::class, 'show'])->name('workspace.show');

            // Owners and contributors. Policies limit contributors to their own work.
            Route::controller(Admin\MediaController::class)->group(function (): void {
                Route::get('media', 'index')->name('admin.media.index');
                Route::get('media/picker', 'picker')->name('admin.media.picker');
                Route::post('media', 'upload')->middleware('throttle:120,1')->name('workspace.upload');
                Route::post('media/{asset}', 'reuse')->withoutScopedBindings()->whereUuid('asset')->name('workspace.reuse');
                Route::put('media/{use}', 'update')->withoutScopedBindings()->whereNumber('use')->name('admin.media.update');
            });
            Route::get('pages', [Admin\PageController::class, 'index'])->name('admin.pages.index');
            Route::get('pages/{page}/edit', [Admin\PageController::class, 'edit'])->name('admin.pages.edit');
            Route::put('pages/{page}', [Admin\PageController::class, 'update'])->name('admin.pages.update');

            Route::middleware('can:manage,brand')->name('admin.')->group(function (): void {
                Route::get('team', [WorkspaceController::class, 'team'])->name('team');
                Route::post('invitations', [InvitationController::class, 'store'])->middleware('throttle:20,1')->name('invite');
                Route::put('default-tags', [Admin\MediaController::class, 'defaultTags'])->name('default-tags');

                Route::resource('galleries', Admin\GalleryController::class)->only(['index', 'store', 'update', 'destroy']);
                Route::resource('pages', Admin\PageController::class)->only(['create', 'store', 'destroy']);
                Route::resource('services', Admin\ServiceController::class)->except('show');
                Route::resource('forms', Admin\FormController::class)->except('show');
                Route::resource('products', Admin\ProductController::class)->except('show');

                Route::get('settings', [Admin\SettingsController::class, 'show'])->name('settings');
                Route::put('settings', [Admin\SettingsController::class, 'update'])->name('settings.update');
                Route::post('style', [Admin\SettingsController::class, 'updateStyle'])->name('style.update');

                Route::controller(Admin\CrmController::class)->group(function (): void {
                    Route::get('inquiries', 'inquiries')->name('inquiries.index');
                    Route::get('inquiries/{inquiry}', 'inquiry')->name('inquiries.show');
                    Route::put('inquiries/{inquiry}', 'updateInquiry')->name('inquiries.update');
                    Route::delete('inquiries/{inquiry}', 'destroyInquiry')->name('inquiries.destroy');
                    Route::get('inquiries/{inquiry}/files/{answer}/{file}', 'file')->whereNumber(['answer', 'file'])->name('inquiries.file');
                    Route::get('contacts', 'contacts')->name('contacts.index');
                    Route::get('contacts/{contact}', 'contact')->name('contacts.show');
                    Route::put('contacts/{contact}', 'updateContact')->name('contacts.update');
                });

                Route::controller(Admin\OrderController::class)->group(function (): void {
                    Route::get('orders', 'index')->name('orders.index');
                    Route::get('orders/{order}', 'show')->name('orders.show');
                    Route::put('orders/{order}', 'update')->name('orders.update');
                    Route::post('orders/{order}/check-payment', 'checkPayment')->name('orders.check-payment');
                });
                Route::controller(Admin\ShopSettingsController::class)->group(function (): void {
                    Route::get('shop-settings', 'show')->name('shop-settings');
                    Route::put('shop-settings/shipping', 'updateShipping')->name('shop-settings.shipping');
                    Route::post('payment-methods', 'storeMethod')->name('payment-methods.store');
                    // POST, because browsers send files only that way.
                    Route::post('payment-methods/{paymentMethod}', 'updateMethod')->name('payment-methods.update');
                });

                Route::resource('goals', Admin\GoalController::class)->except('show');
                Route::controller(Admin\DonationController::class)->group(function (): void {
                    Route::get('donations', 'index')->name('donations.index');
                    Route::put('donations/{donation}', 'update')->name('donations.update');
                    Route::post('donations/{donation}/{action}', 'act')->whereIn('action', ['confirm', 'check', 'refund'])->name('donations.act');
                    Route::delete('donations/{donation}', 'destroy')->name('donations.destroy');
                });

                Route::controller(Admin\ChannelController::class)->group(function (): void {
                    Route::get('channels', 'index')->name('channels.index');
                    Route::post('channels', 'store')->name('channels.store');
                    Route::put('channels/{channel}', 'update')->name('channels.update');
                    Route::delete('channels/{channel}', 'destroy')->name('channels.destroy');
                    Route::post('channels/{channel}/check', 'check')->middleware('throttle:20,1')->name('channels.check');
                    Route::put('channel-rules', 'rules')->name('channels.rules');
                    Route::get('posts', 'posts')->name('posts.index');
                    Route::post('posts/{post}/retry', 'retry')->name('posts.retry');
                    Route::get('share/{type}/{id}', 'compose')->whereNumber('id')->name('share');
                    Route::post('share/{type}/{id}', 'share')->whereNumber('id')->middleware('throttle:30,1')->name('share.store');
                });
            });
        });
    });
});

/*
| Brand sites. The Brand comes from the hostname, never from the URL path.
*/
Route::middleware('brand')->name('brand.')->group(function (): void {
    Route::controller(SiteController::class)->group(function (): void {
        Route::get('/', 'home')->name('home');
        Route::get('gallery', 'gallery')->name('gallery');
        Route::get('gallery/{slug}', 'gallery')->name('gallery.show');
        Route::get('photos/{slug}', 'photo')->name('photo');
        Route::get('artists/{slug}', 'artist')->name('artist');
        Route::get('services', 'services')->name('services');
        Route::get('services/{slug}', 'service')->name('service');
        Route::get('brand.css', 'style')->name('style');
        Route::get('robots.txt', 'robots')->name('robots');
        Route::get('sitemap.xml', 'sitemap')->name('sitemap');
    });

    Route::post('forms/{form}', FormController::class)->whereNumber('form')->middleware('throttle:10,1')->name('form');

    Route::controller(ShopController::class)->group(function (): void {
        Route::get('shop', 'index')->name('shop');
        Route::get('shop/{slug}', 'product')->name('product');
        Route::get('cart', 'cart')->name('cart');
        Route::post('cart', 'updateCart')->middleware('throttle:60,1')->name('cart.update');
        Route::post('checkout', 'checkout')->middleware('throttle:10,1')->name('checkout');
        Route::get('orders/{token}', 'order')->name('order');
        Route::post('orders/{token}/pay', 'pay')->middleware('throttle:10,1')->name('order.pay');
        Route::get('orders/{token}/paid', 'returned')->middleware('throttle:20,1')->name('order.returned');
    });

    Route::controller(SupportController::class)->group(function (): void {
        Route::get('support', 'index')->name('support');
        Route::get('support/{slug}', 'goal')->name('goal');
        Route::post('support/{slug}', 'donate')->middleware('throttle:10,1')->name('donate');
        Route::get('supporters', 'supporters')->name('supporters');
        Route::get('donations/{token}', 'donation')->name('donation');
        Route::post('donations/{token}/pay', 'pay')->middleware('throttle:10,1')->name('donation.pay');
        Route::get('donations/{token}/paid', 'returned')->middleware('throttle:20,1')->name('donation.returned');
    });

    Route::prefix('auth')->name('auth.')->controller(AuthController::class)->group(function (): void {
        Route::get('login', 'login')->middleware('throttle:30,1')->name('login');
        Route::get('callback', 'callback')->middleware('throttle:30,1')->name('callback');
        Route::post('logout', 'logout')->name('logout');
        Route::post('logout-everywhere', 'logoutEverywhere')->name('logout-everywhere');
    });

    // Pages written by Brand owners. A fallback route is always tried last.
    Route::fallback([SiteController::class, 'show'])->name('page');
});
