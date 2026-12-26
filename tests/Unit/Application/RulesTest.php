<?php

declare(strict_types=1);

namespace Sanis\MagoSymfony\Tests\Unit\Application;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Sanis\MagoSymfony\Application\ApplicationExtension;
use Sanis\MagoSymfony\Tests\Application\Project;

/** Every rule of the application extension, run through Mago itself. */
final class RulesTest extends TestCase
{
    /**
     * @param list<string> $good code the rule accepts
     * @param list<string> $bad  code it reports once each
     */
    #[DataProvider('rules')]
    public function testRule(string $rule, array $good, array $bad): void
    {
        $files = [];
        $expected = [];
        foreach ($good as $i => $code) {
            $files['src/Good'.$i.'.php'] = "<?php\n\n".$code;
        }

        foreach ($bad as $i => $code) {
            $files['src/Bad'.$i.'.php'] = "<?php\n\n".$code;
            $expected[] = 'src/Bad'.$i.'.php symfony-app/'.$rule;
        }

        $project = new Project($files, ['symfony-app/lint.toml']);

        self::assertSame($expected, $project->issues('lint', '--only', 'symfony-app/'.$rule));
    }

    public function testEveryRuleHasACase(): void
    {
        $registered = array_map(
            static fn (object $rule): string => $rule->getDefinition()->code,
            ApplicationExtension::rules(),
        );
        $tested = [];
        foreach (self::rules() as [$rule]) {
            $tested[] = 'symfony-app/'.$rule;
        }

        sort($registered);
        sort($tested);

        self::assertSame($registered, $tested);
    }

    /** @return iterable<string, array{string, list<string>, list<string>}> */
    public static function rules(): iterable
    {
        $controller = 'namespace App\Controller; use Symfony\Bundle\FrameworkBundle\Controller\AbstractController; use Symfony\Component\Routing\Attribute\Route; ';

        yield 'controller-base-class' => [
            'controller-base-class',
            [
                $controller.'final class PostController extends AbstractController {}',
                'namespace App\Controller; final class PostController extends BaseController {}',
                'namespace App\Controller; use Symfony\Component\HttpKernel\Attribute\AsController; #[AsController] final class PostController {}',
                'namespace App\Controller; final class PaginationHelper {}',
                'namespace App\Controller; abstract class ApiController {}',
                'namespace App\Tests\Controller; final class FakeController {}',
                'namespace App\Service; final class GamepadController {}',
            ],
            [
                'namespace App\Controller; final class PostController {}',
                'namespace Acme\Blog\Controller\Admin; final class PostController {}',
                'namespace App\Action; use Symfony\Component\Routing\Attribute\Route; final class Homepage { #[Route("/")] public function __invoke() {} }',
            ],
        ];

        yield 'controller-container-get' => [
            'controller-container-get',
            [
                $controller.'final class A extends AbstractController { public function a(Mailer $mailer) { $mailer->get("x"); $this->container->has("twig"); } }',
                $controller.'final class A extends AbstractController { public static function getSubscribedServices(): array { return []; } public function a() { $this->container->get("x"); } }',
                'namespace App\Service; final class Locator { public function a() { $this->container->get("x"); } }',
                $controller.'use Symfony\Contracts\Service\Attribute\SubscribedService; use Symfony\Contracts\Service\ServiceMethodsSubscriberTrait; final class A extends AbstractController { use LoggerAwareTrait, ServiceMethodsSubscriberTrait; #[SubscribedService] private function mailer(): Mailer { return $this->container->get(__METHOD__); } }',
                $controller.'use Symfony\Contracts\Service\Attribute\SubscribedService; use Symfony\Contracts\Service\ServiceMethodsSubscriberTrait; final class A extends AbstractController { use ServiceMethodsSubscriberTrait; #[SubscribedService] private Mailer $mailer { get => $this->container->get(__METHOD__); } }',
                $controller.'use Symfony\Contracts\Service\ServiceSubscriberTrait; final class A extends AbstractController { use ServiceSubscriberTrait; public function a() { return $this->container->get(__METHOD__); } }',
            ],
            [
                $controller.'final class A extends AbstractController { public function a() { $this->container->get("twig"); } }',
                $controller.'final class A extends AbstractController { public function a() { $this'."\n".'    ->container'."\n".'    ->get("twig"); } }',
                'namespace App\Controller; final class PostController extends BaseController { public function a() { $this->container->get("x"); } }',
                $controller.'final class A extends AbstractController { use LoggerAwareTrait; public function a() { $this->container->get("x"); } }',
            ],
        ];

        yield 'form-in-controller' => [
            'form-in-controller',
            [
                $controller.'final class A extends AbstractController { public function a() { $this->createForm(PostType::class); } }',
                'namespace App\Form; final class Factory { public function a() { $this->createFormBuilder(); } }',
            ],
            [
                $controller.'final class A extends AbstractController { public function a() { $this->createFormBuilder()->add("title")->getForm(); } }',
                $controller.'final class A extends AbstractController { public function a() { $this->createFormFlowBuilder(new Signup()); } }',
            ],
        ];

        $type = 'namespace App\Form; use Symfony\Component\Form\AbstractType; use Symfony\Component\Form\Extension\Core\Type\SubmitType; use Symfony\Component\Form\Extension\Core\Type\TextType; use Symfony\Component\Validator\Constraints\NotBlank; ';

        yield 'form-type-button' => [
            'form-type-button',
            [
                $type.'final class PostType extends AbstractType { public function buildForm($builder, $options) { $builder->add("title", TextType::class); } }',
                $type.'final class SaveType extends AbstractType { public function getParent(): string { return SubmitType::class; } }',
                'namespace App\Form; use Symfony\Component\Form\Flow\AbstractFlowType; use Symfony\Component\Form\Flow\Type\NextFlowType; final class SignUpType extends AbstractFlowType { public function buildFormFlow($builder, $options) { $builder->add("next", NextFlowType::class); } }',
                $controller.'final class A extends AbstractController { public function a() { $this->createForm(PostType::class)->add("publish", SubmitType::class); } }',
            ],
            [
                $type.'final class PostType extends AbstractType { public function buildForm($builder, $options) { $builder->add("save", SubmitType::class); } }',
                'namespace App\Form; use Symfony\Component\Form\Extension\Core\Type as Core; final class PostType extends BaseType { public function buildForm($builder, $options) { $builder->add("reset", type: Core\ResetType::class); } }',
                'namespace App\Form; use Symfony\Component\Form\Flow\AbstractFlowType; use Symfony\Component\Form\Extension\Core\Type\SubmitType; final class SignUp extends AbstractFlowType { public function buildFormFlow($builder, $options) { $builder->add("save", SubmitType::class); } }',
                'namespace App\Form; use Symfony\Component\Form\Extension\Core\Type\SubmitType; final class SignUpType extends BaseFlowType { public function buildFormFlow($builder, $options) { $builder->add("save", SubmitType::class); } }',
            ],
        ];

        $data = 'public function configureOptions($resolver) { $resolver->setDefaults(["data_class" => Post::class]); } ';

        yield 'form-field-constraint' => [
            'form-field-constraint',
            [
                $type.'final class PostType extends AbstractType { public function buildForm($builder, $options) { $builder->add("password", null, ["mapped" => false, "constraints" => [new NotBlank()]]); } '.$data.'}',
                $type.'final class SearchType extends AbstractType { public function buildForm($builder, $options) { $builder->add("query", null, ["constraints" => [new NotBlank()]]); } }',
                $type.'final class SearchType extends AbstractType { public function buildForm($builder, $options) { $builder->add("query", null, ["constraints" => [new NotBlank()]]); } public function configureOptions($resolver) { $resolver->setDefaults(["data_class" => null]); } }',
                $type.'final class PostType extends AbstractType { public function buildForm($builder, $options) { $builder->add("title", null, [...$options["title"], "constraints" => []]); } '.$data.'}',
                $type.'final class PostType extends AbstractType { public function buildForm($builder, $options) { $builder->add("title", null, ["label" => "label.title"]); } '.$data.'}',
                $type.'final class OrderType extends AbstractType { public function buildForm($builder, $options) { $builder->addEventListener(FormEvents::PRE_SUBMIT, function ($event) { $event->getForm()->add("giftRecipient", null, ["constraints" => [new NotBlank()]]); }); } '.$data.'}',
                $type.'final class OrderType extends AbstractType { public function buildForm($builder, $options) { $builder->addEventListener(FormEvents::PRE_SUBMIT, fn ($event) => $event->getForm()->add("giftRecipient", null, ["constraints" => [new NotBlank()]])); } '.$data.'}',
                $type.'final class OrderType extends AbstractType { public function buildForm($builder, $options) { $builder->addEventListener(FormEvents::PRE_SUBMIT, [$this, "onPreSubmit"]); } public function onPreSubmit($event) { $event->getForm()->add("giftRecipient", null, ["constraints" => [new NotBlank()]]); } '.$data.'}',
                $type.'final class OrderType extends AbstractType { public function buildForm($builder, $options) { if ($options["x"]) { $builder->add("t", null, ["constraints" => [new NotBlank()]]); } } '.$data.'}',
                $type.'final class OrderType extends AbstractType { public function buildForm($builder, $options) { if ($options["x"]) { } else { $builder->add("t", null, ["constraints" => [new NotBlank()]]); } } '.$data.'}',
                $type.'final class OrderType extends AbstractType { public function buildForm($builder, $options) { switch ($options["x"]) { case 1: $builder->add("t", null, ["constraints" => [new NotBlank()]]); break; } } '.$data.'}',
                $type.'final class OrderType extends AbstractType { public function buildForm($builder, $options) { match ($options["x"]) { true => $builder->add("t", null, ["constraints" => [new NotBlank()]]), default => null }; } '.$data.'}',
                $type.'final class OrderType extends AbstractType { public function buildForm($builder, $options) { $options["x"] ? $builder->add("t", null, ["constraints" => [new NotBlank()]]) : null; } '.$data.'}',
                $type.'final class OrderType extends AbstractType { public function buildForm($builder, $options) { $options["x"] && $builder->add("t", null, ["constraints" => [new NotBlank()]]); } '.$data.'}',
                $type.'final class OrderType extends AbstractType { public function buildForm($builder, $options) { foreach ($options["x"] as $name) { $builder->add($name, null, ["constraints" => [new NotBlank()]]); } } '.$data.'}',
                $type.'final class OrderType extends AbstractType { public function buildForm($builder, $options) { $builder->add($builder->create("sub", null, ["mapped" => false])->add("t", null, ["constraints" => [new NotBlank()]])); } '.$data.'}',
                $type.'final class OrderType extends AbstractType { public function buildForm($builder, $options) { $builder->add($builder->create("sub", null, ["mapped" => false])->add($builder->create("t", null, ["constraints" => [new NotBlank()]]))); } '.$data.'}',
                $type.'final class OrderType extends AbstractType { public function buildForm($builder, $options) { $builder->get("sub")->add("t", null, ["constraints" => [new NotBlank()]]); } '.$data.'}',
            ],
            [
                $type.'final class PostType extends AbstractType { public function buildForm($builder, $options) { $builder->add("title", null, ["constraints" => [new NotBlank()]]); } '.$data.'}',
                $type.'final class PostType extends AbstractType { public function buildForm($builder, $options) { $builder->add("title", options: ["mapped" => true, "constraints" => new NotBlank()]); } public function configureOptions($resolver) { $resolver->setDefault("data_class", Post::class); } }',
                $type.'final class OrderType extends AbstractType { public function buildForm($builder, $options) { $builder->add("title", null, ["constraints" => [new NotBlank()]])->addEventListener(FormEvents::PRE_SUBMIT, function ($event) { $event->getForm()->add("giftRecipient", null, ["constraints" => [new NotBlank()]]); }); } '.$data.'}',
                'namespace App\Form; use Symfony\Component\Form\Flow\AbstractFlowType; final class SignUp extends AbstractFlowType { public function buildFormFlow($builder, $options) { $builder->add("title", null, ["constraints" => []]); } '.$data.'}',
                $type.'final class OrderType extends AbstractType { public function buildForm($builder, $options) { $builder->add("title", null, ["constraints" => [new NotBlank()]]); if ($options["x"]) { $builder->add("t", null, ["constraints" => [new NotBlank()]]); } } '.$data.'}',
                $type.'final class OrderType extends AbstractType { public function buildForm($builder, $options) { $builder->add($builder->create("sub", null, ["constraints" => [new NotBlank()]])->add("t", null, ["constraints" => [new NotBlank()]])); } '.$data.'}',
            ],
        ];

        yield 'application-bundle' => [
            'application-bundle',
            [
                'namespace App; use Symfony\Component\HttpKernel\Kernel as BaseKernel; class Kernel extends BaseKernel {}',
                'namespace App\Tests; use Symfony\Component\HttpKernel\Bundle\Bundle; class FixtureBundle extends Bundle {}',
            ],
            [
                'namespace App; use Symfony\Component\HttpKernel\Bundle\Bundle; class BlogBundle extends Bundle {}',
                'namespace App; use Symfony\Component\HttpKernel\Bundle\AbstractBundle; class BlogBundle extends AbstractBundle {}',
            ],
        ];

        yield 'controller-annotation' => [
            'controller-annotation',
            [
                $controller.'final class A { /** @return Route the @Route of it */ #[Route("/")] public function a() {} }',
                'namespace App\Controller; use OpenApi\Annotations as OA; final class A { /** @OA\Response(response=200) @param int $a */ public function a($a) {} }',
                'namespace App\Controller; use App\Map\Route; final class A { /** @Route("/") */ public function a() {} }',
            ],
            [
                'namespace App\Controller; use Symfony\Component\Routing\Annotation\Route; final class A { /** @Route("/") */ public function a() {} }',
                'namespace App\Controller; use Sensio\Bundle\FrameworkExtraBundle\Configuration as Extra; final class A { /**'."\n".'     * Lists.'."\n".'     * @Extra\Cache(smaxage=10)'."\n".'     */ public function a() {} }',
                'namespace App\Controller; /** @\Sensio\Bundle\FrameworkExtraBundle\Configuration\Security("is_granted(1)") */ final class A {}',
            ],
        ];

        yield 'doctrine-annotation' => [
            'doctrine-annotation',
            [
                'namespace App\Entity; use Doctrine\ORM\Mapping as ORM; /** @author A */ #[ORM\Entity] class Post {}',
                'namespace App\Entity; /** @ORM\Entity */ class Post {}',
            ],
            [
                'namespace App\Entity; use Doctrine\ORM\Mapping as ORM; /** @ORM\Entity */ class Post {}',
                'namespace App\Entity; use Doctrine\ORM\Mapping\Column; class Post { /** @Column(type="string") */ private $title; }',
            ],
        ];

        $render = $controller.'final class A extends AbstractController { public function a() { ';

        yield 'template-name' => [
            'template-name',
            [
                $render.'$this->render("admin/blog/_delete_form.html.twig"); } }',
                $render.'$this->render("@Twig/Exception/errorPage.html.twig"); $this->render("components/BlogSearch.html.twig"); $this->render("bundles/TwigBundle/error.html.twig"); } }',
                $render.'$this->pdf->render("Reports/Monthly"); } }',
            ],
            [
                $render.'$this->render("Product/edit_form.html.twig"); } }',
                $render.'$this->renderView("product/editForm.html.twig"); } }',
                $render.'$this->stream("product/editForm.html.twig"); } }',
                $render.'$this->twig->display("product/editForm.html.twig"); } }',
                'namespace App\Mail; final class A { public function a() { $email->htmlTemplate("emails/sign-up.html.twig"); } }',
            ],
        ];

        yield 'template-variable-name' => [
            'template-variable-name',
            [
                $render.'$this->render("a.html.twig", ["user_name" => $name, "page2" => 2]); $this->pdf->render("monthly", ["userName" => 1]); } }',
            ],
            [
                $render.'$this->render("a.html.twig", ["userName" => $name]); } }',
                $render.'$this->render("blog/index.".$_format.".twig", ["tagName" => $tag]); } }',
                $render.'$this->renderBlock("a.html.twig", "body", ["userName" => $name]); } }',
                $render.'$this->stream("a.html.twig", ["userName" => $name]); } }',
                $render.'$this->twig->display("a.html.twig", ["userName" => $name]); } }',
            ],
        ];

        yield 'translation-key' => [
            'translation-key',
            [
                'namespace App; final class A { public function a() { $t->trans("label.username"); $t->trans($text); $log->info("Not translated here"); $t->trans("Hello $name ok"); } }',
                'namespace App; use Symfony\Component\Translation\TranslatableMessage; final class A { public function a() { new TranslatableMessage(message: "post.saved", domain: "Not a message"); new TranslatableMessage(domain: "Not a message", message: $key); new TranslatableMessage($key, [], "Not a message"); } }',
            ],
            [
                'namespace App; final class A { public function a() { $t->trans("Your user name"); } }',
                'namespace App; use Symfony\Component\Translation\TranslatableMessage; final class A { public function a() { return new TranslatableMessage("Post was saved"); } }',
                'namespace App; use Symfony\Component\Translation\TranslatableMessage; final class A { public function a() { return new TranslatableMessage(domain: "admin", message: "Post was saved"); } }',
                'namespace App; use function Symfony\Component\Translation\t; final class A { public function a() { return t("Post was saved"); } }',
            ],
        ];

        $test = 'namespace App\Tests\Controller; use Symfony\Bundle\FrameworkBundle\Test\WebTestCase; final class ATest extends WebTestCase { public function testA() { ';

        yield 'test-generated-url' => [
            'test-generated-url',
            [
                $test.'$client->request("GET", "/en/blog/"); $client->request("GET", sprintf("/posts/%s", $slug)); $this->generateUrl("x"); } }',
                'namespace App\Service; final class A { public function a() { $http->request("GET", $router->generate("x")); } }',
            ],
            [
                $test.'$client->request("GET", $router->generate("blog_index")); } }',
                $test.'$client->request("POST", $this->generateUrl("blog_index")); } }',
                $test.'$client->request(Request::METHOD_GET, $router->generate("blog_index")); } }',
                $test.'$client->jsonRequest("GET", $router->generate("blog_index")); } }',
                $test.'$client->xmlHttpRequest("GET", $this->generateUrl("blog_index")); } }',
            ],
        ];

        yield 'form-type-class' => [
            'form-type-class',
            [
                $type.'final class PostType extends AbstractType {}',
                'namespace App\Form; final class PostType extends BaseType {}',
                'namespace App\Form\DataTransformer; final class TagsTransformer {}',
                'namespace App\Enum; final class ContentType {}',
                'namespace App\Form; enum PostType {}',
                'namespace App\Form\Type; use Symfony\Component\Form\Attribute\AsFormType; #[AsFormType] final class ContactType { public ?string $name = null; }',
                'namespace App\Twig\Components\Form; use Symfony\UX\TwigComponent\Attribute\AsTwigComponent; #[AsTwigComponent] final class FieldType {}',
                'namespace App\Entity\Form; use Doctrine\ORM\Mapping as ORM; #[ORM\Entity] class QuestionType {}',
            ],
            [
                'namespace App\Form; final class PostType {}',
                'namespace App\Form\Security; final class PostType {}',
                'namespace App\Blog\Form\Type; final class PostType {}',
            ],
        ];

        yield 'repository-class' => [
            'repository-class',
            [
                'namespace App\Repository; final class PostRepository extends BaseRepository {}',
                'namespace App\Repository; final class PostRepository implements PostRepositoryInterface {}',
                'namespace App\Repository; interface PostRepository {}',
                'namespace App\Repository; final class Paginator {}',
                'namespace App\Repository; use Doctrine\ORM\EntityManagerInterface; final class PostRepository { public function __construct(private EntityManagerInterface $em) {} }',
                'namespace App\Repository; final class ExampleRepository { public function findAll(): array { return []; } }',
                'namespace App\Repository; final class PostRepository { use FindsPosts; }',
            ],
            [
                'namespace App\Repository; final class PostRepository {}',
                'namespace App\Repository; final class PostRepository { public const LIMIT = 10; }',
            ],
        ];

        yield 'command-class' => [
            'command-class',
            [
                'namespace App\Command; use Symfony\Component\Console\Attribute\AsCommand; #[AsCommand("app:a")] final class ACommand {}',
                'namespace App\Command; use Symfony\Component\Console\Command\Command; final class ACommand extends Command {}',
                'namespace App\Command; final class Input {}',
                'namespace App\Application\Command; final class CreateUserCommand { public function __construct(public string $name) {} }',
                'namespace App\Application\Command; final class CreateUserCommand implements Message {}',
                'namespace App\Message; final class SendCommand {}',
            ],
            [
                'namespace App\Command; final class ACommand { public function __invoke(): int { return 0; } }',
            ],
        ];

        yield 'event-subscriber-class' => [
            'event-subscriber-class',
            [
                'namespace App\EventSubscriber; use Symfony\Component\EventDispatcher\EventSubscriberInterface; final class ASubscriber implements EventSubscriberInterface {}',
                'namespace App\EventSubscriber; use Symfony\Component\EventDispatcher\Attribute\AsEventListener; final class ASubscriber { #[AsEventListener] public function on() {} }',
                'namespace App\Entity; final class Subscriber {}',
                'namespace App\EventSubscriber; use Doctrine\Bundle\DoctrineBundle\Attribute\AsDoctrineListener; #[AsDoctrineListener("postPersist")] final class ASubscriber {}',
                'namespace App\EventSubscriber; use Doctrine\Bundle\DoctrineBundle\Attribute\AsEntityListener; #[AsEntityListener] final class ASubscriber {}',
                'namespace App\EventSubscriber; use Symfony\Component\Workflow\Attribute\AsGuardListener; final class ASubscriber { #[AsGuardListener("post")] public function on() {} }',
                'namespace App\EventSubscriber; use Symfony\Component\HttpKernel\Attribute\AsControllerAttributeListener; #[AsControllerAttributeListener(ControllerArgumentsEvent::class, Honeypot::class)] final class HoneypotSubscriber {}',
            ],
            [
                'namespace App\EventSubscriber; final class ASubscriber {}',
                'namespace App\EventSubscriber; use Symfony\Component\DependencyInjection\Attribute\AsAlias; #[AsAlias] final class ASubscriber {}',
            ],
        ];

        yield 'class-name-suffix' => [
            'class-name-suffix',
            [
                $type.'final class PostType extends AbstractType {}',
                $type.'abstract class BaseForm extends AbstractType {}',
                $type.'use Symfony\UX\Autocomplete\Form\AsEntityAutocompleteField; #[AsEntityAutocompleteField] class FoodAutocompleteField extends AbstractType {}',
                $type.'use Symfony\UX\Autocomplete\Form\AsAutocompleteField; #[AsAutocompleteField] class CountryAutocompleteField extends AbstractType {}',
                'namespace App\DataFixtures; use Doctrine\Bundle\FixturesBundle\Fixture; final class UserFixture extends Fixture {}',
                'namespace App\Command; use Symfony\Component\Console\Attribute\AsCommand; final class Users { #[AsCommand("app:a")] public function add() {} }',
                'namespace App\Command; use Symfony\Component\Console\Attribute\AsCommand; #[AsCommand("docker")] final class DockerCommands { #[AsCommand("compose:up")] public function up() {} }',
                'namespace App\Form\EventListener; use Symfony\Component\EventDispatcher\EventSubscriberInterface; final class AddNameField implements EventSubscriberInterface {}',
                'namespace App\Controller; use Symfony\Bundle\FrameworkBundle\Controller\AbstractController; final class Homepage extends AbstractController {}',
                'namespace App\Form; use Symfony\Component\Form\AbstractExtension; final class Forms extends AbstractExtension {}',
                'namespace App\Tests; use Twig\Extension\AbstractExtension; final class Fake extends AbstractExtension {}',
            ],
            [
                $type.'final class PostForm extends AbstractType {}',
                'namespace App\Form; use Symfony\Component\Form\Flow\AbstractFlowType; final class SignUp extends AbstractFlowType {}',
                'namespace App\Repository; use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository; final class Posts extends ServiceEntityRepository {}',
                'namespace App\Security; use Symfony\Component\Security\Core\Authorization\Voter\Voter; final class PostAccess extends Voter {}',
                'namespace App\DataFixtures; use Doctrine\Bundle\FixturesBundle\Fixture; final class Posts extends Fixture {}',
                'namespace App\Command; use Symfony\Component\Console\Attribute\AsCommand; #[AsCommand("app:a")] final class AddUser {}',
                'namespace App\EventSubscriber; use Symfony\Component\EventDispatcher\EventSubscriberInterface; final class Locale implements EventSubscriberInterface {}',
                'namespace App\Twig; use Twig\Extension\AbstractExtension; final class Filters extends AbstractExtension {}',
            ],
        ];

        yield 'voter-class' => [
            'voter-class',
            [
                'namespace App\Security; use Symfony\Component\Security\Core\Authorization\Voter\Voter; final class PostVoter extends Voter {}',
                'namespace App\Security; final class LoginSuccessHandler {}',
                'namespace App\Twig\Components\Security; use Symfony\UX\LiveComponent\Attribute\AsLiveComponent; #[AsLiveComponent] final class PostVoter {}',
            ],
            [
                'namespace App\Security; final class PostVoter {}',
            ],
        ];

        yield 'fixtures-class' => [
            'fixtures-class',
            [
                'namespace App\DataFixtures; use Doctrine\Bundle\FixturesBundle\Fixture; final class AppFixtures extends Fixture {}',
                'namespace App\DataFixtures; final class Slugs {}',
            ],
            [
                'namespace App\DataFixtures; final class AppFixtures {}',
                'namespace App\DataFixtures; final class UserFixture {}',
            ],
        ];

        yield 'twig-extension-class' => [
            'twig-extension-class',
            [
                'namespace App\Twig; use Twig\Extension\AbstractExtension; final class AppExtension extends AbstractExtension {}',
                'namespace App\Twig; use Twig\Attribute\AsTwigFunction; final class AppExtension { #[AsTwigFunction("a")] public function a() {} }',
                'namespace App\Twig; final class AppRuntime {}',
                'namespace App\DependencyInjection; final class AppExtension {}',
                'namespace App\Twig\Components; use Symfony\UX\TwigComponent\Attribute\AsTwigComponent; #[AsTwigComponent] final class FileExtension {}',
                'namespace App\Twig\Components; use Symfony\UX\LiveComponent\Attribute\AsLiveComponent; #[AsLiveComponent] final class LiveExtension {}',
            ],
            [
                'namespace App\Twig; final class AppExtension {}',
            ],
        ];
    }
}
