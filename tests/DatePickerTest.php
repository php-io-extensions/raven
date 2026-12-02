<?php

declare(strict_types=1);

it('defaults a DatePicker to one date and knows no range', function (): void {
    $window = raven_window(640, 400);
    $root = Rwidget_create_from_xml('<VBox><DatePicker Name="d" Date="2026-03-10"/></VBox>', strlen('<VBox><DatePicker Name="d" Date="2026-03-10"/></VBox>'));
    Rwindow_set_content($window, $root);
    raven_frames();
    $picker = Rwidget_find($root, 'd');
    expect(Rdate_picker_get_selection_mode($picker))->toBe(R_DATE_SELECTION_SINGLE)
        ->and(Rdate_picker_get_month_count($picker))->toBe(1)
        ->and(Rdate_picker_get_text($picker))->toBe('2026-03-10');
    $sy = $sm = $sd = $ey = $em = $ed = 1;
    expect(Rdate_picker_get_selection($picker, $sy, $sm, $sd, $ey, $em, $ed))->toBe(R_FALSE)
        ->and([$sy, $sm, $sd, $ey, $em, $ed])->toBe([0, 0, 0, 0, 0, 0]);
});

it('sets and reads a DatePicker range, swapping ends and clearing it', function (): void {
    $window = raven_window(800, 480);
    $picker = Rwidget_create(R_WIDGET_DATE_PICKER);
    Rwindow_set_content($window, $picker);
    raven_frames();
    Rdate_picker_set_selection_mode($picker, R_DATE_SELECTION_RANGE);
    expect(Rdate_picker_get_selection_mode($picker))->toBe(R_DATE_SELECTION_RANGE)
        ->and(Rdate_picker_get_month_count($picker))->toBe(2);

    $selected = [];
    $changed = [];
    Rdate_picker_set_selection_callback($picker, function (int $id, int $sy, int $sm, int $sd, int $ey, int $em, int $ed, mixed $ud) use (&$selected): void {
        $selected[] = [$id, $sy, $sm, $sd, $ey, $em, $ed, $ud];
    }, 'sel');
    Rdate_picker_set_changed_callback($picker, function (int $id, int $y, int $m, int $d, mixed $ud) use (&$changed): void {
        $changed[] = [$id, $y, $m, $d, $ud];
    }, 'ch');

    Rdate_picker_set_format($picker, 'YYYY-MM-DD');
    Rdate_picker_set_selection($picker, 2026, 3, 18, 2026, 3, 12);
    expect($selected)->toBe([])->and($changed)->toBe([]);
    $sy = $sm = $sd = $ey = $em = $ed = 0;
    expect(Rdate_picker_get_selection($picker, $sy, $sm, $sd, $ey, $em, $ed))->toBe(R_TRUE)
        ->and([$sy, $sm, $sd, $ey, $em, $ed])->toBe([2026, 3, 12, 2026, 3, 18]);
    Rdate_picker_get_date($picker, $y, $m, $d);
    expect([$y, $m, $d])->toBe([2026, 3, 12]);
    expect(Rdate_picker_get_text($picker))->toContain('2026-03-12')->and(Rdate_picker_get_text($picker))->toContain('2026-03-18');

    $start = $end = 0.0;
    expect(Rdate_picker_get_selection_instants($picker, $start, $end))->toBe(R_TRUE)
        ->and($end)->toBeGreaterThan($start)
        ->and($end - $start)->toBeGreaterThan(5 * 86400.0);

    Rdate_picker_set_placeholder($picker, 'Arrival – Departure');
    Rdate_picker_clear_selection($picker);
    expect(Rdate_picker_get_selection($picker, $sy, $sm, $sd, $ey, $em, $ed))->toBe(R_FALSE)
        ->and(Rdate_picker_get_text($picker))->toBe('')
        ->and(Rdate_picker_get_selection_instants($picker, $start, $end))->toBe(R_FALSE);
});

it('keeps month count, selection limits and presets on a range DatePicker', function (): void {
    $window = raven_window(800, 480);
    $picker = Rwidget_create(R_WIDGET_DATE_PICKER);
    Rwindow_set_content($window, $picker);
    raven_frames();
    Rdate_picker_set_selection_mode($picker, R_DATE_SELECTION_RANGE);
    Rdate_picker_set_month_count($picker, 3);
    expect(Rdate_picker_get_month_count($picker))->toBe(3);
    Rdate_picker_set_month_count($picker, 0);
    expect(Rdate_picker_get_month_count($picker))->toBe(2);
    Rdate_picker_set_selection_limits($picker, 2, 30);
    Rdate_picker_add_preset($picker, 'Spring break', 2026, 4, 5, 2026, 3, 30);
    expect(Rdate_picker_get_preset_count($picker))->toBe(1);
    Rdate_picker_clear_presets($picker);
    expect(Rdate_picker_get_preset_count($picker))->toBe(0);
});

it('builds a range DatePicker from XML SelectionMode and Selection', function (): void {
    $window = raven_window(800, 520);
    $xml = '<VBox><DatePicker Name="r" SelectionMode="Range" Selection="2026-03-18/2026-03-12" Format="YYYY-MM-DD" Months="3" MinDays="2" MaxDays="30" Placeholder="Arrival – Departure" Presets="LastMonth|Last30Days|Yesterday"/></VBox>';
    $root = Rwidget_create_from_xml($xml, strlen($xml));
    Rwindow_set_content($window, $root);
    raven_frames();
    $picker = Rwidget_find($root, 'r');
    expect(Rdate_picker_get_selection_mode($picker))->toBe(R_DATE_SELECTION_RANGE)
        ->and(Rdate_picker_get_month_count($picker))->toBe(3)
        ->and(Rdate_picker_get_preset_count($picker))->toBe(3);
    $sy = $sm = $sd = $ey = $em = $ed = 0;
    expect(Rdate_picker_get_selection($picker, $sy, $sm, $sd, $ey, $em, $ed))->toBe(R_TRUE)
        ->and([$sy, $sm, $sd, $ey, $em, $ed])->toBe([2026, 3, 12, 2026, 3, 18]);
    expect(Rdate_picker_get_text($picker))->toContain('2026-03-12')->and(Rdate_picker_get_text($picker))->toContain('2026-03-18');

    Rdate_picker_set_open($picker, R_TRUE);
    raven_frames();
    expect(Rdate_picker_is_open($picker))->toBe(R_TRUE);
    Rdate_picker_set_open($picker, R_FALSE);
    expect(Rdate_picker_is_open($picker))->toBe(R_FALSE);

    Rdate_picker_set_month_count($picker, 0);
    Rdate_picker_set_selection_mode($picker, R_DATE_SELECTION_SINGLE);
    expect(Rdate_picker_get_month_count($picker))->toBe(1)
        ->and(Rdate_picker_get_text($picker))->toBe('2026-03-12');
    Rdate_picker_set_selection_mode($picker, R_DATE_SELECTION_RANGE);
    expect(Rdate_picker_get_month_count($picker))->toBe(2)
        ->and(Rdate_picker_get_text($picker))->toContain('2026-03-18');
});
