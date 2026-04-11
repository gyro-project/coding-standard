<?php

declare(strict_types=1);

namespace Gyro\Sniffs\Classes;

use Exception;
use PHP_CodeSniffer\Files\File;
use PHP_CodeSniffer\Sniffs\AbstractScopeSniff;
use PHP_CodeSniffer\Sniffs\AbstractVariableSniff;
use PHP_CodeSniffer\Util\Tokens;
use function array_key_exists;
use function array_merge;
use function array_values;

/**
 * PHP 8.4 property hook-aware replacement for PSR2.Classes.PropertyDeclaration.
 *
 * Covers the Multiple and ScopeMissing subchecks, which produce false positives
 * in PHPCS 4.0.x when property hook bodies contain variables like $this or $value.
 *
 * The core issue: property hook body braces ({ get { ... } set { ... } }) are
 * tokenized as plain bracket-pairs without a scope_condition, unlike class/method
 * body braces which DO carry scope_condition. This lets us detect hook-body context.
 *
 * @see \PHP_CodeSniffer\Standards\PSR2\Sniffs\Classes\PropertyDeclarationSniff (PHPCS 4.0.1)
 */
class PropertyDeclarationSniff extends AbstractVariableSniff
{

    public function __construct()
    {
        AbstractScopeSniff::__construct(Tokens::OO_SCOPE_TOKENS, [T_VARIABLE], false);
    }

    protected function processMemberVar(File $phpcsFile, int $stackPtr): void
    {
        // Variables inside property hook bodies ($this, $value, etc.) must be skipped.
        // They are not property declarations; they are expressions inside hook bodies.
        if ($this->isInsidePropertyHookBody($phpcsFile, $stackPtr)) {
            return;
        }

        $tokens = $phpcsFile->getTokens();

        // If the previous effective token on this statement is another T_VARIABLE,
        // this property was already processed by that earlier call — skip to avoid duplication.
        $find   = array_merge(
            array_values(Tokens::SCOPE_MODIFIERS),
            [T_VARIABLE, T_VAR, T_READONLY, T_FINAL, T_ABSTRACT, T_SEMICOLON, T_OPEN_CURLY_BRACKET],
        );
        $prev = $phpcsFile->findPrevious($find, ($stackPtr - 1));
        if ($prev !== false && $tokens[$prev]['code'] === T_VARIABLE) {
            return;
        }

        // --- Check: Multiple properties per statement ---
        $next = $phpcsFile->findNext([T_VARIABLE, T_SEMICOLON], ($stackPtr + 1));
        if ($next !== false
            && $tokens[$next]['code'] === T_VARIABLE
            && !$this->isInsidePropertyHookBody($phpcsFile, $next)
        ) {
            $phpcsFile->addError(
                'There must not be more than one property declared per statement',
                $stackPtr,
                'Multiple',
            );
        }

        // --- Check: Visibility must be declared ---
        try {
            $propertyInfo = $phpcsFile->getMemberProperties($stackPtr);
        } catch (Exception) {
            return;
        }

        if ($propertyInfo['scope_specified'] === false && $propertyInfo['set_scope'] === false) {
            $phpcsFile->addError(
                'Visibility must be declared on property "%s"',
                $stackPtr,
                'ScopeMissing',
                [$tokens[$stackPtr]['content']],
            );
        }
    }

    protected function processVariable(File $phpcsFile, int $stackPtr): void
    {
        // Not relevant for property declarations.
    }

    protected function processVariableInString(File $phpcsFile, int $stackPtr): void
    {
        // Not relevant for property declarations.
    }

    /**
     * Returns true when $stackPtr sits inside a property hook body.
     *
     * Property hook body braces are tokenized as plain bracket-pairs:
     * they have bracket_opener/bracket_closer but NO scope_condition key.
     * Class, method, closure, and control-structure braces DO have scope_condition.
     *
     * Iterates outward past any bracket pairs that close before $stackPtr
     * (e.g. a get { } block that ends before the set(...) parameter list).
     */
    private function isInsidePropertyHookBody(File $phpcsFile, int $stackPtr): bool
    {
        $tokens     = $phpcsFile->getTokens();
        $searchFrom = $stackPtr - 1;

        while (true) {
            $prev = $phpcsFile->findPrevious(T_OPEN_CURLY_BRACKET, $searchFrom);
            if ($prev === false) {
                return false;
            }

            if (!isset($tokens[$prev]['bracket_closer'])) {
                $searchFrom = $prev - 1;
                continue;
            }

            if ($tokens[$prev]['bracket_closer'] <= $stackPtr) {
                // This bracket pair closes before $stackPtr; look for an outer one.
                $searchFrom = $prev - 1;
                continue;
            }

            // Found the innermost enclosing bracket pair.
            // Hook body braces have no scope_condition; class/method braces do.
            return !array_key_exists('scope_condition', $tokens[$prev]);
        }
    }

}
