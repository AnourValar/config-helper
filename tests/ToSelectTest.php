<?php

namespace AnourValar\ConfigHelper\Tests;

class ToSelectTest extends AbstractSuite
{
    public function test_scalar_list(): void
    {
        config()->set('example.fruits', ['a' => 'Apple', 'b' => 'Banana']);

        $this->assertSame(
            '<option value="a">Apple</option><option value="b">Banana</option>',
            (string) $this->helper()->toSelect('example.fruits')
        );
    }

    public function test_array_config_uses_title_attribute(): void
    {
        $this->assertSame(
            '<option value="admin">Administrator</option>'
            . '<option value="maintainer">Maintainer</option>'
            . '<option value="moderator">Moderator</option>'
            . '<option value="user">User</option>',
            (string) $this->helper()->toSelect('example.user_role')
        );
    }

    public function test_accepts_array_data_directly(): void
    {
        $data = ['x' => ['title' => 'X'], 'y' => ['title' => 'Y']];

        $this->assertSame(
            '<option value="x">X</option><option value="y">Y</option>',
            (string) $this->helper()->toSelect($data)
        );
    }

    public function test_conditions_filter_options(): void
    {
        $this->assertSame(
            '<option value="admin">Administrator</option><option value="maintainer">Maintainer</option>',
            (string) $this->helper()->toSelect('example.user_role', null, ['super_user' => true])
        );
    }

    public function test_selected_option_is_marked(): void
    {
        $this->assertSame(
            '<option value="admin">Administrator</option>'
            . '<option value="maintainer">Maintainer</option>'
            . '<option value="moderator">Moderator</option>'
            . '<option value="user" selected="selected">User</option>',
            (string) $this->helper()->toSelect('example.user_role', 'user')
        );
    }

    public function test_selected_supports_multiple_values(): void
    {
        $result = (string) $this->helper()->toSelect('example.user_role', ['admin', 'user']);

        $this->assertStringContainsString('<option value="admin" selected="selected">Administrator</option>', $result);
        $this->assertStringContainsString('<option value="user" selected="selected">User</option>', $result);
        $this->assertStringContainsString('<option value="maintainer">Maintainer</option>', $result);
    }

    public function test_selected_option_bypasses_conditions(): void
    {
        // moderator has no super_user, so the condition would normally drop it -
        // but being selected keeps it in the list
        $this->assertSame(
            '<option value="admin">Administrator</option>'
            . '<option value="maintainer">Maintainer</option>'
            . '<option value="moderator" selected="selected">Moderator</option>',
            (string) $this->helper()->toSelect('example.user_role', 'moderator', ['super_user' => true])
        );
    }

    public function test_is_actual_filters_inactive_items(): void
    {
        config()->set('example.items', [
            'live' => ['title' => 'Live', 'is_actual' => true],
            'dead' => ['title' => 'Dead', 'is_actual' => false],
            'plain' => ['title' => 'Plain'],
        ]);

        $this->assertSame(
            '<option value="live">Live</option><option value="plain">Plain</option>',
            (string) $this->helper()->toSelect('example.items')
        );
    }

    public function test_is_actual_inactive_item_kept_when_selected(): void
    {
        config()->set('example.items', [
            'live' => ['title' => 'Live', 'is_actual' => true],
            'dead' => ['title' => 'Dead', 'is_actual' => false],
            'plain' => ['title' => 'Plain'],
        ]);

        $this->assertSame(
            '<option value="live">Live</option>'
            . '<option value="dead" selected="selected">Dead</option>'
            . '<option value="plain">Plain</option>',
            (string) $this->helper()->toSelect('example.items', 'dead')
        );
    }

    public function test_optgroups(): void
    {
        config()->set('example.grouped', [
            'one' => ['title' => 'One', 'optgroup' => 'Group A'],
            'two' => ['title' => 'Two', 'optgroup' => 'Group A'],
            'three' => ['title' => 'Three'],
        ]);

        $this->assertSame(
            '<optgroup label="Group A">'
            . '<option value="one">One</option>'
            . '<option value="two">Two</option>'
            . '</optgroup>'
            . '<option value="three">Three</option>',
            (string) $this->helper()->toSelect('example.grouped')
        );
    }

    public function test_custom_attributes_are_rendered(): void
    {
        config()->set('example.attrs', [
            'a' => ['title' => 'A', 'attributes' => ['data-color' => 'red']],
        ]);

        $this->assertSame(
            '<option data-color="red" value="a">A</option>',
            (string) $this->helper()->toSelect('example.attrs')
        );
    }

    public function test_value_mapping(): void
    {
        config()->set('example.mapped', [
            'k1' => ['id' => 'ID1', 'title' => 'T1'],
            'k2' => ['id' => 'ID2', 'title' => 'T2'],
        ]);

        $this->assertSame(
            '<option value="ID1">T1</option><option value="ID2">T2</option>',
            (string) $this->helper()->toSelect('example.mapped', null, [], ['value' => 'id'])
        );
    }

    public function test_title_mapping(): void
    {
        config()->set('example.labels', [
            'a' => ['label' => 'Label A'],
        ]);

        $this->assertSame(
            '<option value="a">Label A</option>',
            (string) $this->helper()->toSelect('example.labels', null, [], ['title' => 'label'])
        );
    }

    public function test_eloquent_models_use_key_name_as_value(): void
    {
        $first = (new FakeModel())->forceFill(['id' => 10, 'title' => 'First']);
        $second = (new FakeModel())->forceFill(['id' => 20, 'title' => 'Second']);

        $this->assertSame(
            '<option value="10">First</option><option value="20">Second</option>',
            (string) $this->helper()->toSelect([$first, $second])
        );
    }

    public function test_titles_are_translated(): void
    {
        app('translator')->addLines(['select.opt_a' => 'Translated A'], 'en');

        config()->set('example.translated', [
            'a' => ['title' => 'select.opt_a'],
        ]);

        $this->assertSame(
            '<option value="a">Translated A</option>',
            (string) $this->helper()->toSelect('example.translated')
        );
    }
}
