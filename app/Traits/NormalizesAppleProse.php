<?php

namespace App\Traits;

use App\Support\AppleProseNormalizer;
use App\Support\HtmlHeadingSanitizer;

/**
 * Tự động chuẩn hoá nội dung bài viết HTML (Apple HIG) khi Model lưu qua Eloquent.
 * An toàn với PHP 7.2.5+ & Laravel 7.x.
 */
trait NormalizesAppleProse
{
    /**
     * Cột HTML bài viết sẽ được chuẩn hoá toàn diện bởi AppleProseNormalizer.
     *
     * @var array
     */
    protected static $appleProseCols = [
        'detail',
        'content',
        'header_content',
        'footer_content',
        'long_param',
        'status_description',
        'description',
        'p_description1',
        'p_description2',
        'p_description3',
        'p_description4',
        'answer',
        'answer_en',
    ];

    /**
     * Cột HTML cấu trúc (accordion/specs/meta) chỉ loại bỏ <h1> nếu có, không đụng cấu trúc bảng thông số.
     *
     * @var array
     */
    protected static $appleH1OnlyCols = [
        'list_laptop_html',
        'beauty_param',
        'noibat_param',
        'short_param',
        'description_seo',
        'promo',
        'summary_en',
    ];

    /**
     * Laravel tự động gọi boot<TraitName>() trên mọi Model sử dụng trait này.
     */
    public static function bootNormalizesAppleProse()
    {
        static::saving(function ($model) {
            self::applyAppleProseOnModel($model);
        });
    }

    /**
     * Áp dụng chuẩn hoá Apple HIG lên các attribute bẩn của model trước khi ghi DB.
     *
     * @param \Illuminate\Database\Eloquent\Model $model
     * @return void
     */
    public static function applyAppleProseOnModel($model)
    {
        $attrs = $model->getAttributes();
        $table = method_exists($model, 'getTable') ? $model->getTable() : '';

        // Bảng entity_translations chỉ chuẩn hoá với trường nội dung HTML thực sự
        if ($table === 'entity_translations') {
            $etype = isset($attrs['entity_type']) ? (string) $attrs['entity_type'] : '';
            $field = isset($attrs['field']) ? (string) $attrs['field'] : '';
            $allowed = (
                ($etype === 'policy' && $field === 'answer') ||
                ($etype === 'promotion' && $field === 'description') ||
                ($etype === 'branch_market' && $field === 'content')
            );
            if ($allowed && isset($attrs['value']) && is_string($attrs['value'])) {
                $clean = AppleProseNormalizer::normalize($attrs['value']);
                if ($clean !== $attrs['value']) {
                    $model->setAttribute('value', $clean);
                }
            }
            return;
        }

        // Bảng products/categories chỉ chuẩn hoá `description` nếu giá trị thật sự chứa thẻ HTML
        $title = null;
        foreach (['title', 'name', 'question'] as $titleCol) {
            if (!empty($attrs[$titleCol]) && is_string($attrs[$titleCol])) {
                $title = strip_tags($attrs[$titleCol]);
                break;
            }
        }

        foreach (self::$appleProseCols as $col) {
            if (!array_key_exists($col, $attrs) || !is_string($attrs[$col]) || trim($attrs[$col]) === '') {
                continue;
            }
            // Không đụng beauty_param/noibat_param nếu tình cờ tên bảng là categories có `content` là widget
            if (strpos($attrs[$col], '<') === false && strpos($attrs[$col], '```') === false) {
                continue;
            }
            $colTitle = ($col === 'answer_en' && !empty($attrs['question_en']))
                ? strip_tags((string) $attrs['question_en'])
                : $title;
            $clean = AppleProseNormalizer::normalize($attrs[$col], $colTitle);
            if ($clean !== null && $clean !== $attrs[$col]) {
                $model->setAttribute($col, $clean);
            }
        }

        foreach (self::$appleH1OnlyCols as $col) {
            if (array_key_exists($col, $attrs) && is_string($attrs[$col]) && HtmlHeadingSanitizer::hasH1($attrs[$col])) {
                $model->setAttribute($col, HtmlHeadingSanitizer::stripH1($attrs[$col]));
            }
        }
    }
}
