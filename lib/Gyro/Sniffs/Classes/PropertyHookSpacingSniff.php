<?php

declare(strict_types=1);

namespace Gyro\Sniffs\Classes;

use PHP_CodeSniffer\Files\File;
use PHP_CodeSniffer\Sniffs\Sniff;
use PHP_CodeSniffer\Util\Tokens;
use function array_key_exists;
use function in_array;
use function str_repeat;

class PropertyHookSpacingSniff implements Sniff
{
    /** @return array<int> */
    public function register(): array
    {
        return [T_OPEN_CURLY_BRACKET];
    }

    public function process(File $phpcsFile, int $stackPtr): void
    {
        $tokens = $phpcsFile->getTokens();

        // Must have bracket_closer (not a scope_opener like class/function body)
        if (!isset($tokens[$stackPtr]['bracket_closer'])) {
            return;
        }

        // Must not have scope_condition (not a class/function/closure body)
        if (array_key_exists('scope_condition', $tokens[$stackPtr])) {
            return;
        }

        $closer = $tokens[$stackPtr]['bracket_closer'];

        // Only flag one-liners: opener and closer on the same line
        if ($tokens[$closer]['line'] !== $tokens[$stackPtr]['line']) {
            return;
        }

        // Identify the hook keyword (get/set) that precedes this brace
        $hookKeywordPtr = $this->findHookKeyword($phpcsFile, $stackPtr);
        if ($hookKeywordPtr === null) {
            return;
        }

        // Ensure there is actual content between { and } (not an empty hook body)
        $contentBetween = $phpcsFile->findNext(Tokens::$emptyTokens, $stackPtr + 1, $closer, true);
        if ($contentBetween === false) {
            return;
        }

        $fix = $phpcsFile->addFixableError(
            'Property hook body must span multiple lines',
            $stackPtr,
            'NotMultiLine',
        );

        if ($fix) {
            // Column is 1-indexed; convert to 0-indexed for building indent strings
            $hookIndent = $tokens[$hookKeywordPtr]['column'] - 1;
            $bodyIndent = $hookIndent + 4;

            $phpcsFile->fixer->beginChangeset();

            // Replace or insert newline + body indent after the opening brace
            $afterOpen = $stackPtr + 1;
            if ($tokens[$afterOpen]['code'] === T_WHITESPACE) {
                $phpcsFile->fixer->replaceToken($afterOpen, "\n" . str_repeat(' ', $bodyIndent));
            } else {
                $phpcsFile->fixer->addContentBefore($afterOpen, "\n" . str_repeat(' ', $bodyIndent));
            }

            // Replace or insert newline + hook indent before the closing brace
            $beforeClose = $closer - 1;
            if ($tokens[$beforeClose]['code'] === T_WHITESPACE) {
                $phpcsFile->fixer->replaceToken($beforeClose, "\n" . str_repeat(' ', $hookIndent));
            } else {
                $phpcsFile->fixer->addContentBefore($closer, "\n" . str_repeat(' ', $hookIndent));
            }

            $phpcsFile->fixer->endChangeset();
        }
    }

    private function findHookKeyword(File $phpcsFile, int $stackPtr): ?int
    {
        $tokens = $phpcsFile->getTokens();

        $prev = $phpcsFile->findPrevious(Tokens::$emptyTokens, $stackPtr - 1, null, true);
        if ($prev === false) {
            return null;
        }

        // get { ... }  →  previous non-whitespace is T_STRING 'get'
        if ($tokens[$prev]['code'] === T_STRING
            && in_array($tokens[$prev]['content'], ['get', 'set'], true)
        ) {
            return $prev;
        }

        // set(Type $v) { ... }  →  previous non-whitespace is ')'
        if ($tokens[$prev]['code'] === T_CLOSE_PARENTHESIS) {
            $openParen = $tokens[$prev]['parenthesis_opener'] ?? null;
            if ($openParen === null) {
                return null;
            }
            $beforeParen = $phpcsFile->findPrevious(Tokens::$emptyTokens, $openParen - 1, null, true);
            if ($beforeParen !== false
                && $tokens[$beforeParen]['code'] === T_STRING
                && $tokens[$beforeParen]['content'] === 'set'
            ) {
                return $beforeParen;
            }
        }

        return null;
    }
}
