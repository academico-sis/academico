<?php

namespace Tests\Feature;

use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\File;
use Tests\TestCase;

class TranslationCompletenessTest extends TestCase
{
    /**
     * Groups of the framework that the application translates in lang/{locale}/.
     *
     * @var list<string>
     */
    private const FRAMEWORK_GROUPS = ['auth', 'pagination', 'passwords', 'validation'];

    public function test_every_key_used_in_the_code_is_translated_in_every_locale(): void
    {
        $usedKeys = $this->usedTranslationKeys();

        $this->assertNotEmpty($usedKeys);

        foreach ($this->locales() as $locale) {
            $translations = $this->jsonTranslations($locale);
            $missing = array_diff(array_keys($usedKeys), array_keys($translations));

            $this->assertSame([], array_values($missing), "Keys used in the code but missing from lang/{$locale}.json:\n".implode("\n", array_map(
                fn (string $key): string => "  {$key} (".$usedKeys[$key].')',
                $missing,
            )));
        }
    }

    public function test_all_locale_files_have_the_same_keys(): void
    {
        $englishKeys = array_keys($this->jsonTranslations('en'));
        sort($englishKeys);

        foreach ($this->locales() as $locale) {
            $keys = array_keys($this->jsonTranslations($locale));
            sort($keys);

            $this->assertSame([], array_values(array_diff($englishKeys, $keys)), "Keys missing from lang/{$locale}.json");
            $this->assertSame([], array_values(array_diff($keys, $englishKeys)), "Keys only in lang/{$locale}.json");
        }
    }

    public function test_translations_are_filled_in_and_keep_their_placeholders(): void
    {
        foreach ($this->locales() as $locale) {
            foreach ($this->jsonTranslations($locale) as $key => $value) {
                $this->assertNotSame('', trim($value), "Empty translation for \"{$key}\" in lang/{$locale}.json");
                $this->assertSame(
                    $this->placeholders($key),
                    $this->placeholders($value),
                    "The translation of \"{$key}\" in lang/{$locale}.json does not have the same placeholders",
                );
            }
        }
    }

    public function test_framework_messages_are_translated_in_every_locale(): void
    {
        foreach (self::FRAMEWORK_GROUPS as $group) {
            $englishKeys = array_keys(Arr::dot(require base_path("vendor/laravel/framework/src/Illuminate/Translation/lang/en/{$group}.php")));

            foreach ($this->locales() as $locale) {
                if ($locale === 'en') {
                    continue;
                }

                $path = lang_path("{$locale}/{$group}.php");
                $this->assertFileExists($path);

                $missing = array_diff($englishKeys, array_keys(Arr::dot(require $path)));
                $this->assertSame([], array_values($missing), "Keys missing from lang/{$locale}/{$group}.php");
            }
        }
    }

    /**
     * @return list<string>
     */
    private function locales(): array
    {
        return config('app.translatable_locales');
    }

    /**
     * @return array<string, string>
     */
    private function jsonTranslations(string $locale): array
    {
        return json_decode(File::get(lang_path("{$locale}.json")), true, flags: JSON_THROW_ON_ERROR);
    }

    /**
     * @return list<string>
     */
    private function placeholders(string $text): array
    {
        preg_match_all('/:[a-z_]+/', $text, $matches);
        $placeholders = array_values(array_unique($matches[0]));
        sort($placeholders);

        return $placeholders;
    }

    /**
     * Literal keys given to __(), trans(), trans_choice() and @lang in app/ and resources/views/, with the first file using
     * each of them. Keys of PHP translation files ("validation.required", "filament-panels::...") are left out.
     *
     * @return array<string, string>
     */
    private function usedTranslationKeys(): array
    {
        $keys = [];

        foreach ([app_path(), resource_path('views')] as $directory) {
            foreach (File::allFiles($directory) as $file) {
                if (! str_ends_with($file->getFilename(), '.php')) {
                    continue;
                }

                $code = $file->getContents();

                if (str_ends_with($file->getFilename(), '.blade.php')) {
                    $code = Blade::compileString($code);
                }

                foreach ($this->translationKeysIn($code) as $key) {
                    $keys[$key] ??= str_replace(base_path().'/', '', $file->getPathname());
                }
            }
        }

        return array_filter(
            $keys,
            fn (string $key): bool => ! str_contains($key, '::') && ! preg_match('/^[a-z_-]+\.[A-Za-z0-9_.-]+$/', $key),
            ARRAY_FILTER_USE_KEY,
        );
    }

    /**
     * @return list<string>
     */
    private function translationKeysIn(string $code): array
    {
        $tokens = array_values(array_filter(
            token_get_all($code),
            fn (array|string $token): bool => ! is_array($token) || ! in_array($token[0], [T_WHITESPACE, T_COMMENT, T_DOC_COMMENT], true),
        ));
        $keys = [];

        foreach ($tokens as $index => $token) {
            if (! is_array($token) || $token[0] !== T_STRING || ($tokens[$index + 1] ?? null) !== '(') {
                continue;
            }

            $previous = $tokens[$index - 1] ?? null;
            $isHelper = in_array($token[1], ['__', 'trans', 'trans_choice'], true)
                && ! (is_array($previous) && in_array($previous[0], [T_OBJECT_OPERATOR, T_NULLSAFE_OBJECT_OPERATOR, T_DOUBLE_COLON, T_FUNCTION], true));
            // @lang('...') compiles to app('translator')->get('...')
            $isTranslatorCall = in_array($token[1], ['get', 'choice'], true)
                && is_array($previous) && $previous[0] === T_OBJECT_OPERATOR
                && ($tokens[$index - 2] ?? null) === ')' && is_array($tokens[$index - 3] ?? null) && $tokens[$index - 3][1] === "'translator'";

            if (! $isHelper && ! $isTranslatorCall) {
                continue;
            }

            $argument = $tokens[$index + 2] ?? null;

            if (is_array($argument) && $argument[0] === T_CONSTANT_ENCAPSED_STRING && in_array($tokens[$index + 3] ?? null, [')', ','], true)) {
                $keys[] = $this->stringValue($argument[1]);
            }
        }

        return $keys;
    }

    private function stringValue(string $literal): string
    {
        $content = substr($literal, 1, -1);

        return $literal[0] === "'"
            ? str_replace(["\\'", '\\\\'], ["'", '\\'], $content)
            : stripcslashes($content);
    }
}
