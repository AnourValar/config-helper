<?php

namespace AnourValar\ConfigHelper\Tests;

use AnourValar\ConfigHelper\Facades\ConfigHelperFacade;

class ConfigHelperTest extends AbstractSuite
{
    public function test_keys_no_conditions_returns_all_keys(): void
    {
        $this->assertSame(
            ['admin', 'maintainer', 'moderator', 'user'],
            $this->helper()->keys('example.user_role')
        );
    }

    public function test_keys_filters_by_truthy_condition(): void
    {
        $this->assertSame(['admin', 'maintainer'], $this->helper()->keys('example.user_role', ['super_user' => true]));
        $this->assertSame(['user'], $this->helper()->keys('example.user_role', ['register_via_form' => true]));
    }

    public function test_keys_accepts_array_config_directly(): void
    {
        $config = ['a' => ['x' => 1], 'b' => ['x' => 0], 'c' => ['x' => 1]];

        $this->assertSame(['a', 'c'], $this->helper()->keys($config, ['x' => true]));
    }

    public function test_keys_with_callable_conditions(): void
    {
        $result = $this->helper()->keys('example.user_role', fn ($item, $key) => $key === 'moderator');

        $this->assertSame(['moderator'], $result);
    }

    public function test_keys_matches_against_the_key_itself(): void
    {
        // numeric field => compare against the config key
        $this->assertSame(['admin'], $this->helper()->keys('example.user_role', ['admin']));

        // numeric field with a set of allowed keys
        $this->assertSame(['admin', 'user'], $this->helper()->keys('example.user_role', [['admin', 'user']]));
    }

    public function test_key_returns_singleton(): void
    {
        $this->assertSame('user', $this->helper()->key('example.user_role', ['register_via_form' => true]));
    }

    public function test_key_throws_when_multiple_match(): void
    {
        $this->expectException(\LogicException::class);

        $this->helper()->key('example.user_role', ['super_user' => true]);
    }

    public function test_key_throws_when_none_match(): void
    {
        $this->expectException(\LogicException::class);

        $this->helper()->key('example.user_role', ['super_user' => true, 'register_via_form' => true]);
    }

    public function test_key_non_strict_returns_first_match(): void
    {
        $this->assertSame('admin', $this->helper()->key('example.user_role', ['super_user' => true], false));
    }

    public function test_key_non_strict_returns_null_when_none_match(): void
    {
        $this->assertNull($this->helper()->key('example.user_role', fn () => false, false));
    }

    public function test_first_key_returns_first_match(): void
    {
        $this->assertSame('admin', $this->helper()->firstKey('example.user_role', ['super_user' => true]));
    }

    public function test_first_key_returns_null_when_none_match(): void
    {
        $this->assertNull($this->helper()->firstKey('example.user_role', fn () => false));
    }

    public function test_random_key_with_single_candidate_is_deterministic(): void
    {
        $this->assertSame('user', $this->helper()->randomKey('example.user_role', ['register_via_form' => true]));
    }

    public function test_value_returns_singleton_value(): void
    {
        $this->assertSame(
            ['title' => 'User', 'register_via_form' => true],
            $this->helper()->value('example.user_role', ['register_via_form' => true])
        );
    }

    public function test_value_returns_sub_path(): void
    {
        $this->assertSame('User', $this->helper()->value('example.user_role', ['register_via_form' => true], 'title'));
    }

    public function test_value_non_strict_uses_first_match(): void
    {
        $this->assertSame(
            'Administrator',
            $this->helper()->value('example.user_role', ['super_user' => true], 'title', false)
        );
    }

    public function test_value_throws_when_not_singleton(): void
    {
        $this->expectException(\LogicException::class);

        $this->helper()->value('example.user_role', ['super_user' => true]);
    }

    public function test_values_no_conditions_returns_all_values(): void
    {
        $this->assertSame(
            [
                'admin' => ['title' => 'Administrator', 'super_user' => true],
                'maintainer' => ['title' => 'Maintainer', 'super_user' => true],
                'moderator' => ['title' => 'Moderator'],
                'user' => ['title' => 'User', 'register_via_form' => true],
            ],
            $this->helper()->values('example.user_role')
        );
    }

    public function test_values_filters_by_conditions(): void
    {
        $this->assertSame(
            [
                'admin' => ['title' => 'Administrator', 'super_user' => true],
                'maintainer' => ['title' => 'Maintainer', 'super_user' => true],
            ],
            $this->helper()->values('example.user_role', ['super_user' => true])
        );
    }

    public function test_values_returns_sub_path(): void
    {
        $this->assertSame(
            [
                'admin' => 'Administrator',
                'maintainer' => 'Maintainer',
                'moderator' => 'Moderator',
                'user' => 'User',
            ],
            $this->helper()->values('example.user_role', [], 'title')
        );
    }

    public function test_values_sub_path_with_conditions(): void
    {
        $this->assertSame(
            ['user' => 'User'],
            $this->helper()->values('example.user_role', ['register_via_form' => true], 'title')
        );
    }

    public function test_values_missing_sub_path_yields_null(): void
    {
        $this->assertSame(
            [
                'admin' => null,
                'maintainer' => null,
                'moderator' => null,
                'user' => true,
            ],
            $this->helper()->values('example.user_role', [], 'register_via_form')
        );
    }

    public function test_values_with_callable_conditions(): void
    {
        $this->assertSame(
            ['moderator' => ['title' => 'Moderator']],
            $this->helper()->values('example.user_role', fn ($item, $key) => $key === 'moderator')
        );
    }

    public function test_values_returns_empty_when_none_match(): void
    {
        $this->assertSame([], $this->helper()->values('example.user_role', fn () => false));
    }

    public function test_conditions_passes_with_callable(): void
    {
        $this->assertTrue($this->helper()->conditionsPasses(fn ($item, $key) => $key === 'admin', ['anything'], 'admin'));
        $this->assertFalse($this->helper()->conditionsPasses(fn ($item, $key) => $key === 'admin', ['anything'], 'user'));
    }

    public function test_conditions_passes_with_empty_conditions(): void
    {
        $this->assertTrue($this->helper()->conditionsPasses([], ['anything'], 'key'));
        $this->assertTrue($this->helper()->conditionsPasses(null, ['anything'], 'key'));
    }

    public function test_conditions_passes_truthy_expectation(): void
    {
        $this->assertTrue($this->helper()->conditionsPasses(['super_user' => true], ['super_user' => true], 'admin'));
        $this->assertFalse($this->helper()->conditionsPasses(['super_user' => true], ['super_user' => false], 'admin'));
        $this->assertFalse($this->helper()->conditionsPasses(['super_user' => true], ['title' => 'x'], 'admin'));
    }

    public function test_conditions_passes_falsy_expectation(): void
    {
        $this->assertTrue($this->helper()->conditionsPasses(['flag' => false], ['flag' => false], 'k'));
        $this->assertTrue($this->helper()->conditionsPasses(['flag' => false], ['flag' => null], 'k'));
        $this->assertTrue($this->helper()->conditionsPasses(['flag' => false], ['other' => 'x'], 'k')); // missing => null
        $this->assertTrue($this->helper()->conditionsPasses(['flag' => false], ['flag' => []], 'k')); // empty array
        $this->assertFalse($this->helper()->conditionsPasses(['flag' => false], ['flag' => true], 'k'));
    }

    public function test_conditions_passes_null_expectation(): void
    {
        $this->assertTrue($this->helper()->conditionsPasses(['note' => null], ['title' => 'x'], 'k')); // note absent
        $this->assertFalse($this->helper()->conditionsPasses(['note' => null], ['note' => 'present'], 'k'));
    }

    public function test_conditions_passes_value_match(): void
    {
        $this->assertTrue($this->helper()->conditionsPasses(['type' => 'a'], ['type' => 'a'], 'k'));
        $this->assertFalse($this->helper()->conditionsPasses(['type' => 'a'], ['type' => 'b'], 'k'));

        // value provided as a set
        $this->assertTrue($this->helper()->conditionsPasses(['type' => ['a', 'b']], ['type' => 'b'], 'k'));
        $this->assertFalse($this->helper()->conditionsPasses(['type' => ['a', 'b']], ['type' => 'c'], 'k'));
    }

    public function test_conditions_passes_uses_strict_comparison(): void
    {
        $this->assertFalse($this->helper()->conditionsPasses(['type' => '1'], ['type' => 1], 'k'));
    }

    public function test_conditions_passes_dot_path(): void
    {
        $item = ['meta' => ['group' => 'editors']];

        $this->assertTrue($this->helper()->conditionsPasses(['meta.group' => 'editors'], $item, 'k'));
        $this->assertFalse($this->helper()->conditionsPasses(['meta.group' => 'viewers'], $item, 'k'));
    }

    public function test_conditions_passes_matches_array_keys(): void
    {
        $item = ['roles' => ['admin' => true, 'user' => false]];

        $this->assertTrue($this->helper()->conditionsPasses(['roles' => 'admin'], $item, 'k'));
        $this->assertFalse($this->helper()->conditionsPasses(['roles' => 'guest'], $item, 'k'));
    }

    public function test_conditions_passes_numeric_field_matches_key(): void
    {
        $this->assertTrue($this->helper()->conditionsPasses(['admin'], ['title' => 'x'], 'admin'));
        $this->assertFalse($this->helper()->conditionsPasses(['admin'], ['title' => 'x'], 'user'));
    }

    public function test_has_item_with_scalar_list(): void
    {
        config()->set('example.fruits', ['apple', 'banana', 'cherry']);

        $this->assertTrue($this->helper()->hasItem('example.fruits', 'banana'));
        $this->assertFalse($this->helper()->hasItem('example.fruits', 'pear'));
    }

    public function test_has_item_uses_strict_comparison(): void
    {
        $this->assertFalse($this->helper()->hasItem(['1', '2'], 1));
        $this->assertTrue($this->helper()->hasItem(['1', '2'], '1'));
    }

    public function test_has_item_iterates_values_not_keys(): void
    {
        $this->assertTrue($this->helper()->hasItem(['x' => 'a', 'y' => 'b'], 'b'));
        $this->assertFalse($this->helper()->hasItem(['x' => 'a', 'y' => 'b'], 'x'));
    }

    public function test_publish_filters_to_visible_keys(): void
    {
        $this->assertSame(
            [
                'admin' => ['title' => 'Administrator'],
                'maintainer' => ['title' => 'Maintainer'],
                'moderator' => ['title' => 'Moderator'],
                'user' => ['title' => 'User'],
            ],
            $this->helper()->publish('example.user_role', ['title'])
        );
    }

    public function test_publish_applies_conditions(): void
    {
        $this->assertSame(
            [
                'admin' => ['title' => 'Administrator'],
                'maintainer' => ['title' => 'Maintainer'],
            ],
            $this->helper()->publish('example.user_role', ['title'], null, ['super_user' => true])
        );
    }

    public function test_publish_translates_trans_keys(): void
    {
        app('translator')->addLines(['titles.admin' => 'Администратор'], 'en');

        config()->set('example.localized', [
            'admin' => ['title' => 'titles.admin', 'super_user' => true],
        ]);

        $this->assertSame(
            ['admin' => ['title' => 'Администратор']],
            $this->helper()->publish('example.localized', ['title'], 'title')
        );
    }

    public function test_publish_handles_nested_structures(): void
    {
        config()->set('example.nested', [
            'a' => ['title' => 'A', 'meta' => ['title' => 'MetaA', 'hidden' => 'secret']],
        ]);

        $this->assertSame(
            ['a' => ['title' => 'A', 'meta' => ['title' => 'MetaA']]],
            $this->helper()->publish('example.nested', ['title', 'meta'])
        );
    }

    public function test_facade_proxies_methods(): void
    {
        $this->assertSame(['admin', 'maintainer'], ConfigHelperFacade::keys('example.user_role', ['super_user' => true]));
    }

    public function test_config_is_published_with_default_mapping(): void
    {
        $this->assertSame(
            ['value' => null, 'title' => 'title', 'optgroup' => 'optgroup', 'attributes' => 'attributes', 'is_actual' => 'is_actual'],
            config('config_helper.default_mapping')
        );
    }
}
