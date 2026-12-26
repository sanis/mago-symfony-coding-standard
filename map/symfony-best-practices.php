<?php

/*
 * Every section of https://symfony.com/doc/current/best_practices.html, as of
 * Symfony 8.2, and every directory of its default structure. Flex lets
 * `composer.json` move `bin`, `config`, `public` and `src`, which the `project/`
 * checks follow.
 */

declare(strict_types=1);

use Sanis\MagoSymfony\Tests\Application\Practice;

$suffix = ' That name is the convention of MakerBundle and Symfony Demo, not a statement of the best practices page; `"symfony-app/class-name-suffix" = { enabled = false }` under `[linter.rules]` switches the check off.';

return [
    'Creating the Project' => [
        Practice::notPossible('Use the Symfony binary to create Symfony applications', 'How a project was created leaves nothing in its code.'),
        Practice::inPart('Use the default directory structure', 'See [Directory structure](#directory-structure). The lint rules about what a directory holds go by the first default directory the namespace names: `App\Twig\Components\Form` is `Twig`, so a `*Type` in `App\Security\Form` is not checked. The controller rules do not: a `*Controller` counts as one wherever the namespace names `Controller`.', 'structure/*.toml', 'project/layout'),
    ],
    'Configuration' => [
        Practice::notPossible('Use environment variables for infrastructure configuration', 'Which values differ from one machine to another is a judgement.')
            ->needing('read `.env*` and `config/` for hosts, DSNs and other values that differ by machine.'),
        Practice::leftOut('Use secrets for sensitive information', 'The practice is about where secrets are stored, which is not in the PHP code. Mago\'s `no-literal-password` rule, on by default, catches some passwords written in PHP (two on Symfony Demo, both in tests), and the preset leaves it as it is.')
            ->needing('scan `.env*` and `config/` for committed credentials, as a secret scanner does.'),
        Practice::notPossible('Use parameters for application configuration', 'Which values are application configuration is a judgement.')
            ->needing('read `config/services*.yaml` and compare its parameters with the `%env()%` values.'),
        Practice::inPart('Use short and prefixed parameter names', 'A note, as the page says "consider": for a parameter name without any prefix. Any dotted name is accepted, as it may set a parameter of the framework or a bundle. How short a name is stays a judgement.', 'project/parameter-prefix'),
        Practice::notPossible('Use constants to define options that rarely change', 'Which option rarely changes is a judgement.'),
    ],
    'Business Logic' => [
        Practice::inPart('Don\'t create any bundle to organize your application logic', 'Reports a class that extends `Bundle` or `AbstractBundle`, or implements `BundleInterface`, but not one that extends a bundle of another package.', 'symfony-app/application-bundle'),
        Practice::inPart('Use autowiring to automate the configuration of application services', 'Reports a `config/services.yaml` with a resource of classes in `src/` that leaves `autowire` or `autoconfigure` unset while `_defaults` does not turn it on. A resource that switches one off itself is accepted. Services registered in PHP are not read.', 'project/service-autowiring'),
        Practice::inPart('Services should be private whenever possible', 'A note, as the page says "whenever possible": `public: true` in `config/services.yaml` and `config/services_prod.yaml`, under `_instanceof` too. `symfony-app/controller-container-get` covers what private services are for.', 'project/public-service'),
        Practice::notPossible('Configure your own services with minimal configuration', 'Which configuration is more than needed is a judgement.'),
        Practice::inPart('Use attributes to define the Doctrine entity mapping', 'Reports mapping annotations, a `type` other than `attribute` in `config/packages/` for an application namespace, and `*.orm.xml` or `*.orm.yml` files in `config/` or `src/` that map a class of the application. Mapping a vendor\'s class is accepted, as it cannot have attributes.', 'symfony-app/doctrine-annotation', 'project/doctrine-attribute')
            ->needing('read PHP mapping files and mappings configured in PHP or XML.'),
    ],
    'Controllers' => [
        Practice::inPart('Make your controller extend the `AbstractController` base controller', 'Reports a controller with no parent: a class with a `#[Route]`, or named `*Controller` in `Controller`. One with another parent passes, as that one may extend it, and so does `#[AsController]`.', 'symfony-app/controller-base-class'),
        Practice::inPart('Use attributes to configure routing, caching and security', 'Reports annotations, and a route in `config/routes.yaml` or `config/routes/` (and its `prod/`) whose controller is a class of the application. Imports, template and redirect routes and controllers of bundles are accepted.', 'symfony-app/controller-annotation', 'project/route-attribute')
            ->needing('read access rules in `security.yaml`, and routes written in PHP or XML.'),
        Practice::inPart('Use dependency injection to get services', 'Reports `$this->container->get()` in a controller that neither declares `getSubscribedServices()` nor uses `ServiceMethodsSubscriberTrait` or the older `ServiceSubscriberTrait`. One that gets that method from a base class or another trait of its own is still reported.', 'symfony-app/controller-container-get'),
        Practice::leftOut('Use entity value resolvers if they are convenient', 'The page calls it optional.'),
    ],
    'Templates' => [
        Practice::inPart('Use snake case for template names and variables', 'Checks the names of the `*.twig` files and directories under `templates/`, the template names PHP passes to `render()`, `renderView()`, `renderBlock()`, `renderBlockView()`, `stream()`, `display()`, `htmlTemplate()` and `textTemplate()`, the variables written there as an array literal, and the variables templates set themselves. `templates/bundles/`, `templates/components/`, `templates/broadcast/` and the component directories of `twig_component.yaml` keep the names Symfony prescribes. Names in YAML, `include()` or `#[Template]`, and variables passed through `compact()` or an email\'s `context()` are not read.', 'symfony-app/template-name', 'symfony-app/template-variable-name', 'twig-variable-name', 'twig-macro-argument-name', 'project/template-name')
            ->foundInDemo('src/Controller/BlogController.php symfony-app/template-variable-name', 'it passes `tagName` to a template.'),
        Practice::notPossible('Prefix template fragments with an underscore', 'A fragment is one because another template includes it, and `mago twig:lint` reads one template at a time.')
            ->needing('read every template\'s `include`, `embed` and `include()` and check the names they point at.'),
    ],
    'Forms' => [
        Practice::inPart('Define your forms as PHP classes', 'Reports `createFormBuilder()` and `createFormFlowBuilder()` in a controller, not a builder taken from the form factory.', 'symfony-app/form-in-controller'),
        Practice::inPart('Add form buttons in templates', 'Reports buttons added in a form type. Buttons added in a controller are accepted, as the page asks for that when a form has several.', 'symfony-app/form-type-button'),
        Practice::inPart('Define validation constraints on the underlying object', 'Reports `constraints` on a mapped field of a form type that sets `data_class`, added directly in `buildForm()` or `buildFormFlow()`. Fields added in a closure or another method, such as an event listener, inside an `if`, `switch`, `match`, ternary, binary expression or loop, or to a child builder chained on `create()` or `get()`, are not read: a form may not have them, or the object no property for them. A field added after an early `return`, or to a child builder kept in a variable, is still reported. Without an object there is nowhere else to put them.', 'symfony-app/form-field-constraint'),
        Practice::notPossible('Use a single action to render and process the form', 'Whether two actions split one form is not told by either. Symfony Demo renders its embedded comment form in one action and processes it in another.'),
    ],
    'Internationalization' => [
        Practice::inPart('Use the XLIFF format for your translation files', 'Reports a file under `translations/` named `domain.locale.format` with another format Symfony loads, gettext\'s `.po` and `.mo` among them. A file with a translation extension and no locale in its name, such as `messages.xlf`, gets a note, as Symfony does not load it. The files of bundles and of other directories are not read.', 'project/translation-format'),
        Practice::inPart('Use keys for translations instead of content strings', 'Reports a text with a space passed to `trans()`, `t()` or `TranslatableMessage`. A single word cannot be told from a key, and templates and form labels are not read.', 'symfony-app/translation-key')
            ->needing('read the message ids of `translations/` and of the `trans` filter in templates.'),
    ],
    'Security' => [
        Practice::inPart('Define a single firewall', 'A note, as two authentication systems are a reason for two: more than one firewall in `config/packages/` YAML, leaving out `dev` and those with `security: false`.', 'project/single-firewall'),
        Practice::inPart('Use the `auto` password hasher', 'Reports another algorithm in `config/packages/` YAML. `when@test`, a hasher of your own (`id`), an algorithm from the environment and one another hasher migrates from are accepted.', 'project/password-hasher'),
        Practice::leftOut('Use voters to implement fine-grained security restrictions', 'The page says "if your security logic is complex", which is a judgement.'),
    ],
    'Web Assets' => [
        Practice::notPossible('Use AssetMapper to manage web assets', 'It shows in `composer.json`, `importmap.php` and `assets/`.')
            ->needing('look for `symfony/asset-mapper` in `composer.json` and for a `webpack.config.js`.'),
    ],
    'Tests' => [
        Practice::notPossible('Smoke test your URLs', 'Mago cannot require that a test exists.')
            ->needing('compare the routes of the application with the URLs its functional tests request.'),
        Practice::inPart('Hard-code URLs in a functional test', 'Reports a URL generated from a route that is the whole URL argument of `request()`, `jsonRequest()` or `xmlHttpRequest()`, not one joined to other text or kept in a variable first. `tests` has to be among your source paths.', 'symfony-app/test-generated-url'),
    ],
    'Directory structure' => [
        Practice::notPossible('`assets/`', 'Only some applications have it, so it is not required.'),
        Practice::inPart('`bin/console`', 'Reports a missing file.', 'project/layout'),
        Practice::inPart('`config/packages/`, `config/routes/`, `config/services.yaml`', 'Reports a missing `config/`. What is in it is not required, as configuration may be written in PHP.', 'project/layout'),
        Practice::inPart('`public/build/`, `public/index.php`', 'Reports a missing `index.php`. `build/` holds built files and is not required.', 'project/layout'),
        Practice::inPart('`src/Kernel.php`', 'Reports a missing file.', 'project/layout'),
        Practice::inPart('`src/Command/`', 'A class that uses `#[AsCommand]` lives in `Command`. It is named `*Command` when the attribute is on the class and on none of its methods, and a `*Command` there that has `__invoke` or `execute` is a console command. Without either it is taken for a message.'.$suffix, 'structure/command.toml', 'symfony-app/command-class', 'symfony-app/class-name-suffix'),
        Practice::inPart('`src/Controller/`', 'A class that uses `AbstractController` lives in `Controller`, or in `Twig`, where Symfony UX puts Live Components. Its name is not checked: invokable controllers often have no suffix.', 'structure/controller.toml', 'symfony-app/controller-base-class'),
        Practice::inPart('`src/DataFixtures/`', 'A `Fixture` lives in `DataFixtures` and is named `*Fixtures` (`*Fixture` is accepted too), and a class so named there is one.'.$suffix, 'structure/data-fixtures.toml', 'symfony-app/fixtures-class', 'symfony-app/class-name-suffix'),
        Practice::inPart('`src/Entity/`', 'A class mapped by a Doctrine attribute lives in `Entity`. What else `Entity` holds is free: enums, value objects and interfaces are common.', 'structure/entity.toml'),
        Practice::inPart('`src/EventSubscriber/`', 'An event subscriber lives in `EventSubscriber`, or in `Form` for a form\'s events. Listeners with `#[AsEventListener]` may live anywhere. A subscriber in `EventSubscriber` is named `*Subscriber`, and a `*Subscriber` there extends a class, implements an interface or listens with an attribute such as `#[AsEventListener]`.'.$suffix, 'structure/event-subscriber.toml', 'symfony-app/event-subscriber-class', 'symfony-app/class-name-suffix'),
        Practice::inPart('`src/Form/`', 'A form type or form type extension lives in `Form`; a data class with `#[AsFormType]` counts as a form type, may live elsewhere and may have any name. A class that extends `AbstractType` or `AbstractFlowType` is named `*Type` (an autocomplete field with `#[AsAutocompleteField]` or `#[AsEntityAutocompleteField]` may have any name), and a `*Type` there is a form type.'.$suffix, 'structure/form.toml', 'symfony-app/form-type-class', 'symfony-app/class-name-suffix'),
        Practice::inPart('`src/Migrations/`', 'A migration lives in `Migrations` or `DoctrineMigrations`. It needs the directory among your source paths.', 'structure/migrations.toml'),
        Practice::inPart('`src/Repository/`', 'A `ServiceEntityRepository` lives in `Repository`, and is named `*Repository`. A `*Repository` there is reported only when it has no parent, interface, trait or method: one that wraps the entity manager or returns its own data is accepted, whatever it does.'.$suffix, 'structure/repository.toml', 'symfony-app/repository-class', 'symfony-app/class-name-suffix'),
        Practice::inPart('`src/Security/`', 'A `Voter` lives in `Security` and is named `*Voter`, and a `*Voter` there is one.'.$suffix, 'structure/security.toml', 'symfony-app/voter-class', 'symfony-app/class-name-suffix'),
        Practice::inPart('`src/Twig/`', 'An `AbstractExtension` lives in `Twig` and is named `*Extension`, and a `*Extension` there adds to Twig, unless it is a Twig or Live Component. Services with `#[AsTwigFunction]` elsewhere are accepted.'.$suffix, 'structure/twig.toml', 'symfony-app/twig-extension-class', 'symfony-app/class-name-suffix'),
        Practice::inPart('`templates/`', '`mago twig:lint templates` checks the variables templates set, and the names of files and directories are checked. The directory is not required, and that templates live here is not checked.', 'twig-variable-name', 'twig-macro-argument-name', 'project/template-name'),
        Practice::inPart('`tests/`', 'Only the URLs of functional tests are checked, not where a test lives.', 'symfony-app/test-generated-url'),
        Practice::inPart('`translations/`', 'The format of its files is checked, and a name without a locale is noted. The directory is not required.', 'project/translation-format'),
        Practice::notPossible('`var/cache/`, `var/log/`', 'Generated while the application runs.'),
        Practice::notPossible('`vendor/`', 'Installed by Composer.'),
    ],
];
