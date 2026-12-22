<?php

declare(strict_types=1);

// Test-only dependency: the address cases below allocate their memory with ext-posi
// (posi_mem_alloc, posi_mem_write, posi_mem_free). The package itself does not use it;
// without it those cases are skipped with a message naming ext-posi.

it('range-checks narrow C integers', function (): void {
    expect(fn () => Rwidget_is_valid(-1))->toThrow(ValueError::class)
        ->and(fn () => Rwidget_is_valid(1 << 33))->toThrow(ValueError::class)
        ->and(fn () => Rwindow_set_min_size(0, PHP_INT_MAX, 0))->toThrow(ValueError::class);
})->skip(PHP_INT_SIZE === 4, 'every 32-bit int fits a C int, and is a Rid by its bits');

it('takes back an id whose top bit is set, as every kind of object gives it', function (): void {
    $document = Rpdf_document_create();
    $player = Rmedia_player_create();
    $xml = Rxml_document_parse('<VBox/>', 7, null);
    $node = Rxml_document_get_root($xml);

    // Handle types 8 and up: the top bit of the 32, so a negative int where an int has no more than those.
    foreach ([$document, $player, $node] as $id) {
        expect($id < 0)->toBe(PHP_INT_SIZE === 4)
            ->and(($id >> 28) & 0xF)->toBeGreaterThanOrEqual(8)
            ->and($id)->not->toBe(R_INVALID_ID);
    }
    expect(Rpdf_document_add_page($document, 100.0, 100.0))->toBe(0)
        ->and(Rmedia_player_is_valid($player))->toBe(R_TRUE)
        ->and(Rxml_node_get_tag($node))->toBe('VBox')
        ->and(Rmedia_player_is_valid(R_INVALID_ID))->toBe(R_FALSE);

    Rpdf_document_delete($document);
    Rmedia_player_destroy($player);
    Rxml_document_destroy($xml);
});

it('checks RGBA buffers against width × height × 4', function (): void {
    expect(fn () => Rtexture_create_from_pixels(str_repeat("\0", 15), 2, 2))->toThrow(ValueError::class);
    $tex = Rtexture_create_from_pixels(str_repeat("\xff", 16), 2, 2);
    Rtexture_get_size($tex, $w, $h);
    expect([$w, $h])->toBe([2, 2]);
    $doc = Rpdf_document_create();
    Rpdf_document_add_page($doc, 200.0, 200.0);
    expect(fn () => Rpdf_document_draw_image($doc, 0.0, 0.0, 10.0, 10.0, str_repeat("\0", 15), 2, 2))->toThrow(ValueError::class);
    Rpdf_document_delete($doc);
});

it('makes and updates a texture from an address', function (): void {
    $pixels = posi_mem_alloc(16);
    posi_mem_write($pixels, str_repeat("\x10\x20\x30\xff", 4));

    $tex = Rtexture_create_from_pixels($pixels, 2, 2);
    Rtexture_get_size($tex, $w, $h);
    Rtexture_update($tex, $pixels, 2, 2);
    Rtexture_get_size($tex, $updatedWidth, $updatedHeight);
    posi_mem_free($pixels);

    expect([$w, $h])->toBe([2, 2])
        ->and([$updatedWidth, $updatedHeight])->toBe([2, 2]);
})->skip(! function_exists('posi_mem_alloc'), 'needs ext-posi for a native address');

it('encodes a PNG from an address as from the same pixels in a string', function (): void {
    $bytes = str_repeat("\x10\x20\x30\xff", 4);
    $pixels = posi_mem_alloc(16);
    posi_mem_write($pixels, $bytes);

    $fromAddress = Rimage_encode_png($pixels, 2, 2, $addressSize);
    posi_mem_free($pixels);

    expect($fromAddress)->toBe(Rimage_encode_png($bytes, 2, 2, $stringSize))
        ->and($addressSize)->toBe($stringSize);
})->skip(! function_exists('posi_mem_alloc'), 'needs ext-posi for a native address');

it('still makes and updates a texture from a string of pixels', function (): void {
    $tex = Rtexture_create_from_pixels(str_repeat("\x10\x20\x30\xff", 4), 2, 2);
    Rtexture_update($tex, str_repeat("\xff", 16), 2, 2);
    Rtexture_get_size($tex, $w, $h);

    expect([$w, $h])->toBe([2, 2]);
});

it('refuses the address 0 for pixels', function (): void {
    expect(fn () => Rtexture_create_from_pixels(0, 2, 2))
        ->toThrow(ValueError::class, 'Rtexture_create_from_pixels(): Argument #1 ($rgba) must be a string of pixels or an address '.(PHP_INT_SIZE === 4 ? 'other' : 'greater').' than 0');
});

it('refuses a negative address for pixels', function (): void {
    expect(fn () => Rtexture_update(1, -16, 2, 2))
        ->toThrow(ValueError::class, 'Rtexture_update(): Argument #2 ($rgba) must be a string of pixels or an address greater than 0');
})->skip(PHP_INT_SIZE === 4, 'an address above 2 GB is a negative 32-bit int');

it('still encodes a PNG from a string of pixels', function (): void {
    $png = Rimage_encode_png(str_repeat("\x10\x20\x30\xff", 4), 2, 2, $size);

    expect(substr($png, 0, 8))->toBe("\x89PNG\r\n\x1a\n")
        ->and($size)->toBe(strlen($png));
});

it('refuses the address 0 for PNG pixels', function (): void {
    expect(fn () => Rimage_encode_png(0, 2, 2, $size))
        ->toThrow(ValueError::class, 'Rimage_encode_png(): Argument #1 ($rgba) must be a string of pixels or an address '.(PHP_INT_SIZE === 4 ? 'other' : 'greater').' than 0');
});

it('refuses a negative address for PNG pixels', function (): void {
    expect(fn () => Rimage_encode_png(-16, 2, 2, $size))
        ->toThrow(ValueError::class, 'Rimage_encode_png(): Argument #1 ($rgba) must be a string of pixels or an address greater than 0');
})->skip(PHP_INT_SIZE === 4, 'an address above 2 GB is a negative 32-bit int');

it('checks sized script text against the given size', function (): void {
    expect(fn () => Rscript_load('fn app.x() {}', 100, 't.rvs'))->toThrow(ValueError::class)
        ->and(fn () => Rscript_check('fn app.x() {}', 100, 't.rvs'))->toThrow(ValueError::class);
});

it('checks number arrays against their count', function (): void {
    $plot = Rwidget_create(R_WIDGET_PLOT);
    $series = Rplot_add_series($plot, "s");
    expect(fn () => Rplot_set_series_data($plot, $series, [1.0], [1.0], 2))->toThrow(ValueError::class);
    $chart = Rchart_create(R_CHART_SPARKLINE);
    expect(fn () => Rchart_set_values($chart, [1.0], 2))->toThrow(ValueError::class);
    $heat = Rchart_create(R_CHART_HEATMAP);
    expect(fn () => Rchart_set_grid($heat, 2, 2, [1.0]))->toThrow(ValueError::class);
});

it('checks encode-png buffers against width × height × 4', function (): void {
    expect(function (): void {
        $size = null;
        Rimage_encode_png(str_repeat("\0", 15), 2, 2, $size);
    })->toThrow(ValueError::class);
    expect(fn () => Rimage_save_png('/tmp/x.png', str_repeat("\0", 15), 2, 2))->toThrow(ValueError::class);
    expect(fn () => Rclipboard_set_image(str_repeat("\0", 15), 2, 2, 0))->toThrow(ValueError::class);
    // A stride of 65536 over 65536 rows is 4 GB, which 32 bits hold as 0.
    expect(fn () => Rclipboard_set_image('', 1, 65536, 65536))->toThrow(ValueError::class);
    expect(fn () => Rclipboard_set_data([new RDataItem(data: 'ab', size: 3)], 1))->toThrow(ValueError::class);
    expect(function (): void {
        $max = null;
        $diff = null;
        Rtest_compare_pixels(str_repeat("\0", 15), str_repeat("\0", 16), 2, 2, 0, $max, $diff);
    })->toThrow(ValueError::class);
});

it('round-trips pixels through Rimage_decode', function (): void {
    if (! function_exists('imagecreatetruecolor')) {
        $this->markTestSkipped('gd is not loaded');
    }
    $im = imagecreatetruecolor(3, 2);
    ob_start();
    imagepng($im);
    $png = ob_get_clean();
    $pixels = Rimage_decode($png, strlen($png), $w, $h);
    expect([$w, $h])->toBe([3, 2])->and(strlen($pixels))->toBe(24);
});

it('copies number arrays into Raven', function (): void {
    $plot = Rwidget_create(R_WIDGET_PLOT);
    $series = Rplot_add_series($plot, 's');
    Rplot_set_series_data($plot, $series, [1.0, 2.0, 3], [10.0, 20.0, 30.0], 3);
    expect(Rplot_get_point($plot, $series, 2, $x, $y))->toBe(R_TRUE)->and([$x, $y])->toBe([3.0, 30.0]);
});
