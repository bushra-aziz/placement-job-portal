<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\File;
use Tests\TestCase;

class ArchitectureRulesTest extends TestCase
{
    public function test_controllers_never_use_request_all(): void
    {
        $offenders = collect(File::allFiles(app_path('Http/Controllers')))
            ->filter(fn ($file) => preg_match('/\$request->all\(\)|request\(\)->all\(\)/', $file->getContents()))
            ->map(fn ($file) => $file->getRelativePathname())
            ->values()
            ->all();

        $this->assertSame([], $offenders, 'Use FormRequest validated() data instead of $request->all().');
    }
}
