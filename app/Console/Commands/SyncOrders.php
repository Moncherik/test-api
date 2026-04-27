<?php

namespace App\Console\Commands;

use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Http;
use App\Models\Order;

//#[Signature('sync-orders {dateFrom?} {dateTo?} {limit=500}')]
//#[Description('Загрузка заказов')]

class SyncOrders extends Command
{
    protected $signature = 'sync-orders {dateFrom?} {dateTo?} {limit=500}';
    protected $description = 'Загрузка заказов';
    public function handle() {
        $this->info('Загрузка');
        $dateFrom = $this->argument('dateFrom') ?? now()->subDays(30)->format('Y-m-d');
        $dateTo = $this->argument('dateTo') ?? now()->format('Y-m-d');
        $page = 1;
        $limit = $this->argument('limit');
        $key = config('api.key');
        $totalProcessed = 0;
        do {
            $this->line("Загрузка страницы #{$page}...");
            $response = Http::get('http://109.73.206.144:6969/api/orders',[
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
            if(!is_array($dat)||!isset($dat['g_number'], $dat['barcode'])) {
                continue;
            }
            try {
                Order::updateOrCreate([
                    'g_number' => $dat['g_number'],
                ],
                [
                    'barcode'          => $dat['barcode'],
                    'date'             => $dat['date'],
                    'last_change_date' => $dat['last_change_date'],
                    'supplier_article' => $dat['supplier_article'],
                    'tech_size'        => $dat['tech_size'],
                    'total_price'      => $dat['total_price'],
                    'discount_percent' => $dat['discount_percent'],
                    'warehouse_name'   => $dat['warehouse_name'],
                    'oblast'           => $dat['oblast'],
                    'income_id'        => $dat['income_id'],
                    'nm_id'            => $dat['nm_id'],
                    'subject'          => $dat['subject'],
                    'category'         => $dat['category'],
                    'brand'            => $dat['brand'],
                    'is_cancel'        => (bool)$dat['is_cancel'],
                    'cancel_dt'        => $dat['cancel_dt'],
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
        $this->info("Синхронизация завершена. Обработано записей: $totalProcessed");
    }
}
