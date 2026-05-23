<?php

namespace AnourValar\ConfigHelper\Tests;

use AnourValar\ConfigHelper\ConfigHelper;
use AnourValar\ConfigHelper\SelectOptions;

class ServiceProviderTest extends TestCase
{
    public function test_default_mapping_is_merged_into_config(): void
    {
        $mapping = config('config_helper.default_mapping');

        $this->assertSame(
            [
                'value' => null,
                'title' => 'title',
                'optgroup' => 'optgroup',
                'attributes' => 'attributes',
                'is_actual' => 'is_actual',
            ],
            $mapping
        );
    }

    public function test_facade_resolves_to_config_helper(): void
    {
        $result = \ConfigHelper::toSelect(['a' => 'Apple']);

        $this->assertInstanceOf(SelectOptions::class, $result);
        $this->assertStringContainsString('<option value="a">Apple</option>', (string) $result);
    }

    public function test_helper_can_be_resolved_from_container(): void
    {
        $this->assertInstanceOf(ConfigHelper::class, app(ConfigHelper::class));
    }
}
