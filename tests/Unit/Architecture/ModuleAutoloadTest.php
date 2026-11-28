<?php

namespace Tests\Unit\Architecture;

use App\Modules\Example\Domain\Example;
use PHPUnit\Framework\TestCase;
use ReflectionClass;

class ModuleAutoloadTest extends TestCase
{
    public function test_module_classes_autoload_through_the_existing_app_namespace(): void
    {
        // No manual require or module registration: Composer must load the class.
        $example = new Example;
        $reflection = new ReflectionClass($example);

        $this->assertSame('App\\Modules\\Example\\Domain', $reflection->getNamespaceName());
        $this->assertSame(
            realpath(__DIR__.'/../../../app/Modules/Example/Domain/Example.php'),
            $reflection->getFileName(),
        );
    }
}
