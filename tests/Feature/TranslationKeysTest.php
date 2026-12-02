<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\File;
use PhpParser\Node;
use PhpParser\Node\Expr\Array_;
use PhpParser\Node\Scalar\String_;
use PhpParser\NodeTraverser;
use PhpParser\NodeVisitorAbstract;
use PhpParser\ParserFactory;
use Tests\TestCase;

/** Every translation key written out in a Summit view or app class exists in English and Bangla (a missing one shows as raw text like "ui.sessions.tr_status"). */
class TranslationKeysTest extends TestCase
{
    public function test_every_literal_ui_key_used_in_the_summit_theme_exists_in_both_languages(): void
    {
        $files = collect(File::allFiles(resource_path('views/themes/summit')))->merge(File::allFiles(resource_path('views/components')))->merge(File::allFiles(resource_path('views/livewire')))
            ->merge(File::allFiles(app_path('Support')))->merge(File::allFiles(app_path('Http/Controllers')))->merge(File::allFiles(app_path('Services')));
        $missing = [];
        foreach ($files as $file) {
            preg_match_all('/(?:__|trans|trans_choice)\(\s*[\'"](ui\.[a-z0-9_]+(?:\.[a-z0-9_]+)+)[\'"]/i', File::get($file->getPathname()), $m);
            foreach (array_unique($m[1]) as $key) {
                if (str_ends_with($key, '_')) {
                    continue;   // the start of a key that is finished in code (ui.career.dir_ . $value)
                }
                foreach (['en', 'bn'] as $locale) {
                    if (trans($key, [], $locale) === $key) {
                        $missing[] = "$locale  $key  (".str_replace(base_path().DIRECTORY_SEPARATOR, '', $file->getPathname()).')';
                    }
                }
            }
        }

        $this->assertSame([], array_values(array_unique($missing)), "Missing translation keys:\n".implode("\n", array_unique($missing)));
    }

    /** A key written twice in one array silently keeps only the last text (the survey page once showed "Survey windows" as its title). */
    public function test_no_translation_file_repeats_a_key_in_the_same_group(): void
    {
        $parser = (new ParserFactory)->createForNewestSupportedVersion();
        $problems = [];
        foreach (['en', 'bn'] as $locale) {
            foreach (File::files(lang_path($locale)) as $file) {
                $visitor = new class extends NodeVisitorAbstract
                {
                    public array $dups = [];

                    public function enterNode(Node $node)
                    {
                        if ($node instanceof Array_) {
                            $seen = [];
                            foreach ($node->items as $item) {
                                if ($item && $item->key instanceof String_) {
                                    $k = $item->key->value;
                                    isset($seen[$k]) && $this->dups[] = "'$k' on line {$item->getLine()}";
                                    $seen[$k] = true;
                                }
                            }
                        }

                        return null;
                    }
                };
                $traverser = new NodeTraverser($visitor);
                $traverser->traverse($parser->parse(File::get($file->getPathname())) ?? []);
                foreach ($visitor->dups as $d) {
                    $problems[] = "$locale/{$file->getFilename()}: $d";
                }
            }
        }

        $this->assertSame([], $problems, "Repeated translation keys:\n".implode("\n", $problems));
        $this->assertSame('Session feedback', trans('ui.sessions.survey_title', [], 'en'));
    }
}
