<?php

declare(strict_types=1);

namespace Tests\Fixtures\Command;

use NielsJanssen\Laravel\Discovery\Command\ConsoleArgument;
use NielsJanssen\Laravel\Discovery\Command\ConsoleCommand;
use NielsJanssen\Laravel\Discovery\Command\ConsoleOption;

class MultiWordCommand
{
    /** @var array<string, mixed> */
    public static array $captured = [];

    #[ConsoleCommand(name: 'fixture:multi-word')]
    public function run(
        string $storeName,
        #[ConsoleArgument(name: 'regionCode')]
        string $region = '',
        #[ConsoleOption]
        bool $dryRun = false,
        #[ConsoleOption(name: 'batchSize')]
        string $size = '',
    ): void {
        self::$captured = [
            'storeName' => $storeName,
            'region'    => $region,
            'dryRun'    => $dryRun,
            'size'      => $size,
        ];
    }
}
