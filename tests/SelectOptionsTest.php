<?php

namespace AnourValar\ConfigHelper\Tests;

use AnourValar\ConfigHelper\ConfigHelper;
use AnourValar\ConfigHelper\SelectOptions;
use Illuminate\Support\Facades\Config;

class SelectOptionsTest extends TestCase
{
    private ConfigHelper $helper;

    protected function setUp(): void
    {
        parent::setUp();

        $this->helper = new ConfigHelper();
    }

    public function test_to_select_returns_select_options_instance(): void
    {
        $result = $this->helper->toSelect($this->sampleRoles());

        $this->assertInstanceOf(SelectOptions::class, $result);
    }

    public function test_to_select_renders_options_for_simple_config(): void
    {
        $html = (string) $this->helper->toSelect($this->sampleRoles());

        $this->assertStringContainsString('<option value="admin">Administrator</option>', $html);
        $this->assertStringContainsString('<option value="maintainer">Maintainer</option>', $html);
        $this->assertStringContainsString('<option value="moderator">Moderator</option>', $html);
        $this->assertStringContainsString('<option value="user">User</option>', $html);
    }

    public function test_to_select_marks_selected_option(): void
    {
        $html = (string) $this->helper->toSelect($this->sampleRoles(), 'moderator');

        $this->assertStringContainsString('value="moderator" selected="selected"', $html);
        $this->assertStringNotContainsString('value="admin" selected', $html);
    }

    public function test_to_select_accepts_array_of_selected(): void
    {
        $html = (string) $this->helper->toSelect($this->sampleRoles(), ['admin', 'user']);

        $this->assertStringContainsString('value="admin" selected="selected"', $html);
        $this->assertStringContainsString('value="user" selected="selected"', $html);
        $this->assertStringNotContainsString('value="moderator" selected', $html);
    }

    public function test_to_select_resolves_config_path(): void
    {
        Config::set('example.user_role', $this->sampleRoles());

        $html = (string) $this->helper->toSelect('example.user_role');

        $this->assertStringContainsString('<option value="admin">Administrator</option>', $html);
    }

    public function test_to_select_filters_by_conditions(): void
    {
        $html = (string) $this->helper->toSelect($this->sampleRoles(), null, ['super_user' => true]);

        $this->assertStringContainsString('value="admin"', $html);
        $this->assertStringContainsString('value="maintainer"', $html);
        $this->assertStringNotContainsString('value="moderator"', $html);
        $this->assertStringNotContainsString('value="user"', $html);
    }

    public function test_to_select_skips_inactive_items_unless_selected(): void
    {
        $data = [
            'active' => ['title' => 'Active', 'is_actual' => true],
            'inactive' => ['title' => 'Inactive', 'is_actual' => false],
            'legacy' => ['title' => 'Legacy', 'is_actual' => false],
        ];

        $html = (string) $this->helper->toSelect($data, 'legacy');

        $this->assertStringContainsString('value="active"', $html);
        $this->assertStringNotContainsString('value="inactive"', $html);
        $this->assertStringContainsString('value="legacy" selected="selected"', $html);
    }

    public function test_to_select_renders_attributes(): void
    {
        $data = [
            'admin' => [
                'title' => 'Administrator',
                'attributes' => ['class' => 'role-admin', 'data-color' => 'red'],
            ],
        ];

        $html = (string) $this->helper->toSelect($data);

        $this->assertStringContainsString('class="role-admin"', $html);
        $this->assertStringContainsString('data-color="red"', $html);
        $this->assertStringContainsString('value="admin"', $html);
    }

    public function test_to_select_escapes_attribute_values(): void
    {
        $data = [
            'admin' => [
                'title' => 'Admin',
                'attributes' => ['data-x' => '"><script>'],
            ],
        ];

        $html = (string) $this->helper->toSelect($data);

        $this->assertStringNotContainsString('<script>', $html);
        $this->assertStringContainsString('&quot;', $html);
    }

    public function test_to_select_escapes_title_brackets(): void
    {
        $data = ['admin' => ['title' => '<b>Admin</b>']];

        $html = (string) $this->helper->toSelect($data);

        $this->assertStringContainsString('&lt;b&gt;Admin&lt;/b&gt;', $html);
        $this->assertStringNotContainsString('<b>Admin</b>', $html);
    }

    public function test_to_select_renders_optgroup(): void
    {
        $data = [
            'admin' => ['title' => 'Administrator', 'optgroup' => 'Staff'],
            'maintainer' => ['title' => 'Maintainer', 'optgroup' => 'Staff'],
            'user' => ['title' => 'User', 'optgroup' => 'Guests'],
        ];

        $html = (string) $this->helper->toSelect($data);

        $this->assertStringContainsString('<optgroup label="Staff">', $html);
        $this->assertStringContainsString('<optgroup label="Guests">', $html);
        $this->assertStringContainsString('</optgroup>', $html);
    }

    public function test_to_select_supports_custom_mapping(): void
    {
        $data = [
            ['id' => 10, 'name' => 'Alice'],
            ['id' => 20, 'name' => 'Bob'],
        ];

        $html = (string) $this->helper->toSelect($data, null, [], [
            'value' => 'id',
            'title' => 'name',
        ]);

        $this->assertStringContainsString('<option value="10">Alice</option>', $html);
        $this->assertStringContainsString('<option value="20">Bob</option>', $html);
    }

    public function test_to_select_uses_scalar_value_as_title(): void
    {
        $data = ['a' => 'Apple', 'b' => 'Banana'];

        $html = (string) $this->helper->toSelect($data);

        $this->assertStringContainsString('<option value="a">Apple</option>', $html);
        $this->assertStringContainsString('<option value="b">Banana</option>', $html);
    }

    public function test_select_options_implements_iterator_for_flat_list(): void
    {
        $select = $this->helper->toSelect($this->sampleRoles());

        $collected = [];
        foreach ($select as $key => $value) {
            $collected[$key] = $value;
        }

        $this->assertSame(
            ['admin' => 'Administrator', 'maintainer' => 'Maintainer', 'moderator' => 'Moderator', 'user' => 'User'],
            $collected
        );
    }

    public function test_select_options_iterator_flattens_optgroup_titles(): void
    {
        $data = [
            'admin' => ['title' => 'Administrator', 'optgroup' => 'Staff'],
            'maintainer' => ['title' => 'Maintainer', 'optgroup' => 'Staff'],
            'user' => ['title' => 'User', 'optgroup' => 'Guests'],
        ];

        $select = $this->helper->toSelect($data);

        $collected = [];
        foreach ($select as $key => $value) {
            $collected[$key] = $value;
        }

        $this->assertSame(
            [
                'Staff' => ['admin' => 'Administrator', 'maintainer' => 'Maintainer'],
                'Guests' => ['user' => 'User'],
            ],
            $collected
        );
    }

    public function test_select_options_iterator_can_be_rewound(): void
    {
        $select = $this->helper->toSelect(['a' => 'Apple', 'b' => 'Banana']);

        $first = [];
        foreach ($select as $key => $value) {
            $first[$key] = $value;
        }

        $second = [];
        foreach ($select as $key => $value) {
            $second[$key] = $value;
        }

        $this->assertSame($first, $second);
        $this->assertSame(['a' => 'Apple', 'b' => 'Banana'], $first);
    }
}
