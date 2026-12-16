<?php

namespace App\Support;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

/**
 * PolicyStyleAuditService
 *
 * Kiểm tra toàn bộ bảng `policies` và bản dịch `entity_translations` (entity_type = 'policy'):
 * - Phân loại rạch ròi giữa:
 *   1) Bài viết viết riêng chia 2 cột / 3 cột / nhiều cột trên PC -> GIỮ NGUYÊN `<style>`
 *   2) Bài viết thô từ trên xuống dưới 1 cột chứa `<style>` gây conflict (.th-apple-prose, heading bar chữ tối nền xanh, double ul/li) -> XÓA `<style>` + Chuẩn hoá Apple HIG
 *   3) Bài viết sạch sẵn không có `<style>` -> Chỉ xử lý nếu có lỗi double `<ul><li>` / inline style Word
 * - Xuất danh sách chi tiết cả 2 nhóm + lưu file báo cáo Markdown/JSON đầy đủ.
 * - Tự động đồng bộ `source_hash` (0 tốn token AI) & xóa cache modal/policy sau khi ghi.
 */
class PolicyStyleAuditService
{
    /**
     * Chạy kiểm tra (hoặc áp dụng cập nhật khi apply = true).
     *
     * @param array         $options
     * @param callable|null $logger
     * @return array
     */
    public function run(array $options = [], $logger = null)
    {
        $apply      = !empty($options['apply']);
        $keepIds    = $this->parseIdList($options['keep_ids'] ?? '');
        $removeIds  = $this->parseIdList($options['remove_ids'] ?? '');
        $onlyIds    = $this->parseIdList($options['only_ids'] ?? '');
        $reportPath = !empty($options['report_path'])
            ? (string) $options['report_path']
            : storage_path('app/policy-style-audit-report.md');

        if (!Schema::hasTable('policies')) {
            return ['error' => 'Bảng policies không tồn tại'];
        }

        $selectCols = ['id', 'question', 'slug', 'type', 'category_id', 'answer'];
        $hasQuestionEn = Schema::hasColumn('policies', 'question_en');
        $hasAnswerEn   = Schema::hasColumn('policies', 'answer_en');
        if ($hasQuestionEn) {
            $selectCols[] = 'question_en';
        }
        if ($hasAnswerEn) {
            $selectCols[] = 'answer_en';
        }

        $query = DB::table('policies')->select($selectCols)->orderBy('id', 'asc');
        if (!empty($onlyIds)) {
            $query->whereIn('id', $onlyIds);
        }
        $policies = $query->get();

        // Nạp bản dịch EN trong entity_translations để xử lý đồng bộ cả VI & EN
        $entityTransByPolicy = [];
        $hasEntityTrans = Schema::hasTable('entity_translations');
        if ($hasEntityTrans) {
            $etRows = DB::table('entity_translations')
                ->where('entity_type', 'policy')
                ->where('field', 'answer')
                ->when(!empty($onlyIds), function ($q) use ($onlyIds) {
                    $q->whereIn('entity_id', $onlyIds);
                })
                ->get(['id', 'entity_id', 'locale', 'value']);

            foreach ($etRows as $et) {
                $entityTransByPolicy[(int) $et->entity_id][] = $et;
            }
        }

        $removedList = [];
        $keptList    = [];
        $cleanList   = [];
        $changedPolicyIds = [];

        $synchronizer = new AppleDbProseSynchronizer();

        foreach ($policies as $pol) {
            $pid   = (int) $pol->id;
            $title = trim(strip_tags((string) ($pol->question ?? 'Policy #' . $pid)));
            $slug  = trim((string) ($pol->slug ?? ''));
            $status = trim((string) ($pol->type ?? 'active'));

            $viHtml = (string) ($pol->answer ?? '');
            $enHtml = $hasAnswerEn ? (string) ($pol->answer_en ?? '') : '';
            $etRows = $entityTransByPolicy[$pid] ?? [];

            // Gom toàn bộ các biến thể HTML để phát hiện <style> & kiểm tra bố cục đa cột
            $sources = [
                'vi' => $viHtml,
                'en' => $enHtml,
            ];
            foreach ($etRows as $idx => $etRow) {
                $sources['et_' . $etRow->locale . '_' . $etRow->id] = (string) ($etRow->value ?? '');
            }

            $analysis = $this->analyzePolicyAcrossLocales($sources);
            $hasAnyStyle = $analysis['has_style'];
            $isMultiCol  = $analysis['is_multi_column'];

            // Quyết định cuối cùng (tôn trọng --keep-ids / --remove-ids trước)
            if (in_array($pid, $keepIds, true)) {
                $decision = $hasAnyStyle ? 'KEEP_MULTI_COLUMN' : 'CLEAN_NO_STYLE';
                if ($hasAnyStyle) {
                    $analysis['keep_reasons'][] = 'Chỉ định giữ nguyên qua --keep-ids';
                }
            } elseif (in_array($pid, $removeIds, true)) {
                $decision = $hasAnyStyle ? 'REMOVE_STYLE' : 'CLEAN_NO_STYLE';
                if ($hasAnyStyle) {
                    $analysis['conflicts'][] = 'Chỉ định xóa qua --remove-ids';
                }
            } elseif (!$hasAnyStyle) {
                $decision = 'CLEAN_NO_STYLE';
            } elseif ($isMultiCol) {
                $decision = 'KEEP_MULTI_COLUMN';
            } else {
                $decision = 'REMOVE_STYLE';
            }

            $stripStylesFlag = ($decision === 'REMOVE_STYLE');
            $shouldNormalizeThisPolicy = ($decision !== 'KEEP_MULTI_COLUMN') || $analysis['has_double_li'];
            $updatedFields = [];
            $policyUpdates = [];

            if ($shouldNormalizeThisPolicy) {
                // Kiểm tra & chuẩn hóa VI (`answer`)
                if (trim($viHtml) !== '') {
                    $normalizedVi = AppleProseNormalizer::normalize($viHtml, $title, [
                        'strip_styles'       => $stripStylesFlag,
                        'clean_double_lists' => true,
                    ]);
                    if ($normalizedVi !== null && $normalizedVi !== $viHtml) {
                        $policyUpdates['answer'] = $normalizedVi;
                        $updatedFields[] = 'VI(answer)';
                    }
                }

                // Kiểm tra & chuẩn hóa EN (`answer_en`)
                if ($hasAnswerEn && trim($enHtml) !== '') {
                    $enTitle = ($hasQuestionEn && !empty($pol->question_en)) ? trim(strip_tags((string) $pol->question_en)) : $title;
                    $normalizedEn = AppleProseNormalizer::normalize($enHtml, $enTitle, [
                        'strip_styles'       => $stripStylesFlag,
                        'clean_double_lists' => true,
                    ]);
                    if ($normalizedEn !== null && $normalizedEn !== $enHtml) {
                        $policyUpdates['answer_en'] = $normalizedEn;
                        $updatedFields[] = 'EN(answer_en)';
                    }
                }

                // Kiểm tra & chuẩn hóa `entity_translations`
                $etUpdates = [];
                foreach ($etRows as $etRow) {
                    $etVal = (string) ($etRow->value ?? '');
                    if (trim($etVal) === '') {
                        continue;
                    }
                    $etTitle = ($etRow->locale === 'en' && $hasQuestionEn && !empty($pol->question_en))
                        ? trim(strip_tags((string) $pol->question_en))
                        : $title;
                    $normalizedEt = AppleProseNormalizer::normalize($etVal, $etTitle, [
                        'strip_styles'       => $stripStylesFlag,
                        'clean_double_lists' => true,
                    ]);
                    if ($normalizedEt !== null && $normalizedEt !== $etVal) {
                        $etUpdates[(int) $etRow->id] = $normalizedEt;
                        $updatedFields[] = 'i18n(' . $etRow->locale . ')';
                    }
                }
            } else {
                $etUpdates = [];
            }

            $hasContentChanges = (!empty($policyUpdates) || !empty($etUpdates));

            if ($apply && $hasContentChanges) {
                if (!empty($policyUpdates)) {
                    DB::table('policies')->where('id', $pid)->update($policyUpdates);
                }
                foreach ($etUpdates as $etId => $newVal) {
                    DB::table('entity_translations')->where('id', $etId)->update(['value' => $newVal]);
                }
                $changedPolicyIds[] = $pid;
            }

            $item = [
                'id'            => $pid,
                'status'        => $status,
                'slug'          => $slug,
                'title'         => $title,
                'style_count'   => $analysis['style_count'],
                'decision'      => $decision,
                'conflicts'     => array_values(array_unique($analysis['conflicts'])),
                'keep_reasons'  => array_values(array_unique($analysis['keep_reasons'])),
                'has_double_li' => $analysis['has_double_li'],
                'updated_cols'  => array_values(array_unique($updatedFields)),
                'changed'       => $hasContentChanges,
            ];

            if ($decision === 'REMOVE_STYLE') {
                $removedList[] = $item;
            } elseif ($decision === 'KEEP_MULTI_COLUMN') {
                $keptList[] = $item;
            } else {
                $cleanList[] = $item;
            }
        }

        // Đồng bộ source_hash để cron dịch đa ngôn ngữ không chạy lại gây tốn token AI + xóa cache giao diện
        $hashesSynced = 0;
        if ($apply && !empty($changedPolicyIds)) {
            $hashesSynced = $synchronizer->syncExistingTranslationHashes(['policies' => $changedPolicyIds]);
            $synchronizer->flushCaches();
        }

        $result = [
            'apply'         => $apply,
            'total_scanned' => count($policies),
            'removed_style' => $removedList,
            'kept_style'    => $keptList,
            'clean_nostyle' => $cleanList,
            'changed_ids'   => $changedPolicyIds,
            'hashes_synced' => $hashesSynced,
            'report_path'   => $reportPath,
        ];

        $this->writeReports($result, $reportPath);

        if ($logger) {
            $logger('info', sprintf(
                '%sQuét %d policy: %d bài xóa <style> (1 cột/conflict), %d bài giữ nguyên <style> (đa cột PC), %d bài sạch sẵn không có <style>.',
                $apply ? '' : '[DRY-RUN] ',
                $result['total_scanned'],
                count($removedList),
                count($keptList),
                count($cleanList)
            ));
        }

        return $result;
    }

    /**
     * Phân tích tất cả bản ngôn ngữ của 1 bài policy:
     * - Có thẻ <style> hay không
     * - Có chia bố cục nhiều cột trên PC (2 cột / 3 cột / Grid / Flex / Bootstrap col) hay chỉ chảy 1 cột từ trên xuống
     * - Các dấu hiệu conflict CSS / lỗi double ul li.
     */
    protected function analyzePolicyAcrossLocales(array $sources)
    {
        $hasStyle = false;
        $styleCount = 0;
        $isMultiColumn = false;
        $conflicts = [];
        $keepReasons = [];
        $hasDoubleLi = false;

        foreach ($sources as $locKey => $html) {
            if (trim((string) $html) === '') {
                continue;
            }

            // 1. Trích xuất toàn bộ <style>...</style>
            $styleContent = '';
            if (preg_match_all('/<style\b[^>]*>([\s\S]*?)<\/style>/i', $html, $sm)) {
                $hasStyle = true;
                $styleCount += count($sm[0]);
                $styleContent = implode("\n", $sm[1]);

                $cssDiag = $this->analyzeCssBlock($styleContent, $html);
                if ($cssDiag['is_multi_col']) {
                    $isMultiColumn = true;
                    $keepReasons = array_merge($keepReasons, $cssDiag['keep_reasons']);
                }
                $conflicts = array_merge($conflicts, $cssDiag['conflicts']);
            }

            // 2. Kiểm tra bố cục đa cột viết trực tiếp bằng inline CSS / class Bootstrap trong HTML
            $htmlBodyNoStyle = preg_replace('/<style\b[^>]*>[\s\S]*?<\/style>/i', '', $html);
            $htmlMultiDiag = $this->detectInlineMultiColumnHtml($htmlBodyNoStyle);
            if ($htmlMultiDiag['is_multi_col']) {
                $isMultiColumn = true;
                $keepReasons = array_merge($keepReasons, $htmlMultiDiag['reasons']);
            }

            // 3. Kiểm tra dấu hiệu lỗi double ul/li (• ✓, • ○, • -, inline list-style cạnh FA icon)
            if ($this->detectDoubleListInHtml($htmlBodyNoStyle)) {
                $hasDoubleLi = true;
                $conflicts[] = 'Lỗi double ul/li (icon hoặc ký tự •/- cạnh dấu chấm danh sách)';
            }
        }

        if ($hasStyle && !$isMultiColumn && empty($conflicts)) {
            $conflicts[] = 'Bài thô 1 cột có nhúng <style> riêng, cần chuẩn hóa về .th-apple-prose';
        }

        return [
            'has_style'       => $hasStyle,
            'style_count'     => $styleCount,
            'is_multi_column' => $isMultiColumn,
            'conflicts'       => $conflicts,
            'keep_reasons'    => $keepReasons,
            'has_double_li'   => $hasDoubleLi,
        ];
    }

    /**
     * Phân tích nội dung CSS bên trong <style>...</style>.
     */
    protected function analyzeCssBlock($css, $fullHtml)
    {
        $isMultiCol = false;
        $keepReasons = [];
        $conflicts = [];

        // Loại bỏ comment CSS trước khi quét
        $cleanCss = preg_replace('/\/\*[\s\S]*?\*\//', ' ', (string) $css);

        // Loại bỏ phần bên trong @media (max-width: ...) theo bộ đếm ngoặc tuyến tính O(N) để không lấy nhầm fallback 1 cột mobile
        $desktopCss = $this->stripMaxWidthMediaQueries($cleanCss);

        // A. Kiểm tra CSS Grid >= 2 cột
        if (preg_match_all('/grid-template-columns\s*:\s*([^;}]+)/i', $desktopCss, $gm)) {
            foreach ($gm[1] as $val) {
                $v = strtolower(trim($val));
                if (preg_match('/repeat\s*\(\s*([2-9]|1[0-2]|auto-fit|auto-fill)\b/', $v, $rm)) {
                    $isMultiCol = true;
                    $keepReasons[] = 'CSS Grid đa cột (grid-template-columns: repeat(' . $rm[1] . ', ...))';
                } else {
                    // Đếm số track thực tế (bỏ qua khoảng trắng trong ngoặc minmax(...) / calc(...))
                    $stripped = preg_replace('/\([^)]*\)/', '(_) ', $v);
                    $tracks = preg_split('/\s+/', trim($stripped));
                    $tracks = array_filter($tracks, function ($tok) {
                        return $tok !== '' && $tok !== '!important';
                    });
                    if (count($tracks) >= 2) {
                        $isMultiCol = true;
                        $keepReasons[] = 'CSS Grid ' . count($tracks) . ' cột (' . Str::limit(trim($val), 36, '...') . ')';
                    }
                }
            }
        }

        // B. Kiểm tra CSS column-count / columns >= 2
        if (preg_match('/(?:column-count|columns)\s*:\s*([2-9])\b/i', $desktopCss, $cm)) {
            $isMultiCol = true;
            $keepReasons[] = 'CSS chia ' . $cm[1] . ' cột (column-count)';
        }

        // C. Kiểm tra Flexbox chia nhiều cột thực sự (không nhầm với flex tiêu đề icon-text đơn lẻ!)
        if (preg_match('/display\s*:\s*(?:inline-)?flex\b/i', $desktopCss)) {
            $hasFlexColRules = (bool) preg_match('/(?:flex\s*:\s*[1-9]|flex-basis\s*:|width\s*:\s*(?:[1-4]\d|50)%|width\s*:\s*calc\s*\(\s*(?:50|33|25)%)/i', $desktopCss);
            $hasColClassHints = (bool) preg_match('/\.(?:[a-z0-9_-]*(?:grid|col|cols|two-col|three-col|split|cards|card-list|pillars|contact-box|benefits|steps|features)[a-z0-9_-]*)\b/i', $desktopCss);
            // Nếu flex-direction: column và không chia cột ngang => chỉ là xếp dọc!
            $onlyFlexColumn = (bool) preg_match('/flex-direction\s*:\s*column/i', $desktopCss) && !preg_match('/flex-direction\s*:\s*row|grid-template-columns|width\s*:\s*(?:[1-4]\d|50)%/i', $desktopCss);

            if (($hasFlexColRules || $hasColClassHints) && !$onlyFlexColumn) {
                // Xác minh thêm xem trong HTML body thực sự có dùng khối grid/card nhiều item hay không
                if ($hasFlexColRules || preg_match_all('/class\s*=\s*["\'][^"\']*(?:card|col|step|pillar|benefit|feature|grid)[^"\']*["\']/i', $fullHtml, $dm) >= 2) {
                    $isMultiCol = true;
                    $keepReasons[] = 'Flexbox bố cục nhiều cột / card song song trên PC';
                }
            }
        }

        // D. Kiểm tra các xung đột CSS điển hình trong <style>
        if (preg_match('/(?:^|[\s},])(?:body|\*|html)\s*\{/i', $cleanCss)) {
            $conflicts[] = 'CSS reset/style đè toàn trang (body/*)';
        }
        if (preg_match('/(?:^|[\s},])(?:[a-z0-9_-]*\s+)?h[1-4](?:\.[a-z0-9_-]+)?\s*\{[^}]*(?:background(?:-color|-image)?\s*:[^;}]*(?:#[0-9a-f]{3,8}|rgb|gradient)|color\s*:)/i', $cleanCss)) {
            $conflicts[] = 'Heading trong <style> có nền màu/màu chữ riêng dễ conflict tương phản';
        }
        if (preg_match('/\bul\s*li\s*::before|\bli\s*::marker|list-style\s*:\s*none/i', $cleanCss)) {
            $conflicts[] = 'CSS list (::before / list-style: none) xung đột dấu chấm .th-apple-prose';
        }
        if (preg_match('/(?:^|[\s},])(?:[a-z0-9_.\s#-]*\s+)?(?:p|ul|ol|li|table|td|th)\s*\{/i', $cleanCss)) {
            $conflicts[] = 'Ghi đè CSS thẻ văn bản cơ bản (p/ul/li/table)';
        }

        return [
            'is_multi_col' => $isMultiCol,
            'keep_reasons' => $keepReasons,
            'conflicts'    => $conflicts,
        ];
    }

    /**
     * Phát hiện chia cột trực tiếp trên HTML body (Bootstrap .col-md-6/4, inline style="display:grid; grid-template-columns:...").
     */
    protected function detectInlineMultiColumnHtml($html)
    {
        $isMultiCol = false;
        $reasons = [];

        if (preg_match('/style\s*=\s*["\'][^"\']*grid-template-columns\s*:\s*(?:repeat\s*\(\s*(?:[2-9]|auto-fit|auto-fill)|(?:1fr|\d+(?:px|%))\s+(?:1fr|\d+(?:px|%)))/i', $html)) {
            $isMultiCol = true;
            $reasons[] = 'Inline CSS Grid chia nhiều cột trong HTML';
        }

        if (preg_match('/\bcol-(?:sm|md|lg|xl)-(?:[1-9]|1[01])\b/i', $html) || preg_match('/\bcol-[2-9]\b/i', $html)) {
            $isMultiCol = true;
            $reasons[] = 'Lưới cột Bootstrap (.col-md-*/col-lg-*) trong HTML';
        }

        return [
            'is_multi_col' => $isMultiCol,
            'reasons'      => $reasons,
        ];
    }

    /**
     * Kiểm tra HTML có dấu hiệu double bullet (<li><i class="fa..."> hoặc <li>• / <li>✓ / inline list-style).
     */
    protected function detectDoubleListInHtml($html)
    {
        if (stripos($html, '<li') === false || stripos($html, '<ul') === false) {
            return false;
        }
        if (preg_match('/<li\b[^>]*>\s*(?:<(?:span|strong|b|em)\b[^>]*>\s*)*(?:&bull;|&#8226;|&#9675;|[\x{2022}\x{25CF}\x{25CB}\x{25E6}\x{25AA}\x{25AB}\x{2713}\x{2714}\x{2705}]|[-\x{2013}\x{2014}]\s+)/iu', $html)) {
            return true;
        }
        if (preg_match('/<li\b[^>]*>\s*<i\b[^>]*class=["\'][^"\']*\bfa[srb]?\b/i', $html)) {
            return true;
        }
        return false;
    }

    /**
     * Lưu báo cáo chi tiết ra file Markdown (dễ đọc & copy) và file JSON cùng thư mục.
     */
    protected function writeReports(array $result, $mdPath)
    {
        $dir = dirname($mdPath);
        if (!is_dir($dir)) {
            @mkdir($dir, 0755, true);
        }

        $lines = [];
        $lines[] = '# Báo cáo Rà soát `<style>` & Lỗi Double `ul/li` trên bảng `policies`';
        $lines[] = '';
        $lines[] = '- Thời gian: ' . date('Y-m-d H:i:s');
        $lines[] = '- Chế độ: ' . ($result['apply'] ? '**APPLY (ĐÃ CẬP NHẬT DB)**' : '**DRY-RUN (CHỈ KIỂM TRA)**');
        $lines[] = '- Tổng số policy quét: **' . $result['total_scanned'] . '**';
        $lines[] = '- Bài cập nhật xóa `<style>` (bài thô 1 cột): **' . count($result['removed_style']) . '**';
        $lines[] = '- Bài giữ nguyên `<style>` (viết riêng đa cột 2/3+ cột PC): **' . count($result['kept_style']) . '**';
        $lines[] = '- Bài sạch sẵn (không có `<style>`): **' . count($result['clean_nostyle']) . '**';
        $lines[] = '- `source_hash` i18n đồng bộ: **' . $result['hashes_synced'] . '** (0 tốn token AI)';
        $lines[] = '';

        $lines[] = '## 1. Danh sách Policy ĐƯỢC UPDATE XÓA `<style>` (Bài thô 1 cột có CSS conflict)';
        $lines[] = '';
        if (empty($result['removed_style'])) {
            $lines[] = '*(Không có bài nào trong nhóm này.)*';
        } else {
            $lines[] = '| ID | Trạng thái | Slug | Tiêu đề | Cột đã xử lý | Lỗi / Lý do |';
            $lines[] = '|---:|:---:|---|---|---|---|';
            foreach ($result['removed_style'] as $r) {
                $lines[] = sprintf(
                    '| %d | %s | `%s` | %s | %s | %s |',
                    $r['id'],
                    $r['status'],
                    $r['slug'],
                    str_replace('|', '&#124;', $r['title']),
                    !empty($r['updated_cols']) ? implode(', ', $r['updated_cols']) : 'Đã khớp chuẩn',
                    str_replace('|', '&#124;', implode('; ', $r['conflicts']))
                );
            }
        }

        $lines[] = '';
        $lines[] = '## 2. Danh sách Policy KHÔNG CẦN UPDATE / GIỮ NGUYÊN `<style>` (Bố cục viết riêng đa cột PC)';
        $lines[] = '';
        if (empty($result['kept_style'])) {
            $lines[] = '*(Không có bài nào trong nhóm này.)*';
        } else {
            $lines[] = '| ID | Trạng thái | Slug | Tiêu đề | Lý do giữ nguyên `<style>` | Xử lý phụ (nếu có) |';
            $lines[] = '|---:|:---:|---|---|---|---|';
            foreach ($result['kept_style'] as $k) {
                $extraNote = !empty($k['updated_cols'])
                    ? ('Chỉ làm sạch HTML/double ul li trên: ' . implode(', ', $k['updated_cols']))
                    : 'Giữ nguyên 100%';
                $lines[] = sprintf(
                    '| %d | %s | `%s` | %s | %s | %s |',
                    $k['id'],
                    $k['status'],
                    $k['slug'],
                    str_replace('|', '&#124;', $k['title']),
                    str_replace('|', '&#124;', implode('; ', $k['keep_reasons'])),
                    $extraNote
                );
            }
        }

        $lines[] = '';
        $lines[] = '## 3. Danh sách Policy KHÔNG CÓ `<style>` (Sạch sẵn)';
        $lines[] = '';
        if (empty($result['clean_nostyle'])) {
            $lines[] = '*(Không có bài nào trong nhóm này.)*';
        } else {
            $lines[] = '| ID | Trạng thái | Slug | Tiêu đề | Ghi chú |';
            $lines[] = '|---:|:---:|---|---|---|';
            foreach ($result['clean_nostyle'] as $c) {
                $note = !empty($c['updated_cols'])
                    ? ('Đã chuẩn hóa double ul li / Word HTML (' . implode(', ', $c['updated_cols']) . ')')
                    : 'Sạch chuẩn Apple HIG';
                $lines[] = sprintf(
                    '| %d | %s | `%s` | %s | %s |',
                    $c['id'],
                    $c['status'],
                    $c['slug'],
                    str_replace('|', '&#124;', $c['title']),
                    $note
                );
            }
        }

        @file_put_contents($mdPath, implode("\n", $lines) . "\n");
        $jsonPath = preg_replace('/\.md$/i', '', $mdPath) . '.json';
        $flags = JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES;
        @file_put_contents($jsonPath, json_encode($result, $flags));
    }

    protected function stripMaxWidthMediaQueries($css)
    {
        if (stripos($css, '@media') === false) {
            return $css;
        }
        $out = '';
        $len = strlen($css);
        $offset = 0;

        while ($offset < $len) {
            if (!preg_match('/@media\b[^{]*max-width[^{]*\{/i', $css, $m, PREG_OFFSET_CAPTURE, $offset)) {
                $out .= substr($css, $offset);
                break;
            }
            $start = $m[0][1];
            $openBracePos = $start + strlen($m[0][0]) - 1;
            $out .= substr($css, $offset, $start - $offset) . ' ';

            $depth = 0;
            $scan = $openBracePos;
            while ($scan < $len) {
                $ch = $css[$scan];
                if ($ch === '{') {
                    $depth++;
                } elseif ($ch === '}') {
                    $depth--;
                    if ($depth <= 0) {
                        $scan++;
                        break;
                    }
                }
                $scan++;
            }
            $offset = $scan;
        }

        return $out;
    }

    protected function parseIdList($raw)
    {
        if (is_array($raw)) {
            $parts = $raw;
        } else {
            $parts = preg_split('/[\s,;]+/', (string) $raw);
        }
        $ids = [];
        foreach ($parts as $p) {
            $n = (int) trim((string) $p);
            if ($n > 0) {
                $ids[$n] = $n;
            }
        }
        return array_values($ids);
    }
}
