<?php

namespace Alsbury\Blog\Console;

use Alsbury\Blog\Frontend\FrontendOverrides;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

#[Signature('blog:overrides')]
#[Description('List the Blog frontend files this site overrides, flagging any the package has changed since they were published')]
class ListOverridesCommand extends Command
{
    private const array LABELS = [
        'current' => 'Up to date with the package',
        'changed' => 'The package changed this file since it was published',
        'removed' => 'The package no longer has this file',
        'unrecorded' => 'Not published with blog:publish; cannot tell',
    ];

    public function handle(FrontendOverrides $overrides): int
    {
        $statuses = $overrides->statuses();

        if ($statuses === []) {
            $this->components->info('This site overrides no Blog frontend files.');

            return self::SUCCESS;
        }

        foreach ($statuses as $file => $status) {
            $this->components->twoColumnDetail($file, self::LABELS[$status]);
        }

        return in_array('changed', $statuses, true) || in_array('removed', $statuses, true) ? self::FAILURE : self::SUCCESS;
    }
}
