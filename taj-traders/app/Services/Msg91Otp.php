<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use RuntimeException;
use Throwable;

class Msg91Otp
{
    private function call(string $action, array $data): string
    {
        $key = config('services.msg91.auth_key');
        $widget = config('services.msg91.widget_id');
        if (! $key || ! $widget) {
            throw new RuntimeException('OTP service is not configured. Please contact support.');
        }
        try {
            $response = Http::timeout(10)->acceptJson()->withHeaders(['authkey' => $key])
                ->post('https://api.msg91.com/api/v5/widget/'.$action, $data);
        } catch (Throwable $e) {
            Log::warning('MSG91 request failed', ['action' => $action, 'reason' => 'connection_error']);
            throw new RuntimeException('OTP service is unavailable. Please try again.');
        }
        if (! $response->successful() || $response->json('type') !== 'success' || ! is_string($response->json('message'))) {
            $providerMessage = $response->json('message');
            $message = is_string($providerMessage) ? strtolower($providerMessage) : '';
            $reason = match (true) {
                str_contains($message, 'captcha') => 'captcha',
                str_contains($message, 'widget') => 'widget',
                str_contains($message, 'auth') => 'authentication',
                str_contains($message, 'limit') => 'limit',
                str_contains($message, 'otp') => 'otp',
                default => 'other',
            };
            Log::warning('MSG91 request rejected', ['action' => $action, 'http_status' => $response->status(), 'reason' => $reason]);
            throw new RuntimeException('OTP verification failed or is unavailable. Please try again.');
        }
        return $response->json('message');
    }

    public function send(string $phone): string
    {
        return $this->call('sendOtp', ['widgetId' => config('services.msg91.widget_id'), 'identifier' => '91'.$phone]);
    }

    public function verify(string $requestId, string $otp, string $phone): bool
    {
        $token = $this->call('verifyOtp', ['widgetId' => config('services.msg91.widget_id'), 'reqId' => $requestId, 'otp' => $otp]);
        $identifier = $this->call('verifyAccessToken', ['access-token' => $token]);
        return hash_equals('91'.$phone, $identifier);
    }

    public function verifyWidgetToken(string $token, string $phone): bool
    {
        $identifier = $this->call('verifyAccessToken', ['access-token' => $token]);
        return hash_equals('91'.$phone, $identifier);
    }
}
