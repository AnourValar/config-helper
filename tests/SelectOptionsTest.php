<?php

namespace AnourValar\ConfigHelper\Tests;

class SelectOptionsTest extends AbstractSuite
{
    public function test_to_string_escapes_title_and_attributes(): void
    {
        config()->set('example.esc', [
            'a' => ['title' => 'A <b> & C', 'attributes' => ['data-q' => 'he"llo']],
        ]);

        // angle brackets in the title are entity-replaced; attribute values pass through e()
        $this->assertSame(
            '<option data-q="he&quot;llo" value="a">A &lt;b&gt; & C</option>',
            (string) $this->helper()->toSelect('example.esc')
        );
    }

    public function test_to_string_escapes_optgroup_label(): void
    {
        config()->set('example.grp_esc', [
            'a' => ['title' => 'A', 'optgroup' => 'G & "Group"'],
        ]);

        $result = (string) $this->helper()->toSelect('example.grp_esc');

        $this->assertStringContainsString('<optgroup label="G &amp; &quot;Group&quot;">', $result);
    }

    public function test_to_string_on_empty_data_is_empty_string(): void
    {
        config()->set('example.empty', []);

        $this->assertSame('', (string) $this->helper()->toSelect('example.empty'));
    }

    public function test_iterator_over_flat_options_yields_titles(): void
    {
        $options = $this->helper()->toSelect('example.user_role');

        $this->assertSame(
            [
                'admin' => 'Administrator',
                'maintainer' => 'Maintainer',
                'moderator' => 'Moderator',
                'user' => 'User',
            ],
            iterator_to_array($options)
        );
    }

    public function test_iterator_over_optgroups_yields_nested_titles(): void
    {
        config()->set('example.grouped', [
            'one' => ['title' => 'One', 'optgroup' => 'Group A'],
            'two' => ['title' => 'Two', 'optgroup' => 'Group A'],
            'three' => ['title' => 'Three'],
        ]);

        $options = $this->helper()->toSelect('example.grouped');

        $this->assertSame(
            [
                'Group A' => ['one' => 'One', 'two' => 'Two'],
                'three' => 'Three',
            ],
            iterator_to_array($options)
        );
    }

    public function test_iterator_is_rewindable(): void
    {
        $options = $this->helper()->toSelect('example.user_role');

        $first = iterator_to_array($options);
        $second = iterator_to_array($options);

        $this->assertSame($first, $second);
    }

    public function test_iterator_manual_traversal(): void
    {
        config()->set('example.fruits', ['a' => 'Apple', 'b' => 'Banana']);

        $options = $this->helper()->toSelect('example.fruits');

        $options->rewind();
        $this->assertTrue($options->valid());
        $this->assertSame('a', $options->key());
        $this->assertSame('Apple', $options->current());

        $options->next();
        $this->assertTrue($options->valid());
        $this->assertSame('b', $options->key());
        $this->assertSame('Banana', $options->current());

        $options->next();
        $this->assertFalse($options->valid());
    }
}
