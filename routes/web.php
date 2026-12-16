<?php

use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Web Routes
|--------------------------------------------------------------------------
|
| Here is where you can register web routes for your application. These
| routes are loaded by the RouteServiceProvider within a group which
| contains the "web" middleware group. Now create something great!
|
*/

Route::pattern('id', '([0-9]*)');
Route::pattern('promotionId', '([0-9]*)');
Route::pattern('cid', '([0-9]*)');
Route::pattern('slug', '(.*)');


Route::get('/public/index.php/{slug?}', 'RouteFallbackController@redirectPublic');
Route::get('/public/{slug?}', 'RouteFallbackController@redirectPublic');
Route::get('upload/{path}', 'Laptop\MediaFallbackController@serve')->where('path', '.+')->name('media.upload_fallback');
Route::get('order-success', 'RouteFallbackController@orderSuccess');

Route::group(['prefix' => 'laravel-filemanager', 'middleware' => ['web', 'auth']], function () {
	\UniSharp\LaravelFilemanager\Lfm::routes();
});

	
Route::group(['namespace' => 'Laptop'], function () {
	Route::post('/tracking', 'IndexController@log')->name('index.tracking');
	Route::group(['middleware' => ['auth', 'admin.role:admin']], function () {
		Route::get('crawl-compare', 'IndexController@crawlCompare')->name('admin.crawl.compare');
		Route::get('crawl-detail', 'IndexController@crawlDetail')->name('admin.crawl.detail');
		Route::post('crawl-delete-item', 'IndexController@deleteCrawlItem')->name('admin.crawl.delete_item');
		Route::get('crawl-new-laptops', 'IndexController@crawlNewLaptops')->name('admin.crawl.new_laptops');
		Route::post('crawl-new-laptops-action', 'IndexController@crawlNewLaptopAction')->name('admin.crawl.new_laptops_action');
	});
	Route::post('api/send-zalo-otp', 'AuthController@sendZaloOtp')->middleware('throttle:10,1')->name('ajax.send_zalo_otp');
	Route::post('api/verify-zalo-otp', 'AuthController@verifyZaloOtp')->middleware('throttle:10,1')->name('ajax.verify_zalo_otp');
	Route::post('check-voucher', 'CartController@checkVoucher')->name('cart.check_voucher');
	Route::post('remove-voucher', 'CartController@removeVoucher')->name('cart.remove_voucher');
	Route::get('api/my-vouchers', '\App\Http\Controllers\Auth\UserController@apiMyVouchers')->name('ajax.my_vouchers');
	Route::get('api/home-recommendations', 'AjaxController@homeRecommendations')->name('ajax.home_recommendations');
	Route::post('api/login-password', 'AuthController@loginWithPassword')->middleware('throttle:10,1')->name('ajax.login_password');
	Route::post('api/track-order-quick', '\App\Http\Controllers\Auth\UserController@trackQuick')->middleware('throttle:15,1')->name('ajax.track_order_quick');
	Route::get('login/zalo', "AuthController@redirectToZalo")->name('redirectToZalo');
	Route::get('login/zalo/callback', "AuthController@handleZaloCallback")->name('handleZaloCallback');
	Route::get('dang-xuat', "AuthController@logout")->name('logout');
	Route::get('', "IndexController@index")->name('laptop.index.index');
	Route::get('merchant.xml', "IndexController@merchant")->name('laptop.index.merchant');
	Route::get('merchant-01.xml', "IndexController@merchantB")->name('laptop.index.merchantB');
	Route::get('merchant-pc.xml', "IndexController@merchantPC")->name('laptop.index.merchantPC');
	Route::get('merchant-cu.xml', "IndexController@merchantCu")->name('laptop.index.merchantCu');
	Route::get('merchant-nk.xml', "IndexController@merchantNk")->name('laptop.index.merchantNk');
	Route::get('merchant-all.xml', "IndexController@merchantAll")->name('laptop.index.merchantAll');
    Route::get('merchant-tiktok-laptop.xml', 'IndexController@merchantTiktokLaptop')->name('laptop.index.merchantTiktokLaptop');
    Route::get('review_merchant.xml', "IndexController@reviewMerchant")->name('laptop.index.reviewMerchant');
	Route::get('page-sitemap.xml', "SitemapController@page")->name('laptop.sitemap.page');
	Route::get('blog-sitemap.xml', "SitemapController@blog")->name('laptop.sitemap.blog');
	Route::get('policy-sitemap.xml', "SitemapController@policy")->name('laptop.sitemap.policy');
	Route::get('category-sitemap.xml', "SitemapController@category")->name('laptop.sitemap.category');
	Route::get('product-sitemap.xml', "SitemapController@product")->name('laptop.sitemap.product');
	Route::get('product-sitemap-2.xml', "SitemapController@product2")->name('laptop.sitemap.product2');
	Route::get('sitemap.xml', "SitemapController@index")->name('laptop.sitemap.index');
	Route::get('ban-hang-doanh-nghiep', "IndexController@about")->name('laptop.index.about');
	Route::get('/b2b-corporate-sales', 'IndexController@about_en')->name('laptop.index.about.en');
	Route::post('ban-hang-doanh-nghiep', 'IndexController@sendB2BEmail')->name('ajax.b2b.contact');
	Route::get('huong-dan-phan-mem-ban-quyen', "IndexController@softwarepage")->name('laptop.index.softwarepage');
	Route::post('huong-dan-phan-mem-ban-quyen', "IndexController@softwarepage")->name('laptop.index.softwarepage.post');
    Route::get('ban-hang-doanh-nghiep/product_searchs', 'IndexController@b2bSearch')->name('ajax.b2b.search');
    Route::post('ban-hang-doanh-nghiep/export-bao-gia', 'IndexController@exportBaoGiaExcel')->name('ajax.b2b.export_excel');
	Route::get('tim-kiem', "IndexController@search")->name('laptop.index.search');
	Route::get('cac-diem-ban-hang', "IndexController@location")->name('laptop.index.location');
    Route::get('/lien-he', 'ComplaintController@index')->name('laptop.complaint.index');
    Route::post('/lien-he/gui', 'ComplaintController@store')->name('laptop.complaint.store');
	Route::group(['prefix' => 'en', 'as' => 'en.'], function () {
        Route::get('/cau-hoi-thuong-gap', 'PolicyController@indexEn')->name('faq.index');
        Route::get('/cau-hoi-thuong-gap/{slug}', 'PolicyController@showEn')->name('faq.show');
    });
	Route::get('laptop-moi', "LaptopController@index")->name('laptop.laptop.index');
	// Route::get('laptop/{detail}', "LaptopController@detail")->name('laptop.laptop.detail');
	Route::post('laptop-review/{id}', "LaptopController@review")->name('laptop.laptop.review');

	Route::get('laptop', "LaptopController@search")->name('laptop.laptop.search'); //search ajax

	// Route::get('phu-kien', "AccessoryController@index")->name('laptop.accessory.index');
	// Route::get('phu-kien-{slug}', "AccessoryController@category")->name('laptop.accessory.category');
	// Route::get('phu-kien/{detail}', "AccessoryController@detail")->name('laptop.accessory.detail');
	Route::get('tin-tuc', "BlogController@index")->name('laptop.blog.index');
	Route::get('tin-tuc/{slug}.html', "BlogController@category")->name('laptop.blog.category');
	Route::get('tin-tuc/{slug}-{id}', "BlogController@detail")->name('laptop.blog.detail');
	Route::post('tin-tuc/sendMail', "BlogController@sendMail")->name('laptop.blog.sendMail');

	Route::get('laptopre/new_paginate', "AjaxController@new_laptop_paginate")->name('laptop.ajax.new_laptop_paginate');
	Route::get('laptopre/index_laptop_paginate', "IndexController@search_laptop_paginate")->name('laptop.index.search_laptop_paginate');
	Route::get('laptopre/mayban_filter', "PageController@pcFilterAjax")->name('laptop.page.pc_filter');
	Route::get('laptopre/listing_filter', "PageController@listingFilterAjax")->name('laptop.page.listing_filter');
	Route::get('laptopre/mobile-drawer-panes', "AjaxController@mobileDrawerPanes")->name('laptop.ajax.mobile_drawer_panes');
	Route::get('laptopre/search-suggest', "AjaxController@searchSuggest")->name('laptop.ajax.search_suggest');
	Route::get('laptopre/detail-policy', "AjaxController@detailPolicy")->name('laptop.ajax.detail_policy');
	Route::get('laptopre/detail-ecosystem', "AjaxController@detailEcosystem")->name('laptop.ajax.detail_ecosystem');
	Route::get('laptopre/upsale-modal/{configId}', "AjaxController@upsaleModal")->where('configId', '[0-9]+')->name('laptop.ajax.upsale_modal');
	Route::get('laptopre/xoa-lich-su', "AjaxController@removeViewedHistory")->name('laptop.ajax.xoa-lich-su');

	//  cart
	Route::get('gio-hang', 'CartController@show')->name('laptop.cart.index');
	Route::post('/cart/buy-now', 'CartController@buyNow')->name('cart.buynow');
	Route::get('cart/remove/{rowId}', 'CartController@remove')->name('cart.remove');
	Route::post('cart/update', 'CartController@update')->name('laptop.cart.update');

	Route::get('tra-gop/{slug}-{id}', 'InstallmentController@index')->name('laptop.cart.tragop');
	Route::post('tra-gop/add/{id}', 'InstallmentController@add')->name('laptop.installment.add');
	Route::post('tra-gop/getInstallmentPercentage', 'InstallmentController@installmentPercentage')->name('laptop.installment.getInstallmentPercentage');

	Route::get('get-district', 'InstallmentController@getDistrict')->name('installment.getdistrict');
	Route::get('get-ward', 'InstallmentController@getWard')->name('installment.getWard');

	Route::post('order/create', 'OrderController@addListProduct')->name('order.create');
	Route::get('dat-hang-thanh-cong', 'OrderController@success')->name('laptop.cart.order-success');


	Route::get('cac-cau-hoi-thuong-gap/{id}', 'IndexController@getPolicy')
		->where('id', '[0-9]+')
		->name('laptop.index.get_policy');
	Route::resource('cau-hoi-thuong-gap', "PolicyController");
	Route::get('cau-hoi-thuong-gap/{slug}/{brand}', "PolicyController@brandPolicy")->name('laptop.index.brandPolicy');
	Route::get('laptop-{slug}', "LaptopController@category")->name('laptop.laptop.category')->where('slug', '[a-zA-Z0-9\-_]+');
	Route::get('phu-kien-{slug}', "PageController@categoryAccesory")->name('laptop.page.categoryAccesory')->where('slug', '[a-zA-Z0-9\-_]+');
	Route::get('may-ban-{slug}', "PageController@categoryPC")->name('laptop.page.categoryPC')->where('slug', '[a-zA-Z0-9\-_]+');
	Route::get('man-hinh-may-tinh-{slug}', "PageController@categoryScreen")->name('laptop.page.categoryScreen')->where('slug', '[a-zA-Z0-9\-_]+');
	Route::get('may-tinh-bang-{slug}', "PageController@categoryTablet")->name('laptop.page.categoryTablet')->where('slug', '[a-zA-Z0-9\-_]+');
	Route::get('thiet-bi-van-phong-{slug}', "PageController@categoryDevice")->name('laptop.page.categoryDevice')->where('slug', '[a-zA-Z0-9\-_]+');
	Route::get('thiet-bi-mang-{slug}', "PageController@categoryNetwork")->name('laptop.page.categoryNetwork')->where('slug', '[a-zA-Z0-9\-_]+');
	Route::get('thiet-bi-luu-tru-{slug}', "PageController@categoryStorage")->name('laptop.page.categoryStorage')->where('slug', '[a-zA-Z0-9\-_]+');
	Route::get('linh-kien-pc-{slug}', "PageController@categoryAPC")->name('laptop.page.categoryAPC')->where('slug', '[a-zA-Z0-9\-_]+');
	Route::get('linh-kien-laptop-{slug}', "PageController@categoryALaptop")->name('laptop.page.categoryALaptop')->where('slug', '[a-zA-Z0-9\-_]+');
	Route::get('phan-mem-hoc-sinh-sinh-vien', "PageController@hssv")->name('laptop.phanmem.hssv');
	Route::get('phan-mem-doanh-nghiep', "PageController@hssv")->name('laptop.phanmem.doanhnghiep');
	Route::get('phan-mem-{slug}', "PageController@categorySoft")->name('laptop.page.categorySoft')->where('slug', '[a-zA-Z0-9\-_]+');
	Route::get('dong-ho-thong-minh-{slug}', "PageController@categorySmartWatch")->name('laptop.page.categorySmartWatch')->where('slug', '[a-zA-Z0-9\-_]+');

	Route::get('hang-thanh-ly', "PageController@searchThanhLy")->name('laptop.page.searchThanhLy');
	Route::get('phu-kien', "PageController@searchAccesory")->name('laptop.page.searchAccesory');
	Route::get('may-ban', "PageController@searchPC")->name('laptop.page.searchPC');
	Route::get('man-hinh-may-tinh', "PageController@searchScreen")->name('laptop.page.searchScreen');
	Route::get('may-tinh-bang', "PageController@searchTablet")->name('laptop.page.searchTablet');
	Route::get('thiet-bi-van-phong', "PageController@searchDevice")->name('laptop.page.searchDevice');
	Route::get('thiet-bi-mang', "PageController@searchNetwork")->name('laptop.page.searchNetwork');
	Route::get('thiet-bi-luu-tru', "PageController@searchStorage")->name('laptop.page.searchStorage');
	Route::get('linh-kien-pc', "PageController@searchAPC")->name('laptop.page.searchAPC');
	Route::get('linh-kien-laptop', "PageController@searchALaptop")->name('laptop.page.searchALaptop');
	Route::get('phan-mem', "PageController@searchSoft")->name('laptop.page.searchSoft');
	Route::get('dong-ho-thong-minh', "PageController@searchSmartWatch")->name('laptop.page.searchSmartWatch');
	Route::get('khuyen-mai', "SaleController@index")->name('laptop.sale.index');;
	Route::get('back-to-school', "SaleController@backtoschool")->name('laptop.sale.backtoschool');
	Route::get('sale-he-ruc-ro', "SaleController@muahe")->name('laptop.sale.muahe');
	Route::get('dai-tiec-build-pc', "SaleController@buildpc")->name('laptop.sale.buildpc');
	Route::get('sale-trung-thu', "SaleController@trungthu")->name('laptop.sale.trungthu');
});
	
Route::namespace('Auth')->group(function () {
    Route::get('lich-su-mua-hang', 'UserController@getPhone')->name('laptop.order.history');
    Route::prefix('tai-khoan')->middleware('customer.zalo_refresh')->group(function () {
		Route::get('/', 'UserController@index')->name('auth.user.index');
		Route::get('thay-doi-thong-tin', 'UserController@edit')->name('auth.user.edit');
		Route::post('cap-nhat-thong-tin', 'UserController@updateInfo')->name('auth.user.update_info');
		Route::post('doi-mat-khau', 'UserController@changePassword')->name('auth.user.change_password');
		Route::get('don-hang', 'UserController@orders')->name('auth.user.orders');
        Route::get('lich-su-mua-hang', 'UserController@getPhone')->name('auth.user.getPhone');
        Route::get('chi-tiet-don-hang/{id}', 'UserController@detail')->name('auth.user.detail');
        Route::post('huy-don-hang/{id}', 'UserController@cancelOrder')->where('id', '[0-9]+')->name('auth.user.cancel_order');
        Route::get('lien-he-b2b', 'UserController@b2bContacts')->name('auth.user.b2b_contacts');
        Route::post('lien-he-b2b/{id}/cap-nhat', 'UserController@updateB2bContact')->where('id', '[0-9]+')->name('auth.user.b2b_update');
        Route::get('voucher', 'UserController@vouchers')->name('auth.user.vouchers');
        Route::post('voucher/claim', 'UserController@claimVoucher')->name('auth.user.vouchers.claim');
	});
	Route::get('login', [
		'uses' => 'AuthController@getLogin',
		'as' => 'auth.auth.login'
	]);
	Route::post('login', [
		'uses' => 'AuthController@postLogin',
		'as' => 'auth.auth.login.post'
	]);
	Route::get('logout', [
		'uses' => 'AuthController@logout',
		'as' => 'auth.auth.logout'
	]);
});

Route::group(['prefix' => 'admin', 'namespace' => 'Admin', 'middleware' => ['auth', 'admin.audit']], function () {
	Route::get('', "IndexController@index")->name('admin.index.index');
	Route::get('export-updated-products', "IndexController@exportUpdatedProducts")->middleware('admin.role:admin')->name('admin.index.export_updated');
	Route::get('dashboard/audit-list', "IndexController@auditList")->middleware('admin.role:admin')->name('admin.index.audit_list');
	Route::post('updateDay', "IndexController@updateDay")->middleware('admin.role:admin')->name('admin.index.updateDay');
	Route::get('profile', "IndexController@getProfile")->name('admin.index.profile');
	Route::post('profile', "IndexController@postProfile")->name('admin.index.profile.post');
	Route::post('activeProduct', "AjaxController@activeProduct")->middleware('admin.role:price')->name('admin.ajax.activeProduct');

	// === Nhật ký đăng nhập & thao tác Admin (lưu 14 ngày - chỉ Super Admin) ===
	Route::group(['prefix' => 'activity-logs', 'middleware' => 'admin.role:super'], function () {
		Route::get('', 'ActivityLogController@index')->name('admin.activity_log.index');
		Route::post('prune', 'ActivityLogController@prune')->name('admin.activity_log.prune');
	});

	// === Kết nối / reset OA Token Zalo v4 (chỉ Super Admin) ===
	Route::group(['prefix' => 'zalo', 'middleware' => 'admin.role:super'], function () {
		Route::get('oa-connect', '\App\Http\Controllers\Laptop\AuthController@redirectToZaloOa')->name('admin.zalo.oa_connect');
		Route::get('oa-callback', '\App\Http\Controllers\Laptop\AuthController@handleZaloOaCallback')->name('admin.zalo.oa_callback');
	});

	// === Kiểm tra SEO, tốc độ & dung lượng ảnh (chỉ Super Admin) ===
	Route::group(['prefix' => 'site-audit', 'middleware' => 'admin.role:super'], function () {
		Route::get('', 'SiteAuditController@index')->name('admin.site_audit.index');
		Route::get('items', 'SiteAuditController@items')->name('admin.site_audit.items');
		Route::get('export', 'SiteAuditController@export')->name('admin.site_audit.export');
		Route::post('scan-images', 'SiteAuditController@scanImages')->name('admin.site_audit.scan_images');
		Route::post('save-speed', 'SiteAuditController@saveSpeed')->name('admin.site_audit.save_speed');
		Route::post('run-now', 'SiteAuditController@runNow')->name('admin.site_audit.run_now');
		// Từng trang (SEO on-page)
		Route::get('pages', 'SiteAuditController@pages')->name('admin.site_audit.pages');
		Route::get('pages/batch', 'SiteAuditController@crawlBatch')->name('admin.site_audit.crawl_batch');
		Route::post('pages/save', 'SiteAuditController@crawlSave')->name('admin.site_audit.crawl_save');
		Route::get('pages/export', 'SiteAuditController@pagesExport')->name('admin.site_audit.pages_export');
		// Google Merchant XML
		Route::get('merchant', 'SiteAuditController@merchant')->name('admin.site_audit.merchant');
		Route::post('merchant/run', 'SiteAuditController@merchantRun')->name('admin.site_audit.merchant_run');
		Route::get('merchant/items', 'SiteAuditController@merchantItems')->name('admin.site_audit.merchant_items');
		Route::get('merchant/export', 'SiteAuditController@merchantExport')->name('admin.site_audit.merchant_export');
		// Công cụ khắc phục
		Route::get('tools', 'SiteAuditController@tools')->name('admin.site_audit.tools');
		Route::get('tools/preview', 'SiteAuditController@toolPreview')->name('admin.site_audit.tool_preview');
		Route::post('tools/apply', 'SiteAuditController@toolApply')->name('admin.site_audit.tool_apply');
		Route::post('tools/robots', 'SiteAuditController@saveRobots')->name('admin.site_audit.save_robots');
		Route::post('tools/settings', 'SiteAuditController@saveSettings')->name('admin.site_audit.save_settings');
		Route::post('tools/optimize-images', 'SiteAuditController@optimizeImages')->name('admin.site_audit.optimize_images');
	});

	// === Giám sát Cron Job Nén & Tối ưu Ảnh (Super Admin - role == 0) ===
	Route::group(['prefix' => 'media-optimize', 'middleware' => 'admin.role:super', 'as' => 'admin.media_optimize.'], function () {
		Route::get('', 'MediaOptimizeController@index')->name('index');
		Route::post('run', 'MediaOptimizeController@run')->name('run');
		Route::post('retry-failed', 'MediaOptimizeController@retryFailed')->name('retry');
		Route::post('recover-broken', 'MediaOptimizeController@recoverBroken')->name('recover');
		Route::post('clear-log', 'MediaOptimizeController@clearLog')->name('clear_log');
	});

	// === Nhóm cấu hình kỹ thuật / hệ thống (chỉ Super Admin - role == 0) ===
	Route::group(['middleware' => 'admin.role:super'], function () {
		Route::resource('setting', "SettingController", ['as' => 'admin']);
		Route::get('setting/delete/{id}', 'SettingController@delete')->name('admin.setting.delete');

		Route::resource('redirect', "RedirectController", ['as' => 'admin']);
		Route::get('redirect/delete/{id}', 'RedirectController@delete')->name('admin.redirect.delete');

		Route::resource('metadata', "MetaDataController", ['as' => 'admin']);
	});

	// === Nhóm vận hành & nội dung chính (Super Admin role 0 + Admin non-code role 3) ===
	Route::group(['middleware' => 'admin.role:admin'], function () {
		Route::prefix('policy')->group(function () {
			Route::get('addCategory', 'PolicyController@getAdd')->name('admin.policy.getAdd');
			Route::post('addCategory', 'PolicyController@postAdd')->name('admin.policy.postAdd');
			Route::get('editCategory/{id}', 'PolicyController@getEdit')->name('admin.policy.getEdit');
			Route::post('editCategory/{id}', 'PolicyController@postEdit')->name('admin.policy.postEdit');
			Route::get('deleteCategory/{id}', 'PolicyController@delete')->name('admin.policy.delete');
			Route::post('/translate-ai/{id}', 'PolicyController@translateAi')->name('admin.policy.translate_ai');
		});
		Route::resource('policy', "PolicyController", ['as' => 'admin']);
		Route::resource('branch', "BranchController", ['as' => 'admin']);
		Route::resource('telephone', "TelephoneController", ['as' => 'admin']);
		Route::get('telephone/delete/{id}', 'TelephoneController@delete')->name('admin.telephone.delete');

		// === Quản lý Mã giảm giá / Voucher ===
		Route::group(['prefix' => 'vouchers', 'as' => 'admin.voucher.'], function () {
			Route::get('', 'VoucherController@index')->name('index');
			Route::get('create', 'VoucherController@create')->name('create');
			Route::post('', 'VoucherController@store')->name('store');
			Route::get('{id}/edit', 'VoucherController@edit')->where('id', '[0-9]+')->name('edit');
			Route::post('{id}', 'VoucherController@update')->where('id', '[0-9]+')->name('update');
			Route::post('{id}/toggle', 'VoucherController@toggle')->where('id', '[0-9]+')->name('toggle');
			Route::post('{id}/delete', 'VoucherController@destroy')->where('id', '[0-9]+')->name('delete');
			Route::get('{id}/usages', 'VoucherController@usages')->where('id', '[0-9]+')->name('usages');
		});

		// === Quản lý Frame & Badge Sản phẩm (theo mã SKU) ===
		Route::group(['prefix' => 'product-overlays', 'as' => 'admin.product_overlay.'], function () {
			Route::get('', 'ProductOverlayController@index')->name('index');
			Route::get('create', 'ProductOverlayController@create')->name('create');
			Route::post('', 'ProductOverlayController@store')->name('store');
			Route::get('{id}/edit', 'ProductOverlayController@edit')->where('id', '[0-9]+')->name('edit');
			Route::post('{id}', 'ProductOverlayController@update')->where('id', '[0-9]+')->name('update');
			Route::post('{id}/toggle', 'ProductOverlayController@toggle')->where('id', '[0-9]+')->name('toggle');
			Route::post('{id}/delete', 'ProductOverlayController@destroy')->where('id', '[0-9]+')->name('delete');
			Route::post('check-codes', 'ProductOverlayController@checkCodes')->name('check_codes');
		});
	});

	Route::prefix('product')->group(function () {
		// Danh sách sản phẩm (xem theo phân quyền hãng bên trong controller)
		Route::get('laptop', 'ProductController@laptop')->name('admin.product.laptop');
		Route::get('mobile', 'ProductController@mobile')->name('admin.product.mobile');
		Route::get('accessory', 'ProductController@accessory')->name('admin.product.accessory');
		Route::get('tablet', 'ProductController@tablet')->name('admin.product.tablet');
		Route::get('pc', 'ProductController@pc')->name('admin.product.pc');
		Route::get('device', 'ProductController@device')->name('admin.product.device');
		Route::get('a_pc', 'ProductController@a_pc')->name('admin.product.a-pc');
		Route::get('a_laptop', 'ProductController@a_laptop')->name('admin.product.a-laptop');
		Route::get('phan-mem', 'ProductController@phanmem')->name('admin.product.phanmem');
		Route::get('network', 'ProductController@network')->name('admin.product.network');
		Route::get('storage', 'ProductController@storage')->name('admin.product.storage');
		Route::get('screen', 'ProductController@screen')->name('admin.product.screen');
		Route::get('dongho', 'ProductController@dongho')->name('admin.product.dongho');
		Route::get('ramlaptop', 'ProductController@ramlaptop')->name('admin.product.ramlaptop');

		// Thao tác cập nhật giá / trạng thái / kéo thả vị trí (Super Admin + Role 2)
		Route::group(['middleware' => 'admin.role:price'], function () {
			Route::get('active', 'ProductController@active')->name('admin.product.active');
			Route::get('sale', 'ProductController@sale')->name('admin.product.sale');
			Route::get('status', 'ProductController@status')->name('admin.product.status');
			Route::get('position', 'ProductController@position')->name('admin.product.position');
			Route::post('reorder', 'ProductController@reorder')->name('admin.product.reorder');
			Route::post('smart-place', 'ProductController@smartPlace')->name('admin.product.smartPlace');
			Route::post('place-top', 'ProductController@placeTop')->name('admin.product.placeTop');
			Route::post('normalize-positions', 'ProductController@normalizePositions')->name('admin.product.normalizePositions');
			Route::get('getPrice', 'ProductController@getPrice')->name('admin.product.getPrice');
			Route::get('activeConfig', 'ProductController@activeConfig')->name('admin.product.activeConfig');
		});

		// Thêm / sửa nội dung & bản dịch EN sản phẩm (Super Admin + Biên tập role 2 active 1)
		Route::group(['middleware' => 'admin.role:editor'], function () {
			Route::get('add', 'ProductController@getAdd')->name('admin.product.add');
			Route::post('add', 'ProductController@postAdd')->name('admin.product.add.post');
			Route::get('accessory/edit/{id}', 'ProductController@getEdit')->name('admin.accessory.edit');
			Route::get('edit/{id}', 'ProductController@getEdit')->name('admin.product.edit');
			Route::get('edit-accessory/{id}', 'ProductController@getEditAccessory')->name('admin.product.edit-accessory');
			Route::post('edit/{id}', 'ProductController@postEdit')->name('admin.product.edit.post');
			Route::post('editSeo/{id}', 'ProductController@postSeoEdit')->name('admin.product.editSeo');
			Route::post('editEn/{id}', 'ProductController@postEnEdit')->name('admin.product.editEn');
			Route::post('translateEn/{id}', 'ProductController@translateEn')->name('admin.product.translateEn');
			Route::get('showBrand', 'ProductController@showBrand')->name('admin.product.showBrand');
			Route::post('addColor/{id}', 'ProductController@addColor')->name('admin.product.addColor');
			Route::post('addPromotion/{id}', 'ProductController@addPromotion')->name('admin.product.addPromotion');
			Route::post('addGift/{id}', 'ProductController@addGift')->name('admin.product.addGift');
			Route::post('addReview/{id}', 'ProductController@addReview')->name('admin.product.addReview');
			Route::get('editReview/{id}', 'ProductController@getEditReview')->name('admin.product.editReview');
			Route::post('editReview/{id}', 'ProductController@postEditReview')->name('admin.product.editReview.post');
			Route::post('addParameter/{id}', 'ProductController@addParameter')->name('admin.product.addParameter');
			Route::post('addCombo/{id}', 'ProductController@addCombo')->name('admin.product.addCombo');
			Route::post('addQuestion/{id}', 'ProductController@addQuestion')->name('admin.product.addQuestion');
			Route::post('addBotQuestion/{id}', 'ProductController@addBotQuestion')->name('admin.product.addBotQuestion');
			Route::post('editQuestion/{id}', 'ProductController@editQuestion')->name('admin.product.editQuestion');
			Route::get('export', 'ProductController@export')->name('admin.product.export');
			Route::get('duplicate/{id}', 'ProductController@duplicate')->name('admin.product.duplicate');
			Route::get('export/{status}/{brand}/{laptop}', 'ProductController@postExport')->name('admin.product.postexport');
		});

		// Xóa sản phẩm & gỡ liên kết nhạy cảm (Super Admin + Admin non-code)
		Route::group(['middleware' => 'admin.role:admin'], function () {
			Route::get('delete/{id}', 'ProductController@delete')->name('admin.product.delete');
			Route::get('deletePromotion/{id}', 'ProductController@deletePromotion')->name('admin.product.deletePromotion');
			Route::get('deleteGift/{id}', 'ProductController@deleteGift')->name('admin.product.deleteGift');
			Route::get('deleteReview/{id}', 'ProductController@deleteReview')->name('admin.product.deleteReview');
			Route::get('deleteCombo/{id}', 'ProductController@deleteCombo')->name('admin.product.deleteCombo');
			Route::get('deleteQuestion/{id}', 'ProductController@deleteQuestion')->name('admin.product.deleteQuestion');
		});
	});

	Route::prefix('color')->group(function () {
		Route::group(['middleware' => 'admin.role:editor'], function () {
			Route::post('addPicture/{id}', 'ColorController@addPicture')->name('admin.color.addPicture');
			Route::post('updatePositionPicture', 'ColorController@updatePositionPicture')->name('admin.color.updatePositionPicture');
			Route::get('deletePicture/{id}', 'ColorController@deletePicture')->name('admin.color.deletePicture');
			Route::get('active', 'ColorController@active')->name('admin.color.active');
		});
		Route::get('delete/{id}', 'ColorController@delete')->middleware('admin.role:admin')->name('admin.color.delete');
	});

	Route::prefix('config')->group(function () {
		Route::group(['middleware' => 'admin.role:editor'], function () {
			Route::get('add/{cid}', 'ConfigController@getAdd')->name('admin.config.add');
			Route::post('add/{cid}', 'ConfigController@postAdd')->name('admin.config.add.post');
			Route::get('edit/{id}', 'ConfigController@getEdit')->name('admin.config.edit');
			Route::post('edit/{id}', 'ConfigController@postEdit')->name('admin.config.edit.post');
			Route::get('duplicate/{id}', 'ConfigController@duplicate')->name('admin.config.duplicate');
		});
		Route::get('delete/{id}', 'ConfigController@delete')->middleware('admin.role:admin')->name('admin.config.delete');
	});

	Route::group(['prefix' => 'category', 'middleware' => 'admin.role:admin'], function () {
		Route::get('', 'CategoryController@index')->name('admin.category.index');
		Route::get('page', 'CategoryController@page')->name('admin.category.page');
		Route::get('add', 'CategoryController@getAdd')->name('admin.category.add');
		Route::post('add', 'CategoryController@postAdd')->name('admin.category.add.post');
		Route::post('addPage', 'CategoryController@postAddPage')->name('admin.category.addPage');
		Route::get('edit/{id}', 'CategoryController@getEdit')->name('admin.category.edit');
		Route::post('edit/{id}', 'CategoryController@postEdit')->name('admin.category.edit.post');
		Route::post('editSeo/{id}', 'CategoryController@editSeo')->name('admin.category.editSeo');
		Route::get('delete/{id}', 'CategoryController@delete')->name('admin.category.delete');
		Route::get('showCategory', 'CategoryController@showCategory')->name('admin.category.showCategory');
		Route::post('slide-product/{id}', 'CategoryController@slideProduct')->name('admin.category.slide-product');
		Route::post('list-product/{id}', 'CategoryController@listProduct')->name('admin.category.list-product');
		Route::get('deletePicture/{id}', 'CategoryController@deletePicture')->name('admin.category.deletePicture');
		Route::get('deletePictureMobile/{id}', 'CategoryController@deletePictureMobile')->name('admin.category.deletePictureMobile');
	});

	Route::group(['prefix' => 'featured-categories', 'middleware' => 'admin.role:admin'], function () {
		Route::get('', 'FeaturedCategoryController@index')->name('admin.featured_categories.index');
		Route::post('save', 'FeaturedCategoryController@save')->name('admin.featured_categories.save');
		Route::post('reset', 'FeaturedCategoryController@reset')->name('admin.featured_categories.reset');
	});

	Route::group(['prefix' => 'home-deals', 'middleware' => 'admin.role:admin'], function () {
		Route::get('', 'HomeDealController@index')->name('admin.home_deals.index');
		Route::get('search-products', 'HomeDealController@searchProducts')->name('admin.home_deals.search_products');
		Route::post('save', 'HomeDealController@save')->name('admin.home_deals.save');
		Route::post('reset', 'HomeDealController@reset')->name('admin.home_deals.reset');
	});

	Route::group(['prefix' => 'gift', 'middleware' => 'admin.role:admin'], function () {
		Route::get('', 'GiftController@index')->name('admin.gift.index');
		Route::get('add', 'GiftController@getAdd')->name('admin.gift.add');
		Route::post('add', 'GiftController@postAdd')->name('admin.gift.add.post');
		Route::get('edit/{id}', 'GiftController@getEdit')->name('admin.gift.edit');
		Route::post('edit/{id}', 'GiftController@postEdit')->name('admin.gift.edit.post');
		Route::get('delete/{id}', 'GiftController@delete')->name('admin.gift.delete');
	});

	Route::group(['prefix' => 'promotion', 'middleware' => 'admin.role:admin'], function () {
		Route::get('', 'PromotionController@index')->name('admin.promotion.index');
		Route::get('add', 'PromotionController@getAdd')->name('admin.promotion.add');
		Route::post('add', 'PromotionController@postAdd')->name('admin.promotion.add.post');
		Route::get('edit/{id}', 'PromotionController@getEdit')->name('admin.promotion.edit');
		Route::post('edit/{id}', 'PromotionController@postEdit')->name('admin.promotion.edit.post');
		Route::get('delete/{id}', 'PromotionController@delete')->name('admin.promotion.delete');
	});

	Route::group(['prefix' => 'user', 'middleware' => 'admin.role:super'], function () {
		Route::get('', 'UserController@index')->name('admin.user.index');
		Route::get('add', 'UserController@getAdd')->name('admin.user.add');
		Route::post('add', 'UserController@postAdd')->name('admin.user.add.post');
		Route::get('edit/{id}', 'UserController@getEdit')->name('admin.user.edit');
		Route::post('edit/{id}', 'UserController@postEdit')->name('admin.user.edit.post');
		Route::get('delete/{id}', 'UserController@delete')->name('admin.user.delete');
	});

	Route::group(['prefix' => 'categoryblog', 'middleware' => 'admin.role:admin'], function () {
		Route::get('', 'CategoryBlogController@index')->name('admin.categoryblog.index');
		Route::get('add', 'CategoryBlogController@getAdd')->name('admin.categoryblog.add');
		Route::post('add', 'CategoryBlogController@postAdd')->name('admin.categoryblog.add.post');
		Route::get('edit/{id}', 'CategoryBlogController@getEdit')->name('admin.categoryblog.edit');
		Route::post('edit/{id}', 'CategoryBlogController@postEdit')->name('admin.categoryblog.edit.post');
		Route::get('delete/{id}', 'CategoryBlogController@delete')->name('admin.categoryblog.delete');
	});

	Route::prefix('blog')->group(function () {
		Route::group(['middleware' => 'admin.role:editor'], function () {
			Route::get('', 'BlogController@index')->name('admin.blog.index');
			Route::get('add', 'BlogController@getAdd')->name('admin.blog.add');
			Route::post('add', 'BlogController@postAdd')->name('admin.blog.add.post');
			Route::get('edit/{id}', 'BlogController@getEdit')->name('admin.blog.edit');
			Route::post('edit/{id}', 'BlogController@postEdit')->name('admin.blog.edit.post');
			Route::post('translate-ai/{id}', 'BlogController@translateAi')->name('admin.blog.translate_ai');
			Route::get('active', 'BlogController@active')->name('admin.blog.active');
		});
		Route::get('delete/{id}', 'BlogController@delete')->middleware('admin.role:admin')->name('admin.blog.delete');
	});

	Route::group(['prefix' => 'parameter', 'middleware' => 'admin.role:admin'], function () {
		Route::get('', 'ParameterController@index')->name('admin.parameter.index');
		Route::get('add', 'ParameterController@getAdd')->name('admin.parameter.add');
		Route::post('add', 'ParameterController@postAdd')->name('admin.parameter.add.post');
		Route::get('edit/{id}', 'ParameterController@getEdit')->name('admin.parameter.edit');
		Route::post('edit/{id}', 'ParameterController@postEdit')->name('admin.parameter.edit.post');
		Route::get('delete/{id}', 'ParameterController@delete')->name('admin.parameter.delete');
		Route::get('showParameter', 'ParameterController@showParameter')->name('admin.parameter.showParameter');
		Route::get('position', 'ParameterController@position')->name('admin.parameter.position');
	});

	Route::prefix('order')->group(function () {
		Route::group(['middleware' => 'admin.role:sales'], function () {
			Route::get('', 'OrderController@index')->name('admin.order.index');
			Route::get('show/{id}', 'OrderController@show')->name('admin.order.show');
			Route::post('/set-status', 'OrderController@setStatus')->name('admin.order.set_status');
		});
		Route::group(['middleware' => 'admin.role:admin'], function () {
			Route::get('delete/{id}', 'OrderController@delete')->name('admin.order.delete');
			Route::get('destroy/{id}', 'OrderController@destroy')->name('admin.order.destroy');
		});
	});

	// === Quản lý khách hàng StoreCustomer (B2C) ===
	Route::prefix('store-customer')->group(function () {
		Route::group(['middleware' => 'admin.role:sales'], function () {
			Route::get('', 'StoreCustomerController@index')->name('admin.store_customer.index');
			Route::get('{id}', 'StoreCustomerController@show')->name('admin.store_customer.show');
			Route::post('ajax/update-order-status', 'StoreCustomerController@updateOrderStatus')->name('admin.store_customer.update_status');
			Route::get('ajax/order-detail/{id}', 'StoreCustomerController@orderDetail')->name('admin.store_customer.order_detail');
		});
		Route::get('{id}/delete', 'StoreCustomerController@destroy')->middleware('admin.role:admin')->name('admin.store_customer.destroy');
	});

	// === Quản lý liên hệ B2B ===
	Route::prefix('b2b-contact')->group(function () {
		Route::group(['middleware' => 'admin.role:sales'], function () {
			Route::get('', 'B2bContactController@index')->name('admin.b2b_contact.index');
			Route::get('{id}', 'B2bContactController@show')->name('admin.b2b_contact.show');
			Route::post('ajax/toggle-status', 'B2bContactController@toggleStatus')->name('admin.b2b_contact.toggle_status');
			Route::post('ajax/set-status', 'B2bContactController@setStatus')->name('admin.b2b_contact.set_status');
		});
		Route::get('{id}/delete', 'B2bContactController@destroy')->middleware('admin.role:admin')->name('admin.b2b_contact.destroy');
	});

    Route::group(['prefix' => 'campaign', 'as' => 'admin.campaign.', 'middleware' => 'admin.role:admin'], function() {
        Route::get('/', 'CampaignController@index')->name('index');
        Route::post('/store', 'CampaignController@store')->name('store');
        Route::post('/ajax-update', 'CampaignController@ajaxUpdateField')->name('ajaxUpdateField');

        Route::get('/{id}/products', 'CampaignController@products')->name('products');
        Route::post('/{id}/add-products', 'CampaignController@addProducts')->name('addProducts');
        
        Route::post('/ajax-item-update', 'CampaignController@ajaxUpdateItemField')->name('ajaxUpdateItemField');
        Route::get('/delete-item/{id}', 'CampaignController@deleteItem')->name('deleteItem');
        Route::get('/deletePicture/{id}', 'CampaignController@deletePicture')->name('deletePicture');
        Route::post('/updatePositions', 'CampaignController@updatePositions')->name('updatePositions');
    });

    Route::group(['prefix' => 'upsale', 'as' => 'admin.upsale.', 'middleware' => 'admin.role:admin'], function() {
        Route::get('', 'UpsaleController@index')->name('index');
        Route::get('index', 'UpsaleController@index2')->name('index2');
        Route::get('ajax-configs', 'UpsaleController@ajaxGetConfigs')->name('ajaxGetConfigs');
        Route::post('add-products', 'UpsaleController@addProducts')->name('addProducts');
        Route::post('ajax-update-field', 'UpsaleController@ajaxUpdateItemField')->name('ajaxUpdateItemField');
        Route::post('ajax-bulk-discount', 'UpsaleController@ajaxBulkDiscount')->name('ajaxBulkDiscount');
        Route::post('ajax-bulk-scope', 'UpsaleController@ajaxBulkScope')->name('ajaxBulkScope');
        Route::post('update-positions', 'UpsaleController@updatePositions')->name('updatePositions');
        Route::post('ajax-toggle-global', 'UpsaleController@ajaxToggleGlobal')->name('ajaxToggleGlobal');
        Route::post('delete-category', 'UpsaleController@deleteCategory')->name('deleteCategory');
        Route::delete('delete/{id}', 'UpsaleController@deleteItem')->name('deleteItem');
    });

	Route::group(['prefix' => 'banner', 'middleware' => 'admin.role:admin'], function () {
		Route::get('', 'BannerController@index')->name('admin.banner.index');
		Route::post('updateBanner', 'BannerController@updateBanner')->name('admin.banner.updateBanner');
		Route::get('delete-mobile/{id}', 'BannerController@deleteMobile')->name('admin.banner.deleteMobile');
		Route::get('delete-en/{id}', 'BannerController@deleteEn')->name('admin.banner.deleteEn');

		Route::post('promo/store', 'BannerController@storePromoBanner')->name('admin.banner.promo.store');
		Route::post('promo/reorder', 'BannerController@reorderPromoBanners')->name('admin.banner.promo.reorder');
		Route::post('promo/{id}/update', 'BannerController@updatePromoBanner')->name('admin.banner.promo.update');
		Route::post('promo/{id}/toggle', 'BannerController@togglePromoBanner')->name('admin.banner.promo.toggle');
		Route::post('promo/{id}/move', 'BannerController@movePromoBanner')->name('admin.banner.promo.move');
		Route::get('promo/{id}/delete', 'BannerController@destroyPromoBanner')->name('admin.banner.promo.delete');
		Route::get('promo/{id}/delete-image/{field}', 'BannerController@deletePromoBannerImage')->name('admin.banner.promo.deleteImage');
	});

	Route::group(['prefix' => 'review', 'middleware' => 'admin.role:admin'], function () {
		Route::get('', 'ReviewController@index')->name('admin.review.index');
		Route::get('active', 'ReviewController@active')->name('admin.review.active');
		Route::get('delete/{id}', 'ReviewController@delete')->name('admin.review.delete');
		Route::get('accept/{id}', 'ReviewController@accept')->name('admin.review.accept');
	});

    Route::group(['prefix' => 'tool', 'middleware' => 'admin.role:admin'], function () {
	// Tool update giá qua google sheet
    Route::get('', 'ToolController@index')->name('admin.tool.index');

    Route::get('/update-price-sheet', 'ToolController@indexUpdatePriceSheet')->name('admin.tool.price_sheet.index');
    Route::post('/update-price-sheet/fetch', 'ToolController@fetchSheetPreview')->name('admin.tool.price_sheet.fetch');
    Route::post('/update-price-sheet/preview-diff', 'ToolController@previewPriceDiff')->name('admin.tool.price_sheet.preview_diff');
    Route::post('/update-price-sheet/execute', 'ToolController@executePriceUpdate')->name('admin.tool.price_sheet.execute');
    // Tool gắn Parameter hàng loạt cho Product (qua Config name & Product ID)
    Route::get('/parameter-product', 'ToolController@indexParameterTool')->name('admin.tool.parameter.index');
    Route::get('/parameter-product/by-type', 'ToolController@getParametersByType')->name('admin.tool.parameter.by_type');
    Route::post('/parameter-product/preview', 'ToolController@previewParameterProducts')->name('admin.tool.parameter.preview');
    Route::post('/parameter-product/execute', 'ToolController@executeParameterProducts')->name('admin.tool.parameter.execute');
});

	// === Quản lý Đa Ngôn Ngữ (i18n: UI Blade, Cron Job DB, Ngôn ngữ, Glossary - chỉ Super Admin) ===
	Route::group(['prefix' => 'translations', 'middleware' => 'admin.role:super', 'as' => 'admin.translation.'], function () {
		Route::get('/ui', 'TranslationController@uiIndex')->name('ui');
		Route::post('/ui/save', 'TranslationController@uiSave')->name('ui.save');
		Route::post('/ui/store', 'TranslationController@uiStore')->name('ui.store');
		Route::post('/ui/compile', 'TranslationController@uiCompile')->name('ui.compile');
		Route::post('/ui/scan', 'TranslationController@uiScan')->name('ui.scan');
		Route::post('/ui/ai-translate', 'TranslationController@uiAiTranslate')->name('ui.ai');
		Route::get('/ui/export', 'TranslationController@uiExportExcel')->name('ui.export');
		Route::post('/ui/import', 'TranslationController@uiImportExcel')->name('ui.import');

		Route::get('/content', 'TranslationController@contentIndex')->name('content');
		Route::post('/content/save', 'TranslationController@contentSave')->name('content.save');
		Route::post('/content/ai-translate', 'TranslationController@contentAiTranslate')->name('content.ai');

		Route::get('/monitor', 'TranslationController@monitor')->name('monitor');
		Route::post('/monitor/enqueue', 'TranslationController@enqueueJobs')->name('monitor.enqueue');
		Route::post('/monitor/run-batch', 'TranslationController@runBatch')->name('monitor.run');
		Route::post('/monitor/retry-failed', 'TranslationController@retryFailed')->name('monitor.retry');
		Route::post('/monitor/migrate-policies', 'TranslationController@migrateLegacyPolicies')->name('monitor.migrate_policies');
		Route::post('/monitor/clear-logs', 'TranslationController@clearMonitorLogs')->name('monitor.clear_logs');

		Route::get('/languages', 'TranslationController@languages')->name('languages');
		Route::post('/languages/store', 'TranslationController@storeLanguage')->name('languages.store');
		Route::post('/languages/{id}/toggle', 'TranslationController@toggleLanguage')->name('languages.toggle');

		Route::get('/glossary', 'TranslationController@glossary')->name('glossary');
		Route::post('/glossary/store', 'TranslationController@storeGlossary')->name('glossary.store');
		Route::post('/glossary/{id}/delete', 'TranslationController@deleteGlossary')->name('glossary.delete');
	});
});

// === Nhóm Route Đa Ngôn Ngữ (/{locale}/... cho EN và mọi ngôn ngữ mới trong bảng languages) ===
// Giữ nguyên 100% route gốc Tiếng Việt phía trên; SetLocale middleware tự bóc tham số {locale}.
$activeNonDefaultLocales = \App\Services\LanguageService::nonDefaultActiveCodes();
$localeRegex = !empty($activeNonDefaultLocales) ? implode('|', $activeNonDefaultLocales) : 'en';

Route::group([
	'prefix'    => '{locale}',
	'where'     => ['locale' => $localeRegex],
	'namespace' => 'Laptop',
	'as'        => 'localized.',
], function () {
	Route::get('', 'IndexController@index')->name('home');
	Route::get('dang-xuat', 'AuthController@logout')->name('logout');
	Route::get('lich-su-mua-hang', '\App\Http\Controllers\Auth\UserController@getPhone')->name('order.history');
	Route::prefix('tai-khoan')->middleware('customer.zalo_refresh')->group(function () {
		Route::get('/', '\App\Http\Controllers\Auth\UserController@index')->name('user.index');
		Route::get('thay-doi-thong-tin', '\App\Http\Controllers\Auth\UserController@edit')->name('user.edit');
		Route::post('cap-nhat-thong-tin', '\App\Http\Controllers\Auth\UserController@updateInfo')->name('user.update_info');
		Route::post('doi-mat-khau', '\App\Http\Controllers\Auth\UserController@changePassword')->name('user.change_password');
		Route::get('don-hang', '\App\Http\Controllers\Auth\UserController@orders')->name('user.orders');
		Route::get('lich-su-mua-hang', '\App\Http\Controllers\Auth\UserController@getPhone')->name('user.getPhone');
		Route::get('chi-tiet-don-hang/{id}', '\App\Http\Controllers\Auth\UserController@detail')->name('user.detail');
		Route::post('huy-don-hang/{id}', '\App\Http\Controllers\Auth\UserController@cancelOrder')->where('id', '[0-9]+')->name('user.cancel_order');
		Route::get('lien-he-b2b', '\App\Http\Controllers\Auth\UserController@b2bContacts')->name('user.b2b_contacts');
		Route::post('lien-he-b2b/{id}/cap-nhat', '\App\Http\Controllers\Auth\UserController@updateB2bContact')->where('id', '[0-9]+')->name('user.b2b_update');
		Route::get('voucher', '\App\Http\Controllers\Auth\UserController@vouchers')->name('user.vouchers');
		Route::post('voucher/claim', '\App\Http\Controllers\Auth\UserController@claimVoucher')->name('user.vouchers.claim');
	});
	Route::get('laptopre/new_paginate', 'AjaxController@new_laptop_paginate')->name('ajax.new_laptop_paginate');
	Route::get('laptopre/index_laptop_paginate', 'IndexController@search_laptop_paginate')->name('index.search_laptop_paginate');
	Route::get('laptopre/mayban_filter', 'PageController@pcFilterAjax')->name('pc_filter');
	Route::get('laptopre/listing_filter', 'PageController@listingFilterAjax')->name('listing_filter');
	Route::get('laptopre/mobile-drawer-panes', 'AjaxController@mobileDrawerPanes')->name('mobile_drawer_panes');
	Route::get('laptopre/search-suggest', 'AjaxController@searchSuggest')->name('search_suggest');
	Route::get('laptopre/detail-policy', 'AjaxController@detailPolicy')->name('detail_policy');
	Route::get('laptopre/detail-ecosystem', 'AjaxController@detailEcosystem')->name('detail_ecosystem');
	Route::get('laptopre/upsale-modal/{configId}', 'AjaxController@upsaleModal')->where('configId', '[0-9]+')->name('upsale_modal');
	Route::get('ban-hang-doanh-nghiep', '\App\Http\Controllers\RouteFallbackController@localizedAbout')->name('about');
	Route::get('huong-dan-phan-mem-ban-quyen', 'IndexController@softwarepage')->name('softwarepage');
	Route::get('tim-kiem', 'IndexController@search')->name('search');
	Route::get('cac-diem-ban-hang', 'IndexController@location')->name('location');
	Route::get('lien-he', 'ComplaintController@index')->name('complaint.index');
	Route::get('laptop-moi', 'LaptopController@index')->name('laptop.index');
	Route::get('laptop', 'LaptopController@search')->name('laptop.search');
	Route::get('tin-tuc', 'BlogController@index')->name('blog.index');
	Route::get('tin-tuc/{slug}.html', 'BlogController@category')->name('blog.category');
	Route::get('tin-tuc/{slug}-{id}', 'BlogController@detail')->name('blog.detail');
	Route::get('gio-hang', 'CartController@show')->name('cart.index');
	Route::get('dat-hang-thanh-cong', 'OrderController@success')->name('cart.order-success');
	Route::get('tra-gop/{slug}-{id}', 'InstallmentController@index')->name('cart.tragop');
	Route::get('cac-cau-hoi-thuong-gap/{id}', 'IndexController@getPolicy')
		->where('id', '[0-9]+')
		->name('index.get_policy');
	Route::get('cau-hoi-thuong-gap', 'PolicyController@index')->name('policy.index');
	Route::get('cau-hoi-thuong-gap/{slug}/{brand}', 'PolicyController@brandPolicy')->name('policy.brand');
	Route::get('cau-hoi-thuong-gap/{slug}', 'PolicyController@show')->name('policy.show');
	Route::get('khuyen-mai', 'SaleController@index')->name('sale.index');
	Route::get('back-to-school', 'SaleController@backtoschool')->name('sale.backtoschool');
	Route::get('sale-he-ruc-ro', 'SaleController@muahe')->name('sale.muahe');
	Route::get('dai-tiec-build-pc', 'SaleController@buildpc')->name('sale.buildpc');
	Route::get('sale-trung-thu', 'SaleController@trungthu')->name('sale.trungthu');
	Route::get('laptop-{slug}', 'LaptopController@category')->where('slug', '[a-zA-Z0-9\-_]+')->name('laptop.category');
	Route::get('phu-kien-{slug}', 'PageController@categoryAccesory')->where('slug', '[a-zA-Z0-9\-_]+')->name('page_phu_kien_slug_');
	Route::get('may-ban-{slug}', 'PageController@categoryPC')->where('slug', '[a-zA-Z0-9\-_]+')->name('page_may_ban_slug_');
	Route::get('man-hinh-may-tinh-{slug}', 'PageController@categoryScreen')->where('slug', '[a-zA-Z0-9\-_]+')->name('page_man_hinh_may_tinh_slug_');
	Route::get('may-tinh-bang-{slug}', 'PageController@categoryTablet')->where('slug', '[a-zA-Z0-9\-_]+')->name('page_may_tinh_bang_slug_');
	Route::get('thiet-bi-van-phong-{slug}', 'PageController@categoryDevice')->where('slug', '[a-zA-Z0-9\-_]+')->name('page_thiet_bi_van_phong_slug_');
	Route::get('thiet-bi-mang-{slug}', 'PageController@categoryNetwork')->where('slug', '[a-zA-Z0-9\-_]+')->name('page_thiet_bi_mang_slug_');
	Route::get('thiet-bi-luu-tru-{slug}', 'PageController@categoryStorage')->where('slug', '[a-zA-Z0-9\-_]+')->name('page_thiet_bi_luu_tru_slug_');
	Route::get('linh-kien-pc-{slug}', 'PageController@categoryAPC')->where('slug', '[a-zA-Z0-9\-_]+')->name('page_linh_kien_pc_slug_');
	Route::get('linh-kien-laptop-{slug}', 'PageController@categoryALaptop')->where('slug', '[a-zA-Z0-9\-_]+')->name('page_linh_kien_laptop_slug_');
	Route::get('phan-mem-hoc-sinh-sinh-vien', 'PageController@hssv')->name('page_phan_mem_hoc_sinh_sinh_vien');
	Route::get('phan-mem-doanh-nghiep', 'PageController@hssv')->name('page_phan_mem_doanh_nghiep');
	Route::get('phan-mem-{slug}', 'PageController@categorySoft')->where('slug', '[a-zA-Z0-9\-_]+')->name('page_phan_mem_slug_');
	Route::get('dong-ho-thong-minh-{slug}', 'PageController@categorySmartWatch')->where('slug', '[a-zA-Z0-9\-_]+')->name('page_dong_ho_thong_minh_slug_');
	Route::get('hang-thanh-ly', 'PageController@searchThanhLy')->name('page_hang_thanh_ly');
	Route::get('phu-kien', 'PageController@searchAccesory')->name('page_phu_kien');
	Route::get('may-ban', 'PageController@searchPC')->name('page_may_ban');
	Route::get('man-hinh-may-tinh', 'PageController@searchScreen')->name('page_man_hinh_may_tinh');
	Route::get('may-tinh-bang', 'PageController@searchTablet')->name('page_may_tinh_bang');
	Route::get('thiet-bi-van-phong', 'PageController@searchDevice')->name('page_thiet_bi_van_phong');
	Route::get('thiet-bi-mang', 'PageController@searchNetwork')->name('page_thiet_bi_mang');
	Route::get('thiet-bi-luu-tru', 'PageController@searchStorage')->name('page_thiet_bi_luu_tru');
	Route::get('linh-kien-pc', 'PageController@searchAPC')->name('page_linh_kien_pc');
	Route::get('linh-kien-laptop', 'PageController@searchALaptop')->name('page_linh_kien_laptop');
	Route::get('phan-mem', 'PageController@searchSoft')->name('page_phan_mem');
	Route::get('dong-ho-thong-minh', 'PageController@searchSmartWatch')->name('page_dong_ho_thong_minh');
	Route::get('hang-thanh-ly/{slug}', 'LaptopController@detail_thanhly')->name('page_hang_thanh_ly_slug_');
	Route::get('{type}/{detail}', 'LaptopController@detail')->where('type', 'laptop|phu-kien|may-ban|man-hinh-may-tinh|may-tinh-bang|thiet-bi-van-phong|thiet-bi-mang|thiet-bi-luu-tru|linh-kien-pc|linh-kien-laptop|phan-mem|dong-ho-thong-minh')->name('laptop.detail');
});
Route::get('{type}/{detail}', "Laptop\LaptopController@detail")->name('laptop.laptop.detail')->where('type', 'laptop|phu-kien|may-ban|man-hinh-may-tinh|may-tinh-bang|thiet-bi-van-phong|thiet-bi-mang|thiet-bi-luu-tru|linh-kien-pc|linh-kien-laptop|phan-mem|dong-ho-thong-minh');
Route::get('hang-thanh-ly/{slug}', 'Laptop\LaptopController@detail_thanhly')->name('laptop.laptop.detail_thanhly');
Route::fallback('RouteFallbackController@notFound');