<?php

namespace AnourValar\ConfigHelper\Tests;

use AnourValar\ConfigHelper\ConfigHelper;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\Lang;

class ConfigHelperTest extends TestCase
{
    private ConfigHelper $helper;

    protected function setUp(): void
    {
        parent::setUp();

        $this->helper = new ConfigHelper();

        Config::set('example.user_role', $this->sampleRoles());
        Config::set('example.flat', ['a', 'b', 'c']);
    }

    public function test_keys_with_truthy_condition_returns_matching_keys(): void
    {
        $result = $this->helper->keys('example.user_role', ['super_user' => true]);

        $this->assertSame(['admin', 'maintainer'], $result);
    }

    public function test_keys_with_falsy_condition_returns_keys_without_flag(): void
    {
        $result = $this->helper->keys('example.user_role', ['super_user' => false]);

        $this->assertSame(['moderator', 'user'], $result);
    }

    public function test_keys_accepts_raw_array(): void
    {
        $result = $this->helper->keys($this->sampleRoles(), ['register_via_form' => true]);

        $this->assertSame(['user'], $result);
    }

    public function test_keys_with_no_conditions_returns_all_keys(): void
    {
        $result = $this->helper->keys('example.user_role');

        $this->assertSame(['admin', 'maintainer', 'moderator', 'user'], $result);
    }

    public function test_keys_with_callable_condition(): void
    {
        $result = $this->helper->keys('example.user_role', function ($item, $key) {
            return $key === 'moderator' || ($item['super_user'] ?? false);
        });

        $this->assertSame(['admin', 'maintainer', 'moderator'], $result);
    }

    public function test_keys_filters_by_key_when_field_is_numeric(): void
    {
        // A single numeric-indexed condition matches against the config key itself.
        $this->assertSame(['admin'], $this->helper->keys('example.user_role', ['admin']));
        $this->assertSame([], $this->helper->keys('example.user_role', ['missing']));
    }

    public function test_keys_filters_by_dot_path(): void
    {
        Config::set('example.nested', [
            'one' => ['meta' => ['type' => 'a']],
            'two' => ['meta' => ['type' => 'b']],
            'three' => ['meta' => ['type' => 'a']],
        ]);

        $result = $this->helper->keys('example.nested', ['meta.type' => 'a']);

        $this->assertSame(['one', 'three'], $result);
    }

    public function test_keys_with_null_condition_matches_missing_field(): void
    {
        $result = $this->helper->keys('example.user_role', ['super_user' => null]);

        $this->assertSame(['moderator', 'user'], $result);
    }

    public function test_key_returns_singleton(): void
    {
        $this->assertSame('user', $this->helper->key('example.user_role', ['register_via_form' => true]));
    }

    public function test_key_throws_when_multiple_keys_match_in_strict_mode(): void
    {
        $this->expectException(\LogicException::class);
        $this->helper->key('example.user_role', ['super_user' => true]);
    }

    public function test_key_throws_when_no_keys_match_in_strict_mode(): void
    {
        $this->expectException(\LogicException::class);
        $this->helper->key('example.user_role', ['does_not_exist' => true]);
    }

    public function test_first_key_returns_first_match_without_strict(): void
    {
        $this->assertSame('admin', $this->helper->firstKey('example.user_role', ['super_user' => true]));
        $this->assertNull($this->helper->firstKey('example.user_role', ['does_not_exist' => true]));
    }

    public function test_random_key_returns_one_of_matching_keys(): void
    {
        $matches = ['admin', 'maintainer'];

        for ($i = 0; $i < 5; $i++) {
            $this->assertContains(
                $this->helper->randomKey('example.user_role', ['super_user' => true]),
                $matches
            );
        }
    }

    public function test_value_returns_singleton_value(): void
    {
        $this->assertSame(
            ['title' => 'User', 'register_via_form' => true],
            $this->helper->value('example.user_role', ['register_via_form' => true])
        );
    }

    public function test_value_returns_nested_value_by_path(): void
    {
        $this->assertSame(
            'User',
            $this->helper->value('example.user_role', ['register_via_form' => true], 'title')
        );
    }

    public function test_value_non_strict_returns_null_when_no_match(): void
    {
        $this->assertNull(
            $this->helper->value('example.user_role', ['does_not_exist' => true], null, false)
        );
    }

    public function test_publish_filters_visible_and_translates(): void
    {
        Lang::addLines(['messages.admin' => 'Администратор'], app()->getLocale());
        Config::set('example.roles', [
            'admin' => ['title' => 'messages.admin', 'super_user' => true, 'secret' => 'hidden'],
            'user' => ['title' => 'messages.user', 'register_via_form' => true, 'secret' => 'hidden'],
        ]);

        $result = $this->helper->publish('example.roles', ['title'], 'title', ['super_user' => true]);

        $this->assertSame(['admin' => ['title' => 'Администратор']], $result);
    }

    public function test_publish_keeps_nested_arrays_recursively(): void
    {
        $data = [
            'admin' => [
                'title' => 'Admin',
                'meta' => ['shown' => 'yes', 'hidden_field' => 'no'],
            ],
        ];

        $result = $this->helper->publish($data, ['title', 'meta', 'shown']);

        $this->assertSame(
            ['admin' => ['title' => 'Admin', 'meta' => ['shown' => 'yes']]],
            $result
        );
    }

    public function test_publish_drops_keys_not_listed_as_visible(): void
    {
        $data = [
            'admin' => ['title' => 'Admin', 'secret' => 'x'],
            'user' => ['title' => 'User', 'secret' => 'y'],
        ];

        $result = $this->helper->publish($data, ['title']);

        $this->assertSame(
            [
                'admin' => ['title' => 'Admin'],
                'user' => ['title' => 'User'],
            ],
            $result
        );
    }

    public function test_has_item_returns_true_when_value_is_present(): void
    {
        $this->assertTrue($this->helper->hasItem('example.flat', 'b'));
        $this->assertFalse($this->helper->hasItem('example.flat', 'z'));
    }

    public function test_has_item_uses_strict_comparison(): void
    {
        Config::set('example.flat_ints', [1, 2, 3]);

        $this->assertTrue($this->helper->hasItem('example.flat_ints', 2));
        $this->assertFalse($this->helper->hasItem('example.flat_ints', '2'));
    }

    public function test_conditions_passes_with_callable(): void
    {
        $this->assertTrue($this->helper->conditionsPasses(
            fn ($item, $key) => $key === 'admin',
            ['title' => 'Administrator'],
            'admin'
        ));

        $this->assertFalse($this->helper->conditionsPasses(
            fn ($item, $key) => false,
            ['title' => 'Administrator'],
            'admin'
        ));
    }

    public function test_conditions_passes_with_empty_conditions_returns_true(): void
    {
        $this->assertTrue($this->helper->conditionsPasses([], ['anything' => 1], 'k'));
        $this->assertTrue($this->helper->conditionsPasses(null, ['anything' => 1], 'k'));
    }

    public function test_conditions_passes_matches_value_against_array_of_options(): void
    {
        $item = ['type' => 'b'];

        $this->assertTrue($this->helper->conditionsPasses(['type' => ['a', 'b']], $item, 'k'));
        $this->assertFalse($this->helper->conditionsPasses(['type' => ['a', 'c']], $item, 'k'));
    }

    public function test_conditions_passes_false_matches_falsy_values(): void
    {
        $this->assertTrue($this->helper->conditionsPasses(['flag' => false], ['flag' => false], 'k'));
        $this->assertTrue($this->helper->conditionsPasses(['flag' => false], ['flag' => null], 'k'));
        $this->assertTrue($this->helper->conditionsPasses(['flag' => false], ['flag' => []], 'k'));
        $this->assertTrue($this->helper->conditionsPasses(['flag' => false], [], 'k'));
        $this->assertFalse($this->helper->conditionsPasses(['flag' => false], ['flag' => 'x'], 'k'));
    }
}
