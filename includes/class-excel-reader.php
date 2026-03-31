<?php

namespace PAI;

use PhpOffice\PhpSpreadsheet\IOFactory;

defined('ABSPATH') || exit;

class Excel_Reader
{
    /**
     * Parse an uploaded Excel/CSV file and return rows as associative arrays.
     *
     * Expected columns (flexible – mapped by header row):
     *   name | description | price | sku | category | features
     *
     * @param  string $file_path Absolute path to the uploaded file.
     * @return array{headers: string[], rows: array<int, array<string, string>>}
     */
    public static function parse(string $file_path): array
    {
        $spreadsheet = IOFactory::load($file_path);
        $sheet       = $spreadsheet->getActiveSheet();
        $data        = $sheet->toArray(null, true, true, false);

        if (count($data) < 2) {
            return ['headers' => [], 'rows' => []];
        }

        // Find the header row: skip leading empty rows (some files have blank rows at top).
        $header_index = 0;
        foreach ($data as $i => $row) {
            $non_empty = array_filter($row, fn($v) => trim((string) $v) !== '');
            if (!empty($non_empty)) {
                $header_index = $i;
                break;
            }
        }

        $raw_headers = $data[$header_index];
        $headers     = array_map(fn($h) => self::normalize_header(trim((string) $h)), $raw_headers);
        $data_rows   = array_slice($data, $header_index + 1);

        $rows = [];
        foreach ($data_rows as $row) {
            $mapped = [];
            foreach ($headers as $col_index => $header) {
                if ($header === '') {
                    continue;
                }
                $mapped[$header] = trim((string) ($row[$col_index] ?? ''));
            }
            // Skip completely empty rows.
            if (implode('', $mapped) === '') {
                continue;
            }
            $rows[] = $mapped;
        }

        return ['headers' => $headers, 'rows' => $rows];
    }

    /**
     * Map common Arabic/English header names to internal keys.
     */
    private static function normalize_header(string $header): string
    {
        $map = [
            // English
            'name'           => 'name',
            'product'        => 'name',
            'title'          => 'name',
            'product name'   => 'name',
            'item name'      => 'name',
            'item'           => 'name',
            'description'    => 'description',
            'desc'           => 'description',
            'details'        => 'description',
            'price'          => 'price',
            'cost'           => 'price',
            'unit price'     => 'price',
            'sale price'     => 'price',
            'sku'            => 'sku',
            'code'           => 'sku',
            'product code'   => 'sku',
            'item code'      => 'sku',
            'ref'            => 'sku',
            'reference'      => 'sku',
            'barcode'        => 'sku',
            'category'       => 'category',
            'cat'            => 'category',
            'type'           => 'category',
            'group'          => 'category',
            'department'     => 'category',
            'features'       => 'features',
            'specs'          => 'features',
            'specifications' => 'features',
            'attributes'     => 'features',
            // Arabic
            'اسم المنتج'     => 'name',
            'المنتج'         => 'name',
            'الاسم'          => 'name',
            'اسم'            => 'name',
            'البند'          => 'name',
            'الصنف'          => 'name',
            'الوصف'          => 'description',
            'وصف المنتج'     => 'description',
            'التفاصيل'       => 'description',
            'السعر'          => 'price',
            'سعر البيع'      => 'price',
            'سعر الوحدة'     => 'price',
            'سعر التكلفة'    => 'price',
            'الكود'          => 'sku',
            'كود'            => 'sku',
            'رقم المنتج'     => 'sku',
            'رقم الصنف'      => 'sku',
            'الباركود'       => 'sku',
            'القسم'          => 'category',
            'التصنيف'        => 'category',
            'النوع'          => 'category',
            'المجموعة'       => 'category',
            'المميزات'       => 'features',
            'المواصفات'      => 'features',
            'الخصائص'        => 'features',
            // Brand
            'brand'          => 'brand',
            'الماركة'        => 'brand',
            'الماركه'        => 'brand',
            'الماركه'       => 'brand',
            'الماركة'       => 'brand',
            'اا الماركة'     => 'brand',
            'الشركة'         => 'brand',
            'الشركه'         => 'brand',
            'المصنع'         => 'brand',
            'make'           => 'brand',
            'manufacturer'   => 'brand',
            'vendor'         => 'brand',
            // Notes / remarks
            'ملاحظات'        => 'notes',
            'ملاحظه'         => 'notes',
            'notes'          => 'notes',
            'remarks'        => 'notes',
            'comment'        => 'notes',
            'comments'       => 'notes',
            'link'           => 'notes',
            'url'            => 'notes',
            'رابط'           => 'notes',
        ];

        $lower = mb_strtolower(trim($header));
        // Normalize Arabic alef variants (أ إ آ اا → ا) to handle typos like 'اابل' = 'apple'.
        $normalized = preg_replace('/[أإآ]/u', 'ا', $lower);
        $normalized = preg_replace('/اا+/u', 'ا', $normalized ?? $lower);
        return $map[$normalized] ?? $map[$lower] ?? $lower;
    }
}
