<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Symfony\Component\HttpFoundation\Response;
use App\Models\SecurityAuditLog;

class AuditLogging
{
    /**
     * Handle an incoming request.
     *
     * @param  \Closure(\Illuminate\Http\Request): (\Symfony\Component\HttpFoundation\Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $startTime = microtime(true);
        
        $response = $next($request);
        
        $endTime = microtime(true);
        $duration = round(($endTime - $startTime) * 1000, 2);
        
        // Log security-sensitive operations
        if ($this->shouldLog($request)) {
            $this->logSecurityEvent($request, $response, $duration);
        }
        
        return $response;
    }
    
    private function shouldLog(Request $request): bool
    {
        $sensitiveRoutes = [
            'berita.store',
            'berita.update', 
            'berita.destroy',
            'news.upload',
            'admin.gallery.store',
            'admin.gallery.update',
            'admin.gallery.destroy',
            'subdirektorat-inovasi.admin_hilirisasi.gallery.store',
            'subdirektorat-inovasi.admin_hilirisasi.gallery.update',
            'subdirektorat-inovasi.admin_hilirisasi.gallery.destroy',
            'login',
            'logout'
        ];
        
        return in_array($request->route()?->getName(), $sensitiveRoutes) ||
               $request->is('admin/*') ||
               $request->is('subdirektorat-inovasi/admin_hilirisasi/*') ||
               $request->is('fakultas/*') ||
               $request->is('prodi/*');
    }
    
    private function logSecurityEvent(Request $request, Response $response, float $duration): void
    {
        $logData = [
            'timestamp' => now()->toISOString(),
            'user_id' => auth()->id(),
            'user_role' => auth()->user()?->role,
            'ip_address' => $request->ip(),
            'user_agent' => $request->userAgent(),
            'method' => $request->method(),
            'url' => $request->fullUrl(),
            'route_name' => $request->route()?->getName(),
            'status_code' => $response->getStatusCode(),
            'duration_ms' => $duration,
            'request_data' => $this->sanitizeRequestData($request->all()),
        ];
        
        // Log to both file and database
        if ($response->getStatusCode() >= 400) {
            Log::warning('Security Event - Error Response', $logData);
        } else {
            Log::info('Security Event - Success', $logData);
        }
        
        // Store in database
        try {
            SecurityAuditLog::create([
                'user_id' => auth()->id(),
                'action' => $request->route()?->getName() ?? $request->path(),
                'ip_address' => $request->ip(),
                'user_agent' => $request->userAgent(),
                'request_data' => $this->sanitizeRequestData($request->all()),
                'response_status' => $response->getStatusCode(),
                'duration_ms' => $duration
            ]);
        } catch (\Exception $e) {
            Log::error('Failed to create security audit log: ' . $e->getMessage());
        }
    }
    
    private function sanitizeRequestData(array $data): array
    {
        // Remove sensitive data and UploadedFile objects from logs
        $sensitiveKeys = ['password', 'password_confirmation', '_token', 'file', 'image'];
        
        foreach ($data as $key => $value) {
            if (in_array($key, $sensitiveKeys, true)) {
                $data[$key] = '[REDACTED]';
            } elseif ($value instanceof \Illuminate\Http\UploadedFile) {
                $data[$key] = '[UPLOADED_FILE: ' . $value->getClientOriginalName() . ']';
            }
        }
        
        return $data;
    }
}
