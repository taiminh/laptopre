<?php

namespace App\Model\Blog;

use App\Services\LanguageService;
use App\Traits\HasTranslations;
use Illuminate\Database\Eloquent\Model;

class CategoryBlog extends Model
{
    use HasTranslations {
        tr as baseTr;
    }

    protected $translationEntityType = 'category_blog';
    protected $translatableFields = ['name', 'description'];
    protected $fillable = ['name', 'slug'];

    public function blog()
    {
        return $this->hasMany('App\Model\Blog\Blog');
    }

    /**
     * Bản dịch tiếng Anh thủ công (0 token AI) cho toàn bộ danh mục tin tức phổ biến.
     */
    public static function manualEnglishName($viName)
    {
        $raw = trim((string) $viName);
        if ($raw === '') {
            return '';
        }

        $normalized = mb_strtolower(preg_replace('/\s+/', ' ', $raw), 'UTF-8');

        $exactMap = [
            'khuyến mãi'            => 'Promotions',
            'tin khuyến mãi'        => 'Promotions',
            'khuyến mại'            => 'Promotions',
            'ưu đãi'                => 'Promotions',
            'tin công nghệ'         => 'Tech News',
            'tin tức công nghệ'     => 'Tech News',
            'công nghệ'             => 'Tech News',
            'kinh nghiệm'           => 'Tips & Guides',
            'kinh nghiệm hay'       => 'Tips & Guides',
            'kinh nghiệm mua laptop'=> 'Laptop Buying Guides',
            'thủ thuật'             => 'Tips & Tricks',
            'thủ thuật máy tính'    => 'PC Tips & Tricks',
            'thủ thuật laptop'      => 'Laptop Tips & Tricks',
            'thủ thuật hay'         => 'Tips & Tricks',
            'đánh giá'              => 'Reviews',
            'đánh giá sản phẩm'     => 'Product Reviews',
            'đánh giá laptop'       => 'Laptop Reviews',
            'review'                => 'Reviews',
            'tư vấn'                => 'Buying Guides',
            'tư vấn mua hàng'       => 'Buying Guides',
            'tư vấn chọn mua'       => 'Buying Guides',
            'tư vấn laptop'         => 'Laptop Buying Guides',
            'hướng dẫn'             => 'Guides',
            'hướng dẫn sử dụng'     => 'User Guides',
            'so sánh'               => 'Comparisons',
            'so sánh laptop'        => 'Laptop Comparisons',
            'tuyển dụng'            => 'Careers',
            'tin tuyển dụng'        => 'Careers',
            'sự kiện'               => 'Events',
            'tin sự kiện'           => 'Events',
            'tin tức'               => 'News',
            'tin mới'               => 'Latest News',
            'tin tức chung'         => 'General News',
            'thông báo'             => 'Announcements',
            'sản phẩm mới'          => 'New Releases',
            'ra mắt sản phẩm'       => 'Product Launches',
            'bảo hành'              => 'Warranty',
            'chính sách bảo hành'   => 'Warranty Policy',
            'bảo hành & dịch vụ'    => 'Warranty & Services',
            'dịch vụ'               => 'Services',
            'phần mềm'              => 'Software',
            'ứng dụng'              => 'Applications',
            'phụ kiện'              => 'Accessories',
            'gaming'                => 'Gaming',
            'laptop gaming'         => 'Gaming Laptops',
            'đồ họa'                => 'Design & Graphics',
            'thiết kế đồ họa'       => 'Design & Graphics',
            'văn phòng'             => 'Office & Business',
            'laptop văn phòng'      => 'Business & Office Laptops',
            'học sinh - sinh viên'  => 'Students',
            'sinh viên'             => 'Students',
            'pc - máy bàn'          => 'Desktop PCs',
            'máy bàn'               => 'Desktop PCs',
            'build pc'              => 'Custom PC Builds',
            'màn hình'              => 'Monitors',
            'laptop'                => 'Laptops',
            'doanh nghiệp'          => 'Business (B2B)',
            'b2b'                   => 'Business (B2B)',
            'giới thiệu'            => 'About Us',
            'về chúng tôi'          => 'About Us',
        ];

        if (isset($exactMap[$normalized])) {
            return $exactMap[$normalized];
        }

        $partialMap = [
            'khuyến mãi' => 'Promotions',
            'khuyến mại' => 'Promotions',
            'tuyển dụng' => 'Careers',
            'thủ thuật'  => 'Tips & Tricks',
            'đánh giá'   => 'Reviews',
            'tư vấn'     => 'Buying Guides',
            'hướng dẫn'  => 'Guides',
            'kinh nghiệm'=> 'Tips & Guides',
            'công nghệ'  => 'Tech News',
            'sự kiện'    => 'Events',
            'so sánh'    => 'Comparisons',
            'bảo hành'   => 'Warranty',
            'phần mềm'   => 'Software',
            'phụ kiện'   => 'Accessories',
        ];

        foreach ($partialMap as $needle => $enLabel) {
            if (mb_strpos($normalized, $needle, 0, 'UTF-8') !== false) {
                return $enLabel;
            }
        }

        return $raw;
    }

    public function tr($field, $locale = null)
    {
        $val = $this->baseTr($field, $locale);
        $loc = $locale ?: (app()->getLocale() ?: LanguageService::defaultCode());

        if ($field === 'name' && $loc === 'en' && (string) $val === (string) $this->getAttribute('name')) {
            $mapped = self::manualEnglishName($val);
            if ($mapped !== '') {
                return $mapped;
            }
        }

        return $val;
    }
}
