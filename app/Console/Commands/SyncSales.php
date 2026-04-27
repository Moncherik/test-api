<?php

namespace App\Console\Commands;

use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Http;
use App\Models\Sale;

//#[Signature('sync-sales {dateFrom?} {dateTo?}')]
//#[Description('Загрузка продаж')]
class SyncSales extends Command
{
    protected $signature = 'sync-sales {dateFrom?} {dateTo?} {limit=500}';
    protected $description = 'Загрузка продаж';
    public function handle() {
        $this->info('Загрузка продаж...');
        $dateFrom = $this->argument('dateFrom') ?? now()->subDays(30)->format('Y-m-d');
        $dateTo = $this->argument('dateTo') ?? now()->format('Y-m-d');
        $page = 1;
        $limit = $this->argument('limit');
        $key = config('api.key');
        $totalProcessed = 0;
        do {
            $this->line("Загрузка страницы #{$page}...");
            $response = Http::get('http://109.73.206.144:6969/api/sales', [
            'dateFrom' => $dateFrom,
            'dateTo'   => $dateTo,
            'page'     => $page,
            'limit'    => $limit,
            'key'      => $key,
            ]);
        if ($response->failed()) { 
        $this->error("Ошибка API на странице {$page}: " . $response->status());
        break;
        }
        $data = $response->json();
        $items = $data['data'] ?? $data;
        if (empty($items)) {
        $this->line("Данные на странице {$page} отсутствуют. Завершаем.");
        break;
        }
        foreach ($items as $dat) {
            if(!is_array($dat)||!isset($dat['sale_id'], $dat['barcode'])) {
                continue;
            }
            try {
                Sale::updateOrCreate([
                    'sale_id' => $dat['sale_id'],
                ],
                [
                    'g_number'            => $dat['g_number'] ?? null,
                    'date'                => $dat['date'] ?? null,
                    'last_change_date'    => $dat['last_change_date'] ?? null,
                    'supplier_article'    => $dat['supplier_article'] ?? null,
                    'tech_size'           => $dat['tech_size'] ?? null,
                    'barcode'             => $dat['barcode'] ?? null,
                    'total_price'         => $dat['total_price'] ?? 0,
                    'discount_percent'    => $dat['discount_percent'] ?? 0,
                    'is_supply'           => (bool)($dat['is_supply'] ?? false),
                    'is_realization'      => (bool)($dat['is_realization'] ?? false),
                    'promo_code_discount' => $dat['promo_code_discount'] ?? 0,
                    'warehouse_name'      => $dat['warehouse_name'] ?? null,
                    'country_name'        => $dat['country_name'] ?? null,
                    'oblast_okrug_name'   => $dat['oblast_okrug_name'] ?? null,
                    'region_name'         => $dat['region_name'] ?? null,
                    'income_id'           => $dat['income_id'] ?? null,
                    'sale_id_v2'          => $dat['sale_id'] ?? null, // Дублируем или берем из спец поля
                    'odid'                => $dat['odid'] ?? null,
                    'spp'                 => $dat['spp'] ?? 0,
                    'for_pay'             => $dat['for_pay'] ?? 0,
                    'finished_price'      => $dat['finished_price'] ?? 0,
                    'price_with_disc'     => $dat['price_with_disc'] ?? 0,
                    'nm_id'               => $dat['nm_id'] ?? null,
                    'subject'             => $dat['subject'] ?? null,
                    'category'            => $dat['category'] ?? null,
                    'brand'               => $dat['brand'] ?? null,
                    'is_storno'           => isset($dat['is_storno']) ? (int)$dat['is_storno'] : 0,
                ]
                );
                $totalProcessed++;
            } catch (\Exception $e) {
                $this->error("Ошибка бд" . $e->getMessage());
            }
        }
        $page++;
        $hasMore = count($items) === $limit;
    } while ($hasMore);
    $this->info("Синхронизация завершена. Всего обработано: $totalProcessed");
    }
}