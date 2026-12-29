<?php

declare(strict_types=1);

namespace Bolt\Storage\Directive;

use Illuminate\Support\Collection;
use Symfony\Component\DependencyInjection\Exception\InvalidArgumentException;

/**
 * Handles directives on behalf of
 * the ContentQueryParser class.
 */
readonly class DirectiveHandler
{
    /** @var Collection<string, callable> */
    private Collection $directives;

    public function __construct(
        GetQueryDirective $getQueryDirective,
        LimitDirective $limitDirective,
        OrderDirective $orderDirective,
        PageDirective $pageDirective,
        PrintQueryDirective $printQueryDirective,
        ReturnSingleDirective $returnSingleDirective,
        ReturnMultipleDirective $returnMultipleDirective,
        LatestDirectiveHandler $latestDirectiveHandler,
        EarliestDirectiveHandler $earliestDirectiveHandler,
        RandomDirectiveHandler $randomDirectiveHandler
    ) {
        $this->directives = collect([
            GetQueryDirective::NAME => $getQueryDirective,
            LimitDirective::NAME => $limitDirective,
            OrderDirective::NAME => $orderDirective,
            PageDirective::NAME => $pageDirective,
            PrintQueryDirective::NAME => $printQueryDirective,
            ReturnSingleDirective::NAME => $returnSingleDirective,
            ReturnMultipleDirective::NAME => $returnMultipleDirective,
            LatestDirectiveHandler::NAME => $latestDirectiveHandler,
            EarliestDirectiveHandler::NAME => $earliestDirectiveHandler,
            RandomDirectiveHandler::NAME => $randomDirectiveHandler,
        ]);
    }

    public function canHandle(string $directive): bool
    {
        return $this->directives->has($directive);
    }

    public function handle(string $directive, array $params): void
    {
        if (! $this->canHandle($directive)) {
            throw new InvalidArgumentException(sprintf('Unknown directive (%s).', $directive));
        }

        /** @var callable $callback */
        $callback = $this->directives->get($directive);

        call_user_func_array($callback, $params);
    }
}
