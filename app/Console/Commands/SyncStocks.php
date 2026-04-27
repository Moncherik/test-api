<?php

namespace App\Console\Commands;

use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Http;
use App\Models\Stock;

//#[Signature('sync-stocks {dateFrom?}')]
//#[Description('Загрузка складов')]
class SyncStocks extends Command
{
    protected $signature = 'sync-stocks {dateFrom?} {dateTo?} {limit=500}';
    protected $description = 'Загрузка складов';
        public function handle()
        {
            $this->info('Синхронизация складов');
            $dateFrom = $this->argument('dateFrom') ?? now()->toDateString();
            $this->info("Загрузка остатков на дату: $dateFrom");
            $page = 1;
            $limit = $this->argument('limit');
            $key = config('api.key');
            $totalCreated = 0;

            do {
                $this->line("Загрузка страницы #{$page}...");
                $response = Http::get('http://109.73.206.144:6969/api/stocks', [
                'dateFrom' => $dateFrom,
                'page'     => $page,
                'limit'    => $limit,
                'key'      => $key,
                ]);

                if (!$response->successful()) {
                    $this->error("Ошибка запроса: " . $response->status());
                    break;
                }
                $data = $response->json();
                $items = $data['data'] ?? $data;

                if (empty($items)) {
                    $this->line("Данные отсутствуют.");
                    break;
                }

                foreach($items as $dat) {
                    try {
                        if (!isset($dat['barcode'], $dat['warehouse_name'])) {
                            continue;
                        }
                        Stock::updateOrCreate([
                            'barcode'        => $dat['barcode'],
                            'warehouse_name' => $dat['warehouse_name'],
                        ],
                        [   
                            'date'               => $dat['date']?? null,
                            'last_change_date'   => $dat['last_change_date']?? null,
                            'supplier_article'   => $dat['supplier_article']?? null,
                            'tech_size'          => $dat['tech_size']?? null,
                            'quantity'           => $dat['quantity']?? 0,
                            'is_supply'          => (bool)($dat['is_supply']?? false),
                            'is_realization'     => (bool)($dat['is_realization']?? false),
                            'quantity_full'      => $dat['quantity_full']?? 0,
                            'in_way_to_client'   => $dat['in_way_to_client']?? 0,
                            'in_way_from_client' => $dat['in_way_from_client']?? 0,
                            'nm_id'              => $dat['nm_id']?? null,
                            'subject'            => $dat['subject']?? null,
                            'category'           => $dat['category']?? null,
                            'brand'              => $dat['brand']?? null,
                            'sc_code'            => $dat['sc_code']?? null,
                            'price'              => $dat['price']?? 0,
                            'discount'           => $dat['discount']?? 0,
                        ]
                    );
                    $totalCreated++;
                    }catch(\Exception $e) {
                        $this->error("Ошибка на баркоде " . ($dat['barcode'] ?? 'unknown') . ": " . $e->getMessage());
                    }
                }
                $page++;
            } while (count($items) === $limit);
            $this->info("Синхронизация завершена. Всего обработано: $totalCreated");
        }
}
