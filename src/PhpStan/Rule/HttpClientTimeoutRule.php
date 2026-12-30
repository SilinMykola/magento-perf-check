<?php

declare(strict_types=1);

namespace Silin\MagentoPerfCheck\PhpStan\Rule;

use PhpParser\Node;
use PhpParser\Node\Expr;
use PhpParser\Node\Expr\MethodCall;
use PHPStan\Analyser\Scope;
use PHPStan\Rules\Rule;
use PHPStan\Rules\RuleErrorBuilder;
use Silin\MagentoPerfCheck\PhpStan\HttpTimeoutVisitor;

/**
 * P-EXT-03: a request through Magento\Framework\HTTP\Client\Curl or Socket in a class that never sets a
 * timeout. The clients' own default is 300 seconds, so a remote service that hangs holds the PHP
 * process that long.
 *
 * Left out, because the timeout may be set where the rule does not look: a client received as a
 * parameter of a method, one returned by a method other than a factory's create(), one in a
 * property that a parent class declares, and subclasses of the two clients. Admin classes
 * and console commands are left out too: the rule looks for requests that visitors wait for.
 *
 * @implements Rule<MethodCall>
 */
final class HttpClientTimeoutRule implements Rule
{
    public const ID = 'P-EXT-03';
    public const IDENTIFIER = 'magentoPerf.httpClientWithoutTimeout';

    private const CLIENTS = ['Magento\Framework\HTTP\Client\Curl', 'Magento\Framework\HTTP\Client\Socket', 'Magento\Framework\HTTP\ClientInterface'];
    private const REQUESTS = ['get', 'post'];

    public function getNodeType(): string
    {
        return MethodCall::class;
    }

    public function processNode(Node $node, Scope $scope): array
    {
        if ($node->getAttribute(HttpTimeoutVisitor::MAY_SET_TIMEOUT) === true
            || $node->getAttribute(HttpTimeoutVisitor::CLIENT_FROM_ELSEWHERE) === true
            || !$node->name instanceof Node\Identifier
            || !in_array($node->name->toLowerString(), self::REQUESTS, true)
        ) {
            return [];
        }
        $classes = $scope->getType($node->var)->getObjectClassNames();
        if (count($classes) !== 1 || !in_array($classes[0], self::CLIENTS, true)
            || $this->configuredElsewhere($node->var, $scope) || self::holdsOnlyItsOwnUser($scope)
        ) {
            return [];
        }

        return [
            RuleErrorBuilder::message(sprintf(
                '[%s] %s::%s() in a class that sets no timeout: the client waits up to 300 seconds, its default, for a remote service that '
                . 'does not answer, and holds the PHP process that long. Call setTimeout() with a few seconds before the request.',
                self::ID,
                $classes[0],
                $node->name->toString(),
            ))->identifier(self::IDENTIFIER)->build(),
        ];
    }

    /** An admin page or a console command: no visitor waits for it. */
    private static function holdsOnlyItsOwnUser(Scope $scope): bool
    {
        $class = $scope->getClassReflection();

        return $class !== null && (preg_match('/\\\\Adminhtml\\\\/i', $class->getName()) === 1
            || $class->getAncestorWithClassName('Symfony\Component\Console\Command\Command') !== null);
    }

    private function configuredElsewhere(Expr $client, Scope $scope): bool
    {
        if ($client instanceof Expr\New_) {
            return false;
        }
        if ($client instanceof MethodCall) {
            return !$client->name instanceof Node\Identifier || $client->name->toLowerString() !== 'create';
        }
        if ($client instanceof Expr\Variable) {
            foreach ($scope->getFunction()?->getVariants()[0]?->getParameters() ?? [] as $parameter) {
                if ($parameter->getName() === $client->name) {
                    return true;
                }
            }

            return false;
        }
        if ($client instanceof Expr\PropertyFetch && $client->name instanceof Node\Identifier) {
            $class = $scope->getClassReflection();
            $property = $client->name->toString();

            return $class === null || !$class->hasNativeProperty($property)
                || $class->getNativeProperty($property)->getDeclaringClass()->getName() !== $class->getName();
        }

        return true;
    }
}
