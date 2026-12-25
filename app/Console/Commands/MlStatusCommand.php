<?php

namespace App\Console\Commands;

use App\Models\Order;
use App\Services\MlServiceClient;
use Illuminate\Console\Command;

class MlStatusCommand extends Command
{
    protected $signature = 'ml:status';

    protected $description = 'Check health and offline evaluation metrics of the TaniKita Python ML microservice';

    public function handle(MlServiceClient $mlClient): int
    {
        $url = (string) config('services.ml.url', 'http://127.0.0.1:8001');
        $enabled = $mlClient->isEnabled();

        $this->line('ML_SERVICE_ENABLED : '.($enabled ? 'true' : 'false'));
        $this->line("ML_SERVICE_URL     : {$url}");

        if (! $enabled) {
            $this->warn('ML microservice sedang dinonaktifkan (ML_SERVICE_ENABLED=false). Aplikasi berjalan pada fallback lokal.');

            return self::SUCCESS;
        }

        $health = $mlClient->health();
        if (($health['status'] ?? '') !== 'ok') {
            $this->error("Status             : OFFLINE (tidak dapat terhubung ke {$url}/health)");
            $this->line('Jalankan ML microservice terlebih dahulu di terminal terpisah:');
            $this->line('  php artisan ml:serve');

            return self::FAILURE;
        }

        $delivery = (array) ($health['delivery_model'] ?? []);
        $rec = (array) ($health['recommender_model'] ?? []);
        $etaMetrics = (array) ($delivery['metrics'] ?? []);
        $recMetrics = (array) ($rec['metrics'] ?? []);

        $this->info('Status             : ONLINE (FastAPI v'.($health['version'] ?? '2.1.0').')');
        $this->line('ETA Algorithm      : '.($delivery['algorithm'] ?? 'Monotonic HistGradientBoostingRegressor'));
        $this->line(sprintf(
            'ETA Samples        : %s total (External: %s · Lokal Aktual: %s) · trained %s',
            number_format((int) ($delivery['samples'] ?? 0)),
            number_format((int) ($delivery['kaggle_samples'] ?? 0)),
            number_format((int) ($delivery['local_samples'] ?? 0)),
            $delivery['trained_at'] ?? '—'
        ));
        if (! empty($etaMetrics)) {
            $this->line(sprintf(
                'ETA Evaluation     : MAE=%s mnt (Baseline=%s mnt, %s%%) · R²=%s · P90 AbsErr=%s mnt',
                $etaMetrics['eta_mae_min'] ?? '—',
                $etaMetrics['baseline_mae_min'] ?? '—',
                isset($etaMetrics['mae_improvement_pct']) ? sprintf('%+.1f', (float) $etaMetrics['mae_improvement_pct']) : '—',
                $etaMetrics['eta_r2'] ?? '—',
                $etaMetrics['p90_abs_error_min'] ?? '—'
            ));
            if (isset($etaMetrics['local_val_mae_min'])) {
                $this->line(sprintf(
                    'Local Val Slice    : MAE=%s mnt vs Baseline=%s mnt (%d held-out lokal)',
                    $etaMetrics['local_val_mae_min'],
                    $etaMetrics['local_baseline_mae_min'] ?? '—',
                    (int) ($etaMetrics['local_val_samples'] ?? 0)
                ));
            }
        }

        $telemetry = Order::localEtaTelemetry();
        if ($telemetry['completed_samples'] > 0) {
            $this->line(sprintf(
                'Local Online ETA   : MAE=%s mnt (±10 mnt hit: %s%% across %d order selesai)',
                $telemetry['online_mae_min'],
                $telemetry['within_10m_rate'],
                $telemetry['completed_samples']
            ));
        }

        $this->line(sprintf(
            'Recommender Model  : %d products (%d covered, %d baskets) · trained %s',
            (int) ($rec['products'] ?? 0),
            (int) ($rec['covered_products'] ?? 0),
            (int) ($rec['baskets'] ?? 0),
            $rec['trained_at'] ?? '—'
        ));
        if (! empty($recMetrics)) {
            $this->line(sprintf(
                'Rec Evaluation     : HitRate@5=%s (Baseline=%s) · NDCG@5=%s · Coverage=%s (%d LOO queries)',
                $recMetrics['hit_rate_at_5'] ?? '—',
                $recMetrics['baseline_hit_rate_at_5'] ?? '—',
                $recMetrics['ndcg_at_5'] ?? '—',
                $recMetrics['catalog_coverage'] ?? '—',
                (int) ($recMetrics['eval_queries'] ?? 0)
            ));
        }

        return self::SUCCESS;
    }
}
