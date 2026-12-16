<?php

namespace App\Providers;

use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Cache;
use Carbon\Carbon;
use App\Model\Category;

class AppServiceProvider extends ServiceProvider
{
	/**
	 * Register any application services.
	 *
	 * @return void
	 */
	public function register()
	{
		// Tự động tạo các thư mục storage/bootstrap bắt buộc trên server nếu chưa có (tránh lỗi realpath() = false khi optimize:clear / Blade)
		foreach ([
			storage_path('framework/views'),
			storage_path('framework/sessions'),
			storage_path('framework/cache/data'),
			storage_path('logs'),
			base_path('bootstrap/cache'),
		] as $requiredDir) {
			if (!is_dir($requiredDir)) {
				@mkdir($requiredDir, 0755, true);
			}
		}

		$i18nHelper = app_path('Helpers/i18n.php');
		if (is_file($i18nHelper)) {
			require_once $i18nHelper;
		}
		$assetHelper = app_path('Helpers/assets.php');
		if (is_file($assetHelper)) {
			require_once $assetHelper;
		}
		if (class_exists(\Laravel\Socialite\SocialiteServiceProvider::class)) {
			$this->app->register(\Laravel\Socialite\SocialiteServiceProvider::class);
			if (class_exists(\Laravel\Socialite\Facades\Socialite::class)) {
				\Illuminate\Foundation\AliasLoader::getInstance()->alias('Socialite', \Laravel\Socialite\Facades\Socialite::class);
			}
		}
	}

	/**
	 * Bootstrap any application services.
	 *
	 * @return void
	 */
	public function boot()
	{
		Schema::defaultStringLength(191);

		// Khi APP_DEBUG=false hoặc chạy CLI: dùng View Engine chuẩn của Laravel (tránh Ignition CollectsViewExceptions giữ toàn bộ biến view trong RAM)
		$this->app->booted(function () {
			if (!config('app.debug') || $this->app->runningInConsole()) {
				$resolver = $this->app->make('view.engine.resolver');
				$resolver->register('php', function () {
					return new \Illuminate\View\Engines\PhpEngine();
				});
				$resolver->register('blade', function () {
					return new \Illuminate\View\Engines\CompilerEngine($this->app['blade.compiler']);
				});
			}
		});

		// Không query DB khi chạy lệnh Artisan CLI (tránh lỗi migrate/composer khi DB chưa sẵn sàng)
		if ($this->app->runningInConsole()) {
			return;
		}

		// Cache menu & thương hiệu 1 giờ, chỉ nạp 1 lần duy nhất mỗi HTTP request qua View::share (tránh chạy lặp 130+ lần trên mỗi partial product-card)
		view()->composer(['templates.laptop.master', 'templates.laptop.header'], function ($view) {
			static $sharedForLocale = [];
			$locale = app()->getLocale() ?: 'vi';

			if (isset($sharedForLocale[$locale])) {
				return;
			}

			$cacheKey = 'i18n:' . $locale . ':header_menus_v4';
			$menus = Cache::remember($cacheKey, 1800, function () use ($locale) {
				$sideQuery = Category::where('type', 'like', 'sidebar')
					->where('parent_id', 0)
					->orderBy('ordinarily', 'asc');
				$brandQuery = Category::where('parent_id', 7)
					->whereNotIn('slug', ['lg'])
					->orderBy('ordinarily', 'asc')
					->orderBy('id', 'asc');

				if ($locale !== 'vi' && method_exists(Category::class, 'scopeWithTranslation')) {
					$sideQuery->withTranslation($locale)
						->with([
							'child' => function ($q) use ($locale) {
								$q->with(['translations' => function ($tq) use ($locale) {
									$tq->where('locale', $locale);
								}, 'child' => function ($q2) use ($locale) {
									$q2->with(['translations' => function ($tq2) use ($locale) {
										$tq2->where('locale', $locale);
									}]);
								}]);
							},
						]);
					$brandQuery->withTranslation($locale);
				} else {
					$sideQuery->with(['child.child']);
				}

				$rawHeaderCategories = $sideQuery->get();
				$filteredHeaderCategories = class_exists(\App\Support\CategoryVisibility::class)
					? \App\Support\CategoryVisibility::filterHeaderCategories($rawHeaderCategories)
					: $rawHeaderCategories;

				return [
					'header_category' => $filteredHeaderCategories,
					'all_brands'      => $brandQuery->get(),
				];
			});

			$searchCacheKey = 'i18n:' . $locale . ':header_search_suggest_v2';
			$searchSuggest = Cache::remember($searchCacheKey, 300, function () use ($locale) {
				return \App\Support\SearchTelemetry::buildHeaderSuggest($locale);
			});

			view()->share(array_merge($menus, [
				'header_search_suggest' => $searchSuggest,
			]));
			$sharedForLocale[$locale] = true;
		});
	}
}
