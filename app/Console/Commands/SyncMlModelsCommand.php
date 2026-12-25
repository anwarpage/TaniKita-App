<?php

namespace App\Console\Commands;

use App\Jobs\SyncMlModelsJob;
use App\Services\MlServiceClient;
use Illuminate\Console\Command;

class SyncMlModelsCommand extends Command
{
    protected $signature = 'ml:sync {--sync : Send training payload immediately to ml-service instead of queuing}';

    protected $description = 'Sync TaniKita catalog & order history to the async Python ML microservice';

    public function handle(MlServiceClient $mlClient): int
    {
        if ($this->option('sync')) {
            $dataset = SyncMlModelsJob::buildDataset();
            $report = $mlClient->dispatchTrainingWithReport($dataset);

            if (! $report['ok']) {
                $this->error($report['message']);

                return self::FAILURE;
            }

            $this->info($report['message']);
            $this->line(sprintf(
                'Terkirim: %d produk aktif · %d histori keranjang · %d sampel ongkir.',
                count($dataset['products']),
                count($dataset['baskets']),
                count($dataset['delivery_records'])
            ));

            return self::SUCCESS;
        }

        $health = $mlClient->health();
        if (($health['status'] ?? '') !== 'ok') {
            $this->warn('Peringatan: ml-service saat ini sedang offline. Jalankan `php artisan ml:serve` agar job pelatihan dapat diterima.');
        }

        SyncMlModelsJob::dispatch();
        $this->info('SyncMlModelsJob masuk ke antrean untuk pelatihan ulang ML secara asinkron.');

        return self::SUCCESS;
    }
}
