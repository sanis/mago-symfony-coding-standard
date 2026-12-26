<?php

declare(strict_types=1);

namespace Sanis\MagoSymfony\Tests\Unit\Project;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Sanis\MagoSymfony\Project\Command;

/** The checks of `bin/symfony-project-check`, on small projects. */
final class ChecksTest extends TestCase
{
    private const APPLICATION = [
        'composer.json' => '{"require": {"symfony/framework-bundle": "^7.0"}, "autoload": {"psr-4": {"App\\\\": "src/"}}}',
        'bin/console' => '',
        'config/bundles.php' => '',
        'public/index.php' => '',
        'src/Kernel.php' => '',
        'src/Controller/BlogController.php' => '',
        'src/Domain/User.php' => '',
    ];

    private ?string $root = null;

    protected function tearDown(): void
    {
        if (null === $this->root) {
            return;
        }

        $entries = new \RecursiveIteratorIterator(
            new \RecursiveDirectoryIterator($this->root, \FilesystemIterator::SKIP_DOTS),
            \RecursiveIteratorIterator::CHILD_FIRST,
        );
        foreach ($entries as $entry) {
            $entry->isDir() ? rmdir($entry->getPathname()) : unlink($entry->getPathname());
        }

        rmdir($this->root);
        $this->root = null;
    }

    /**
     * @param array<string, string> $files    added to a clean application
     * @param list<string>          $expected `path:line kind check` of every finding
     */
    #[DataProvider('cases')]
    public function testFindings(array $files, array $expected): void
    {
        [$status, $output, $errors] = $this->check(array_merge(self::APPLICATION, $files));

        self::assertSame('', $errors);
        preg_match_all('~^(\S+?):? (problem|note): .* \[([\w-]+)\]$~m', $output, $matches, \PREG_SET_ORDER);
        $findings = array_map(static fn (array $match): string => $match[1].' '.$match[2].' '.$match[3], $matches);
        sort($findings);
        sort($expected);

        self::assertSame($expected, $findings, $output);
        self::assertSame([] === preg_grep('~ problem ~', $expected) ? 0 : 1, $status, $output);
    }

    /** @return iterable<string, array{array<string, string>, list<string>}> */
    public static function cases(): iterable
    {
        yield 'a clean application' => [[], []];

        yield 'directories moved in composer.json' => [
            [
                'composer.json' => '{"require": {"symfony/framework-bundle": "^7.0"}, "extra": {"public-dir": "web"}}',
                'web/index.php' => '',
            ],
            [],
        ];

        foreach (['source directory' => ['./src/', 'src/'], 'namespace directory' => ['src/', './src/']] as $name => [$source, $namespace]) {
            yield 'a leading ./ on the '.$name => [
                [
                    'composer.json' => '{"require": {"symfony/framework-bundle": "^7.0"}, "extra": {"src-dir": "'.$source.'"}, "autoload": {"psr-4": {"Acme\\\\": "'.$namespace.'"}}}',
                    'config/services.yaml' => "services:\n    Acme\\:\n        resource: '../src/'\n",
                    'config/routes.yaml' => "blog:\n    path: /blog\n    controller: Acme\\Controller\\BlogController::index\n",
                ],
                [
                    'config/routes.yaml:1 problem route-attribute',
                    'config/services.yaml:1 problem service-autowiring',
                    'config/services.yaml:1 problem service-autowiring',
                ],
            ];
        }

        yield 'template names' => [
            [
                'templates/blog/_post.html.twig' => '',
                'templates/blog/index.xml.twig' => '',
                'templates/bundles/TwigBundle/Exception/error404.html.twig' => '',
                'templates/components/Alert.html.twig' => '',
                'templates/broadcast/Book.stream.html.twig' => '',
                'templates/ui/Button.html.twig' => '',
                'templates/README.md' => '',
                'config/packages/twig_component.yaml' => "twig_component:\n    anonymous_template_directory: 'ui/'\n",
            ],
            [],
        ];
        yield 'template names that are not snake case' => [
            [
                'templates/Product/a.html.twig' => '',
                'templates/Product/b.html.twig' => '',
                'templates/page/editForm.html.twig' => '',
                'templates/user-profile.html.twig' => '',
            ],
            [
                'templates/Product problem template-name',
                'templates/page/editForm.html.twig problem template-name',
                'templates/user-profile.html.twig problem template-name',
            ],
        ];

        yield 'translations' => [
            [
                'translations/messages.en.xlf' => '',
                'translations/messages+intl-icu.pt_BR.xliff' => '',
                'translations/README.md' => '',
                'translations/.gitignore' => '',
            ],
            [],
        ];
        yield 'translations without a locale' => [
            ['translations/messages.xlf' => '', 'translations/admin/messages.yaml' => ''],
            [
                'translations/admin/messages.yaml note translation-format',
                'translations/messages.xlf note translation-format',
            ],
        ];
        yield 'translations in other formats' => [
            ['translations/messages.en.yaml' => '', 'translations/admin/validators.de.po' => ''],
            [
                'translations/admin/validators.de.po problem translation-format',
                'translations/messages.en.yaml problem translation-format',
            ],
        ];

        yield 'autowired services' => [
            ['config/services.yaml' => "services:\n    _defaults:\n        autowire: true\n        autoconfigure: true\n    App\\:\n        resource: '../src/'\n"],
            [],
        ];
        yield 'autowiring set on the resource' => [
            ['config/services.yaml' => "services:\n    App\\:\n        resource: '../src/'\n        autowire: true\n        autoconfigure: true\n"],
            [],
        ];
        yield 'services registered elsewhere' => [
            ['config/services.yaml' => "imports:\n    - { resource: services.php }\nservices:\n    App\\Mailer:\n        arguments: ['@mailer']\n"],
            [],
        ];
        yield 'classes of a library' => [
            ['config/services.yaml' => <<<'YAML'
                services:
                    Acme\Lib\:
                        resource: '../vendor/acme/lib/src/'
                    Acme\Local\:
                        resource: '../packages/acme/src/'
                    Acme\Other\:
                        resource: '%kernel.project_dir%/lib/acme/src/'
                YAML],
            [],
        ];
        yield 'no autowiring from the project directory' => [
            ['config/services.yaml' => "services:\n    _defaults:\n        autowire: true\n    App\\:\n        resource: '%kernel.project_dir%/src/'\n"],
            ['config/services.yaml:2 problem service-autowiring'],
        ];
        yield 'autowiring switched off on the resource' => [
            ['config/services.yaml' => "services:\n    _defaults:\n        autowire: true\n        autoconfigure: true\n    App\\:\n        resource: '../src/'\n        autowire: false\n        autoconfigure: false\n"],
            [],
        ];
        yield 'autowiring switched off on the resource, without defaults' => [
            ['config/services.yaml' => "services:\n    App\\:\n        resource: '../src/'\n        autowire: false\n        autoconfigure: false\n"],
            [],
        ];
        yield 'no autowiring' => [
            ['config/services.yaml' => "services:\n    _defaults:\n        autoconfigure: true\n    App\\:\n        resource: '../src/'\n"],
            ['config/services.yaml:2 problem service-autowiring'],
        ];

        yield 'public services of other environments' => [
            [
                'config/services.yaml' => "when@test:\n    services:\n        App\\Mailer:\n            public: true\nwhen@dev:\n    services:\n        App\\Mailer:\n            public: true\n",
                'config/services_test.yaml' => "services:\n    _defaults:\n        public: true\n",
                'config/services_staging.yaml' => "services:\n    _defaults:\n        public: true\n",
                'config/routes_staging.yaml' => "blog:\n    path: /blog\n    controller: App\\Controller\\BlogController::index\n",
            ],
            [],
        ];
        yield 'a services file Symfony does not load' => [
            ['config/services/extra.yaml' => "parameters:\n    locale: en\nservices:\n    _defaults:\n        public: true\n"],
            [],
        ];
        yield 'public services' => [
            ['config/services.yaml' => "services:\n    _defaults:\n        public: true\n    App\\Mailer:\n        public: true\n"],
            ['config/services.yaml:3 note public-service', 'config/services.yaml:5 note public-service'],
        ];

        yield 'public services by interface' => [
            ['config/services.yaml' => "services:\n    _instanceof:\n        App\\Handler:\n            public: true\n"],
            ['config/services.yaml:4 note public-service'],
        ];

        yield 'parameters' => [
            [
                'config/services.yaml' => "parameters:\n    app.locale: en\n    router.request_context.host: example.com\n    env(DATABASE_URL): ''\n    .internal: 1\n    !php/const PHP_VERSION: 1\nwhen@test:\n    parameters:\n        secret: x\n",
            ],
            [],
        ];
        yield 'parameters without a prefix' => [
            [
                'config/services.yaml' => "parameters:\n    locale: en\n",
                'config/services_prod.yaml' => "when@prod:\n    parameters:\n        sender: a@example.com\n",
            ],
            ['config/services.yaml:2 note parameter-prefix', 'config/services_prod.yaml:3 note parameter-prefix'],
        ];

        yield 'one firewall' => [
            [
                'config/packages/security.yaml' => "security:\n    firewalls:\n        dev:\n            security: false\n        assets:\n            security: false\n        main:\n            lazy: true\nwhen@test:\n    security:\n        firewalls:\n            test_api: ~\n",
            ],
            [],
        ];
        yield 'two firewalls' => [
            ['config/packages/security.yaml' => "security:\n    firewalls:\n        api:\n            stateless: true\n        main:\n            lazy: true\n"],
            ['config/packages/security.yaml:5 note single-firewall'],
        ];

        yield 'password hashers' => [
            [
                'config/packages/security.yaml' => <<<'YAML'
                    security:
                        password_hashers:
                            App\Entity\User:
                                algorithm: auto
                                migrate_from: [legacy]
                            legacy: { algorithm: sha512 }
                            App\Entity\Admin: 'auto'
                            App\Entity\Custom: { id: App\Security\Hasher }
                            App\Entity\Env: '%env(HASHER)%'
                    when@test:
                        security:
                            password_hashers:
                                App\Entity\User: plaintext
                    YAML,
                'config/packages/test/security.yaml' => "security:\n    password_hashers:\n        App\\Entity\\User: md5\n",
            ],
            [],
        ];
        yield 'password hashers other than auto' => [
            ['config/packages/security.yaml' => "security:\n    password_hashers:\n        App\\Entity\\User: bcrypt\n        App\\Entity\\Admin:\n            algorithm: sodium\n"],
            ['config/packages/security.yaml:3 problem password-hasher', 'config/packages/security.yaml:4 problem password-hasher'],
        ];

        yield 'routes YAML is for' => [
            [
                'config/routes.yaml' => <<<'YAML'
                    controllers:
                        resource: routing.controllers
                    directory:
                        resource: { path: ../src/Controller/, namespace: App\Controller }
                        type: attribute
                    homepage:
                        path: /
                        template: default/homepage.html.twig
                    logout:
                        path: /logout
                    old:
                        path: /old
                        controller: Symfony\Bundle\FrameworkBundle\Controller\RedirectController
                    vendor:
                        path: /vendor
                        controller: Acme\AdminBundle\Controller\DashboardController::index
                    when@dev:
                        debug:
                            path: /debug
                            controller: App\Controller\BlogController::debug
                    YAML,
            ],
            [],
        ];
        yield 'a route file Symfony does not load' => [
            ['config/routes_prod.yaml' => "blog:\n    path: /blog\n    controller: App\\Controller\\BlogController::index\n"],
            [],
        ];
        yield 'routes to controllers of the application' => [
            [
                'config/routes.yaml' => "blog:\n    path: /blog\n    controller: App\\Controller\\BlogController::index\n",
                'config/routes/blog.yaml' => "post:\n    path: /post\n    defaults: { _controller: 'App\\Controller\\BlogController' }\n",
            ],
            ['config/routes.yaml:1 problem route-attribute', 'config/routes/blog.yaml:1 problem route-attribute'],
        ];

        foreach (['first' => '["src/Controller/", "src/Domain/"]', 'last' => '["src/Domain/", "src/Controller/"]'] as $position => $directories) {
            yield 'a controller in the '.$position.' directory of its namespace' => [
                [
                    'composer.json' => '{"require": {"symfony/framework-bundle": "^7.0"}, "autoload": {"psr-4": {"App\\\\": '.$directories.'}}}',
                    'config/routes.yaml' => "blog:\n    path: /blog\n    controller: App\\BlogController::index\n",
                ],
                ['config/routes.yaml:1 problem route-attribute'],
            ];
        }

        yield 'Doctrine mappings' => [
            [
                'config/packages/doctrine.yaml' => <<<'YAML'
                    doctrine:
                        orm:
                            mappings:
                                App:
                                    type: attribute
                                    prefix: App\Domain
                                    dir: '%kernel.project_dir%/src/Domain'
                                Money:
                                    type: xml
                                    prefix: Money
                                    dir: '%kernel.project_dir%/config/doctrine/money'
                                AcmeBundle: ~
                    YAML,
                'config/doctrine/money/Money.orm.xml' => '<doctrine-mapping><embeddable name="Money\Money"/></doctrine-mapping>',
                'config/validator/User.xml' => '<constraint-mapping><class name="App\Domain\User"/></constraint-mapping>',
            ],
            [],
        ];
        yield 'Doctrine mappings of another type' => [
            [
                'config/packages/doctrine.yaml' => "doctrine:\n    orm:\n        entity_managers:\n            default:\n                mappings:\n                    App:\n                        type: xml\n                        prefix: App\\Domain\n",
                'config/doctrine/User.orm.xml' => "<doctrine-mapping>\n    <!-- <entity name=\"Other\"> -->\n    <entity table=\"user\" name=\"App\\Domain\\User\"/>\n</doctrine-mapping>\n",
                'src/Domain/mapping/User.orm.yml' => "App\\Domain\\User:\n    type: entity\n",
            ],
            [
                'config/doctrine/User.orm.xml problem doctrine-attribute',
                'config/packages/doctrine.yaml:7 problem doctrine-attribute',
                'src/Domain/mapping/User.orm.yml problem doctrine-attribute',
            ],
        ];

        yield 'a mapping file in a configuration directory under the source one' => [
            [
                'composer.json' => '{"require": {"symfony/framework-bundle": "^7.0"}, "extra": {"config-dir": "src/Resources/config/"}}',
                'src/Resources/config/doctrine/User.orm.xml' => '<doctrine-mapping><entity name="App\Domain\User"/></doctrine-mapping>',
            ],
            ['src/Resources/config/doctrine/User.orm.xml problem doctrine-attribute'],
        ];

        yield 'mapping files Doctrine does not load by default' => [
            [
                'config/doctrine/User.dcm.xml' => '<doctrine-mapping><entity name="App\Domain\User"/></doctrine-mapping>',
                'config/doctrine/User.dcm.yml' => "App\\Domain\\User:\n    type: entity\n",
                'config/doctrine/User.orm.yaml' => "App\\Domain\\User:\n    type: entity\n",
            ],
            [],
        ];

        yield 'tags and constants of the service container' => [
            [
                'config/packages/flow.yaml' => "framework:\n    places: { !php/const App\\Kernel::DRAFT: ~, !php/enum App\\Kernel::DONE: ~ }\n",
                'config/services.yaml' => "services:\n    App\\Chain:\n        arguments:\n            - !tagged_iterator app.handler\n            - !service { class: App\\Kernel }\n            - !php/const App\\Kernel::NAME\n",
                'config/packages/workflow.yaml' => "framework:\n    workflows:\n        post:\n            places:\n                !php/const App\\Kernel::DRAFT: ~\n                !php/const App\\Kernel::DONE: ~\n",
            ],
            [],
        ];
    }

    public function testMissingFilesOfTheDefaultLayout(): void
    {
        [$status, $output] = $this->check(['composer.json' => self::APPLICATION['composer.json']]);

        self::assertSame(1, $status);
        foreach (['bin/console:', 'public/index.php:', 'src/Kernel.php:', 'config/:'] as $path) {
            self::assertStringContainsString($path.' problem:', $output);
        }

        self::assertStringContainsString('4 problems, 0 notes.', $output);
    }

    public function testTheChecksRunFromAnInstallPathThatReadsAsAPattern(): void
    {
        $root = $this->create(['composer.json' => self::APPLICATION['composer.json']]);
        $install = $root.'/[client] app';
        mkdir($install.'/Check', 0o777, true);
        $source = dirname(__DIR__, 3).'/src/Project/';
        $files = new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator($source, \FilesystemIterator::SKIP_DOTS));
        foreach ($files as $file) {
            copy($file->getPathname(), $install.'/'.substr($file->getPathname(), strlen($source)));
        }

        file_put_contents($install.'/run.php', <<<'PHP'
            <?php
            spl_autoload_register(static function (string $class): void {
                $file = str_replace(['Sanis\\MagoSymfony\\Project\\', '\\'], ['', '/'], $class);
                require __DIR__.'/'.$file.'.php';
            });
            exit((new Sanis\MagoSymfony\Project\Command(STDOUT, STDERR))->run([$argv[1]]));
            PHP);

        $process = proc_open([PHP_BINARY, $install.'/run.php', $root], [1 => ['pipe', 'w']], $pipes);
        self::assertNotFalse($process);
        $output = (string) stream_get_contents($pipes[1]);
        fclose($pipes[1]);

        self::assertSame(1, proc_close($process), $output);
        self::assertStringContainsString('4 problems, 0 notes.', $output);
    }

    public function testAnUnreadableDirectoryExitsWithTwo(): void
    {
        $root = $this->create([...self::APPLICATION, 'config/jwt/private.pem' => '']);
        chmod($root.'/config/jwt', 0);
        try {
            if (is_readable($root.'/config/jwt')) {
                self::markTestSkipped('Permissions do not bind this user.');
            }

            [$status, $output, $errors] = $this->command($root);
        } finally {
            chmod($root.'/config/jwt', 0o700);
        }

        self::assertSame(2, $status);
        self::assertSame('', $output);
        self::assertStringContainsString('Cannot read config', $errors);
    }

    public function testACheckCanBeSwitchedOff(): void
    {
        [$status, $output] = $this->check(
            [...self::APPLICATION, 'translations/messages.en.yaml' => ''],
            ['--skip=translation-format'],
        );

        self::assertSame(0, $status);
        self::assertSame("0 problems, 0 notes.\n", $output);
    }

    /**
     * @param array<string, string> $files
     * @param list<string>          $arguments
     */
    #[DataProvider('runsThatCannotBeMade')]
    public function testWhatCannotBeCheckedExitsWithTwo(array $files, array $arguments, string $message): void
    {
        [$status, $output, $errors] = $this->check($files, $arguments);

        self::assertSame(2, $status);
        self::assertSame('', $output);
        self::assertStringContainsString($message, $errors);
    }

    /** @return iterable<string, array{array<string, string>, list<string>, string}> */
    public static function runsThatCannotBeMade(): iterable
    {
        yield 'no application' => [['composer.json' => '{"require": {"php": "^8.1"}}'], [], 'Not a Symfony application'];
        yield 'a bundle' => [
            ['composer.json' => '{"type": "symfony-bundle", "require": {"symfony/framework-bundle": "^7.0"}}'],
            [],
            'Not a Symfony application',
        ];
        yield 'broken YAML' => [[...self::APPLICATION, 'config/services.yaml' => "services:\n  - a\n b: ["], [], 'Cannot read config/services.yaml'];
        yield 'broken composer.json' => [['composer.json' => '{'], [], 'Cannot read composer.json'];
        yield 'an unknown check' => [self::APPLICATION, ['--skip=nothing'], 'There is no check "nothing"'];
        yield 'an unknown option' => [self::APPLICATION, ['--fix'], 'Unexpected argument "--fix"'];
    }

    public function testSymfonyDemoHasNoFindings(): void
    {
        $process = proc_open(
            [PHP_BINARY, dirname(__DIR__, 3).'/bin/symfony-project-check'],
            [1 => ['pipe', 'w']],
            $pipes,
            dirname(__DIR__, 3).'/vendor/symfony/demo',
        );
        self::assertNotFalse($process);
        $output = stream_get_contents($pipes[1]);
        fclose($pipes[1]);

        self::assertSame("0 problems, 0 notes.\n", $output);
        self::assertSame(0, proc_close($process));
    }

    /**
     * @param array<string, string> $files
     * @param list<string>          $arguments
     *
     * @return array{int, string, string} the exit code, the report and the errors
     */
    private function check(array $files, array $arguments = []): array
    {
        return $this->command($this->create($files), $arguments);
    }

    /** @param array<string, string> $files */
    private function create(array $files): string
    {
        $this->root = sys_get_temp_dir().'/mago-symfony-project-'.bin2hex(random_bytes(6));
        mkdir($this->root);
        foreach ($files as $path => $content) {
            if (!is_dir(dirname($this->root.'/'.$path))) {
                mkdir(dirname($this->root.'/'.$path), 0o777, true);
            }

            file_put_contents($this->root.'/'.$path, $content);
        }

        return $this->root;
    }

    /**
     * @param list<string> $arguments
     *
     * @return array{int, string, string}
     */
    private function command(string $root, array $arguments = []): array
    {
        $output = fopen('php://memory', 'w+');
        $errors = fopen('php://memory', 'w+');
        self::assertNotFalse($output);
        self::assertNotFalse($errors);
        $status = (new Command($output, $errors))->run([...$arguments, $root]);
        rewind($output);
        rewind($errors);

        return [$status, (string) stream_get_contents($output), (string) stream_get_contents($errors)];
    }
}
