<?php

declare(strict_types=1);

namespace Silin\MagentoPerfCheck\PhpStan;

use PhpParser\Node\Expr\MethodCall;
use PhpParser\Node\Expr\Variable;
use PhpParser\Node\Stmt\Foreach_;
use PHPStan\Analyser\Scope;

/**
 * Whether a database adapter call runs once per item of data, for P-LOOP-13 and P-LOOP-14. Not so:
 * - in a loop over an array written out in the code, whose size does not grow with the data;
 * - in a loop whose items choose the table (AdapterCallVisitor);
 * - in a module's Setup directory: a patch runs once;
 * - inside an adapter itself, whose insertMultiple() may be written as a loop of insert().
 */
final class AdapterItemLoop
{
    public static function runsPerItem(MethodCall $call, Scope $scope): bool
    {
        if ($call->getAttribute(LoopContextVisitor::IN_ITEM_LOOP) !== true
            || $call->getAttribute(LoopExitVisitor::LEAVES_LOOP) === true
            || ($call->var instanceof Variable && $call->var->name === 'this')
            || str_contains(str_replace('\\', '/', $scope->getFile()), '/Setup/')
        ) {
            return false;
        }
        /** @var list<Foreach_>|null $loops */
        $loops = $call->getAttribute(AdapterCallVisitor::ITEM_LOOPS);
        // A callback of array_map() or walk(), or a for over count(): no foreach to look at.
        if ($loops === null) {
            return true;
        }
        foreach ($loops as $loop) {
            // array_chunk() gives batches: one statement per batch is the fix. LoopContextVisitor leaves such a loop out,
            // but this call may still be in an item loop around it.
            if (!$scope->getType($loop->expr)->isConstantArray()->yes()) {
                return true;
            }
        }

        return false;
    }
}
