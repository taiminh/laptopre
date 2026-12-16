<?php

namespace App\Http\Controllers\Laptop;

use App\Http\Controllers\Controller;
use App\Model\Blog\Blog;
use App\Model\Category;
use App\Model\Config;
use App\Model\Policy;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

class SitemapController extends Controller
{
    const PRODUCT_SITEMAP_LIMIT = 3000;

    private function formatAtom($dt)
    {
        try {
            return ($dt ? Carbon::parse($dt) : Carbon::now())->tz('UTC')->toAtomString();
        } catch (\Throwable $e) {
            return Carbon::now()->tz('UTC')->toAtomString();
        }
    }

    public function index()
    {
        $blogLastMod = $this->formatAtom(DB::table('blogs')->where('active', 1)->max('updated_at'));
        $policyLastMod = $this->formatAtom(DB::table('policies')->where('type', 'active')->max('updated_at'));
        $catLastMod = $this->formatAtom(DB::table('categories')->where(function ($q) {
            $q->where('page', 1)->orWhere('type', 'phu-kien');
        })->max('updated_at'));

        $productLastMod = $this->formatAtom(
            DB::table('configs as cf')
                ->join('colors as c', 'c.id', '=', 'cf.color_id')
                ->join('products as p', 'p.id', '=', 'c.product_id')
                ->where('cf.active', 1)
                ->where('p.active', 1)
                ->max('p.updated_at')
        );

        $productCount = (int) DB::table('configs as cf')
            ->join('colors as c', 'c.id', '=', 'cf.color_id')
            ->join('products as p', 'p.id', '=', 'c.product_id')
            ->where('cf.active', 1)
            ->where('p.active', 1)
            ->count();

        $hasProduct2 = $productCount > self::PRODUCT_SITEMAP_LIMIT;
        $pageLastMod = $productLastMod;

        return response()
            ->view('laptop.sitemap.index', compact(
                'pageLastMod',
                'blogLastMod',
                'policyLastMod',
                'catLastMod',
                'productLastMod',
                'hasProduct2'
            ))
            ->header('Content-Type', 'text/xml; charset=utf-8');
    }

    public function page()
    {
        $paths = [
            ['vi' => '/', 'en' => '/en', 'priority' => '1.0', 'freq' => 'daily'],
            ['vi' => '/laptop-moi', 'en' => '/en/laptop-moi', 'priority' => '0.9', 'freq' => 'daily'],
            ['vi' => '/laptop-cu', 'en' => '/en/laptop-cu', 'priority' => '0.9', 'freq' => 'daily'],
            ['vi' => '/may-ban', 'en' => '/en/may-ban', 'priority' => '0.9', 'freq' => 'daily'],
            ['vi' => '/man-hinh-may-tinh', 'en' => '/en/man-hinh-may-tinh', 'priority' => '0.9', 'freq' => 'daily'],
            ['vi' => '/phu-kien', 'en' => '/en/phu-kien', 'priority' => '0.8', 'freq' => 'daily'],
            ['vi' => '/thiet-bi-van-phong', 'en' => '/en/thiet-bi-van-phong', 'priority' => '0.8', 'freq' => 'weekly'],
            ['vi' => '/thiet-bi-mang', 'en' => '/en/thiet-bi-mang', 'priority' => '0.8', 'freq' => 'weekly'],
            ['vi' => '/thiet-bi-luu-tru', 'en' => '/en/thiet-bi-luu-tru', 'priority' => '0.8', 'freq' => 'weekly'],
            ['vi' => '/linh-kien-pc', 'en' => '/en/linh-kien-pc', 'priority' => '0.8', 'freq' => 'weekly'],
            ['vi' => '/linh-kien-laptop', 'en' => '/en/linh-kien-laptop', 'priority' => '0.8', 'freq' => 'weekly'],
            ['vi' => '/phan-mem', 'en' => '/en/phan-mem', 'priority' => '0.8', 'freq' => 'weekly'],
            ['vi' => '/hang-thanh-ly', 'en' => '/en/hang-thanh-ly', 'priority' => '0.8', 'freq' => 'weekly'],
            ['vi' => '/khuyen-mai', 'en' => '/en/khuyen-mai', 'priority' => '0.8', 'freq' => 'daily'],
            ['vi' => '/tin-tuc', 'en' => '/en/tin-tuc', 'priority' => '0.8', 'freq' => 'daily'],
            ['vi' => '/cau-hoi-thuong-gap', 'en' => '/en/cau-hoi-thuong-gap', 'priority' => '0.8', 'freq' => 'weekly'],
            ['vi' => '/ban-hang-doanh-nghiep', 'en' => '/en/ban-hang-doanh-nghiep', 'priority' => '0.7', 'freq' => 'monthly'],
            ['vi' => '/cac-diem-ban-hang', 'en' => '/en/cac-diem-ban-hang', 'priority' => '0.7', 'freq' => 'monthly'],
            ['vi' => '/lien-he', 'en' => '/en/lien-he', 'priority' => '0.7', 'freq' => 'monthly'],
        ];
        $lastmod = $this->formatAtom(DB::table('products')->where('active', 1)->max('updated_at'));

        return response()
            ->view('laptop.sitemap.page', compact('paths', 'lastmod'))
            ->header('Content-Type', 'text/xml; charset=utf-8');
    }

    public function blog()
    {
        $blogs = Blog::where('active', 1)
            ->orderBy('id', 'desc')
            ->get(['id', 'slug', 'updated_at', 'created_at']);

        return response()
            ->view('laptop.sitemap.blog', ['blogs' => $blogs])
            ->header('Content-Type', 'text/xml; charset=utf-8');
    }

    public function policy()
    {
        $policies = Policy::where('type', 'active')
            ->orderBy('id', 'asc')
            ->get();

        $faqLastMod = $this->formatAtom(DB::table('policies')->where('type', 'active')->max('updated_at'));

        return response()
            ->view('laptop.sitemap.policy', [
                'policies' => $policies,
                'faqLastMod' => $faqLastMod,
            ])
            ->header('Content-Type', 'text/xml; charset=utf-8');
    }

    public function category()
    {
        $allowedPrefixTypes = [
            'laptop', 'phu-kien', 'may-ban', 'man-hinh-may-tinh', 'may-tinh-bang',
            'thiet-bi-van-phong', 'thiet-bi-mang', 'thiet-bi-luu-tru',
            'linh-kien-pc', 'linh-kien-laptop', 'phan-mem', 'dong-ho-thong-minh',
        ];

        $categories = Category::where(function ($q) {
                $q->where('page', 1)->orWhere('type', 'phu-kien');
            })
            ->orderBy('id', 'asc')
            ->get(['id', 'type', 'slug', 'updated_at', 'created_at']);

        $items = [];
        $seen = [];

        foreach ($categories as $cat) {
            $slug = trim((string) $cat->slug);
            $type = trim((string) $cat->type);
            if ($slug === '' || !preg_match('/^[a-zA-Z0-9\-_]+$/', $slug)) {
                continue;
            }
            if ($type === 'trang-chu') {
                $path = '/' . $slug;
            } elseif (in_array($type, $allowedPrefixTypes, true)) {
                $path = '/' . $type . '-' . $slug;
            } else {
                continue;
            }
            $key = strtolower($path);
            if (isset($seen[$key])) {
                continue;
            }
            $seen[$key] = true;
            $items[] = [
                'path' => $path,
                'lastmod' => $this->formatAtom($cat->updated_at ?: $cat->created_at),
            ];
        }

        return response()
            ->view('laptop.sitemap.category', ['items' => $items])
            ->header('Content-Type', 'text/xml; charset=utf-8');
    }

    private function uniqueProductRows()
    {
        $rows = DB::table('configs as cf')
            ->join('colors as c', 'c.id', '=', 'cf.color_id')
            ->join('products as p', 'p.id', '=', 'c.product_id')
            ->where('cf.active', 1)
            ->where('p.active', 1)
            ->orderBy('cf.id', 'asc')
            ->select('cf.id', 'cf.slug', 'cf.updated_at as cf_updated', 'p.type', 'p.updated_at as p_updated')
            ->get();

        $unique = [];
        $seen = [];
        foreach ($rows as $r) {
            $slug = trim((string) $r->slug);
            $type = trim((string) $r->type);
            if ($slug === '' || $type === '') {
                continue;
            }
            $prefix = in_array($type, ['ram-laptop', 'ram-desktop', 'ssd', 'hang-thanh-ly'], true)
                ? 'hang-thanh-ly'
                : $type;
            $path = '/' . $prefix . '/' . $slug;
            $key = strtolower($path);
            if (isset($seen[$key])) {
                continue;
            }
            $seen[$key] = true;
            $unique[] = [
                'path' => $path,
                'lastmod' => $this->formatAtom($r->p_updated ?: $r->cf_updated),
            ];
        }

        return $unique;
    }

    public function product()
    {
        $items = array_slice($this->uniqueProductRows(), 0, self::PRODUCT_SITEMAP_LIMIT);

        return response()
            ->view('laptop.sitemap.product', ['items' => $items])
            ->header('Content-Type', 'text/xml; charset=utf-8');
    }

    public function product2()
    {
        $items = array_slice($this->uniqueProductRows(), self::PRODUCT_SITEMAP_LIMIT, 47000);
        if (empty($items)) {
            abort(404);
        }

        return response()
            ->view('laptop.sitemap.product', ['items' => $items])
            ->header('Content-Type', 'text/xml; charset=utf-8');
    }
}
