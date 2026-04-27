<?php

namespace App\Console\Commands;

use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Http;
use App\Models\Income;

//#[Signature('sync-incomes {dateFrom?} {dateTo?} {limit=500}')]
//#[Description('Загрузка поступлений')]
class SyncIncomes extends Command
{
    protected $signature = 'sync-income {dateFrom?} {dateTo?} {limit=500}';
    protected $description = 'Загрузка поступлений';
    public function handle()
    {
        $this->info('Загрузка');
        $dateFrom = $this->argument('dateFrom') ?? now()->subDays(30)->format('Y-m-d'); 
        $dateTo = $this->argument('dateTo') ?? now()->format('Y-m-d');
        $page = 1;
        $limit = $this->argument('limit');
        $key = config('api.key');
        $totalProcessed = 0;
        $this->info("Период: $dateFrom — $dateTo");
        do {
            $this->line("Загрузка страницы #{$page}...");
            $response = Http::get('http://109.73.206.144:6969/api/incomes', [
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
            if(!is_array($dat)||!isset($dat['barcode'], $dat['income_id'])) {
                continue;
            }
            try {
                Income::updateOrCreate([
                'income_id'=> $dat['income_id'],
                'barcode'  => $dat['barcode'],
            ],
            [
                'date'             => $dat['date'] ?? null,
                'last_change_date' => $dat['last_change_date'] ?? null,
                'supplier_article' => $dat['supplier_article'] ?? null,
                'tech_size'        => $dat['tech_size'] ?? null,
                'total_price'      => $dat['total_price'] ?? 0,
                'discount_percent' => (int)($dat['discount_percent'] ?? 0),
                'quantity'         => $dat['quantity'] ?? 0,
                'warehouse_name'   => $dat['warehouse_name'] ?? null,
                'oblast'           => $dat['oblast'] ?? null,
                'income_id'        => $dat['income_id'] ?? 0,
                'nm_id'            => $dat['nm_id'] ?? 0,
                'subject'          => $dat['subject'] ?? null,
                'category'         => $dat['category'] ?? null,
                'brand'            => $dat['brand'] ?? null,
                'is_cancel'        => (bool)($dat['is_cancel'] ?? false),
                'cancel_dt'        => $dat['cancel_dt'] ?? null,
                'date_close'       => $dat['date_close'] ?? null,
            ]
            );
            $totalProcessed++;
        } catch(\Exception $e) {
            $this->error("Ошибка бд (income_id: {$dat['income_id']}): " . $e->getMessage());
        }
        }
        $page++;
        } while (count($items) === $limit);
        $this->info("Синхронизация завершена. Всего обработано записей: $totalProcessed");
    }
}
