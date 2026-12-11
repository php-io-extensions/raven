<?php

declare(strict_types=1);

it('reads Markdown into a RichTextEditor, styles and paragraphs', function (): void {
    $window = raven_window(700, 480);
    $editor = Rrich_text_editor_create();
    Rwindow_set_content($window, $editor);
    Rrich_text_editor_set_markdown($editor, 'Hello **bold** world');
    raven_frames();
    expect(Rwidget_get_type($editor))->toBe(R_WIDGET_RICH_TEXT_EDITOR)
        ->and(Rrich_text_editor_get_paragraph_count($editor))->toBe(1)
        ->and(Rrich_text_editor_get_text($editor))->toBe('Hello bold world')
        ->and(Rrich_text_editor_get_style_at($editor, 0, 0))->toBe(0)
        ->and(Rrich_text_editor_get_style_at($editor, 0, 6))->toBe(R_RICH_TEXT_BOLD)
        ->and(Rrich_text_editor_get_style_at($editor, 0, 9))->toBe(R_RICH_TEXT_BOLD)
        ->and(Rrich_text_editor_get_style_at($editor, 0, 10))->toBe(0)
        ->and(Rrich_text_editor_get_block($editor))->toBe(R_RICH_TEXT_PARAGRAPH);

    Rrich_text_editor_set_selection($editor, 0, 8, 0, 8);
    Rrich_text_editor_insert_text($editor, 'XX');
    expect(Rrich_text_editor_get_markdown($editor))->toBe("Hello **boXXld** world\n");

    Rrich_text_editor_set_markdown($editor, 'one two three');
    Rrich_text_editor_set_selection($editor, 0, 0, 0, 3);
    Rrich_text_editor_toggle_style($editor, R_RICH_TEXT_ITALIC);
    Rrich_text_editor_set_selection($editor, 0, 4, 0, 7);
    Rrich_text_editor_toggle_style($editor, R_RICH_TEXT_ITALIC);
    expect(Rrich_text_editor_get_markdown($editor))->toBe("*one* *two* three\n");
    Rrich_text_editor_set_selection($editor, 0, 0, 0, 7);
    expect(Rrich_text_editor_get_style($editor))->toBe(0);
    Rrich_text_editor_toggle_style($editor, R_RICH_TEXT_ITALIC);
    expect(Rrich_text_editor_get_markdown($editor))->toBe("*one two* three\n")
        ->and(Rrich_text_editor_get_style($editor))->toBe(R_RICH_TEXT_ITALIC);
});

it('round-trips Markdown and HTML and lists paragraphs', function (): void {
    $window = raven_window(700, 480);
    $editor = Rrich_text_editor_create();
    Rwindow_set_content($window, $editor);
    $source = "# One\n\n## Two\n\n### Three\n\ntext";
    Rrich_text_editor_set_markdown($editor, $source);
    raven_frames();
    $md = Rrich_text_editor_get_markdown($editor);
    expect($md)->toBe("# One\n\n## Two\n\n### Three\n\ntext\n");
    Rrich_text_editor_set_markdown($editor, $md);
    expect(Rrich_text_editor_get_markdown($editor))->toBe($md);
    $html = Rrich_text_editor_get_html($editor);
    Rrich_text_editor_set_html($editor, $html);
    expect(Rrich_text_editor_get_markdown($editor))->toBe($md)
        ->and(Rrich_text_editor_get_paragraph_count($editor))->toBe(4)
        ->and(Rrich_text_editor_get_paragraph_block($editor, 0))->toBe(R_RICH_TEXT_HEADING_1)
        ->and(Rrich_text_editor_get_paragraph_block($editor, 1))->toBe(R_RICH_TEXT_HEADING_2)
        ->and(Rrich_text_editor_get_paragraph_text($editor, 3))->toBe('text');

    Rrich_text_editor_set_markdown($editor, "- one\n- two\n  - nested");
    expect(Rrich_text_editor_get_paragraph_block($editor, 0))->toBe(R_RICH_TEXT_BULLET_LIST)
        ->and(Rrich_text_editor_get_paragraph_indent($editor, 2))->toBe(1);

    Rrich_text_editor_set_text($editor, "plain *not bold*\nline two");
    expect(Rrich_text_editor_get_paragraph_count($editor))->toBe(2)
        ->and(Rrich_text_editor_get_markdown($editor))->toBe("plain \\*not bold\\*\n\nline two\n")
        ->and(Rrich_text_editor_get_paragraph_text($editor, 1))->toBe('line two');
});

it('undoes, links, and reports change and selection callbacks', function (): void {
    $window = raven_window(700, 480);
    $editor = Rrich_text_editor_create();
    Rwindow_set_content($window, $editor);
    Rrich_text_editor_set_markdown($editor, 'Hello world');
    raven_frames();
    $changes = [];
    $selections = [];
    $followed = [];
    Rrich_text_editor_set_changed_callback($editor, function (int $id, mixed $ud) use (&$changes): void {
        $changes[] = [$id, $ud];
    }, 'ch');
    Rrich_text_editor_set_selection_callback($editor, function (int $id, mixed $ud) use (&$selections): void {
        $selections[] = [$id, $ud];
    }, 'sel');
    Rrich_text_editor_set_link_callback($editor, function (int $id, ?string $url, mixed $ud) use (&$followed): void {
        $followed[] = [$url, $ud];
    }, 'link');

    Rrich_text_editor_set_selection($editor, 0, 0, 0, 5);
    expect($selections)->not->toBeEmpty();
    Rrich_text_editor_toggle_style($editor, R_RICH_TEXT_BOLD);
    expect($changes)->not->toBeEmpty()
        ->and(Rrich_text_editor_get_markdown($editor))->toBe("**Hello** world\n")
        ->and(Rrich_text_editor_can_undo($editor))->not->toBe(0);
    Rrich_text_editor_undo($editor);
    expect(Rrich_text_editor_get_markdown($editor))->toBe("Hello world\n")
        ->and(Rrich_text_editor_can_redo($editor))->not->toBe(0);
    Rrich_text_editor_redo($editor);
    expect(Rrich_text_editor_get_markdown($editor))->toBe("**Hello** world\n");

    Rrich_text_editor_set_selection($editor, 0, 0, 0, 5);
    Rrich_text_editor_set_link($editor, 'https://example.com');
    expect(Rrich_text_editor_get_link($editor))->toBe('https://example.com')
        ->and(Rrich_text_editor_get_style($editor) & R_RICH_TEXT_LINK)->toBe(R_RICH_TEXT_LINK);
});

it('builds a RichTextEditor from XML Markdown and Html', function (): void {
    $window = raven_window(700, 480);
    $xml = "<RichTextEditor Name=\"r\" Placeholder=\"Write\" Toolbar=\"false\" MarkdownShortcuts=\"false\" TextSize=\"15\">\n    # Notes\n    - **eggs**\n</RichTextEditor>";
    $editor = Rwidget_create_from_xml($xml, strlen($xml));
    Rwindow_set_content($window, $editor);
    raven_frames();
    expect(Rwidget_get_type($editor))->toBe(R_WIDGET_RICH_TEXT_EDITOR)
        ->and(Rrich_text_editor_get_markdown($editor))->toBe("# Notes\n\n- **eggs**\n")
        ->and(Rrich_text_editor_get_toolbar($editor))->toBe(0);

    $html = '<RichText Html="&lt;h2&gt;H&lt;/h2&gt;&lt;p&gt;&lt;i&gt;i&lt;/i&gt;&lt;/p&gt;" ReadOnly="true"/>';
    $other = Rwidget_create_from_xml($html, strlen($html));
    Rwindow_set_content($window, $other);
    raven_frames();
    expect(Rwidget_get_type($other))->toBe(R_WIDGET_RICH_TEXT_EDITOR)
        ->and(Rrich_text_editor_get_markdown($other))->toBe("## H\n\n*i*\n")
        ->and(Rrich_text_editor_is_read_only($other))->not->toBe(0);

    Rrich_text_editor_set_toolbar($other, R_TRUE);
    Rrich_text_editor_set_placeholder($other, 'Empty');
    Rrich_text_editor_set_read_only($other, R_FALSE);
    expect(Rrich_text_editor_get_toolbar($other))->not->toBe(0)
        ->and(Rrich_text_editor_is_read_only($other))->toBe(0);
});

it('lists the windows of the application in creation order', function (): void {
    expect(Rwindow_get_count())->toBe(0)
        ->and(Rwindow_get_at(0))->toBe(R_INVALID_ID)
        ->and(Rwindow_get_at(-1))->toBe(R_INVALID_ID);

    $a = Rwindow_create('a', 320, 200, R_WINDOW_DEFAULT);
    $b = Rwindow_create('b', 320, 200, R_WINDOW_HIDDEN);
    $xml = '<Window Title="from xml" Width="300" Height="200"><Label Text="Hi"/></Window>';
    $c = Rwindow_create_from_xml($xml, strlen($xml));
    expect(Rwindow_get_count())->toBe(3)
        ->and(Rwindow_get_at(0))->toBe($a)
        ->and(Rwindow_get_at(1))->toBe($b)
        ->and(Rwindow_get_at(2))->toBe($c)
        ->and(Rwindow_get_at(3))->toBe(R_INVALID_ID);

    Rwindow_destroy($b);
    expect(Rwindow_get_count())->toBe(2)
        ->and(Rwindow_get_at(0))->toBe($a)
        ->and(Rwindow_get_at(1))->toBe($c)
        ->and(Rwindow_get_at(2))->toBe(R_INVALID_ID);

    $d = Rwindow_create('d', 320, 200, R_WINDOW_HIDDEN);
    expect(Rwindow_get_count())->toBe(3)
        ->and(Rwindow_get_at(2))->toBe($d);

    $owned = Rwindow_create('owned', 200, 120, R_WINDOW_HIDDEN);
    $nested = Rwindow_create('nested', 200, 120, R_WINDOW_HIDDEN);
    Rwindow_set_owner($owned, $a);
    Rwindow_set_owner($nested, $owned);
    expect(Rwindow_get_count())->toBe(5)
        ->and(Rwindow_get_at(3))->toBe($owned)
        ->and(Rwindow_get_at(4))->toBe($nested);
    Rwindow_destroy($a);
    expect(Rwindow_get_count())->toBe(2)
        ->and(Rwindow_get_at(0))->toBe($c)
        ->and(Rwindow_get_at(1))->toBe($d);

    Rwindow_set_inspector($c, R_TRUE);
    $inspector = Rwindow_get_inspector($c);
    expect(Rwindow_is_valid($inspector))->toBe(R_TRUE)
        ->and(Rwindow_get_count())->toBe(2)
        ->and(Rwindow_get_at(0))->toBe($c)
        ->and(Rwindow_get_at(1))->toBe($d);
    Rwindow_set_inspector($c, R_FALSE);
});
