<?php

use App\Jobs\SyncMlModelsJob;
use Illuminate\Support\Facades\Schedule;

// Weekly automated ML retraining from verified completed local orders & active catalog
Schedule::job(new SyncMlModelsJob)
    ->weeklyOn(1, '02:00')
    ->timezone('Asia/Makassar')
    ->withoutOverlapping();
