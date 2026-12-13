<?php

declare(strict_types=1);

namespace BearSunday\Sniffs\Resources;

use PHP_CodeSniffer\Files\File;
use PHP_CodeSniffer\Sniffs\Sniff;
use PHP_CodeSniffer\Util\Tokens;

use function array_diff;
use function array_key_last;
use function array_pop;
use function array_search;
use function array_slice;
use function end;
use function explode;
use function implode;
use function ltrim;
use function preg_match;
use function preg_split;
use function str_contains;
use function str_replace;
use function str_starts_with;
use function strcasecmp;
use function strtolower;
use function trim;

use const T_CLASS;
use const T_EXTENDS;
use const T_NAMESPACE;
use const T_OPEN_CURLY_BRACKET;
use const T_OPEN_PARENTHESIS;
use const T_SEMICOLON;
use const T_USE;

/**
 * Allows a Resource class to extend only BEAR\Resource\ResourceObject and to use no trait of the application.
 *
 * The application is the namespace before the Resource segment (MyVendor\Todo of MyVendor\Todo\Resource\Page).
 *
 * Sniff: BearSunday.Resources.NoResourceBaseClass
 */
final class NoResourceBaseClassSniff implements Sniff
{
    private const RESOURCE_OBJECT = 'BEAR\Resource\ResourceObject';

    /** @return list<int> */
    public function register(): array
    {
        return [T_CLASS, T_USE];
    }

    public function process(File $phpcsFile, int $stackPtr): void
    {
        $filePath = str_replace('\\', '/', $phpcsFile->getFilename());
        if (! str_contains($filePath, '/Resource/')) {
            return;
        }

        $tokens = $phpcsFile->getTokens();
        if ($tokens[$stackPtr]['code'] === T_USE) {
            $this->processUse($phpcsFile, $stackPtr);

            return;
        }

        $opener = $tokens[$stackPtr]['scope_opener'] ?? null;
        if ($opener === null) {
            return;
        }

        // findExtendedClassName() returns false when a comment follows extends.
        $extends = $phpcsFile->findNext(T_EXTENDS, $stackPtr + 1, $opener);
        if ($extends === false) {
            return;
        }

        $parentPtr = $phpcsFile->findNext(Tokens::EMPTY_TOKENS, $extends + 1, $opener, true);
        if ($parentPtr === false) {
            return;
        }

        $parent   = $tokens[$parentPtr]['content'];
        $resolved = $this->resolve($phpcsFile, $stackPtr, $parent);
        if (strcasecmp($resolved, self::RESOURCE_OBJECT) === 0) {
            return;
        }

        $phpcsFile->addError(
            'Resource class "%s" must extend only BEAR\Resource\ResourceObject, not "%s". '
            . 'Share code by injecting a class; '
            . 'a Page that only shows an App resource uses #[Embed(rel: \'_self\', ...)].',
            $stackPtr,
            'BaseClassFound',
            [$phpcsFile->getDeclarationName($stackPtr) ?? 'unknown', $parent],
        );
    }

    private function processUse(File $phpcsFile, int $stackPtr): void
    {
        $tokens     = $phpcsFile->getTokens();
        $conditions = $tokens[$stackPtr]['conditions'];
        if ($conditions === [] || end($conditions) !== T_CLASS) {
            return;
        }

        // PHPCS gives a property hook no scope, so the use of a closure in a hook reaches here.
        $next = $phpcsFile->findNext(Tokens::EMPTY_TOKENS, $stackPtr + 1, null, true);
        if ($next === false || $tokens[$next]['code'] === T_OPEN_PARENTHESIS) {
            return;
        }

        $end = $phpcsFile->findNext([T_SEMICOLON, T_OPEN_CURLY_BRACKET], $stackPtr + 1);
        if ($end === false) {
            return;
        }

        $classPtr = (int) array_key_last($conditions);
        $app      = $this->appNamespace($this->imports($phpcsFile, $classPtr)['namespace']);
        if ($app === '') {
            return;
        }

        foreach (explode(',', $this->code($phpcsFile, $stackPtr + 1, $end)) as $name) {
            $trait = $this->resolve($phpcsFile, $classPtr, trim($name));
            if (! str_starts_with(strtolower($trait), strtolower($app) . '\\')) {
                continue;
            }

            $phpcsFile->addError(
                'Resource classes must not use the application trait "%s". Share code by injecting a class.',
                $stackPtr,
                'TraitFound',
                [$trait],
            );
        }
    }

    private function appNamespace(string $namespace): string
    {
        $segments = explode('\\', $namespace);
        $resource = array_search('Resource', $segments, true);

        return $resource === false ? $namespace : implode('\\', array_slice($segments, 0, $resource));
    }

    private function resolve(File $phpcsFile, int $classPtr, string $name): string
    {
        if ($name[0] === '\\') {
            return ltrim($name, '\\');
        }

        $parts = explode('\\', $name, 2);
        $first = strtolower($parts[0]);
        $rest  = isset($parts[1]) ? '\\' . $parts[1] : '';

        $imports   = $this->imports($phpcsFile, $classPtr);
        $namespace = $imports['namespace'];
        if ($first === 'namespace') {
            return ltrim($namespace . $rest, '\\');
        }

        if (isset($imports['aliases'][$first])) {
            return $imports['aliases'][$first] . $rest;
        }

        return ($namespace === '' ? '' : $namespace . '\\') . $name;
    }

    /** @return array{namespace: string, aliases: array<string, string>} */
    private function imports(File $phpcsFile, int $classPtr): array
    {
        $tokens    = $phpcsFile->getTokens();
        $namespace = '';
        $aliases   = [];

        for ($i = 0; $i < $classPtr; $i++) {
            $code = $tokens[$i]['code'];
            if ($code !== T_NAMESPACE && $code !== T_USE) {
                continue;
            }

            if ($code === T_USE && array_diff($tokens[$i]['conditions'], [T_NAMESPACE]) !== []) {
                continue;
            }

            $stop = $code === T_NAMESPACE ? [T_SEMICOLON, T_OPEN_CURLY_BRACKET] : [T_SEMICOLON];
            $end  = $phpcsFile->findNext($stop, $i + 1);
            if ($end === false) {
                break;
            }

            $text = $this->code($phpcsFile, $i + 1, $end);
            if ($code === T_NAMESPACE) {
                $namespace = preg_match('/^[\w\\\\]+$/', $text) === 1 ? $text : '';
                $aliases   = [];

                continue;
            }

            if ($text !== '' && $text[0] === '(') {
                continue;
            }

            foreach ($this->importedAliases($text) as $alias => $fqcn) {
                $aliases[$alias] = $fqcn;
            }
        }

        return ['namespace' => $namespace, 'aliases' => $aliases];
    }

    /** @return array<string, string> alias (lower case) => fully qualified name */
    private function importedAliases(string $statement): array
    {
        if (preg_match('/^(function|const)\s/i', $statement) === 1) {
            return [];
        }

        $prefix = '';
        $list   = $statement;
        if (preg_match('/^([\w\\\\]+)\\\\\s*\{(.*)\}$/s', $statement, $match) === 1) {
            $prefix = $match[1] . '\\';
            $list   = $match[2];
        }

        $aliases = [];
        foreach (explode(',', $list) as $item) {
            $item = trim($item);
            if (preg_match('/^(function|const)\s/i', $item) === 1) {
                continue;
            }

            $words = preg_split('/\s+as\s+/i', $item);
            if ($words === false || $words[0] === '') {
                continue;
            }

            $fqcn                        = $prefix . ltrim($words[0], '\\');
            $alias                       = $words[1] ?? $this->lastSegment($fqcn);
            $aliases[strtolower($alias)] = $fqcn;
        }

        return $aliases;
    }

    /** The source between two tokens, with each comment as a space. */
    private function code(File $phpcsFile, int $start, int $end): string
    {
        $tokens = $phpcsFile->getTokens();
        $code   = '';
        for ($i = $start; $i < $end; $i++) {
            $code .= isset(Tokens::COMMENT_TOKENS[$tokens[$i]['code']]) ? ' ' : $tokens[$i]['content'];
        }

        return trim($code);
    }

    private function lastSegment(string $name): string
    {
        $segments = explode('\\', $name);

        return array_pop($segments);
    }
}
