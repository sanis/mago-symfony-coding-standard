# Symfony's best practices and directory structure

Every section of <https://symfony.com/doc/current/best_practices.html>, as of
Symfony 8.2, and every directory of its default structure.
Written by `composer docs` from `map/symfony-best-practices.php`.

Checks named `symfony-app/...` are lint rules, `structure/...` files hold
`mago guard` rules, and `twig-...` are rules of `mago twig:lint`.

Of 50 entries: 24 checked in part, 21 not possible, 5 left out.

## Creating the Project

| Practice | Coverage | Checked by | Notes |
| --- | --- | --- | --- |
| Use the Symfony binary to create Symfony applications | not possible |  | How a project was created leaves nothing in its code. |
| Use the default directory structure | checked in part | `structure/*.toml` | See [Directory structure](#directory-structure). The lint rules about what a directory holds go by the first default directory the namespace names: `App\Twig\Components\Form` is `Twig`, so a `*Type` in `App\Security\Form` is not checked. The controller rules do not: a `*Controller` counts as one wherever the namespace names `Controller`. |

## Configuration

| Practice | Coverage | Checked by | Notes |
| --- | --- | --- | --- |
| Use environment variables for infrastructure configuration | not possible |  | They are set in `.env` files and read in YAML. |
| Use secrets for sensitive information | left out |  | The practice is about where secrets are stored, which is not in the PHP code. Mago's `no-literal-password` rule, on by default, catches some passwords written in PHP (two on Symfony Demo, both in tests), and the preset leaves it as it is. |
| Use parameters for application configuration | not possible |  | Parameters are defined in YAML. |
| Use short and prefixed parameter names | left out |  | The page says "consider", and the names are in YAML. |
| Use constants to define options that rarely change | not possible |  | Which option rarely changes is a judgement. |

## Business Logic

| Practice | Coverage | Checked by | Notes |
| --- | --- | --- | --- |
| Don't create any bundle to organize your application logic | checked in part | `symfony-app/application-bundle` | Reports a class that extends `Bundle` or `AbstractBundle`, or implements `BundleInterface`, but not one that extends a bundle of another package. |
| Use autowiring to automate the configuration of application services | not possible |  | Autowiring is turned on in `config/services.yaml`. |
| Services should be private whenever possible | left out |  | The page says "whenever possible", and visibility is mostly set in YAML. `symfony-app/controller-container-get` covers what private services are for. |
| Configure your own services with minimal configuration | not possible |  | It is about the content and the format of `config/services.yaml`. |
| Use attributes to define the Doctrine entity mapping | checked in part | `symfony-app/doctrine-annotation` | Reports mapping annotations. Mapping in XML or PHP files is not seen. |

## Controllers

| Practice | Coverage | Checked by | Notes |
| --- | --- | --- | --- |
| Make your controller extend the `AbstractController` base controller | checked in part | `symfony-app/controller-base-class` | Reports a controller with no parent: a class with a `#[Route]`, or named `*Controller` in `Controller`. One with another parent passes, as that one may extend it, and so does `#[AsController]`. |
| Use attributes to configure routing, caching and security | checked in part | `symfony-app/controller-annotation` | Reports annotations. Routes and access rules in YAML or PHP files are not seen. |
| Use dependency injection to get services | checked in part | `symfony-app/controller-container-get` | Reports `$this->container->get()` in a controller that neither declares `getSubscribedServices()` nor uses `ServiceMethodsSubscriberTrait` or the older `ServiceSubscriberTrait`. One that gets that method from a base class or another trait of its own is still reported. |
| Use entity value resolvers if they are convenient | left out |  | The page calls it optional. |

## Templates

| Practice | Coverage | Checked by | Notes |
| --- | --- | --- | --- |
| Use snake case for template names and variables | checked in part | `symfony-app/template-name`, `symfony-app/template-variable-name`, `twig-variable-name`, `twig-macro-argument-name` | Checks the template names PHP passes to `render()`, `renderView()`, `renderBlock()`, `renderBlockView()`, `stream()`, `display()`, `htmlTemplate()` and `textTemplate()`, the variables written there as an array literal, and the variables templates set themselves. The names of template files and directories, names in YAML, `include()` or `#[Template]`, and variables passed through `compact()` or an email's `context()` are not read. |
| Prefix template fragments with an underscore | not possible |  | A fragment is one because another template includes it, and `mago twig:lint` reads one template at a time. |

## Forms

| Practice | Coverage | Checked by | Notes |
| --- | --- | --- | --- |
| Define your forms as PHP classes | checked in part | `symfony-app/form-in-controller` | Reports `createFormBuilder()` and `createFormFlowBuilder()` in a controller, not a builder taken from the form factory. |
| Add form buttons in templates | checked in part | `symfony-app/form-type-button` | Reports buttons added in a form type. Buttons added in a controller are accepted, as the page asks for that when a form has several. |
| Define validation constraints on the underlying object | checked in part | `symfony-app/form-field-constraint` | Reports `constraints` on a mapped field of a form type that sets `data_class`, added directly in `buildForm()` or `buildFormFlow()`. Fields added in a closure or another method, such as an event listener, inside an `if`, `switch`, `match`, ternary, binary expression or loop, or to a child builder chained on `create()` or `get()`, are not read: a form may not have them, or the object no property for them. A field added after an early `return`, or to a child builder kept in a variable, is still reported. Without an object there is nowhere else to put them. |
| Use a single action to render and process the form | not possible |  | Whether two actions split one form is not told by either. Symfony Demo renders its embedded comment form in one action and processes it in another. |

## Internationalization

| Practice | Coverage | Checked by | Notes |
| --- | --- | --- | --- |
| Use the XLIFF format for your translation files | not possible |  | Mago reads PHP and Twig files. |
| Use keys for translations instead of content strings | checked in part | `symfony-app/translation-key` | Reports a text with a space passed to `trans()`, `t()` or `TranslatableMessage`. A single word cannot be told from a key, and templates and form labels are not read. |

## Security

| Practice | Coverage | Checked by | Notes |
| --- | --- | --- | --- |
| Define a single firewall | not possible |  | Firewalls are defined in `config/packages/security.yaml`. |
| Use the `auto` password hasher | not possible |  | The hasher is set in `config/packages/security.yaml`. |
| Use voters to implement fine-grained security restrictions | left out |  | The page says "if your security logic is complex", which is a judgement. |

## Web Assets

| Practice | Coverage | Checked by | Notes |
| --- | --- | --- | --- |
| Use AssetMapper to manage web assets | not possible |  | It shows in `composer.json`, `importmap.php` and `assets/`. |

## Tests

| Practice | Coverage | Checked by | Notes |
| --- | --- | --- | --- |
| Smoke test your URLs | not possible |  | Mago cannot require that a test exists. |
| Hard-code URLs in a functional test | checked in part | `symfony-app/test-generated-url` | Reports a URL generated from a route that is the whole URL argument of `request()`, `jsonRequest()` or `xmlHttpRequest()`, not one joined to other text or kept in a variable first. `tests` has to be among your source paths. |

## Directory structure

| Practice | Coverage | Checked by | Notes |
| --- | --- | --- | --- |
| `assets/` | not possible |  | No PHP code. |
| `bin/console` | not possible |  | Mago cannot require that a file exists. |
| `config/packages/`, `config/routes/`, `config/services.yaml` | not possible |  | YAML files. |
| `public/build/`, `public/index.php` | not possible |  | Built files and the front controller of the recipe. |
| `src/Kernel.php` | not possible |  | Mago cannot require that a file exists. |
| `src/Command/` | checked in part | `structure/command.toml`, `symfony-app/command-class`, `symfony-app/class-name-suffix` | A class that uses `#[AsCommand]` lives in `Command`. It is named `*Command` when the attribute is on the class and on none of its methods, and a `*Command` there that has `__invoke` or `execute` is a console command. Without either it is taken for a message. That name is the convention of MakerBundle and Symfony Demo, not a statement of the best practices page; `"symfony-app/class-name-suffix" = { enabled = false }` under `[linter.rules]` switches the check off. |
| `src/Controller/` | checked in part | `structure/controller.toml`, `symfony-app/controller-base-class` | A class that uses `AbstractController` lives in `Controller`, or in `Twig`, where Symfony UX puts Live Components. Its name is not checked: invokable controllers often have no suffix. |
| `src/DataFixtures/` | checked in part | `structure/data-fixtures.toml`, `symfony-app/fixtures-class`, `symfony-app/class-name-suffix` | A `Fixture` lives in `DataFixtures` and is named `*Fixtures` (`*Fixture` is accepted too), and a class so named there is one. That name is the convention of MakerBundle and Symfony Demo, not a statement of the best practices page; `"symfony-app/class-name-suffix" = { enabled = false }` under `[linter.rules]` switches the check off. |
| `src/Entity/` | checked in part | `structure/entity.toml` | A class mapped by a Doctrine attribute lives in `Entity`. What else `Entity` holds is free: enums, value objects and interfaces are common. |
| `src/EventSubscriber/` | checked in part | `structure/event-subscriber.toml`, `symfony-app/event-subscriber-class`, `symfony-app/class-name-suffix` | An event subscriber lives in `EventSubscriber`, or in `Form` for a form's events. Listeners with `#[AsEventListener]` may live anywhere. A subscriber in `EventSubscriber` is named `*Subscriber`, and a `*Subscriber` there extends a class, implements an interface or listens with an attribute such as `#[AsEventListener]`. That name is the convention of MakerBundle and Symfony Demo, not a statement of the best practices page; `"symfony-app/class-name-suffix" = { enabled = false }` under `[linter.rules]` switches the check off. |
| `src/Form/` | checked in part | `structure/form.toml`, `symfony-app/form-type-class`, `symfony-app/class-name-suffix` | A form type or form type extension lives in `Form`; a data class with `#[AsFormType]` counts as a form type, may live elsewhere and may have any name. A class that extends `AbstractType` or `AbstractFlowType` is named `*Type` (an autocomplete field with `#[AsAutocompleteField]` or `#[AsEntityAutocompleteField]` may have any name), and a `*Type` there is a form type. That name is the convention of MakerBundle and Symfony Demo, not a statement of the best practices page; `"symfony-app/class-name-suffix" = { enabled = false }` under `[linter.rules]` switches the check off. |
| `src/Migrations/` | checked in part | `structure/migrations.toml` | A migration lives in `Migrations` or `DoctrineMigrations`. It needs the directory among your source paths. |
| `src/Repository/` | checked in part | `structure/repository.toml`, `symfony-app/repository-class`, `symfony-app/class-name-suffix` | A `ServiceEntityRepository` lives in `Repository`, and is named `*Repository`. A `*Repository` there is reported only when it has no parent, interface, trait or method: one that wraps the entity manager or returns its own data is accepted, whatever it does. That name is the convention of MakerBundle and Symfony Demo, not a statement of the best practices page; `"symfony-app/class-name-suffix" = { enabled = false }` under `[linter.rules]` switches the check off. |
| `src/Security/` | checked in part | `structure/security.toml`, `symfony-app/voter-class`, `symfony-app/class-name-suffix` | A `Voter` lives in `Security` and is named `*Voter`, and a `*Voter` there is one. That name is the convention of MakerBundle and Symfony Demo, not a statement of the best practices page; `"symfony-app/class-name-suffix" = { enabled = false }` under `[linter.rules]` switches the check off. |
| `src/Twig/` | checked in part | `structure/twig.toml`, `symfony-app/twig-extension-class`, `symfony-app/class-name-suffix` | An `AbstractExtension` lives in `Twig` and is named `*Extension`, and a `*Extension` there adds to Twig, unless it is a Twig or Live Component. Services with `#[AsTwigFunction]` elsewhere are accepted. That name is the convention of MakerBundle and Symfony Demo, not a statement of the best practices page; `"symfony-app/class-name-suffix" = { enabled = false }` under `[linter.rules]` switches the check off. |
| `templates/` | checked in part | `twig-variable-name`, `twig-macro-argument-name` | `mago twig:lint templates` checks the variables templates set. That templates live here is not checked. |
| `tests/` | checked in part | `symfony-app/test-generated-url` | Only the URLs of functional tests are checked, not where a test lives. |
| `translations/` | not possible |  | Translation files. |
| `var/cache/`, `var/log/` | not possible |  | Generated while the application runs. |
| `vendor/` | not possible |  | Installed by Composer. |

## What Mago cannot see

What the page or the structure asks for that a check of its own could
cover. None is built.

| Practice | A check would have to |
| --- | --- |
| Use environment variables for infrastructure configuration | read `.env*` and `config/` for hosts, DSNs and other values that differ by machine. |
| Use secrets for sensitive information | scan `.env*` and `config/` for committed credentials, as a secret scanner does. |
| Use parameters for application configuration | read `config/services*.yaml` and compare its parameters with the `%env()%` values. |
| Use short and prefixed parameter names | read the `parameters` of `config/services*.yaml` and require the `app.` prefix. |
| Use autowiring to automate the configuration of application services | read `_defaults` of `config/services.yaml` for `autowire` and `autoconfigure`. |
| Services should be private whenever possible | read `config/services*.yaml` for `public: true`. |
| Use attributes to define the Doctrine entity mapping | find XML or PHP mapping files and the `type` of each mapping in `config/packages/doctrine.yaml`. |
| Use attributes to configure routing, caching and security | read `config/routes*.yaml` for routes that point at application controllers. |
| Use snake case for template names and variables | list the files under `templates/` and check each path. |
| Prefix template fragments with an underscore | read every template's `include`, `embed` and `include()` and check the names they point at. |
| Use the XLIFF format for your translation files | list the files under `translations/` and check their extensions. |
| Use keys for translations instead of content strings | read the message ids of `translations/` and of the `trans` filter in templates. |
| Define a single firewall | count the `firewalls` of `security.yaml`, leaving out `dev`. |
| Use the `auto` password hasher | read `password_hashers` of `security.yaml`. |
| Use AssetMapper to manage web assets | look for `symfony/asset-mapper` in `composer.json` and for a `webpack.config.js`. |
| Smoke test your URLs | compare the routes of the application with the URLs its functional tests request. |
| `assets/` | list the files and directories of the project. |
| `bin/console` | list the files and directories of the project. |
| `config/packages/`, `config/routes/`, `config/services.yaml` | list the files and directories of the project. |
| `public/build/`, `public/index.php` | list the files and directories of the project. |
| `src/Kernel.php` | list the files and directories of the project. |
| `translations/` | list the files and directories of the project. |

## Findings in Symfony Demo

The preset reports only this in <https://github.com/symfony/demo>:

- `src/Controller/BlogController.php`, `symfony-app/template-variable-name`: it passes `tagName` to a template.
