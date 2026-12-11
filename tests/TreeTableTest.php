<?php

declare(strict_types=1);

function tree_shown(int $table): string
{
    $parts = [];
    $count = Rtable_get_row_count($table);
    for ($row = 0; $row < $count; $row++) {
        $parts[] = (string) Rtable_get_cell($table, $row, 0);
    }

    return implode(' ', $parts);
}

/** @return array{0: int, 1: array<int, int>} */
function tree_sample(): array
{
    $window = raven_window(500, 400);
    $table = Rwidget_create(R_WIDGET_TREE_TABLE);
    Rwindow_set_content($window, $table);
    Rtable_add_column($table, 'Name', 160);
    Rtable_add_column($table, 'Size', 80);
    $ids = [];
    $ids[1] = Rtree_table_add_node($table, 0, 'docs|');
    $ids[2] = Rtree_table_add_node($table, $ids[1], 'a.txt|5');
    $ids[3] = Rtree_table_add_node($table, $ids[1], 'b.txt|30');
    $ids[4] = Rtree_table_add_node($table, 0, 'src|');
    $ids[5] = Rtree_table_add_node($table, $ids[4], 'main.c|100');
    $ids[6] = Rtree_table_add_node($table, $ids[4], 'lib|');
    $ids[7] = Rtree_table_add_node($table, $ids[6], 'x.c|7');
    $ids[8] = Rtree_table_add_node($table, 0, 'zeta|2');
    raven_frames();

    return [$table, $ids];
}

it('stores a TreeTable of nested nodes, inserts, moves and removes them', function (): void {
    [$table, $ids] = tree_sample();
    expect(Rwidget_get_type($table))->toBe(R_WIDGET_TREE_TABLE);
    for ($i = 1; $i <= 8; $i++) {
        expect($ids[$i])->toBeGreaterThan(0);
    }
    expect($ids[2])->not->toBe($ids[1])
        ->and(Rtree_table_get_node_count($table))->toBe(8)
        ->and(Rtable_get_row_count($table))->toBe(3)
        ->and(tree_shown($table))->toBe('docs src zeta')
        ->and(Rtree_table_get_child_count($table, 0))->toBe(3)
        ->and(Rtree_table_get_child_count($table, $ids[4]))->toBe(2)
        ->and(Rtree_table_get_child($table, $ids[4], 1))->toBe($ids[6])
        ->and(Rtree_table_get_child($table, $ids[4], 2))->toBe(0)
        ->and(Rtree_table_get_parent($table, $ids[7]))->toBe($ids[6])
        ->and(Rtree_table_get_parent($table, $ids[1]))->toBe(0)
        ->and(Rtree_table_get_depth($table, $ids[7]))->toBe(2)
        ->and(Rtree_table_get_depth($table, $ids[8]))->toBe(0)
        ->and(Rtree_table_get_node_cell($table, $ids[5], 1))->toBe('100')
        ->and(Rtree_table_get_node_row($table, $ids[5]))->toBe(-1)
        ->and(Rtree_table_get_node_row($table, $ids[4]))->toBe(1)
        ->and(Rtree_table_get_row_node($table, 2))->toBe($ids[8])
        ->and(Rtree_table_is_node_valid($table, 0))->toBe(R_TRUE)
        ->and(Rtree_table_is_node_valid($table, $ids[7]))->toBe(R_TRUE);

    $extra = Rtree_table_insert_node($table, 0, 1, 'between|1');
    expect(tree_shown($table))->toBe('docs between src zeta');
    Rtree_table_set_node_cell($table, $ids[7], 0, 'y.c');
    expect(Rtree_table_get_node_cell($table, $ids[7], 0))->toBe('y.c');
    Rtable_set_cell($table, 1, 1, '2');
    expect(Rtree_table_get_node_cell($table, $extra, 1))->toBe('2');
    expect(Rtable_add_row($table, 'last|9'))->toBe(4)
        ->and(Rtree_table_get_node_count($table))->toBe(10);

    expect(Rtree_table_move_node($table, $ids[6], 0, 0))->not->toBe(0)
        ->and(tree_shown($table))->toBe('lib docs between src zeta last')
        ->and(Rtree_table_get_parent($table, $ids[6]))->toBe(0)
        ->and(Rtree_table_get_child_count($table, $ids[4]))->toBe(1);
    expect(Rtree_table_move_node($table, $ids[6], $ids[7], 0))->toBe(0);

    Rtree_table_remove_node($table, $ids[6]);
    expect(Rtree_table_is_node_valid($table, $ids[6]))->toBe(R_FALSE)
        ->and(Rtree_table_is_node_valid($table, $ids[7]))->toBe(R_FALSE)
        ->and(Rtree_table_get_node_count($table))->toBe(8)
        ->and(tree_shown($table))->toBe('docs between src zeta last')
        ->and(Rtree_table_get_node_row($table, $ids[8]))->toBe(3);
    Rtable_remove_row($table, 1);
    expect(tree_shown($table))->toBe('docs src zeta last');
    expect(Rtree_table_add_node($table, 0, 'new'))->toBeGreaterThan($extra);
    expect(Rtree_table_add_node($table, 9999, 'x'))->toBe(0);

    $plain = Rwidget_create(R_WIDGET_TABLE);
    expect(Rtree_table_add_node($plain, 0, 'x'))->toBe(0);
    Rwidget_destroy($plain);

    Rtable_clear_rows($table);
    expect(Rtable_get_row_count($table))->toBe(0)
        ->and(Rtree_table_get_node_count($table))->toBe(0);
});

it('opens, closes, reveals and selects TreeTable nodes', function (): void {
    [$table, $ids] = tree_sample();
    Rtree_table_set_expanded($table, $ids[4], R_TRUE);
    expect(tree_shown($table))->toBe('docs src main.c lib zeta')
        ->and(Rtree_table_is_expanded($table, $ids[4]))->toBe(R_TRUE)
        ->and(Rtree_table_is_expanded($table, $ids[6]))->toBe(R_FALSE);
    Rtree_table_set_expanded($table, $ids[6], R_TRUE);
    Rtree_table_set_expanded($table, $ids[4], R_FALSE);
    expect(tree_shown($table))->toBe('docs src zeta');
    Rtree_table_set_expanded($table, $ids[4], R_TRUE);
    expect(tree_shown($table))->toBe('docs src main.c lib x.c zeta')
        ->and(Rtree_table_get_node_row($table, $ids[7]))->toBe(4);
    Rtree_table_collapse_all($table, 0);
    expect(tree_shown($table))->toBe('docs src zeta');
    Rtree_table_expand_all($table, 0);
    expect(tree_shown($table))->toBe('docs a.txt b.txt src main.c lib x.c zeta');
    Rtree_table_collapse_all($table, $ids[4]);
    expect(tree_shown($table))->toBe('docs a.txt b.txt src zeta')
        ->and(Rtree_table_is_expanded($table, $ids[6]))->toBe(R_FALSE);
    Rtree_table_expand_all($table, $ids[4]);
    expect(tree_shown($table))->toBe('docs a.txt b.txt src main.c lib x.c zeta');
    Rtree_table_collapse_all($table, 0);
    Rtree_table_reveal_node($table, $ids[7]);
    expect(tree_shown($table))->toBe('docs src main.c lib x.c zeta');
    Rtree_table_select_node($table, $ids[2]);
    expect(Rtree_table_get_selected_node($table))->toBe($ids[2])
        ->and(Rtable_get_selected($table))->toBe(1);
});

it('builds a TreeTable from nested XML rows, icons and aliases', function (): void {
    $window = raven_window(500, 400);
    $xml = '<TreeTable Name="files" GuideLines="true" SelectionMode="Multiple" TypeSearch="false">'
        .'<Column Header="Name" Width="200" Editable="true"/>'
        .'<Column Header="Size" Align="Right"/>'
        .'<Column Header="Used" Kind="Progress"/>'
        .'<Row Cells="src||0.5" Icon="raven:folder" Expanded="true">'
        .'<Row Cells="main.c|12 KB" Icon="raven:file"/>'
        .'<Item><Cell>a|b.c</Cell><Cell>1 KB</Cell></Item>'
        .'<Row Cells="lazy" HasChildren="true"/>'
        .'</Row>'
        .'<Row>README.md|3 KB</Row>'
        .'</TreeTable>';
    $table = Rwidget_create_from_xml($xml, strlen($xml));
    Rwindow_set_content($window, $table);
    raven_frames();
    expect(Rwidget_get_type($table))->toBe(R_WIDGET_TREE_TABLE)
        ->and(Rtree_table_get_guide_lines($table))->not->toBe(0)
        ->and(Rtable_get_selection_mode($table))->toBe(R_TABLE_SELECTION_MULTIPLE)
        ->and(Rtable_get_column_kind($table, 2))->toBe(R_TABLE_COLUMN_PROGRESS)
        ->and(Rtable_is_column_editable($table, 0))->toBe(R_TRUE)
        ->and(tree_shown($table))->toBe('src main.c a|b.c lazy README.md');
    $src = Rtree_table_get_row_node($table, 0);
    expect(Rtree_table_is_expanded($table, $src))->toBe(R_TRUE)
        ->and(Rtree_table_get_node_icon($table, $src))->toBe(Ricon_get('folder'))
        ->and(Rtree_table_get_node_icon($table, Rtree_table_get_row_node($table, 4)))->toBe(R_INVALID_ID)
        ->and(Rtable_get_cell($table, 2, 1))->toBe('1 KB')
        ->and(Rtable_get_cell($table, 4, 1))->toBe('3 KB');

    $grid = Rwidget_create_from_xml('<TreeGrid><Column Header="A"/><Row>x</Row></TreeGrid>', strlen('<TreeGrid><Column Header="A"/><Row>x</Row></TreeGrid>'));
    expect(Rwidget_get_type($grid))->toBe(R_WIDGET_TREE_TABLE)
        ->and(Rtable_get_row_count($grid))->toBe(1);
});

it('feeds a virtual TreeTable from four callables and an icon callback', function (): void {
    $window = raven_window(500, 400);
    $table = Rwidget_create(R_WIDGET_TREE_TABLE);
    Rwindow_set_content($window, $table);
    Rtable_add_column($table, 'Name', 160);
    Rtable_add_column($table, 'Size', 80);
    $counts = [];
    $texts = [];
    $expanded = [];
    Rtree_table_set_virtual(
        $table,
        function (int $id, int $node, mixed $ud) use (&$counts): int {
            $counts[] = [$node, $ud];

            return match ($node) {
                0 => 2,
                1 => 2,
                default => 0,
            };
        },
        function (int $id, int $parent, int $index, mixed $ud): int {
            return match ([$parent, $index]) {
                [0, 0] => 1,
                [0, 1] => 2,
                [1, 0] => 11,
                [1, 1] => 12,
                default => 0,
            };
        },
        function (int $id, int $node, mixed $ud): int {
            return $node === 0 || $node === 1 ? R_TRUE : R_FALSE;
        },
        function (int $id, int $node, int $column, mixed $ud) use (&$texts): ?string {
            $texts[] = [$node, $column, $ud];

            return $column === 0 ? 'n'.$node : (string) $node;
        },
        'tree',
    );
    Rtree_table_set_icon_callback($table, function (int $id, int $node, mixed $ud): int {
        return $node <= 2 ? Ricon_get('folder') : Ricon_get('file');
    }, 'icon');
    Rtree_table_set_expanded_callback($table, function (int $id, int $node, int $open, mixed $ud) use (&$expanded): void {
        $expanded[] = [$node, $open, $ud];
    }, 'exp');
    Rtree_table_set_guide_lines($table, R_TRUE);
    Rtree_table_set_type_search($table, R_FALSE);
    raven_frames();
    expect(Rtree_table_get_node_count($table))->toBe(0)
        ->and(Rtable_get_row_count($table))->toBe(2)
        ->and(tree_shown($table))->toBe('n1 n2')
        ->and(Rtree_table_get_guide_lines($table))->not->toBe(0)
        ->and($counts)->not->toBeEmpty()
        ->and($texts)->not->toBeEmpty();
    Rtree_table_set_expanded($table, 1, R_TRUE);
    raven_frames();
    expect(tree_shown($table))->toBe('n1 n11 n12 n2')
        ->and($expanded)->toContain([1, R_TRUE, 'exp']);
    expect(Rtree_table_get_node_icon($table, 1))->toBe(Ricon_get('folder'));
    Rtree_table_refresh($table, 0);
    raven_frames();
    expect(tree_shown($table))->toBe('n1 n11 n12 n2');
    Rtree_table_set_virtual($table, null, null, null, null, null);
    expect(Rtree_table_get_node_count($table))->toBe(0)
        ->and(Rtable_get_row_count($table))->toBe(0);
});
