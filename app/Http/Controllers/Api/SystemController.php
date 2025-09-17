<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Jobs\TestEmailJob;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Redis;
use OpenApi\Annotations as OA;

class SystemController extends Controller
{
    /**
     * Obtém o status de saúde do sistema e métricas
     *
     * @OA\Get(
     *     path="/api/health",
     *     summary="Obter status de saúde do sistema e métricas",
     *     tags={"Sistema"},
     *     @OA\Response(
     *         response=200,
     *         description="Sistema está saudável",
     *         @OA\JsonContent(
     *             @OA\Property(property="status", type="string", example="healthy"),
     *             @OA\Property(property="service", type="string", example="API Travel Manager"),
     *             @OA\Property(property="version", type="string", example="1.0.0"),
     *             @OA\Property(property="timestamp", type="string", format="date-time", example="2025-09-15T19:14:57.746099Z"),
     *             @OA\Property(property="environment", type="string", example="local"),
     *             @OA\Property(property="checks", type="object",
     *                 @OA\Property(property="database", type="string", example="healthy"),
     *                 @OA\Property(property="cache", type="string", example="healthy"),
     *                 @OA\Property(property="storage", type="string", example="healthy"),
     *                 @OA\Property(property="queue", type="string", example="healthy"),
     *                 @OA\Property(property="email", type="string", example="healthy")
     *             ),
     *             @OA\Property(property="metrics", type="object",
     *                 @OA\Property(property="uptime", type="string", format="date-time", example="2025-09-15T19:14:57.746099Z"),
     *                 @OA\Property(property="memory_usage", type="string", example="45.2 MB"),
     *                 @OA\Property(property="disk_usage", type="string", example="2.1 GB")
     *             )
     *         )
     *     ),
     *     @OA\Response(
     *         response=503,
     *         description="Sistema está com problemas",
     *         @OA\JsonContent(
     *             @OA\Property(property="status", type="string", example="unhealthy"),
     *             @OA\Property(property="service", type="string", example="API Travel Manager"),
     *             @OA\Property(property="version", type="string", example="1.0.0"),
     *             @OA\Property(property="timestamp", type="string", format="date-time", example="2025-09-15T19:14:57.746099Z"),
     *             @OA\Property(property="environment", type="string", example="local"),
     *             @OA\Property(property="checks", type="object",
     *                 @OA\Property(property="database", type="string", example="unhealthy"),
     *                 @OA\Property(property="cache", type="string", example="healthy"),
     *                 @OA\Property(property="storage", type="string", example="healthy"),
     *                 @OA\Property(property="queue", type="string", example="healthy"),
     *                 @OA\Property(property="email", type="string", example="healthy")
     *             ),
     *             @OA\Property(property="metrics", type="object",
     *                 @OA\Property(property="uptime", type="string", format="date-time", example="2025-09-15T19:14:57.746099Z"),
     *                 @OA\Property(property="memory_usage", type="string", example="45.2 MB"),
     *                 @OA\Property(property="disk_usage", type="string", example="2.1 GB")
     *             )
     *         )
     *     )
     * )
     */
    public function health(): JsonResponse
    {
        $checks = [
            'database' => 'healthy',
            'cache' => 'healthy',
            'storage' => 'healthy',
            'queue' => 'healthy',
            'email' => 'healthy',
        ];

        // Test database connection
        try {
            DB::connection()->getPdo();
        } catch (\Exception $e) {
            $checks['database'] = 'unhealthy';
        }

        // Test cache connection
        try {
            Cache::put('health_check', 'ok', 1);
            $checks['cache'] = Cache::get('health_check') === 'ok' ? 'healthy' : 'unhealthy';
        } catch (\Exception $e) {
            $checks['cache'] = 'unhealthy';
        }

        // Test storage
        try {
            $storagePath = storage_path();
            if (!is_writable($storagePath)) {
                $checks['storage'] = 'unhealthy';
            }
        } catch (\Exception $e) {
            $checks['storage'] = 'unhealthy';
        }

        // Test queue connection (Redis)
        try {
            Redis::set('health_check_redis', 'ok', 'EX', 1);
            $checks['queue'] = Redis::get('health_check_redis') === 'ok' ? 'healthy' : 'unhealthy';
        } catch (\Exception $e) {
            $checks['queue'] = 'unhealthy';
        }

        // Test email system (basic configuration check)
        try {
            // Verificar se o mailer está configurado
            $mailDriver = config('mail.default');
            if ($mailDriver === 'log' || $mailDriver === null) {
                $checks['email'] = 'unhealthy';
            } else {
                $checks['email'] = 'healthy';
            }
        } catch (\Exception $e) {
            $checks['email'] = 'unhealthy';
        }

        // Calculate metrics
        $metrics = [
            'uptime' => now()->toISOString(),
            'memory_usage' => $this->formatBytes(memory_get_usage(true)),
            'disk_usage' => $this->getDiskUsage(),
        ];

        $overallStatus = in_array('unhealthy', $checks) ? 'unhealthy' : 'healthy';
        $statusCode = $overallStatus === 'healthy' ? 200 : 503;

        return response()->json([
            'status' => $overallStatus,
            'service' => 'Travel Manager API',
            'version' => '1.1.0',
            'timestamp' => now()->toISOString(),
            'environment' => app()->environment(),
            'checks' => $checks,
            'metrics' => $metrics,
        ], $statusCode);
    }

    /**
     * Formata bytes em formato legível para humanos
     */
    private function formatBytes(int $bytes, int $precision = 2): string
    {
        $units = ['B', 'KB', 'MB', 'GB', 'TB'];

        for ($i = 0; $bytes > 1024 && $i < count($units) - 1; $i++) {
            $bytes /= 1024;
        }

        return round($bytes, $precision) . ' ' . $units[$i];
    }

    /**
     * Obtém informações de uso do disco
     */
    private function getDiskUsage(): string
    {
        try {
            $bytes = disk_free_space(storage_path());
            $totalBytes = disk_total_space(storage_path());

            if ($bytes === false || $totalBytes === false) {
                return 'Unknown';
            }

            $usedBytes = $totalBytes - $bytes;
            return $this->formatBytes($usedBytes);
        } catch (\Exception $e) {
            return 'Unknown';
        }
    }
}
