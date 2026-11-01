<?php

declare(strict_types=1);

namespace Gyro\Sniffs\Commenting;

use PHP_CodeSniffer\Files\File;
use PHP_CodeSniffer\Util\Tokens;
use SlevomatCodingStandard\Helpers\TokenHelper;
use SlevomatCodingStandard\Sniffs\Commenting\InlineDocCommentDeclarationSniff as SlevomatInlineDocCommentDeclarationSniff;
use function array_key_exists;
use const T_ATTRIBUTE;
use const T_DOC_COMMENT_OPEN_TAG;

/**
 * PHP 8.4 asymmetric visibility-aware replacement for
 * SlevomatCodingStandard.Commenting.InlineDocCommentDeclaration.
 *
 * The parent sniff decides whether a `@var` doc comment documents a property or is an inline
 * annotation for a local variable. It does that by looking at the token following the comment and
 * comparing it against a hardcoded list of `T_PRIVATE, T_PROTECTED, T_PUBLIC, T_READONLY, T_FINAL,
 * T_CONST`. PHPCS 4.0 tokenizes `private(set)` as T_PRIVATE_SET (and `public(set)`/`protected(set)`
 * likewise), none of which appear in that list — so a documented asymmetric visibility property is
 * mistaken for a local variable and no form of `@var` can satisfy the sniff:
 *
 *     /** @var list<string> *&#47;         InvalidFormat, "expected @var type $variableName"
 *     /** @var list<string> $items *&#47;  MissingVariable, no assignment follows
 *     a multi-line block                  RequireOneLineDocComment, then InvalidFormat again
 *
 * PHPCS already groups the three tokens in {@see Tokens::SCOPE_MODIFIERS}, which is what the parent
 * should have used, so this subclass only has to recognise the modifiers it overlooked and stay out
 * of the way for everything else.
 */
class InlineDocCommentDeclarationSniff extends SlevomatInlineDocCommentDeclarationSniff
{

    /**
     * Scope modifiers the parent sniff does not know about.
     *
     * @var array<int|string, int|string>
     */
    private const ASYMMETRIC_VISIBILITY_MODIFIERS = [
        T_PUBLIC_SET => T_PUBLIC_SET,
        T_PROTECTED_SET => T_PROTECTED_SET,
        T_PRIVATE_SET => T_PRIVATE_SET,
    ];

    public function process(File $phpcsFile, int $commentOpenPointer): void
    {
        if ($this->documentsAsymmetricVisibilityProperty($phpcsFile, $commentOpenPointer)) {
            return;
        }

        parent::process($phpcsFile, $commentOpenPointer);
    }

    /**
     * Mirrors the parent's lookahead: skip the comment, skip any attributes, then inspect the first
     * effective token that follows.
     */
    private function documentsAsymmetricVisibilityProperty(File $phpcsFile, int $commentOpenPointer): bool
    {
        $tokens = $phpcsFile->getTokens();

        $commentClosePointer = $tokens[$commentOpenPointer]['code'] === T_DOC_COMMENT_OPEN_TAG
            ? $tokens[$commentOpenPointer]['comment_closer']
            : $commentOpenPointer;

        $pointer = TokenHelper::findNextEffective($phpcsFile, $commentClosePointer + 1);

        while ($pointer !== null && $tokens[$pointer]['code'] === T_ATTRIBUTE) {
            $pointer = TokenHelper::findNextEffective($phpcsFile, $tokens[$pointer]['attribute_closer'] + 1);
        }

        if ($pointer === null) {
            return false;
        }

        return array_key_exists($tokens[$pointer]['code'], self::ASYMMETRIC_VISIBILITY_MODIFIERS);
    }

}
