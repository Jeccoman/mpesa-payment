<?php

declare(strict_types=1);

namespace Siberfx\MpesaPayment\Laravel\Http\Middleware;

use Closure;
use Illuminate\Contracts\Config\Repository;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\IpUtils;
use Symfony\Component\HttpFoundation\Response;

/**
 * Rejects callback requests without the shared token or from unknown IP addresses.
 */
final readonly class VerifyMpesaCallback
{
    public function __construct(private Repository $config)
    {
    }

    public function handle(Request $request, Closure $next): Response
    {
        $token = (string) $this->config->get('mpesa.security.token', '');

        if ($token !== '' && ! hash_equals($token, (string) $request->query('token', ''))) {
            abort(403, 'Invalid M-Pesa callback token.');
        }

        if ($this->config->get('mpesa.security.verify_ip', false)) {
            $allowed = (array) $this->config->get('mpesa.security.allowed_ips', []);

            if (! IpUtils::checkIp((string) $request->ip(), $allowed)) {
                abort(403, 'M-Pesa callback source is not allowed.');
            }
        }

        return $next($request);
    }
}
