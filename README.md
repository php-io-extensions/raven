<div align="center" id="header">

<h1>ext-raven</h1>

<h3>Raven 0.3.1 bound 1:1 into PHP 8.4+, with the toolkit compiled in</h3>


[![CI](https://img.shields.io/github/actions/workflow/status/php-io-extensions/raven/ci.yml?style=flat-square&label=CI)](https://github.com/php-io-extensions/raven/actions/workflows/ci.yml)
[![Packagist](https://img.shields.io/packagist/v/php-io-extensions/raven?style=flat-square)](https://packagist.org/packages/php-io-extensions/raven)
[![PHP](https://img.shields.io/packagist/dependency-v/php-io-extensions/raven/php?style=flat-square&label=PHP)](https://packagist.org/packages/php-io-extensions/raven)
[![License](https://img.shields.io/github/license/php-io-extensions/raven?style=flat-square)](LICENSE)
[![Platform](https://img.shields.io/badge/platform-linux_%7C_macos-blue?style=flat-square&logo=linux&logoColor=white)](https://github.com/oscar-soirey/Raven)
[![PIE](https://img.shields.io/badge/PIE-installable-4f5b93?style=flat-square&logo=php&logoColor=white)](https://github.com/php/pie)

</div>

An editor, a tool or a control panel needs windows, buttons, lists, trees, text editors and docked panels that lay themselves out, take keyboard and mouse input, and redraw only what changed. Writing that in PHP means a widget tree, a layout engine, text shaping, a renderer and a window system per platform: a GUI toolkit, which is years of work before the first button looks right.

<b>Raven</b> is that toolkit. Oscar Soirey's library is a retained-mode GUI in C: windows hold widget trees, panels place their children, controls report changes through callbacks, interfaces can be written in XML, and a Vulkan renderer draws them on native Cocoa, X11 or Wayland windows. Its layout and painting run on worker and render threads while the application stays on one UI thread.

<b>The only problem?</b> PHP can't reach it. This extension binds every function of `Raven.h` one to one under the C names, with Raven compiled into the module from an unchanged copy of upstream main (`dd4e0aa`, library 0.3.1), so there is nothing to install from the system but libX11 on Linux. Structs are typed classes, callbacks are PHP callables that always run on the PHP thread, sizes and ranges are checked before Raven sees them, and Raven's errors come back through its own `RError` codes and error callback. No defaults, no composites, no opinions: what Raven documents is what you call.

## Basic usage

Build an interface, bind what it does, run the loop:

```php
Rinit(R_BACKEND_VULKAN);

$xml = <<<'XML'
<VBox Padding="12" Spacing="8">
  <Label Text="Name"/>
  <TextInput Name="name"/>
  <Button Text="Greet" OnClicked="app.greet"/>
</VBox>
XML;

$window = Rwindow_create('Hello', 480, 200, R_WINDOW_DEFAULT);
Rwindow_set_content($window, Rwidget_create_from_xml($xml, strlen($xml)));

Raction_bind('app.greet', function (int $sender, ?string $action, mixed $window): void {
    Rwindow_set_title($window, 'Hello, ' . Rtext_input_get_text(Rwidget_find($window, 'name')));
}, $window);

while (Rwait_frame(-1.0)) {
}
Rshutdown();
```

The same widgets are built from code with `Rwidget_create`, `Rbutton_create`, `Rwidget_add_child` and the setters of each control. For a test or a server without a display, `Rinit_ex(new RInitDesc(backend: R_BACKEND_NULL, headless: R_TRUE))` runs everything without opening a window or drawing.

## Requirements

- PHP 8.4 or newer, NTS or ZTS, with `phpize` and `php-config`.
- A C11 compiler.
- Linux: libX11 headers and `pkg-config`. Wayland, D-Bus and the Vulkan loader are opened at run time.
- macOS: Xcode Command Line Tools.
- To show windows: a Vulkan loader at run time (MoltenVK on macOS). Without one, `Rinit(R_BACKEND_VULKAN)` fails with `R_ERROR_BACKEND`; `R_BACKEND_NULL` always works.

```bash
# Debian, Ubuntu, Raspberry Pi OS
sudo apt install build-essential pkg-config libx11-dev php8.4-dev

# macOS: Xcode Command Line Tools, and Homebrew's PHP ships phpize and php-config
xcode-select --install
brew install molten-vk vulkan-loader   # only to show windows
```

## Installation

### With PHP PIE (recommended)

```bash
pie install php-io-extensions/raven
```

### Manually (install script)

```bash
git clone https://github.com/php-io-extensions/raven.git
cd raven

./install-debian-trixie.sh             # Debian Trixie, Ubuntu 24.04+, Raspberry Pi OS: the php on PATH
./install-macos.sh                     # Homebrew php@8.4 and php@8.4-zts
./install-macos.sh /path/to/bin/php    # either script takes specific PHP binaries
```

### Manually (phpize)

```bash
git clone https://github.com/php-io-extensions/raven.git
cd raven
phpize
./configure --enable-raven
make -j"$(nproc 2>/dev/null || sysctl -n hw.ncpu)"
sudo make install
```

Then add `extension=raven.so` to your `php.ini`, or to a file in the scan directory `php --ini` reports.

### Verify

```console
$ php --ri raven

raven

raven support => enabled
Version => 0.12.0
Raven version => 0.3.1
Raven commit => dd4e0aa06095bb30d72ed4a6aa0ac0143b2216b6
Vulkan-Headers commit => b379292b2ab6df5771ba9870d53cf8b2c9295daf
```

## API

All 1,805 functions of `Raven.h` but five raw-memory ones (`Rmemory_alloc`, `Rmemory_realloc`, `Rmemory_free`, `Rpixels_alloc`, `Rpixels_free`): 1,800 functions, 45 classes, every enumerator and public `#define` as a constant. The stubs in [`stubs/`](stubs) are the reference, one file per Raven header, with that header's comments on the functions; Raven's own headers in [`lib/raven/include/raven/`](lib/raven/include/raven) document what each call does. Main `dd4e0aa` (library still 0.3.1) adds restored device answers after a restart (`Rdevice_set_restored_callback`, `Rhost_service_restored`, `RDeviceRequest`, `RDeviceRestoredCallback`) on top of VideoView and media players (`R_WIDGET_VIDEO_VIEW`, `Rmedia_*`, `Rmedia_player_*`, `Rsound_*`, `Rvideo_view_*`, `Rtest_set_fake_media`, `RMediaState`, `RMediaEvent`) on top of RichTextEditor (`R_WIDGET_RICH_TEXT_EDITOR`, `Rrich_text_editor_*`, `RRichTextStyle`, `RRichTextBlock`) and `Rwindow_get_count` / `Rwindow_get_at`, TreeTable (`R_WIDGET_TREE_TABLE`, `Rtree_table_*`, nested XML `Row`, virtual four-callback trees), DatePicker range selection (`Rdate_picker_set_selection_mode`, `Rdate_picker_set_selection`, `RDateSelectionMode`, presets), remembered windows and layout (`Rapp_set_id`, `Rwindow_set_remember`, `Rstate_*`, `RRemember`), MermaidView and Markdown `mermaid` blocks (`Rmermaid_view_*`, `Rmermaid_check`, `Rlabel_set_mermaid`), device services (`raven_device.h`), DiffView, SystemWebView (WebView2 on Windows at run time), table checkbox/progress columns, ComboBox editable/searchable, TextEditor search/replace, spell check, animated GIF/APNG, clipboard images, notification actions and time zones, UI test automation, IME composition, PNG encode/save, Carousel, MapView, and Raven Script.

### Translations

| C | PHP |
|---|-----|
| `Rid`, `Ruint`, `int`, enums, `size_t`, `uint64_t` | `int`, range-checked to the C type (`ValueError`) |
| `float`, `double` | `float` |
| `const char*` | `?string`; with a `size_t` after it, the size must not pass the string's end |
| `int*`, `float*`, `double*`, `Ruint*`, `const char**` | by-reference parameter, written after the call |
| `const T*`, `T*` (struct) | `?T`, a final class with one typed property per C field; `T*` is written back |
| `float[4]` field | `array` of exactly 4 floats |
| `const uint8_t* rgba, int width, int height` | `string` of at least `width × height × 4` bytes (two consecutive pixel buffers share the following `width`/`height`) |
| `uint8_t* diff_rgba` sized by `width`/`height` | `?string` written after the call |
| `const void* data, size_t size` | `string` and the size, which must not pass its end |
| `const double*`, `const float*`, `const char* const*`, `const T*` with a count | `array` holding at least `count` elements |
| `const float*` sized by the two preceding `int`s (`Rchart_set_grid`) | `array` holding at least `rows × columns` floats |
| callback + `void* user_data` | `?callable` + `mixed`; the callable gets the C arguments with `user_data` in its C place |
| `void*` user handle (`Rwidget_set_user_handle` …) | `mixed`, held per widget, window, tree item or node |
| `RPainter*` | `RPainter`, valid until its paint callback returns |
| `RActionContext*` | `RActionContext`, valid until its parameterized-action callback returns |
| `uint64_t` struct field (`RPickedFile::$size`, frame counters) | `int\|string`: an `int`, and on 32-bit PHP the decimal digits past `PHP_INT_MAX` |
| Vulkan handles, native window fields | `int` addresses |
| returned pixels / file contents | `?string`, Raven's memory released before return |

### 32-bit PHP

On a 32-bit PHP, such as `armhf`, an int is 32 bits wide. An id, a flag or an address with its top bit set is then a negative int holding the same 32 bits, and goes back in as that int. `R_INVALID_ID` is `-1` there, and the ids of XML nodes, shaders, tray icons, PDF documents and media players are negative: compare an id with `R_INVALID_ID`, not with 0.

Raven itself keeps Vulkan handles in pointers, so on a 32-bit system it can use only those that fit in 32 bits.

### Callbacks and threads

Raven runs every widget callback on its UI thread, inside `Rdraw_frame`, `Rwait_frame` or `Rwait_events`; the UI thread is the PHP thread that called `Rinit`, so callables run directly. An exception a callable throws comes out of the Raven call that ran it, and no other callable runs until then.

Workers and the render thread never enter PHP. `Rparallel_for` runs every range on the PHP thread before it returns; `Rtask_run_async` hands its task back to the UI thread with `Rtask_post`; render-thread callbacks (viewport drawing, the Vulkan queue lock, a custom backend) wait for the PHP thread to serve them, at its next VM interrupt or Raven frame, and take their no-op result if it does not start within the deadline (100 ms for viewport drawing, 5 s otherwise). `RInitDesc::$disable_render_thread = R_TRUE` keeps rendering on the PHP thread.

The extension keeps each callable while Raven may call it, releases those of destroyed widgets on a sweep, and releases all of them at `Rshutdown` and at request end (which shuts Raven down if the script did not).

### Errors

Arguments that do not fit the C type are a `ValueError` or `TypeError` before Raven is called. Using Raven in a process forked after `Rinit` is an `Error`. Everything else is Raven's: return values, `Rerror_get_last()`, and `Rerror_set_callback()`.

## Running the test suite

The suite needs ext-posi for its memory tests; the package itself does not use it. ext-posi allocates the memory those tests hand over as an address, and without it they are skipped with a message naming ext-posi.

```bash
composer install
XDEBUG_MODE=off php -d memory_limit=128M vendor/bin/pest
```

Tests run Raven headless on the null backend: no window opens.

## Security

See [SECURITY.md](SECURITY.md).

## License

MIT, for the extension. Raven is Apache-2.0 ([`lib/raven/LICENSE`](lib/raven/LICENSE), [`lib/raven/NOTICE`](lib/raven/NOTICE), its third-party notices in [`lib/raven/THIRD_PARTY.md`](lib/raven/THIRD_PARTY.md)); the Vulkan headers are Apache-2.0 or MIT ([`lib/vulkan-headers/LICENSE.md`](lib/vulkan-headers/LICENSE.md)).
