<?php

declare(strict_types=1);

namespace Panulat\Jwt;

use Panulat\Config\ConfigRepository;
use Panulat\Container\Container;
use Panulat\Foundation\Application;
use Panulat\Foundation\ServiceProviderInterface;

final readonly class JwtServiceProvider implements ServiceProviderInterface
{
    public function register(Container $container): void
    {
        $container->singleton(JwtService::class, function (Container $container): JwtService {
            $config = $container->get(ConfigRepository::class);

            if (! $config instanceof ConfigRepository) {
                throw new \RuntimeException('Config repository service is not available.');
            }

            $secret = (string) $config->get('auth.jwt.secret', 'change-me');
            $leeway = (int) $config->get('auth.jwt.leeway', 0);

            return new JwtService($secret, $leeway);
        });
    }

    public function boot(Application $app): void
    {
        $this->assertProductionSafe($app);

        $app->middlewareAliases([
            'auth' => JwtMiddleware::class,
            'jwt' => JwtMiddleware::class,
        ]);
    }

    private function assertProductionSafe(Application $app): void
    {
        if ((string) $app->config()->get('app.env', 'local') !== 'production') {
            return;
        }

        if (! (bool) $app->config()->get('auth.jwt.enforce_production_secret', true)) {
            return;
        }

        $secret = trim((string) $app->config()->get('auth.jwt.secret', ''));

        if ($secret === '' || in_array($secret, ['change-me', 'secret', 'password'], true) || strlen($secret) < 32) {
            throw new \RuntimeException('JWT_SECRET must be a strong random string of at least 32 characters in production.');
        }
    }
}
