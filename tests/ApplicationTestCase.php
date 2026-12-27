<?php

declare(strict_types=1);

namespace Tests;

use App\Bootstrap\WebApplication;
use Closure;
use GouveaTech\Core\Environment\Environment;
use GouveaTech\Testing\Http\TestClient;
use PHPUnit\Framework\TestCase;
use RuntimeException;

/** Boots the real application, through bootstrap/app.php, with an environment controlled by the test. */
abstract class ApplicationTestCase extends TestCase
{
    /** @var list<WebApplication> */
    private array $applications = [];

    /** @param array<string, string> $environment */
    protected function application(array $environment = []): WebApplication
    {
        $bootstrap = require dirname(__DIR__) . '/bootstrap/app.php';
        if (!$bootstrap instanceof Closure) {
            throw new RuntimeException('bootstrap/app.php must return a closure.');
        }
        // Tests log to stderr only from "critical" up, so expected failures do not fill storage/logs.
        $application = $bootstrap(new Environment($environment + [
            'LOG_CHANNEL' => 'stderr',
            'LOG_LEVEL' => 'critical',
        ]));
        if (!$application instanceof WebApplication) {
            throw new RuntimeException('bootstrap/app.php must build a WebApplication.');
        }
        $this->applications[] = $application;

        return $application;
    }

    /** @param array<string, string> $environment */
    protected function client(array $environment = []): TestClient
    {
        return new TestClient($this->application($environment));
    }

    protected function tearDown(): void
    {
        foreach ($this->applications as $application) {
            $application->shutdown();
        }
        $this->applications = [];
        parent::tearDown();
    }
}
