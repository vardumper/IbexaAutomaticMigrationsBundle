<?php

declare(strict_types=1);

use Doctrine\DBAL\Connection;
use Ibexa\Contracts\Core\Repository\PermissionResolver;
use Ibexa\Migration\Metadata\Storage\InMemoryMetadataStorage;
use Ibexa\Migration\MigrationService;
use Symfony\Component\DependencyInjection\Container;
use Symfony\Component\HttpFoundation\RedirectResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\RequestStack;
use Symfony\Component\HttpFoundation\Session\Session;
use Symfony\Component\HttpFoundation\Session\Storage\MockArraySessionStorage;
use Symfony\Component\Routing\Generator\UrlGenerator;
use Symfony\Component\Routing\RequestContext;
use Symfony\Component\Routing\Route;
use Symfony\Component\Routing\RouteCollection;
use Symfony\Component\Security\Csrf\CsrfTokenManagerInterface;
use vardumper\IbexaAutomaticMigrationsBundle\Controller\MigrationsController;
use vardumper\IbexaAutomaticMigrationsBundle\Service\SettingsService;

function makeControllerContainer(): Container
{
    $session = new Session(new MockArraySessionStorage());
    $session->start();
    $request = new Request();
    $request->setSession($session);
    $stack = new RequestStack();
    $stack->push($request);

    $routes = new RouteCollection();
    $routes->add('migrations_list', new Route('/migrations'));
    $routes->add('migrations_settings', new Route('/migrations/settings'));
    $routes->add('migrations_recording_toggle', new Route('/migrations/recording'));

    $container = new Container();
    $container->set('request_stack', $stack);
    $container->set('router', new UrlGenerator($routes, new RequestContext()));

    return $container;
}

function makeController(
    string $tmpDir,
    Connection $connection,
    ?MigrationService $migrationService = null,
    ?InMemoryMetadataStorage $metadataStorage = null,
    bool $csrfValid = true,
    bool $hasAccess = true,
    ?\Closure $modeResolver = null,
): MigrationsController {
    $csrf = new class($csrfValid) implements CsrfTokenManagerInterface {
        public function __construct(private readonly bool $valid)
        {
        }

        public function getToken(string $tokenId): \Symfony\Component\Security\Csrf\CsrfToken
        {
            return new \Symfony\Component\Security\Csrf\CsrfToken($tokenId, 'token');
        }

        public function refreshToken(string $tokenId): \Symfony\Component\Security\Csrf\CsrfToken
        {
            return $this->getToken($tokenId);
        }

        public function removeToken(string $tokenId): ?string
        {
            return null;
        }

        public function isTokenValid(\Symfony\Component\Security\Csrf\CsrfToken $token): bool
        {
            return $this->valid;
        }
    };

    $permission = new class($hasAccess) implements PermissionResolver {
        public function __construct(private readonly bool $granted)
        {
        }

        public function getCurrentUserReference(): \Ibexa\Contracts\Core\Repository\Values\User\UserReference
        {
            throw new \RuntimeException('Not used in tests.');
        }

        public function setCurrentUserReference(\Ibexa\Contracts\Core\Repository\Values\User\UserReference $userReference): void
        {
        }

        public function hasAccess(string $module, string $function, ?\Ibexa\Contracts\Core\Repository\Values\User\UserReference $userReference = null)
        {
            return $this->granted;
        }

        public function canUser(string $module, string $function, object $object, array $targets = []): bool
        {
            return $this->granted;
        }

        public function lookupLimitations(string $module, string $function, object $object, array $targets = [], array $limitationsIdentifiers = []): \Ibexa\Contracts\Core\Repository\Values\User\LookupLimitationResult
        {
            throw new \RuntimeException('Not used in tests.');
        }
    };

    $controller = new MigrationsController(
        $tmpDir,
        $connection,
        new SettingsService($tmpDir, true, []),
        $migrationService,
        $metadataStorage,
        $csrf,
        $permission,
        migrationRunner: null,
        modeResolver: $modeResolver,
    );
    $controller->setContainer(makeControllerContainer());

    return $controller;
}

describe('MigrationsController – recording toggle', function () {
    beforeEach(function () {
        $this->tmpDir = makeTmpDir();
        $this->connection = $this->createMock(Connection::class);
    });

    afterEach(function () {
        removeTmpDir($this->tmpDir);
    });

    it('starts recording and redirects to the list', function () {
        $controller = makeController($this->tmpDir, $this->connection);
        $request = Request::create('/migrations/recording', 'POST', ['_csrf_token' => 'valid']);

        $response = $controller->toggleRecordingAction($request);

        expect($response)->toBeInstanceOf(RedirectResponse::class)
            ->and($response->getTargetUrl())->toBe('/migrations')
            ->and((new SettingsService($this->tmpDir, true, []))->isRecording())->toBeTrue();
    });

    it('stops recording on a second toggle', function () {
        $controller = makeController($this->tmpDir, $this->connection);
        $controller->toggleRecordingAction(Request::create('/migrations/recording', 'POST', ['_csrf_token' => 'valid']));

        $controller->toggleRecordingAction(Request::create('/migrations/recording', 'POST', ['_csrf_token' => 'valid']));

        expect((new SettingsService($this->tmpDir, true, []))->isRecording())->toBeFalse();
    });

    it('rejects an invalid CSRF token', function () {
        $controller = makeController($this->tmpDir, $this->connection, csrfValid: false);

        expect(fn () => $controller->toggleRecordingAction(
            Request::create('/migrations/recording', 'POST', ['_csrf_token' => 'bad'])
        ))->toThrow(\Symfony\Component\HttpKernel\Exception\BadRequestHttpException::class);
    });

    it('rejects users without setup/system_info access', function () {
        $controller = makeController($this->tmpDir, $this->connection, hasAccess: false);

        expect(fn () => $controller->toggleRecordingAction(
            Request::create('/migrations/recording', 'POST', ['_csrf_token' => 'valid'])
        ))->toThrow(\Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException::class);
    });
});

describe('MigrationsController – bulk actions (ibexa mode)', function () {
    beforeEach(function () {
        if (!defined('IBEXA_MIGRATION_STUBS_LOADED')) {
            $this->markTestSkipped('ibexa/migrations is installed; stub-based controller tests are skipped.');
        }
        $this->tmpDir = makeTmpDir();
        $this->migrationService = new MigrationService();
        $this->metadataStorage = new InMemoryMetadataStorage();
        $this->connection = $this->createMock(Connection::class);
        $this->controller = makeController(
            $this->tmpDir,
            $this->connection,
            $this->migrationService,
            $this->metadataStorage,
            modeResolver: fn () => 'ibexa',
        );
    });

    afterEach(function () {
        removeTmpDir($this->tmpDir);
    });

    function runBulkAction(MigrationsController $controller, string $action, array $names): void
    {
        $method = new ReflectionMethod($controller, 'handleBulkAction');
        $method->setAccessible(true);
        $method->invoke($controller, $action, $names);
    }

    it('mark_pending deletes only that migration metadata row', function () {
        $this->migrationService->addMigration('foo.yaml', executed: true);
        $this->migrationService->addMigration('bar.yaml', executed: true);
        $this->connection->expects($this->once())
            ->method('delete')
            ->with('ibexa_migrations', ['name' => 'foo.yaml']);

        runBulkAction($this->controller, 'mark_pending', ['foo.yaml']);

        expect($this->metadataStorage->resetCalled)->toBeFalse();
    });

    it('delete of an applied migration does not touch the metadata table', function () {
        $this->migrationService->addMigration('foo.yaml', executed: true);
        $this->connection->expects($this->never())->method('delete');

        runBulkAction($this->controller, 'delete', ['foo.yaml']);
    });

    it('delete of a pending migration deletes its metadata row', function () {
        $this->migrationService->addMigration('foo.yaml');
        $this->connection->expects($this->once())
            ->method('delete')
            ->with('ibexa_migrations', ['name' => 'foo.yaml']);

        runBulkAction($this->controller, 'delete', ['foo.yaml']);
    });

    it('mark_executed completes only pending migrations', function () {
        $this->migrationService->addMigration('foo.yaml');
        $this->migrationService->addMigration('bar.yaml', executed: true);

        runBulkAction($this->controller, 'mark_executed', ['foo.yaml', 'bar.yaml']);

        expect($this->metadataStorage->completed)->toHaveCount(1)
            ->and($this->metadataStorage->completed[0]->getName())->toBe('foo.yaml');
    });

    it('execute runs only pending migrations', function () {
        $this->migrationService->addMigration('foo.yaml');
        $this->migrationService->addMigration('bar.yaml', executed: true);

        runBulkAction($this->controller, 'execute', ['foo.yaml', 'bar.yaml']);

        expect($this->migrationService->executedCalls)->toBe(['foo.yaml']);
    });
});

describe('MigrationsController – sorting (getSortValue)', function () {
    beforeEach(function () {
        $this->tmpDir = makeTmpDir();
        $this->connection = $this->createMock(Connection::class);
        $this->controller = makeController($this->tmpDir, $this->connection);
    });

    afterEach(function () {
        removeTmpDir($this->tmpDir);
    });

    function sortValue(MigrationsController $controller, array $migrationData, string $sort): mixed
    {
        $method = new ReflectionMethod($controller, 'getSortValue');
        $method->setAccessible(true);

        return $method->invoke($controller, $migrationData, $sort);
    }

    it('sorts kaliop migrations stored as stdClass by name without calling getName()', function () {
        $data = [
            'migration' => (object)['name' => '20261228132413_auto_content_type_group_create_Custom Group.yml'],
            'isApplied' => false,
            'createdAt' => 1798460652,
            'executedAt' => null,
        ];

        expect(sortValue($this->controller, $data, 'name'))
            ->toBe('20261228132413_auto_content_type_group_create_Custom Group.yml')
            ->and(sortValue($this->controller, $data, 'bogus'))
            ->toBe('20261228132413_auto_content_type_group_create_Custom Group.yml')
            ->and(sortValue($this->controller, $data, 'status'))->toBe(0)
            ->and(sortValue($this->controller, $data, 'createdAt'))->toBe(1798460652)
            ->and(sortValue($this->controller, $data, 'executedAt'))->toBe(0);
    });

    it('sorts ibexa migrations by name via getName()', function () {
        $data = [
            'migration' => new \Ibexa\Migration\Migration('foo.yaml'),
            'isApplied' => true,
            'createdAt' => 1798460652,
            'executedAt' => new \DateTimeImmutable('@1798460652'),
        ];

        expect(sortValue($this->controller, $data, 'name'))->toBe('foo.yaml')
            ->and(sortValue($this->controller, $data, 'status'))->toBe(1)
            ->and(sortValue($this->controller, $data, 'executedAt'))->toBe(1798460652);
    });
});
