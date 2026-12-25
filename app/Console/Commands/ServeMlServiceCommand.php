<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Symfony\Component\Process\Process;

class ServeMlServiceCommand extends Command
{
    protected $signature = 'ml:serve
                            {--host=127.0.0.1 : Host address to bind the FastAPI ML service}
                            {--port=8001 : Port number to serve the FastAPI ML service}
                            {--reload : Enable auto-reload on ml-service file changes}';

    protected $description = 'Start the async Python FastAPI ML microservice (cross-shell, no Composer required)';

    public function handle(): int
    {
        $mlDir = base_path('ml-service');
        if (! is_file($mlDir.DIRECTORY_SEPARATOR.'app.py')) {
            $this->error("Direktori ml-service tidak ditemukan di: {$mlDir}");

            return self::FAILURE;
        }

        $pythonCommand = $this->resolvePythonCommand();
        if ($pythonCommand === null) {
            $this->error('Python tidak ditemukan di PATH terminal Anda.');
            $this->line('Pastikan Python 3.10+ terpasang lalu jalankan ulang: php artisan ml:serve');

            return self::FAILURE;
        }

        $depCheck = new Process([
            ...$pythonCommand,
            '-c',
            'import fastapi, uvicorn, sklearn, httpx',
        ], base_path());
        $depCheck->setTimeout(15);
        $depCheck->run();

        if (! $depCheck->isSuccessful()) {
            $this->error('Dependensi Python untuk ml-service belum lengkap.');
            $this->line('Install terlebih dahulu dengan perintah:');
            $this->line('  '.implode(' ', $pythonCommand).' -m pip install -r ml-service/requirements.txt');
            if (trim($depCheck->getErrorOutput()) !== '') {
                $this->newLine();
                $this->line(trim($depCheck->getErrorOutput()));
            }

            return self::FAILURE;
        }

        $host = (string) $this->option('host');
        $port = (string) $this->option('port');

        $command = [
            ...$pythonCommand,
            '-m',
            'uvicorn',
            'app:app',
            '--app-dir',
            'ml-service',
            '--host',
            $host,
            '--port',
            $port,
        ];

        if ($this->option('reload')) {
            $command[] = '--reload';
        }

        $this->info("Menjalankan TaniKita ML Microservice di http://{$host}:{$port}");
        $this->line('Tekan Ctrl+C untuk menghentikan. Sinkronkan model dari terminal lain dengan: php artisan ml:sync --sync');
        $this->newLine();

        $process = new Process($command, base_path(), $this->buildEnv());
        $process->setTimeout(null);

        $exitCode = $process->run(function (string $type, string $buffer): void {
            $this->output->write($buffer);
        });

        return $exitCode === 0 ? self::SUCCESS : self::FAILURE;
    }

    /**
     * @return ?list<string>
     */
    private function resolvePythonCommand(): ?array
    {
        $candidates = [
            ['python'],
            ['python3'],
            ['py', '-3'],
        ];

        foreach ($candidates as $cmd) {
            $probe = new Process([...$cmd, '--version'], base_path());
            $probe->setTimeout(5);
            try {
                $probe->run();
                if ($probe->isSuccessful()) {
                    return $cmd;
                }
            } catch (\Throwable) {
                continue;
            }
        }

        return null;
    }

    /**
     * @return array<string, string>
     */
    private function buildEnv(): array
    {
        $env = [];
        $token = (string) config('services.ml.token', '');
        if ($token !== '') {
            $env['ML_SERVICE_TOKEN'] = $token;
        }

        return $env;
    }
}
