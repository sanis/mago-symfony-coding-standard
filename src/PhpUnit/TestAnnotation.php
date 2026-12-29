<?php

declare(strict_types=1);

namespace Sanis\MagoSymfony\PhpUnit;

use Sanis\MagoSymfony\PhpDoc\Annotation;
use Sanis\MagoSymfony\PhpDoc\TypeExpression;
use Sanis\MagoSymfony\Syntax\Declarations;

/**
 * Converters from PhpUnitAttributesFixer (MIT, see THIRD_PARTY_NOTICES.md).
 * A class constant in an attribute must still name the class in the annotation.
 */
final class TestAnnotation
{
    private const METHOD_ONLY = ['after', 'afterClass', 'before', 'beforeClass', 'dataProvider', 'depends', 'postCondition', 'preCondition', 'runInSeparateProcess', 'test', 'testWith'];
    private const CLASS_ONLY = ['covers', 'large', 'medium', 'runTestsInSeparateProcesses', 'small', 'uses'];
    private const BOTH = ['backupGlobals', 'backupStaticAttributes', 'coversNothing', 'doesNotPerformAssertions', 'group', 'preserveGlobalState', 'requires', 'testDox', 'ticket'];
    private const UNSUPPORTED = ['backupStaticProperties', 'coversDefaultClass', 'excludeGlobalVariableFromBackup', 'excludeStaticPropertyFromBackup', 'runClassInSeparateProcess', 'testdox', 'testWithJson', 'usesDefaultClass'];

    public function __construct(
        private readonly Declarations $declarations,
        private readonly int $index,
    ) {
    }

    /**
     * @return list<string>|null attributes without their namespace, an empty list for
     *                           unrelated tags, null if conversion would lose information
     */
    public function convert(Annotation $annotation, bool $class): ?array
    {
        $tag = $annotation->getTagName();
        if (in_array($tag, self::UNSUPPORTED, true) || in_array($tag, $class ? self::METHOD_ONLY : self::CLASS_ONLY, true)) {
            return null;
        }

        if (!in_array($tag, self::BOTH, true) && !in_array($tag, $class ? self::CLASS_ONLY : self::METHOD_ONLY, true)) {
            return [];
        }

        $value = self::value($annotation);
        if (null === $value) {
            return null;
        }

        if ('testWith' === $tag) {
            return self::testWith((string) preg_replace('/^\*\h*/', '', $value));
        }

        if (preg_match('/\R|\h@[\w-]+/', $value) || 'group' === $tag && in_array(strtolower($value), ['small', 'medium', 'large'], true)) {
            return null;
        }

        $attribute = match ($tag) {
            'group', 'ticket', 'testDox' => '' === $value ? null : ucfirst($tag).'('.self::quote($value).')',
            'backupGlobals', 'backupStaticAttributes', 'preserveGlobalState' => self::toggle($tag, $value),
            'covers', 'uses', 'dataProvider', 'depends' => $this->reference($tag, $value),
            'requires' => $this->requires($value),
            default => '' === $value ? ucfirst($tag) : null,
        };

        return null === $attribute ? null : [$attribute];
    }

    public static function value(Annotation $annotation): ?string
    {
        $content = trim($annotation->getContent());
        if (!preg_match('~^(?:/\*\*|\*)\h*@'.preg_quote($annotation->getTagName(), '~').'(?=\s|$)\h*(.*)$~sD', $content, $matches)) {
            return null;
        }

        $value = trim($matches[1]);

        return str_ends_with($value, '*/') ? rtrim(substr($value, 0, -2)) : $value;
    }

    private static function quote(string $value): string
    {
        return "'".str_replace(['\\', "'"], ['\\\\', "\\'"], $value)."'";
    }

    private static function toggle(string $tag, string $value): ?string
    {
        $name = 'backupStaticAttributes' === $tag ? 'BackupStaticProperties' : ucfirst($tag);

        return match ($value) {
            'enabled' => $name.'(true)',
            'disabled', 'no' => $name.'(false)',
            default => null,
        };
    }

    /** @return non-empty-list<string>|null */
    private static function testWith(string $value): ?array
    {
        $attributes = [];
        foreach (preg_split('/\R\h*\*\h*/', $value) ?: [] as $row) {
            $json = trim($row);
            if (!str_starts_with($json, '[') || !json_validate($json)) {
                return null;
            }

            $attributes[] = 'TestWithJson('.self::quote($json).')';
        }

        return [] === $attributes ? null : $attributes;
    }

    private function reference(string $tag, string $value): ?string
    {
        $suffix = '';
        if ('depends' === $tag && preg_match('/^(clone|shallowClone)\h+(\S+)$/D', $value, $matches)) {
            $suffix = 'clone' === $matches[1] ? 'UsingDeepClone' : 'UsingShallowClone';
            $value = $matches[2];
        }

        $parts = explode('::', $value, 2);
        $coverage = in_array($tag, ['covers', 'uses'], true);
        if (!isset($parts[1]) && $coverage) {
            if ('uses' === $tag && !preg_match('/^[a-zA-Z0-9\\\\]+$/D', $value)) {
                return null;
            }

            $class = $this->classConstant($value);
            $kind = 'covers' === $tag && str_ends_with($value, 'Trait') ? 'Trait' : 'Class';

            return null === $class ? null : ucfirst($tag).$kind.'('.$class.')';
        }

        $method = $parts[1] ?? $parts[0];
        if (in_array($tag, ['dataProvider', 'covers'], true) && str_ends_with($method, '()') && '' !== $parts[0]) {
            $method = substr($method, 0, -2);
        }

        if (!preg_match('/^'.TypeExpression::REGEX_IDENTIFIER.'$/D', $method)) {
            return null;
        }

        $quoted = self::quote($method);
        if (!isset($parts[1])) {
            return ucfirst($tag).$suffix.'('.$quoted.')';
        }

        if ($coverage && '' === $parts[0]) {
            return ucfirst($tag).'Function('.$quoted.')';
        }

        $class = $this->classConstant($parts[0]);
        if (null === $class) {
            return null;
        }

        return match ($tag) {
            'dataProvider' => 'DataProviderExternal('.$class.', '.$quoted.')',
            'covers' => 'CoversMethod('.$class.', '.$quoted.')',
            'depends' => 'class' === $method
                ? 'DependsOnClass'.$suffix.'('.$class.')'
                : 'DependsExternal'.$suffix.'('.$class.', '.$quoted.')',
            default => null,
        };
    }

    private function classConstant(string $name): ?string
    {
        $parts = explode('\\', str_starts_with($name, '\\') ? substr($name, 1) : $name);
        foreach ($parts as $part) {
            if (!preg_match('/^'.TypeExpression::REGEX_IDENTIFIER.'$/D', $part)) {
                return null;
            }
        }

        if (in_array(strtolower($parts[0]), ['self', 'parent', 'static', 'namespace'], true)) {
            return null;
        }

        if (!str_starts_with($name, '\\')) {
            if (null !== $this->declarations->namespaceAt($this->index) || $this->declarations->importsClass($parts[0])) {
                return null;
            }

            // A bare keyword such as 'function' cannot precede ::class.
            if (1 === count($parts) && T_STRING !== (\PhpToken::tokenize('<?php '.$name.'::class;')[1]->id ?? null)) {
                return null;
            }
        }

        return $name.'::class';
    }

    private function requires(string $value): ?string
    {
        if (!preg_match('/^(\w+)\h+(\S+)(?:\h+(.+))?$/D', $value, $parts)) {
            return null;
        }

        [, $kind, $name] = $parts;
        $extra = $parts[3] ?? null;
        if ('PHP' === $kind || 'PHPUnit' === $kind) {
            $version = self::version(null === $extra ? $name : $name.' '.$extra);
            if (null === $version) {
                return null;
            }

            return ('PHP' === $kind ? 'RequiresPhp' : 'RequiresPhpunit').'('.self::quote($version).')';
        }

        if ('extension' === $kind && !preg_match('/^\w[\w.-]*$/D', $name) || 'function' === $kind && preg_match('/[<>=!~^]/', $name)) {
            return null;
        }

        $arg = self::quote($name);
        if ('extension' === $kind) {
            if (null === $extra) {
                return 'RequiresPhpExtension('.$arg.')';
            }

            $constraint = self::version($extra, extension: true);

            return null === $constraint ? null : 'RequiresPhpExtension('.$arg.', '.self::quote($constraint).')';
        }

        if ('setting' === $kind) {
            // The upstream version normalizer would change a numeric setting.
            return null === $extra || is_numeric($extra) ? null : 'RequiresSetting('.$arg.', '.self::quote($extra).')';
        }

        if (null !== $extra) {
            return null;
        }

        if ('function' === $kind && str_contains($name, '::')) {
            [$class, $method] = explode('::', $name, 2);
            $constant = $this->classConstant($class);

            return null === $constant || !preg_match('/^'.TypeExpression::REGEX_IDENTIFIER.'$/D', $method)
                ? null
                : 'RequiresMethod('.$constant.', '.self::quote($method).')';
        }

        return match ($kind) {
            'function' => 'RequiresFunction('.$arg.')',
            'OS' => 'RequiresOperatingSystem('.$arg.')',
            'OSFAMILY' => 'RequiresOperatingSystemFamily('.$arg.')',
            default => null,
        };
    }

    private static function version(string $version, bool $extension = false): ?string
    {
        $number = '\d+(?:\.\d+)*'.($extension ? '' : '(?:-?(?:dev|(?:RC|alpha|beta)\d))?');
        if (preg_match('/^(<>|<=?|>=?|==?|!=)?\h*'.$number.'$/D', $version, $matches)) {
            return isset($matches[1]) ? $version : '>= '.$version;
        }

        $term = '[~^]?\h*'.$number;

        return !$extension && preg_match('/^'.$term.'(?:\h*\|\|?\h*'.$term.')*$/D', $version) ? $version : null;
    }
}
