<?php

use App\Services\Inbox\EmailBodyRenderer;

function renderer(): EmailBodyRenderer
{
    return app(EmailBodyRenderer::class);
}

test('scripts, frames and forms disappear together with their content', function (string $tag) {
    $html = renderer()->sanitizeHtml("<p>Aman</p><{$tag}>BAHAYA</{$tag}><p>Tetap</p>");

    expect($html)->toContain('Aman')->toContain('Tetap')->not->toContain('BAHAYA')->not->toContain("<{$tag}");
})->with(['script', 'style', 'iframe', 'object', 'applet', 'form', 'textarea', 'select', 'noscript', 'svg', 'math', 'audio', 'video', 'canvas']);

test('event handlers, styles and classes are removed from allowed tags', function () {
    $html = renderer()->sanitizeHtml('<div onclick="x()" style="background:url(javascript:y())" class="a" id="b"><p onmouseover="z()">Teks</p></div>');

    expect($html)->toContain('Teks')->not->toContain('onclick')->not->toContain('onmouseover')->not->toContain('style=')->not->toContain('class=')->not->toContain('id=');
});

test('unknown tags are unwrapped and keep their text', function () {
    $html = renderer()->sanitizeHtml('<center><font color="red">Merah</font></center><section>Bagian</section>');

    expect($html)->toBe('MerahBagian');
});

test('dangerous link targets lose their href and safe ones open in a new tab', function (string $href, bool $kept) {
    $html = renderer()->sanitizeHtml('<a href="'.$href.'">klik</a>');

    if ($kept) {
        expect($html)->toContain('href="'.$href.'"')->toContain('target="_blank"')->toContain('rel="noopener noreferrer nofollow"');
    } else {
        expect($html)->not->toContain('href=')->toContain('klik');
    }
})->with([
    'https' => ['https://example.com/a', true],
    'http' => ['http://example.com/a', true],
    'mailto' => ['mailto:a@example.com', true],
    'tel' => ['tel:+62811', true],
    'anchor' => ['#bagian', true],
    'javascript' => ['javascript:alert(1)', false],
    'javascript upper' => ['JaVaScRiPt:alert(1)', false],
    'javascript with control chars' => ["java\tscript:alert(1)", false],
    'vbscript' => ['vbscript:msgbox(1)', false],
    'data html' => ['data:text/html;base64,PHNjcmlwdD4=', false],
    'relative' => ['/admin/delete', false],
    'empty' => ['', false],
]);

test('http images go through the signed proxy and safe inline images are kept', function () {
    $html = renderer()->sanitizeHtml('<img src="https://tracker.example.com/p.gif" alt="a"><img src="//cdn.example.com/b.png"><img src="cid:logo"><img src="data:image/png;base64,iVBORw0KGgo=">');

    expect($html)->toContain(route('inbox.image-proxy'))
        ->and($html)->not->toContain('src="https://tracker.example.com')
        ->and($html)->not->toContain('src="//cdn.example.com')
        ->and($html)->toContain('src="cid:logo"')
        ->and($html)->toContain('src="data:image/png;base64,iVBORw0KGgo="')
        ->and($html)->toContain('alt="a"');
});

test('images with dangerous sources are removed', function (string $src) {
    expect(renderer()->sanitizeHtml('<p>x</p><img src="'.$src.'">'))->not->toContain('<img');
})->with([
    'javascript' => ['javascript:alert(1)'],
    'data svg' => ['data:image/svg+xml;base64,PHN2Zz48L3N2Zz4='],
    'data html' => ['data:text/html,<script>alert(1)</script>'],
    'relative' => ['/internal/secret.png'],
    'empty' => [''],
]);

test('only the body of a full document is used and comments are dropped', function () {
    $html = renderer()->sanitizeHtml('<!DOCTYPE html><html><head><title>Judul</title><style>p{}</style></head><body><!--[if mso]>x<![endif]--><p>Isi</p></body></html>');

    expect($html)->toBe('<p>Isi</p>');
});

test('broken markup is tolerated', function () {
    expect(renderer()->sanitizeHtml('<p>Satu<b>Dua<p>Tiga'))->toContain('Satu')->toContain('Dua')->toContain('Tiga')
        ->and(renderer()->sanitizeHtml(''))->toBe('');
});

test('the sanitizer never changes its input', function () {
    $raw = '<p onclick="x()">Isi</p><script>x</script>';
    $copy = $raw;

    renderer()->sanitizeHtml($raw);

    expect($raw)->toBe($copy);
});

test('the iframe document carries a restrictive content security policy', function () {
    $document = renderer()->toIframeSrcdoc('<p>Isi</p>');

    expect($document)->toContain("default-src 'none'")->toContain('<base target="_blank">')->toContain('<body><p>Isi</p></body>')->toContain('<!DOCTYPE html>');
});

test('html is told apart from plain text', function (string $body, bool $html) {
    expect(renderer()->looksLikeHtml($body))->toBe($html);
})->with([
    ['<p>Halo</p>', true],
    ['Halo<br>dunia', true],
    ['<div class="a">x</div>', true],
    ['Halo dunia', false],
    ['Kirim ke <budi@example.com> ya', false],
    ['3 < 5 dan 7 > 2', false],
]);

test('the quoted history is split off at the first quote marker', function (string $html) {
    [$main, $quoted] = renderer()->splitQuotedHistory($html);

    expect($main)->toContain('Balasan saya')->not->toContain('Pesan lama')
        ->and($quoted)->toContain('Pesan lama');
})->with([
    'blockquote' => ['<p>Balasan saya</p><blockquote>Pesan lama</blockquote>'],
    'gmail quote' => ['<div>Balasan saya</div><div class="gmail_quote">Pesan lama</div>'],
    'gmail attr' => ['<p>Balasan saya</p><div class="gmail_attr">Pesan lama</div>'],
    'outlook' => ['<p>Balasan saya</p><div id="divRplyFwdMsg">Pesan lama</div>'],
    'yahoo' => ['<p>Balasan saya</p><div class="yahoo_quoted">Pesan lama</div>'],
    'thunderbird' => ['<p>Balasan saya</p><div class="moz-cite-prefix">Pesan lama</div>'],
]);

test('a body without a quote is returned whole', function () {
    [$main, $quoted] = renderer()->splitQuotedHistory('<p>Hanya ini</p>');

    expect($main)->toBe('<p>Hanya ini</p>')->and($quoted)->toBeNull();
});

test('plain text is cut only at a clear marker', function (string $text, string $main, ?string $quoted) {
    expect(renderer()->splitQuotedPlainText($text))->toBe([$main, $quoted]);
})->with([
    'original message' => ["Balasan\n\n-----Original Message-----\nFrom: a\nPesan lama", 'Balasan', "-----Original Message-----\nFrom: a\nPesan lama"],
    'on wrote' => ["Terima kasih\nOn Mon, Aug 16, 2026 at 10:00 AM Budi <b@x.com> wrote:\n> lama", 'Terima kasih', "On Mon, Aug 16, 2026 at 10:00 AM Budi <b@x.com> wrote:\n> lama"],
    'header cluster' => ["Baik\n\nFrom: Budi\nSent: Monday\nTo: Support\nSubject: Refund\n\nisi", 'Baik', "From: Budi\nSent: Monday\nTo: Support\nSubject: Refund\n\nisi"],
    'a single From line does not cut' => ["Pesan dari saya\nFrom: Jakarta dengan cinta", "Pesan dari saya\nFrom: Jakarta dengan cinta", null],
    'no marker' => ["Satu\nDua", "Satu\nDua", null],
]);

test('html becomes plain text with paragraphs, links, lists and table rows', function () {
    $text = renderer()->toPlainText('<p>Halo <b>Budi</b></p><p>Baris satu<br>Baris dua</p><ul><li>Satu</li><li>Dua</li></ul>'
        .'<a href="https://example.com/x">Klik</a> <a href="https://same.test">https://same.test</a> <a href="javascript:x()">buruk</a>'
        .'<table><tr><td>Produk</td><td>Content360</td></tr><tr><td>A</td><td>B</td><td>C</td></tr></table><script>x</script>');

    expect($text)->toContain("Halo Budi\n\nBaris satu\nBaris dua")
        ->toContain("- Satu\n- Dua")
        ->toContain('Klik (https://example.com/x)')
        ->toContain('https://same.test')
        ->not->toContain('(https://same.test)')
        ->toContain('buruk')->not->toContain('javascript')
        ->toContain('Produk: Content360')
        ->toContain('A | B | C')
        ->not->toContain('script');
});

test('plain text output is meant to be escaped and contains no markup', function () {
    expect(renderer()->toPlainText('<p>1 &lt; 2 &amp; 3</p>'))->toBe('1 < 2 & 3');
});

test('email text is normalized', function () {
    expect(renderer()->normalizeEmailText("  Satu   dua\t tiga \r\n\r\n\r\n\r\nEmpat\u{00A0}lima  "))->toBe("Satu dua tiga\n\nEmpat lima");
});

test('links in plain text are made clickable and everything else is escaped', function () {
    $html = renderer()->linkifyPlainText('Lihat <b>ini</b>: https://example.com/a?x=1&y=2. Atau [panduan](https://docs.example.com/p) dan [[https://double.example.com]](https://double.example.com) \& selesai');

    expect($html)->toContain('&lt;b&gt;ini&lt;/b&gt;')
        ->toContain('<a href="https://example.com/a?x=1&amp;y=2" target="_blank" rel="noopener noreferrer nofollow">https://example.com/a?x=1&amp;y=2</a>.')
        ->toContain('<a href="https://docs.example.com/p" target="_blank" rel="noopener noreferrer nofollow">panduan</a>')
        ->toContain('<a href="https://double.example.com" target="_blank" rel="noopener noreferrer nofollow">https://double.example.com</a>')
        ->toContain('&amp; selesai')
        ->not->toContain('<b>');
});

test('javascript links in plain text are never anchors', function () {
    $html = renderer()->linkifyPlainText('[klik](javascript:alert(1)) dan javascript:alert(2)');

    expect($html)->not->toContain('<a ')->not->toContain('href=');
});

test('plain text with line breaks is formatted to html', function () {
    expect(renderer()->formatPlainTextToHtml("Baris 1\nBaris <2>"))->toBe("Baris 1<br>\nBaris &lt;2&gt;");
});

test('padding white space is taken out of an html body without touching its text, links or images', function () {
    $html = '<p>&nbsp;</p><br><br><p>Halo <a href="https://x.test">tautan</a></p><p>&nbsp;</p><p> </p><br><br><br><br><p>Penutup&nbsp;&nbsp;&nbsp;ya</p><div><br></div><br>';

    $result = renderer()->normalizeHtmlSpacing($html);

    expect($result)->toBe('<p>Halo <a href="https://x.test">tautan</a></p><br><br><p>Penutup&nbsp;ya</p>')
        ->and(renderer()->normalizeHtmlSpacing('<p><img src="a.png"></p>'))->toBe('<p><img src="a.png"></p>');
});

test('a plain text body loses its extra blank lines and trailing spaces but keeps its paragraphs', function () {
    expect(renderer()->normalizeEmailText("Halo   Budi  \n\n\n\n\nSampai  jumpa\t \n"))->toBe("Halo Budi\n\nSampai jumpa");
});

test('only picture file types count as images', function (string $url, bool $image) {
    expect(renderer()->isImageUrl($url))->toBe($image);
})->with([
    ['https://s.test/a/foto.JPG?token=1', true],
    ['https://s.test/a/foto.png', true],
    ['https://s.test/a/dokumen.pdf', false],
    ['https://s.test/a/tanpa-ekstensi', false],
]);
