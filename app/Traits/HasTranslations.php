<?php

namespace App\Traits;

use App\Model\EntityTranslation;
use App\Services\LanguageService;

/**
 * Trait HasTranslations (Laravel 7 compatible)
 *
 * Hỗ trợ 2 chế độ lưu trữ tối ưu hiệu năng:
 * 1. Bảng dịch chuyên biệt (Dedicated table): khai báo trên Model:
 *      protected $translationModel = \App\Model\ProductTranslation::class;
 *      protected $translationForeignKey = 'product_id';
 * 2. Bảng dịch dùng chung (entity_translations): chỉ cần khai báo:
 *      protected $translationEntityType = 'parameter';
 *      protected $translatableFields = ['name', 'value'];
 *
 * Khi locale hiện tại là ngôn ngữ mặc định ('vi'), tr() trả về trực tiếp thuộc tính gốc
 * với 0 truy vấn DB phát sinh thêm (Zero-overhead cho traffic Tiếng Việt).
 */
trait HasTranslations
{
    use NormalizesAppleProse;

    /**
     * Quan hệ 1-1 tới bản dịch theo locale hiện tại (chỉ dùng cho Dedicated table).
     */
    public function translation()
    {
        if (!empty($this->translationModel)) {
            $fk = $this->translationForeignKey ?? ($this->getTable() . '_id');
            return $this->hasOne($this->translationModel, $fk)
                ->where('locale', app()->getLocale() ?: LanguageService::defaultCode());
        }

        return $this->entityTranslations()
            ->where('locale', app()->getLocale() ?: LanguageService::defaultCode());
    }

    /**
     * Quan hệ 1-N tới tất cả ngôn ngữ (Dedicated table).
     */
    public function translations()
    {
        if (!empty($this->translationModel)) {
            $fk = $this->translationForeignKey ?? ($this->getTable() . '_id');
            return $this->hasMany($this->translationModel, $fk);
        }

        return $this->entityTranslations();
    }

    /**
     * Quan hệ 1-N tới bảng entity_translations (Shared table).
     */
    public function entityTranslations()
    {
        $entityType = $this->getTranslationEntityType();
        return $this->hasMany(EntityTranslation::class, 'entity_id', $this->getKeyName())
            ->where('entity_type', $entityType);
    }

    /**
     * Scope Eager Load bản dịch cho đúng 1 locale (triệt tiêu N+1 Query).
     * Ví dụ: Product::withTranslation()->get();
     * Hoặc giới hạn cột nhẹ cho trang danh sách: Config::withTranslation('en', ['id', 'config_id', 'locale', 'name', 'slug'])->get();
     */
    public function scopeWithTranslation($query, $locale = null, array $columns = null)
    {
        $loc = $locale ?: (app()->getLocale() ?: LanguageService::defaultCode());
        if ($loc === LanguageService::defaultCode()) {
            return $query;
        }

        if (!empty($this->translationModel)) {
            return $query->with([
                'translations' => function ($q) use ($loc, $columns) {
                    if (!empty($columns)) {
                        $q->select($columns);
                    }
                    $q->where('locale', $loc);
                },
            ]);
        }

        return $query->with([
            'entityTranslations' => function ($q) use ($loc) {
                $q->where('locale', $loc);
            },
        ]);
    }

    /**
     * Lấy giá trị trường đã dịch cho locale hiện tại (tự động fallback về tiếng Việt nếu chưa dịch).
     */
    public function tr($field, $locale = null)
    {
        $loc = $locale ?: (app()->getLocale() ?: LanguageService::defaultCode());
        $defaultLoc = LanguageService::defaultCode();

        // Zero overhead cho traffic Tiếng Việt
        if ($loc === $defaultLoc) {
            return $this->getAttribute($field);
        }

        // 1. Dedicated translation table
        if (!empty($this->translationModel)) {
            $row = $this->resolveDedicatedTranslationRow($loc);
            if ($row && isset($row->{$field}) && $row->{$field} !== null && $row->{$field} !== '') {
                return $row->{$field};
            }
            return $this->getAttribute($field);
        }

        // 2. Shared entity_translations table
        $val = $this->resolveSharedTranslationField($field, $loc);
        if ($val !== null && $val !== '') {
            return $val;
        }

        // Fallback tương thích ngược cho bảng policies / category_policies có sẵn cột *_en
        if ($loc === 'en') {
            $legacyCol = $field . '_en';
            $attrs = $this->getAttributes();
            if (array_key_exists($legacyCol, $attrs) && $attrs[$legacyCol] !== null && $attrs[$legacyCol] !== '') {
                return $attrs[$legacyCol];
            }
        }

        return $this->getAttribute($field);
    }

    /**
     * Tính mã băm SHA-256 của dữ liệu nguồn (Tiếng Việt) để Cron phát hiện thay đổi chính xác.
     */
    public function computeTranslationSourceHash(array $fields = null)
    {
        $targetFields = $fields ?: $this->getTranslatableFields();
        $payload = [];
        foreach ($targetFields as $f) {
            $payload[$f] = (string) ($this->getAttribute($f) ?? '');
        }
        return hash('sha256', json_encode($payload, JSON_UNESCAPED_UNICODE));
    }

    public function getTranslationEntityType()
    {
        if (!empty($this->translationEntityType)) {
            return $this->translationEntityType;
        }
        return $this->getTable();
    }

    public function getTranslatableFields()
    {
        return !empty($this->translatableFields) ? $this->translatableFields : ['name'];
    }

    private function resolveDedicatedTranslationRow($locale)
    {
        if ($this->relationLoaded('translations')) {
            return $this->getRelation('translations')->firstWhere('locale', $locale);
        }
        if ($this->relationLoaded('translation')) {
            $rel = $this->getRelation('translation');
            if ($rel && $rel->locale === $locale) {
                return $rel;
            }
        }

        // Lazy-load fallback an toàn (nên luôn dùng withTranslation() ở Controller để tránh N+1)
        $fk = $this->translationForeignKey ?? ($this->getTable() . '_id');
        $modelClass = $this->translationModel;
        $row = $modelClass::where($fk, $this->getKey())->where('locale', $locale)->first();
        $this->setRelation('translations', collect($row ? [$row] : []));
        return $row;
    }

    private function resolveSharedTranslationField($field, $locale)
    {
        if ($this->relationLoaded('entityTranslations')) {
            $row = $this->getRelation('entityTranslations')
                ->first(function ($item) use ($field, $locale) {
                    return $item->locale === $locale && $item->field === $field;
                });
            return $row ? $row->value : null;
        }

        $rows = EntityTranslation::where('entity_type', $this->getTranslationEntityType())
            ->where('entity_id', $this->getKey())
            ->where('locale', $locale)
            ->get();
        $this->setRelation('entityTranslations', $rows);

        $row = $rows->firstWhere('field', $field);
        return $row ? $row->value : null;
    }
}
